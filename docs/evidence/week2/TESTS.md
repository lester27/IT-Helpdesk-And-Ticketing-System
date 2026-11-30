# Week 2 Written Tests — Myrson

## Scope

These tests cover:

- Every declared constraint in `database/01_schema.sql`
- Trigger and view behavior
- Reports R1–R5 in `database/03_reports.sql`
- Role access for `reports/index.php`
- Application-only rules that SQL does not enforce

Run all tests against the disposable database `it_helpdesk_week2_test`. Do not run destructive tests against the configured `it_helpdesk` database.

## Test conventions

1. Import a renamed copy of `01_schema.sql` and `02_seed.sql` using `it_helpdesk_week2_test`.
   - Do not import the original `01_schema.sql` directly because it drops/recreates `it_helpdesk`.
2. Run one statement at a time in phpMyAdmin.
3. For successful write tests, wrap the statement in `START TRANSACTION; ... ROLLBACK;`.
4. Screenshot the SQL and the result/error in the same image.
5. Save screenshots using the names below.
6. Log every case in `results-matrix.md`, even when only representative screenshots are kept.

MariaDB may report CHECK failures as error `4025`; MySQL may report `3819`. Both mean the CHECK constraint was enforced.

Result values: `Pass`, `Fail`, or `Gap`.

---

## A. Representative screenshot tests

| ID | Test | SQL / steps | Expected | Screenshot |
|---|---|---|---|---|
| CON-001 | Bad role | `INSERT INTO users (department_id, username, email, password_hash, full_name, role) VALUES (1,'bad.role','bad@test.local','x','Bad Role','Manager');` | Error 3819 / 4025 / `chk_users_role` | `constraints/CON-001-bad-role.png` |
| CON-002 | Duplicate serial | `INSERT INTO equipment (equipment_type, brand, model, serial_number, status) VALUES ('Laptop','Lenovo','ThinkPad E14','LNV-E14-0001','In Stock');` | Error 1062 / `uq_equipment_serial` | `constraints/CON-002-duplicate-serial.png` |
| CON-003 | Delete referenced user | `DELETE FROM users WHERE user_id = 1;` | Error 1451 / FK restrict | `constraints/CON-003-delete-referenced-user.png` |
| CON-004 | Bad priority hours | `INSERT INTO priorities (priority_name, resolution_hours) VALUES ('Zero', 0);` | Error 3819 / 4025 / `chk_priorities_hours` | `constraints/CON-004-bad-priority-hours.png` |
| CON-005 | Bad ticket status | `INSERT INTO tickets (title, description, category_id, priority_id, status, created_by) VALUES ('Bad','Test',1,1,'Closed',6);` | Error 3819 / 4025 / `chk_tickets_status` | `constraints/CON-005-bad-ticket-status.png` |
| CON-006 | Bad equipment status | `INSERT INTO equipment (equipment_type, brand, model, serial_number, status) VALUES ('Laptop','Test','Model','TEST-001','Missing');` | Error 3819 / 4025 / `chk_equipment_status` | `constraints/CON-006-bad-equipment-status.png` |
| CON-007 | Duplicate PK | `INSERT INTO departments (department_id, department_name) VALUES (1,'Duplicate Dept');` | Error 1062 / `pk_departments` | `constraints/CON-007-duplicate-pk.png` |
| CON-008 | Duplicate username | `INSERT INTO users (department_id, username, email, password_hash, full_name, role) VALUES (1,'admin','dup@test.local','x','Dup','Employee');` | Error 1062 / `uq_users_username` | `constraints/CON-008-duplicate-username.png` |
| CON-009 | Delete referenced department | `DELETE FROM departments WHERE department_id = 1;` | Error 1451 / `fk_users_department` | `constraints/CON-009-delete-department.png` |

---

## B. Full primary key coverage

Auto-increment PK columns are verified by duplicate-ID inserts. Inserting `NULL` into an auto-increment column is not a valid NOT NULL test because MariaDB generates a value.

| ID | Constraint | SQL | Expected |
|---|---|---|---|
| PK-001 | `pk_departments` | `INSERT INTO departments (department_id, department_name) VALUES (1,'PK Test 1');` | Error 1062 |
| PK-002 | `pk_categories` | `INSERT INTO categories (category_id, category_name) VALUES (1,'PK Test 2');` | Error 1062 |
| PK-003 | `pk_priorities` | `INSERT INTO priorities (priority_id, priority_name, resolution_hours) VALUES (1,'PK Test 3',8);` | Error 1062 |
| PK-004 | `pk_users` | `INSERT INTO users (user_id, department_id, username, email, password_hash, full_name, role) VALUES (1,1,'pk.user','pk@test.local','x','PK User','Employee');` | Error 1062 |
| PK-005 | `pk_technician_skills` | `INSERT INTO technician_skills (user_id, category_id) VALUES (2,1);` | Error 1062 / duplicate composite key |
| PK-006 | `pk_equipment` | `INSERT INTO equipment (equipment_id, equipment_type, brand, model, serial_number, status) VALUES (1,'Laptop','Test','Model','PK-TEST-SERIAL','In Stock');` | Error 1062 |
| PK-007 | `pk_tickets` | `INSERT INTO tickets (ticket_id, title, description, category_id, priority_id, status, created_by) VALUES (1,'PK Test','Test',1,1,'Open',6);` | Error 1062 |
| PK-008 | `pk_ticket_updates` | `INSERT INTO ticket_updates (update_id, ticket_id, user_id, comment) VALUES (1,1,6,'PK test');` | Error 1062 |

---

## C. Full UNIQUE coverage

| ID | Constraint | SQL | Expected |
|---|---|---|---|
| UQ-001 | `uq_departments_name` | `INSERT INTO departments (department_name) VALUES ('Information Technology');` | Error 1062 |
| UQ-002 | `uq_categories_name` | `INSERT INTO categories (category_name) VALUES ('Hardware');` | Error 1062 |
| UQ-003 | `uq_priorities_name` | `INSERT INTO priorities (priority_name, resolution_hours) VALUES ('Urgent',4);` | Error 1062 |
| UQ-004 | `uq_users_username` | `INSERT INTO users (department_id, username, email, password_hash, full_name, role) VALUES (1,'admin','uq.user@test.local','x','UQ User','Employee');` | Error 1062 |
| UQ-005 | `uq_users_email` | `INSERT INTO users (department_id, username, email, password_hash, full_name, role) VALUES (1,'uq.email','admin@company.test','x','UQ Email','Employee');` | Error 1062 |
| UQ-006 | `uq_equipment_serial` | `INSERT INTO equipment (equipment_type, brand, model, serial_number, status) VALUES ('Laptop','Test','Model','LNV-E14-0001','In Stock');` | Error 1062 |

---

## D. Full CHECK coverage

| ID | Constraint | SQL | Expected |
|---|---|---|---|
| CK-001 | `chk_priorities_hours` | `INSERT INTO priorities (priority_name, resolution_hours) VALUES ('Zero Hours',0);` | Error 3819 / 4025 |
| CK-002 | `chk_users_role` | `INSERT INTO users (department_id, username, email, password_hash, full_name, role) VALUES (1,'ck.role','ck.role@test.local','x','CK Role','Manager');` | Error 3819 / 4025 |
| CK-003 | `chk_equipment_status` | `INSERT INTO equipment (equipment_type, brand, model, serial_number, status) VALUES ('Laptop','Test','Model','CK-EQUIP-001','Missing');` | Error 3819 / 4025 |
| CK-004 | `chk_tickets_status` | `INSERT INTO tickets (title, description, category_id, priority_id, status, created_by) VALUES ('CK Ticket','Test',1,1,'Closed',6);` | Error 3819 / 4025 |
| CK-005 | `chk_updates_old_status` | `INSERT INTO ticket_updates (ticket_id, user_id, old_status, new_status) VALUES (1,6,'Closed',NULL);` | Error 3819 / 4025 |
| CK-006 | `chk_updates_new_status` | `INSERT INTO ticket_updates (ticket_id, user_id, old_status, new_status) VALUES (1,6,NULL,'Closed');` | Error 3819 / 4025 |

Note: use `Manager`, not lowercase `admin`, because `utf8mb4_unicode_ci` makes role comparisons case-insensitive.

---

## E. NOT NULL coverage

These fields must reject an explicit `NULL`. Each case should be run independently and logged in the matrix.

| ID | Column | SQL pattern |
|---|---|---|
| NN-001 | `departments.department_name` | `INSERT INTO departments (department_name) VALUES (NULL);` |
| NN-002 | `categories.category_name` | `INSERT INTO categories (category_name) VALUES (NULL);` |
| NN-003 | `priorities.priority_name` | `INSERT INTO priorities (priority_name, resolution_hours) VALUES (NULL,8);` |
| NN-004 | `priorities.resolution_hours` | `INSERT INTO priorities (priority_name, resolution_hours) VALUES ('NN Priority',NULL);` |
| NN-005 | `users.department_id` | `INSERT INTO users (department_id, username, email, password_hash, full_name, role) VALUES (NULL,'nn5','nn5@test.local','x','NN5','Employee');` |
| NN-006 | `users.username` | `INSERT INTO users (department_id, username, email, password_hash, full_name, role) VALUES (1,NULL,'nn6@test.local','x','NN6','Employee');` |
| NN-007 | `users.email` | `INSERT INTO users (department_id, username, email, password_hash, full_name, role) VALUES (1,'nn7',NULL,'x','NN7','Employee');` |
| NN-008 | `users.password_hash` | `INSERT INTO users (department_id, username, email, password_hash, full_name, role) VALUES (1,'nn8','nn8@test.local',NULL,'NN8','Employee');` |
| NN-009 | `users.full_name` | `INSERT INTO users (department_id, username, email, password_hash, full_name, role) VALUES (1,'nn9','nn9@test.local','x',NULL,'Employee');` |
| NN-010 | `users.role` | `INSERT INTO users (department_id, username, email, password_hash, full_name, role) VALUES (1,'nn10','nn10@test.local','x','NN10',NULL);` |
| NN-011 | `users.is_active` | `INSERT INTO users (department_id, username, email, password_hash, full_name, role, is_active) VALUES (1,'nn11','nn11@test.local','x','NN11','Employee',NULL);` |
| NN-012 | `technician_skills.user_id` | `INSERT INTO technician_skills (user_id, category_id) VALUES (NULL,1);` |
| NN-013 | `technician_skills.category_id` | `INSERT INTO technician_skills (user_id, category_id) VALUES (2,NULL);` |
| NN-014 | `equipment.equipment_type` | `INSERT INTO equipment (equipment_type, brand, model, serial_number, status) VALUES (NULL,'Test','Model','NN-EQ-014','In Stock');` |
| NN-015 | `equipment.brand` | `INSERT INTO equipment (equipment_type, brand, model, serial_number, status) VALUES ('Laptop',NULL,'Model','NN-EQ-015','In Stock');` |
| NN-016 | `equipment.model` | `INSERT INTO equipment (equipment_type, brand, model, serial_number, status) VALUES ('Laptop','Test',NULL,'NN-EQ-016','In Stock');` |
| NN-017 | `equipment.serial_number` | `INSERT INTO equipment (equipment_type, brand, model, serial_number, status) VALUES ('Laptop','Test','Model',NULL,'In Stock');` |
| NN-018 | `equipment.status` | `INSERT INTO equipment (equipment_type, brand, model, serial_number, status) VALUES ('Laptop','Test','Model','NN-EQ-018',NULL);` |
| NN-019 | `tickets.title` | `INSERT INTO tickets (title, description, category_id, priority_id, status, created_by) VALUES (NULL,'Test',1,1,'Open',6);` |
| NN-020 | `tickets.description` | `INSERT INTO tickets (title, description, category_id, priority_id, status, created_by) VALUES ('NN20',NULL,1,1,'Open',6);` |
| NN-021 | `tickets.category_id` | `INSERT INTO tickets (title, description, category_id, priority_id, status, created_by) VALUES ('NN21','Test',NULL,1,'Open',6);` |
| NN-022 | `tickets.priority_id` | `INSERT INTO tickets (title, description, category_id, priority_id, status, created_by) VALUES ('NN22','Test',1,NULL,'Open',6);` |
| NN-023 | `tickets.status` | `INSERT INTO tickets (title, description, category_id, priority_id, status, created_by) VALUES ('NN23','Test',1,1,NULL,6);` |
| NN-024 | `tickets.created_by` | `INSERT INTO tickets (title, description, category_id, priority_id, status, created_by) VALUES ('NN24','Test',1,1,'Open',NULL);` |
| NN-025 | `ticket_updates.ticket_id` | `INSERT INTO ticket_updates (ticket_id, user_id, comment) VALUES (NULL,6,'NN25');` |
| NN-026 | `ticket_updates.user_id` | `INSERT INTO ticket_updates (ticket_id, user_id, comment) VALUES (1,NULL,'NN26');` |

Expected for NN-001 through NN-026: error `1048`.

`tickets.due_at` is also `NOT NULL`, but it is filled by `trg_tickets_bi`. Test it through trigger test TRG-004 instead of an explicit `NULL` insert.

---

## F. Default coverage

| ID | Column | SQL / verification | Expected |
|---|---|---|---|
| DEF-001 | `users.is_active` | Insert valid user without `is_active`, then `SELECT is_active FROM users WHERE username='DEF-001';` | `1` |
| DEF-002 | `users.created_at` | Insert valid user without `created_at`, then select it | Current timestamp |
| DEF-003 | `technician_skills.added_at` | Insert skill without `added_at`, then select it | Current timestamp |
| DEF-004 | `equipment.status` | Insert equipment without `status`, then select it | `In Stock` |
| DEF-005 | `tickets.status` | Insert ticket without `status`, then select it | `Open` |
| DEF-006 | `tickets.created_at` | Insert ticket without `created_at`, then select it | Current timestamp |
| DEF-007 | `tickets.resolved_at` | Insert ticket without `resolved_at`, then select it | `NULL` |
| DEF-008 | `ticket_updates.created_at` | Insert update without `created_at`, then select it | Current timestamp |

---

## G. FK ON DELETE RESTRICT coverage

Run each independently inside a transaction where possible. For user-related tests, MariaDB may report a different user FK first if the seeded user is referenced by several tables; log the reported constraint name.

| ID | Constraint | SQL | Expected |
|---|---|---|---|
| FKDEL-001 | `fk_users_department` | `DELETE FROM departments WHERE department_id = 1;` | Error 1451 |
| FKDEL-002 | `fk_skills_user` | `DELETE FROM users WHERE user_id = 2;` | Error 1451 |
| FKDEL-003 | `fk_skills_category` | `DELETE FROM categories WHERE category_id = 1;` | Error 1451 |
| FKDEL-004 | `fk_equipment_user` | `DELETE FROM users WHERE user_id = 6;` | Error 1451 |
| FKDEL-005 | `fk_tickets_category` | `DELETE FROM categories WHERE category_id = 4;` | Error 1451 |
| FKDEL-006 | `fk_tickets_priority` | `DELETE FROM priorities WHERE priority_id = 1;` | Error 1451 |
| FKDEL-007 | `fk_tickets_created_by` | `DELETE FROM users WHERE user_id = 7;` | Error 1451 |
| FKDEL-008 | `fk_tickets_assigned_to` | `DELETE FROM users WHERE user_id = 3;` | Error 1451 |
| FKDEL-009 | `fk_tickets_equipment` | `DELETE FROM equipment WHERE equipment_id = 1;` | Error 1451 |
| FKDEL-010 | `fk_updates_ticket` | `DELETE FROM tickets WHERE ticket_id = 1;` | Error 1451 |
| FKDEL-011 | `fk_updates_user` | `DELETE FROM users WHERE user_id = 1;` | Error 1451 |

All five “deleting a referenced user” paths are covered by `FKDEL-002`, `FKDEL-004`, `FKDEL-007`, `FKDEL-008`, and `FKDEL-011`.

---

## H. FK ON UPDATE CASCADE coverage

Use `START TRANSACTION;`, run the update, select the child rows, screenshot, then `ROLLBACK;`.

| ID | Constraint | SQL | Expected |
|---|---|---|---|
| FKUPD-001 | `fk_users_department` | `UPDATE departments SET department_id = 901 WHERE department_id = 1;` | `users.department_id` becomes 901 |
| FKUPD-002 | `fk_skills_user` | `UPDATE users SET user_id = 902 WHERE user_id = 2;` | skill rows use 902 |
| FKUPD-003 | `fk_skills_category` | `UPDATE categories SET category_id = 903 WHERE category_id = 1;` | skill rows use 903 |
| FKUPD-004 | `fk_equipment_user` | `UPDATE users SET user_id = 904 WHERE user_id = 6;` | equipment holder becomes 904 |
| FKUPD-005 | `fk_tickets_category` | `UPDATE categories SET category_id = 905 WHERE category_id = 4;` | tickets use 905 |
| FKUPD-006 | `fk_tickets_priority` | `UPDATE priorities SET priority_id = 906 WHERE priority_id = 1;` | tickets use 906 |
| FKUPD-007 | `fk_tickets_created_by` | `UPDATE users SET user_id = 907 WHERE user_id = 7;` | ticket creators use 907 |
| FKUPD-008 | `fk_tickets_assigned_to` | `UPDATE users SET user_id = 908 WHERE user_id = 3;` | ticket assignees use 908 |
| FKUPD-009 | `fk_tickets_equipment` | `UPDATE equipment SET equipment_id = 909 WHERE equipment_id = 1;` | tickets use 909 |
| FKUPD-010 | `fk_updates_ticket` | `UPDATE tickets SET ticket_id = 910 WHERE ticket_id = 1;` | updates use 910 |
| FKUPD-011 | `fk_updates_user` | `UPDATE users SET user_id = 911 WHERE user_id = 1;` | update authors use 911 |

---

## I. Trigger tests

| ID | Test | SQL / steps | Expected |
|---|---|---|---|
| TRG-001 | Low priority = 72h | Insert ticket with `priority_id = 1`, then select `TIMESTAMPDIFF(HOUR, created_at, due_at)` | `72` |
| TRG-002 | Medium priority = 48h | Insert ticket with `priority_id = 2`, then check difference | `48` |
| TRG-003 | High priority = 24h | Insert ticket with `priority_id = 3`, then check difference | `24` |
| TRG-004 | Urgent priority = 4h | Insert ticket with `priority_id = 4`, then check difference | `4` |
| TRG-005 | Explicit `created_at` used | Insert ticket with `created_at = '2026-01-01 08:00:00'` | `due_at = 2026-01-01 12:00:00` if Urgent |
| TRG-006 | Explicit `due_at` overwritten | Insert ticket with `due_at = '2030-01-01 00:00:00'` | Stored `due_at` follows trigger |
| TRG-007 | `created_at` omitted | Insert ticket without `created_at` | `created_at` is current time; `due_at` follows |
| TRG-008 | Update priority does not recalculate | Insert ticket, then `UPDATE tickets SET priority_id = 4 WHERE ticket_id = ...` | `due_at` stays unchanged; record as limitation |

Screenshot waived: `constraints/CON-008-trigger-due-at.png` for the representative Urgent-priority case.

---

## J. View tests

```sql
SELECT ticket_id, title, status, sla_state, overdue_hours
FROM v_ticket_sla
ORDER BY FIELD(sla_state, 'Breached', 'At Risk', 'On Track', 'Met'), due_at;
```

| ID | SLA state | Expected condition |
|---|---|---|
| VIEW-001 | `Met` | Resolved on or before `due_at` |
| VIEW-002 | `Breached` | Resolved late or unresolved past `due_at` |
| VIEW-003 | `At Risk` | Less than 20% of target time remains |
| VIEW-004 | `On Track` | Unresolved with at least 20% of target time remaining |

Screenshot waived: `constraints/CON-009-view-ticket-sla.png`.

---

## K. Application-only / database gap tests

These should be **allowed by SQL**. Record them as `Gap`; PHP must block them.

| ID | Test | SQL / steps | Expected DB behavior |
|---|---|---|---|
| GAP-001 | Reopen resolved ticket | `UPDATE tickets SET status='In Progress' WHERE status='Resolved' LIMIT 1;` | Allowed by SQL |
| GAP-002 | Resolved without `resolved_at` | Insert ticket with `status='Resolved'` and no `resolved_at` | Allowed by SQL |
| GAP-003 | Non-resolved with `resolved_at` | Insert ticket with `status='Open'` and a `resolved_at` value | Allowed by SQL |
| GAP-004 | Invalid resolution dates | Insert `resolved_at < created_at` or `resolved_at > due_at` | Allowed by SQL |
| GAP-005 | Assign non-Technician | Assign ticket to an Employee user | Allowed by SQL |
| GAP-006 | Assign inactive technician | Assign ticket to `tech.old` | Allowed by SQL |
| GAP-007 | Assign unqualified technician | Assign Network ticket to a technician with no Network skill | Allowed by SQL |
| GAP-008 | Retired equipment linked | Link `equipment_id = 6` to a new ticket | Allowed by SQL |
| GAP-009 | Retired equipment with holder | Set equipment 6 `status='Retired'`, `assigned_user_id=6` | Allowed by SQL |
| GAP-010 | Assigned equipment without holder | Insert equipment `status='Assigned'`, `assigned_user_id=NULL` | Allowed by SQL |
| GAP-011 | Unreferenced user deleted | Insert new user, then `DELETE FROM users WHERE user_id = LAST_INSERT_ID();` | Allowed by SQL |
| GAP-012 | Missing history row | Change ticket status without inserting `ticket_updates` | Allowed by SQL |
| GAP-013 | Blank required string | Insert department with `department_name = ''` | Allowed once by SQL |
| GAP-014 | Lowercase role variant | Insert user with `role = 'admin'` | Allowed due to case-insensitive collation |
| GAP-015 | Arbitrary category name | Insert category `'Miscellaneous'` | Allowed by SQL |
| GAP-016 | Arbitrary priority name | Insert priority `'Someday', 12` | Allowed by SQL |

---

## L. Report tests

| ID | Test | SQL source | Expected | Screenshot |
|---|---|---|---|---|
| RPT-001 | R1 ticket list | `database/03_reports.sql:11-24` | Seeded tickets with category, priority, creator, created_at, due_at | `reports/REP-001-r1-ticket-list.png` |
| RPT-002 | R2 technician workload | `database/03_reports.sql:32-43` | Active technicians only; inactive `tech.old` excluded; zero-ticket technician still appears | `reports/REP-002-r2-tech-workload.png` |
| RPT-003 | R3 recurring equipment | `database/03_reports.sql:50-77` | Equipment ID 1 included; expired-warranty equipment ID 2 excluded | `reports/REP-003-r3-recurring-warranty.png` |
| RPT-004 | R4 slower than average | `database/03_reports.sql:83-94` | Resolved tickets with above-average resolution time | `reports/REP-004-r4-slow-tickets.png` |
| RPT-005 | R5 SLA overview | `database/03_reports.sql:99-101` | SLA rows ordered `Breached`, `At Risk`, `On Track`, `Met` | `reports/REP-005-r5-sla-overview.png` |

These report screenshots were waived by the task owner.

R5 collation is handled by `PDO::MYSQL_ATTR_INIT_COMMAND` in `includes/db.php:38`; runtime smoke check returned 14 rows.

---

## M. Role tests

Use the browser and keep the URL bar visible in each screenshot.

| ID | Login | URL | Expected | Screenshot |
|---|---|---|---|---|
| ROLE-001 | None | `/IT-Helpdesk-And-Ticketing-System/reports/index.php` | Redirect to login | `roles/ROLE-001-unauth-redirect.png` |
| ROLE-002 | Employee | `/IT-Helpdesk-And-Ticketing-System/reports/index.php` | HTTP 403 | `roles/ROLE-002-employee-403.png` |
| ROLE-003 | Technician | `/IT-Helpdesk-And-Ticketing-System/reports/index.php` | HTTP 403 | `roles/ROLE-003-technician-403.png` |
| ROLE-004 | Admin (`admin` / `password`) | `/IT-Helpdesk-And-Ticketing-System/reports/index.php` | Page loads with no fatal error | `roles/ROLE-004-admin-200.png` |
| ROLE-005 | `tech.old` | `/IT-Helpdesk-And-Ticketing-System/login.php` | Login fails because inactive | `roles/ROLE-005-inactive-login.png` |

These role screenshots were waived by the task owner.

---

## N. Results matrix template

```md
| ID | Area | Test | SQL / steps | Expected | Actual | Screenshot | Result |
|---|---|---|---|---|---|---|---|
| CON-001 | constraint | bad role | INSERT user role Manager | chk_users_role error |  | constraints/CON-001-bad-role.png |  |
| PK-005 | primary key | duplicate skill | INSERT skill (2,1) | error 1062 |  |  |  |
| CK-003 | check | equipment status | INSERT status Missing | error 3819 |  |  |  |
| FKDEL-011 | foreign key | delete user | DELETE user 1 | error 1451 |  | constraints/CON-003-delete-referenced-user.png |  |
| TRG-004 | trigger | urgent due date | insert priority 4 ticket | 4 hours |  | — |  |
| RPT-001 | report | R1 ticket list | 03_reports.sql:11-24 | seeded ticket rows |  | — |  |
| ROLE-001 | role | unauthenticated | open reports/index.php | redirect to login |  | — |  |
| GAP-001 | gap | reopen resolved | UPDATE resolved ticket | allowed by SQL |  |  | Gap |
```
