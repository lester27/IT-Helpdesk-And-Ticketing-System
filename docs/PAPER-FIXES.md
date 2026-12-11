# Paper Fixes

Issues in `project-paper.md` and the source `.docx`. The repo (SQL, PHP comments, docs) already uses the **new BR numbering**: BR1–BR15 in the database, BR16–BR19 in the application.

## 1. BR references in the data dictionary
- [x] Fixed in `docs/project-paper.md` (equipment rows now cite BR13 and BR14). **Mirror this in the source docx.**

## 2. Missing ERD
- [x] Added `![Entity Relationship Diagram](erd.png)` under `# Entity Relationship Diagram` in `docs/project-paper.md`. **Insert `docs/erd.png` in the source docx.**

## 3. Wording & formatting
- [x] Purpose sentence "Building the database is not required yet" replaced in `docs/project-paper.md`. **Mirror this in the source docx.**
- [x] Fixed BR12 capitalization (`met` → `Met`) in `docs/project-paper.md` to match `v_ticket_sla`. **Mirror this in the source docx.**
- [x] Removed stray empty `##` headings and updated `technician_skills (new)` → `technician_skills (junction)` in `docs/project-paper.md`. **Mirror this in the source docx.**

## 4. Technical notes added to the paper
- [x] Added `# Implementation and Technical Notes` to `docs/project-paper.md` covering:
  - `INTERSECT` requiring MySQL **8.0.31+** or MariaDB **10.3+** (supported by XAMPP MariaDB).
  - `CHECK` constraints enforced on MySQL **8.0.16+** / MariaDB **10.2+**.
  - Seeded priority hours (Low 72, Medium 48, High 24, Urgent 4).
  - Least-privilege `helpdesk_app` account (`database/04_security.sql`) and `mysqldump` backup/restore guide (`docs/BACKUP.md`).
- **Mirror these notes into the source docx.**

## 5. Stored procedures, UNION/EXCEPT & defense-in-depth alignment
- [x] Merged the **Problem Statements with Code and Output** section into `docs/project-paper.md` (covering JOINs, `INTERSECT`, `UNION`, `EXCEPT`, subqueries, `sp_assign_ticket`, `sp_update_ticket_status`, `trg_tickets_bi`, and `v_ticket_sla`) and removed the duplicate `IT Helpdesk _ Ticketing System for a Small Company.md` export.
- [x] Updated **Core Database Features**, **Scope and Limitations**, and **Business Rules (BR16–BR18)** in `docs/project-paper.md` so they accurately reflect defense-in-depth: stored procedures enforce workflow transitions, active/qualified technician assignment, and resolved locks in MySQL alongside PHP role/session guards and BR19.
- [x] Added narrow `EXECUTE` grants on `sp_assign_ticket` and `sp_update_ticket_status` in `database/04_security.sql` and documented them in **Implementation and Technical Notes**.
- **Mirror the Core Database Features, Scope, and BR16–BR18 wording updates into the source docx (so lines 1–249 of the docx match the stored procedures added in Problem Statements).**
