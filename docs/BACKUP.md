# Database Backup & Restore Guide (`mysqldump`)

Operational guide for backing up and restoring the `it_helpdesk` database on **Windows XAMPP** (MariaDB 10.4+ / MySQL 8.0.31+).

---

## 1. Prerequisites & Paths

- **XAMPP MySQL service** must be running (via XAMPP Control Panel).
- **Binaries** (not added to Windows `PATH` by default):
  - Backup tool: `C:\xampp\mysql\bin\mysqldump.exe`
  - Restore client: `C:\xampp\mysql\bin\mysql.exe`
- **Account:** Always run backups and restores with a privileged DBA account (`root`), **not** `helpdesk_app`. The least-privilege application user does not have `TRIGGER`, `LOCK TABLES`, `DROP`, or `CREATE` privileges needed for full dumps and restores.
- **Port note:** Default XAMPP MySQL/MariaDB uses port `3306`. If your local XAMPP uses a custom port (for example, `3307`), add `-P 3307` to every `mysqldump` and `mysql` command below (matching `config/db.php`).
- **Backup folder:** Store backups **outside** the git repository (e.g., `C:\backups\it_helpdesk\`) so `.sql` dumps are never accidentally committed.

### What is included in the backup?
A full logical dump of `it_helpdesk` captures:
- All **8 InnoDB tables** and their rows (`departments`, `categories`, `priorities`, `users`, `technician_skills`, `equipment`, `tickets`, `ticket_updates`)
- All primary keys, foreign keys, `UNIQUE`, `CHECK`, and secondary indexes
- The **`trg_tickets_bi`** `BEFORE INSERT` trigger (BR11)
- The **`v_ticket_sla`** SLA view (BR12)
- The **`sp_assign_ticket`** and **`sp_update_ticket_status`** stored procedures (BR16–BR18)

> **Not included in a database-level dump:** MySQL user accounts and grants (`helpdesk_app` from `database/04_security.sql`) live in the `mysql` system database. See [Section 5](#5-re-applying-application-user-grants-04_securitysql).

---

## 2. Creating a Full Backup (`mysqldump`)

Create a backup directory once:

```powershell
New-Item -ItemType Directory -Force -Path C:\backups\it_helpdesk
```

### Option A: PowerShell (Recommended)

> **Important:** Always use `--result-file="..."` instead of PowerShell's `>` redirection. In Windows PowerShell 5.1, `>` writes UTF-16LE with a BOM, which can corrupt `mysqldump` output and fail on restore.

```powershell
$stamp = Get-Date -Format "yyyy-MM-dd_HHmmss"
& "C:\xampp\mysql\bin\mysqldump.exe" `
    -h 127.0.0.1 -P 3306 -u root `
    --single-transaction `
    --triggers --routines --events `
    --add-drop-database `
    --default-character-set=utf8mb4 `
    --databases it_helpdesk `
    --result-file="C:\backups\it_helpdesk\it_helpdesk_$stamp.sql"
```

*(If your `root` account has a password, add `-p` to be prompted interactively. Replace `-P 3306` with `-P 3307` if your XAMPP runs on port `3307`.)*

### Option B: Command Prompt (`cmd.exe`)

```cmd
mkdir C:\backups\it_helpdesk 2>nul
C:\xampp\mysql\bin\mysqldump.exe -h 127.0.0.1 -P 3306 -u root ^
  --single-transaction --triggers --routines --events ^
  --add-drop-database --default-character-set=utf8mb4 ^
  --databases it_helpdesk ^
  --result-file="C:\backups\it_helpdesk\it_helpdesk_backup.sql"
```

### Why these flags matter

| Flag | Purpose |
|---|---|
| `--single-transaction` | Takes a consistent snapshot across all InnoDB tables without locking the app out during the dump |
| `--triggers` | Exports `trg_tickets_bi` (enabled by default, listed explicitly so it is never omitted) |
| `--routines --events` | Future-proofs the dump if stored procedures or scheduled events are added later |
| `--add-drop-database --databases it_helpdesk` | Includes `DROP DATABASE` / `CREATE DATABASE` / `USE it_helpdesk` so a restore cleanly replaces the database |
| `--default-character-set=utf8mb4` | Preserves UTF-8 characters (`utf8mb4_unicode_ci`) |
| `--result-file=...` | Writes clean UTF-8 directly to disk, avoiding shell encoding corruption on Windows |

---

## 3. Verifying the Backup File

A backup is only reliable after you verify it.

### Quick sanity checks (PowerShell)

```powershell
$file = "C:\backups\it_helpdesk\it_helpdesk_backup.sql"

# 1. Confirm file exists and is non-empty
Get-Item $file | Select-Object Name, Length, LastWriteTime

# 2. Confirm schema, trigger, view, stored procedures, and dump completion footer are present
Select-String -Path $file -Pattern "CREATE TABLE|trg_tickets_bi|v_ticket_sla|sp_assign_ticket|sp_update_ticket_status|Dump completed"
```

You should see all 8 `CREATE TABLE` statements, `trg_tickets_bi`, `v_ticket_sla`, `sp_assign_ticket`, `sp_update_ticket_status`, and `-- Dump completed on ...` at the bottom of the file.

### Safe dry-run restore test (without touching live `it_helpdesk`)

To verify a dump can actually be restored without overwriting production data, restore a copy into a temporary database (`it_helpdesk_restore_test`):

```powershell
# Rewrite database name in a temporary copy only
(Get-Content -Raw -Encoding UTF8 $file) `
    -replace '`it_helpdesk`', '`it_helpdesk_restore_test`' |
    Set-Content -Encoding UTF8 "C:\backups\it_helpdesk\_dryrun.sql"

# Restore into the isolated test database
& "C:\xampp\mysql\bin\mysql.exe" -h 127.0.0.1 -P 3306 -u root `
    -e "SOURCE C:/backups/it_helpdesk/_dryrun.sql"

# Check tables, trigger, and view inside the test database
& "C:\xampp\mysql\bin\mysql.exe" -h 127.0.0.1 -P 3306 -u root it_helpdesk_restore_test `
    -e "SELECT COUNT(*) AS tickets FROM tickets; SHOW TRIGGERS; SELECT sla_state, COUNT(*) FROM v_ticket_sla GROUP BY sla_state;"

# Clean up temporary database and file
& "C:\xampp\mysql\bin\mysql.exe" -h 127.0.0.1 -P 3306 -u root `
    -e "DROP DATABASE IF EXISTS it_helpdesk_restore_test;"
Remove-Item "C:\backups\it_helpdesk\_dryrun.sql"
```

---

## 4. Restoring from a Backup

> **Warning:** Restoring a dump created with `--add-drop-database` **drops and replaces** the existing `it_helpdesk` database. Take a fresh safety backup first if the current database still contains live data.

### Option A: PowerShell or Command Prompt (`SOURCE` — recommended)

Using MySQL's `SOURCE` command with forward slashes (`/`) works reliably in both PowerShell and `cmd.exe` without shell piping or encoding issues:

```powershell
& "C:\xampp\mysql\bin\mysql.exe" -h 127.0.0.1 -P 3306 -u root `
    -e "SOURCE C:/backups/it_helpdesk/it_helpdesk_backup.sql"
```

### Option B: Command Prompt (`<` redirection)

```cmd
C:\xampp\mysql\bin\mysql.exe -h 127.0.0.1 -P 3306 -u root < "C:\backups\it_helpdesk\it_helpdesk_backup.sql"
```

### Post-restore verification

Run these checks immediately after restoring:

```powershell
& "C:\xampp\mysql\bin\mysql.exe" -h 127.0.0.1 -P 3306 -u root it_helpdesk -e "
SHOW FULL TABLES;
SHOW TRIGGERS;
SHOW PROCEDURE STATUS WHERE Db = 'it_helpdesk';
SELECT
    (SELECT COUNT(*) FROM departments)       AS departments,
    (SELECT COUNT(*) FROM users)             AS users,
    (SELECT COUNT(*) FROM technician_skills) AS technician_skills,
    (SELECT COUNT(*) FROM equipment)         AS equipment,
    (SELECT COUNT(*) FROM tickets)           AS tickets,
    (SELECT COUNT(*) FROM ticket_updates)    AS ticket_updates;
SELECT sla_state, COUNT(*) AS cnt FROM v_ticket_sla GROUP BY sla_state;
"
```

Confirm:
- `SHOW FULL TABLES` lists **8 `BASE TABLE`** entries plus **`v_ticket_sla` (`VIEW`)**.
- `SHOW TRIGGERS` lists **`trg_tickets_bi`** (`BEFORE INSERT` on `tickets`).
- `SHOW PROCEDURE STATUS WHERE Db = 'it_helpdesk'` lists **`sp_assign_ticket`** and **`sp_update_ticket_status`**.
- Row counts and `v_ticket_sla` query execute without errors.

---

## 5. Re-applying Application User Grants (`04_security.sql`)

Because `mysqldump --databases it_helpdesk` backs up only the `it_helpdesk` schema and data, MySQL user accounts (`helpdesk_app`) are **not** included in the dump file.

When restoring onto a **new or freshly reinstalled XAMPP server**, re-apply the least-privilege user script right after restoring the database:

```powershell
& "C:\xampp\mysql\bin\mysql.exe" -h 127.0.0.1 -P 3306 -u root `
    -e "SOURCE C:/xampp/htdocs/IT-Helpdesk-DBA-Final-Project/database/04_security.sql"
```

Then confirm `config/db.php` points to the restored server's host, port, username, and password.

---

## 6. Troubleshooting & Common Pitfalls

| Symptom | Cause | Fix |
|---|---|---|
| `ERROR 2002 (HY000): Can't connect to server` | MySQL service is stopped or running on a different port | Start MySQL in XAMPP Control Panel and check the port (`-P 3306` vs `-P 3307`) |
| `ERROR 1064` / garbled characters on first line during restore | Dump file was created with PowerShell `>` (UTF-16LE BOM) | Re-create backup using `--result-file="..."` |
| `Access denied for user 'helpdesk_app'` during dump or restore | Ran `mysqldump`/`mysql` as the restricted app user | Use `-u root` (or a DBA backup account) for backups and restores |
| `ERROR 1449: The user specified as a definer ('root'@'localhost') does not exist` when querying `v_ticket_sla` on a new server | View/trigger `DEFINER` in the dump doesn't exist on the target host | Ensure `'root'@'localhost'` exists on the target server, or re-run the view/trigger definitions from `database/01_schema.sql` as the target admin user |
| `mysqldump is not recognized` | `C:\xampp\mysql\bin` is not in Windows `PATH` | Call `"C:\xampp\mysql\bin\mysqldump.exe"` by full path |

---

## 7. Recommended Backup Schedule & Retention

For a small-company production deployment:

1. **Daily automated backup:** Schedule a nightly `mysqldump` task in **Windows Task Scheduler** (e.g., 2:00 AM daily) writing timestamped files to `C:\backups\it_helpdesk\`.
2. **Pre-change snapshot:** Always run a manual backup immediately before schema migrations, bulk updates, or PHP/XAMPP upgrades.
3. **Offsite / separate-drive copy:** Sync `C:\backups\it_helpdesk\` to a separate drive or cloud storage (3-2-1 rule: 3 copies, 2 media types, 1 offsite).
4. **Retention policy:** Keep 7 daily backups, 4 weekly backups, and 3 monthly backups.
5. **Restore drill:** Run the [Section 3 dry-run restore test](#safe-dry-run-restore-test-without-touching-live-it_helpdesk) at least once a month to confirm backups remain valid.
