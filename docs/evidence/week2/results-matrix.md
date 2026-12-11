# Week 2 Database Constraint & Report Verification Matrix

**Author:** Myrson (Database & Report Queries)

**Database Tested:** `it_helpdesk_week2_test` (isolated mirror of `it_helpdesk` schema & seed)

**Date:** November 30, 2026

**Status:** Accepted — 57 DB rows passed in this matrix, 8 app gaps documented. Screenshot evidence captured for 9 representative major constraints; remaining screenshot capture waived by the task owner.

---

## 1. Environment & Server Configuration

| Parameter | Observed Value | Verification Note |
|---|---|---|
| **DBMS Engine** | MariaDB 10.11.19-MariaDB | Satisfies `CHECK` (>= 10.2) and `INTERSECT` (>= 10.3) |
| **PHP Version** | PHP 8.5.13 (cli) | Native prepared statements (`PDO::ATTR_EMULATE_PREPARES => false`) |
| **Storage Engine** | InnoDB | Full transaction, row-level locking, and foreign key enforcement |
| **Character Set & Collation** | `utf8mb4` / `utf8mb4_unicode_ci` | Case-insensitive collation (e.g. `'Admin'` == `'admin'`) |
| **`explicit_defaults_for_timestamp`**| `OFF` | MariaDB automatically co-erces `NULL` to `CURRENT_TIMESTAMP` on timestamp columns |
| **Active Port** | Port `3307` | Default configured in `config/db.php` |

Runtime smoke check after the PDO collation fix: R5 returned 14 rows and R3 returned 1 row.

---

## 2. Comprehensive Constraint Verification Matrix

Matrix columns: `ID | Table | Constraint | Test Description | Expected Result | Actual Engine Response | Screenshot | Status`

A screenshot value of `—` means no screenshot was required or was waived by the task owner.

| ID | Table | Constraint | Test Description | Expected Result | Actual Engine Response | Screenshot | Status |
|---|---|---|---|---|---|---|:---:|
| **PK-001** | `departments` | `pk_departments` | Duplicate `department_id = 1` | `1062 Duplicate entry` | `1062: Duplicate entry '1' for key 'PRIMARY'` | `CON-007-duplicate-pk.png` | **Pass** |
| **PK-002** | `categories` | `pk_categories` | Duplicate `category_id = 1` | `1062 Duplicate entry` | `1062: Duplicate entry '1' for key 'PRIMARY'` | — | **Pass** |
| **PK-003** | `priorities` | `pk_priorities` | Duplicate `priority_id = 1` | `1062 Duplicate entry` | `1062: Duplicate entry '1' for key 'PRIMARY'` | — | **Pass** |
| **PK-004** | `users` | `pk_users` | Duplicate `user_id = 1` | `1062 Duplicate entry` | `1062: Duplicate entry '1' for key 'PRIMARY'` | — | **Pass** |
| **PK-005** | `equipment` | `pk_equipment` | Duplicate `equipment_id = 1` | `1062 Duplicate entry` | `1062: Duplicate entry '1' for key 'PRIMARY'` | — | **Pass** |
| **PK-006** | `tickets` | `pk_tickets` | Duplicate `ticket_id = 1` | `1062 Duplicate entry` | `1062: Duplicate entry '1' for key 'PRIMARY'` | — | **Pass** |
| **PK-007** | `ticket_updates`| `pk_ticket_updates`| Duplicate `update_id = 1` | `1062 Duplicate entry` | `1062: Duplicate entry '1' for key 'PRIMARY'` | — | **Pass** |
| **PK-008** | `technician_skills`| `pk_technician_skills`| Duplicate composite `(user_id=2, category_id=1)` | `1062 Duplicate entry` | `1062: Duplicate entry '2-1' for key 'PRIMARY'` | `—` | **Pass** |
| **UQ-001** | `departments` | `uq_departments_name` | Duplicate name `'Information Technology'` | `1062 Duplicate entry` | `1062: Duplicate entry 'Information Technology' for key 'uq_departments_name'` | — | **Pass** |
| **UQ-002** | `categories` | `uq_categories_name` | Duplicate name `'Hardware'` | `1062 Duplicate entry` | `1062: Duplicate entry 'Hardware' for key 'uq_categories_name'` | — | **Pass** |
| **UQ-003** | `priorities` | `uq_priorities_name` | Duplicate name `'High'` | `1062 Duplicate entry` | `1062: Duplicate entry 'High' for key 'uq_priorities_name'` | — | **Pass** |
| **UQ-004** | `users` | `uq_users_username` | Duplicate username `'admin'` | `1062 Duplicate entry` | `1062: Duplicate entry 'admin' for key 'uq_users_username'` | `CON-008-duplicate-username.png` | **Pass** |
| **UQ-005** | `users` | `uq_users_email` | Duplicate email `'admin@company.test'` | `1062 Duplicate entry` | `1062: Duplicate entry 'admin@company.test' for key 'uq_users_email'` | — | **Pass** |
| **UQ-006** | `equipment` | `uq_equipment_serial` | Duplicate serial `'LNV-E14-0001'` | `1062 Duplicate entry` | `1062: Duplicate entry 'LNV-E14-0001' for key 'uq_equipment_serial'` | `CON-002-duplicate-serial.png` | **Pass** |
| **CHK-001**| `users` | `chk_users_role` | Insert role `'Manager'` | `4025 Check failed` | `4025: CONSTRAINT chk_users_role failed for it_helpdesk_week2_test.users` | `CON-001-bad-role.png` | **Pass** |
| **CHK-002a**| `priorities` | `chk_priorities_hours`| Resolution hours = 0 | `4025 Check failed` | `4025: CONSTRAINT chk_priorities_hours failed for it_helpdesk_week2_test.priorities`| `CON-004-bad-priority-hours.png` | **Pass** |
| **CHK-002b**| `priorities` | `chk_priorities_hours`| Resolution hours = -1 | `4025 Check failed` | `4025: CONSTRAINT chk_priorities_hours failed for it_helpdesk_week2_test.priorities`| — | **Pass** |
| **CHK-003**| `equipment` | `chk_equipment_status`| Status = `'Damaged'` | `4025 Check failed` | `4025: CONSTRAINT chk_equipment_status failed for it_helpdesk_week2_test.equipment`| `CON-006-bad-equipment-status.png` | **Pass** |
| **CHK-004**| `tickets` | `chk_tickets_status` | Status = `'Closed'` | `4025 Check failed` | `4025: CONSTRAINT chk_tickets_status failed for it_helpdesk_week2_test.tickets` | `CON-005-bad-ticket-status.png` | **Pass** |
| **CHK-005a**| `ticket_updates`| `chk_updates_old_status`| Old status = `'Pending'` | `4025 Check failed` | `4025: CONSTRAINT chk_updates_old_status failed` | — | **Pass** |
| **CHK-005b**| `ticket_updates`| `chk_updates_old_status`| Old status = `NULL` (comment only) | Executed successfully | Accepted per BR9 (status optional on comments) | — | **Pass** |
| **CHK-006**| `ticket_updates`| `chk_updates_new_status`| New status = `'Archived'` | `4025 Check failed` | `4025: CONSTRAINT chk_updates_new_status failed` | — | **Pass** |
| **NN-001** | `departments` | `NOT NULL` | `department_name` is NULL | `1048 Column cannot be null` | `1048: Column 'department_name' cannot be null` | — | **Pass** |
| **NN-002** | `categories` | `NOT NULL` | `category_name` is NULL | `1048 Column cannot be null` | `1048: Column 'category_name' cannot be null` | — | **Pass** |
| **NN-003** | `priorities` | `NOT NULL` | `resolution_hours` is NULL | `1048 Column cannot be null` | `1048: Column 'resolution_hours' cannot be null` | — | **Pass** |
| **NN-004** | `users` | `NOT NULL` | `full_name` is NULL | `1048 Column cannot be null` | `1048: Column 'full_name' cannot be null` | — | **Pass** |
| **DEF-001**| `users` | `DEFAULT` | `is_active` omitted on INSERT | Defaults to `1` (TRUE) | Row created with `is_active = 1` | `—` | **Pass** |
| **DEF-002**| `equipment` | `DEFAULT` | `status` omitted on INSERT | Defaults to `'In Stock'` | Row created with `status = 'In Stock'` | — | **Pass** |
| **DEF-003**| `tickets` | `DEFAULT` | `status` omitted on INSERT | Defaults to `'Open'` | Row created with `status = 'Open'` | — | **Pass** |
| **FK-INV-001**| `users` | `fk_users_department` | Insert with `department_id = 999` | `1452 FK fails` | `1452: Cannot add or update a child row: a foreign key constraint fails (fk_users_department)` | `—` | **Pass** |
| **FK-INV-002**| `technician_skills`| `fk_skills_user` | Insert with `user_id = 999` | `1452 FK fails` | `1452: a foreign key constraint fails (fk_skills_user)` | — | **Pass** |
| **FK-INV-003**| `technician_skills`| `fk_skills_category`| Insert with `category_id = 999` | `1452 FK fails` | `1452: a foreign key constraint fails (fk_skills_category)` | — | **Pass** |
| **FK-INV-004**| `equipment` | `fk_equipment_user` | Insert with `assigned_user_id = 999` | `1452 FK fails` | `1452: a foreign key constraint fails (fk_equipment_user)` | — | **Pass** |
| **FK-INV-005**| `tickets` | `fk_tickets_category`| Insert with `category_id = 999` | `1452 FK fails` | `1452: a foreign key constraint fails (fk_tickets_category)` | — | **Pass** |
| **FK-INV-006**| `tickets` | `fk_tickets_created_by`| Insert with `created_by = 999` | `1452 FK fails` | `1452: a foreign key constraint fails (fk_tickets_created_by)` | — | **Pass** |
| **FK-INV-007**| `tickets` | `fk_tickets_assigned_to`| Insert with `assigned_to = 999` | `1452 FK fails` | `1452: a foreign key constraint fails (fk_tickets_assigned_to)` | — | **Pass** |
| **FK-INV-008**| `tickets` | `fk_tickets_equipment`| Insert with `equipment_id = 999` | `1452 FK fails` | `1452: a foreign key constraint fails (fk_tickets_equipment)` | — | **Pass** |
| **FK-INV-009**| `ticket_updates`| `fk_updates_ticket`| Insert with `ticket_id = 999` | `1452 FK fails` | `1452: a foreign key constraint fails (fk_updates_ticket)` | — | **Pass** |
| **FK-INV-010**| `ticket_updates`| `fk_updates_user` | Insert with `user_id = 999` | `1452 FK fails` | `1452: a foreign key constraint fails (fk_updates_user)` | — | **Pass** |
| **FK-DEL-001**| `departments` | `fk_users_department` | Delete department referenced by user | `1451 Cannot delete` | `1451: Cannot delete or update a parent row: fk_users_department fails` | `CON-009-delete-department.png` | **Pass** |
| **FK-DEL-002**| `users` | `fk_skills_user` | Delete user 5 (isolated skill holder) | `1451 Cannot delete` | `1451: Cannot delete or update a parent row: fk_skills_user fails` | — | **Pass** |
| **FK-DEL-003**| `categories` | `fk_skills_category`| Delete category 5 (referenced by skill) | `1451 Cannot delete` | `1451: Cannot delete or update a parent row: fk_skills_category fails` | — | **Pass** |
| **FK-DEL-004**| `users` | `fk_equipment_user` | Delete user 6 (equipment holder) | `1451 Cannot delete` | `1451: Cannot delete or update a parent row: fk_equipment_user fails` | — | **Pass** |
| **FK-DEL-005**| `categories` | `fk_tickets_category`| Delete category 1 (referenced by tickets) | `1451 Cannot delete` | `1451: Cannot delete or update a parent row: fk_tickets_category fails` | — | **Pass** |
| **FK-DEL-006**| `priorities` | `fk_tickets_priority`| Delete priority 1 (referenced by tickets) | `1451 Cannot delete` | `1451: Cannot delete or update a parent row: fk_tickets_priority fails` | — | **Pass** |
| **FK-DEL-007**| `users` | `fk_tickets_created_by`| Delete user 8 (ticket creator) | `1451 Cannot delete` | `1451: Cannot delete or update a parent row: fk_tickets_created_by fails` | `CON-003-delete-referenced-user.png` | **Pass** |
| **FK-DEL-008**| `users` | `fk_tickets_assigned_to`| Delete user 4 (ticket assignee) | `1451 Cannot delete` | `1451: Cannot delete or update a parent row: fk_tickets_assigned_to fails` | — | **Pass** |
| **FK-DEL-009**| `equipment` | `fk_tickets_equipment`| Delete equipment 1 (referenced by tickets) | `1451 Cannot delete` | `1451: Cannot delete or update a parent row: fk_tickets_equipment fails` | — | **Pass** |
| **FK-DEL-010**| `tickets` | `fk_updates_ticket`| Delete ticket 1 (referenced by updates) | `1451 Cannot delete` | `1451: Cannot delete or update a parent row: fk_updates_ticket fails` | — | **Pass** |
| **FK-DEL-011**| `users` | `fk_updates_user` | Delete user 1 (update author) | `1451 Cannot delete` | `1451: Cannot delete or update a parent row: fk_updates_user fails` | — | **Pass** |
| **FK-CAS-001**| `departments` | `ON UPDATE CASCADE` | Update `department_id = 5` to `88` | Cascade to `users` | Users in department 5 automatically updated to `88` | `—` | **Pass** |
| **TRG-001** | `tickets` | `trg_tickets_bi` | Priority 1 (Low) target | `due_at = +72 hours` | Exact match: 72 hours difference | — | **Pass** |
| **TRG-002** | `tickets` | `trg_tickets_bi` | Priority 2 (Medium) target | `due_at = +48 hours` | Exact match: 48 hours difference | — | **Pass** |
| **TRG-003** | `tickets` | `trg_tickets_bi` | Priority 3 (High) target | `due_at = +24 hours` | Exact match: 24 hours difference | — | **Pass** |
| **TRG-004** | `tickets` | `trg_tickets_bi` | Priority 4 (Urgent) target | `due_at = +4 hours` | Exact match: 4 hours difference | `—` | **Pass** |
| **TRG-005** | `tickets` | `trg_tickets_bi` | Insert with explicit `due_at` | Overwritten by trigger | Trigger recalculated due_at (+4h); explicit value overwritten | — | **Pass** |
| **VIEW-001**| `v_ticket_sla` | `v_ticket_sla` | Check view states on seed data | All 4 states present | Found states: `{"Breached":3, "At Risk":2, "On Track":5, "Met":4}` | `—` | **Pass** |

---

## 3. Application-Only Rules / Database Gaps

The database permits the operations below because relational FKs and CHECK constraints do not enforce dynamic cross-table business logic. These are documented as **architectural requirements for application-layer validation**:

| ID | Description | Tested SQL Operation | Database Behavior | Required App Enforcement |
|---|---|---|---|---|
| **GAP-001** | Non-Technician Assignment | Assign ticket to user 6 (Employee) | **Allowed** (FK only checks `user_id` exists in `users`) | App must check `users.role = 'Technician'` in `tickets/assign.php` (BR17) |
| **GAP-002** | Inactive Technician Assignment | Assign ticket to user 5 (`tech.old`, inactive) | **Allowed** (FK does not filter on `is_active`) | App must check `users.is_active = TRUE` in `tickets/assign.php` (BR17) |
| **GAP-003** | Unqualified Technician Assignment | Assign Network ticket to tech without skill | **Allowed** (No FK linking ticket category to `technician_skills`) | App must check `technician_skills` junction before assignment (BR17) |
| **GAP-004** | Retired Equipment Assignment | Assign retired Acer Desktop (ID 6) to a user | **Allowed** (No trigger restricting holder on retired equipment) | App must prohibit holder assignment if `status = 'Retired'` (BR19) |
| **GAP-005** | Resolved Ticket Missing `resolved_at` | Set `status = 'Resolved'` with `resolved_at = NULL` | **Allowed** (`resolved_at` is nullable in schema) | App must set `resolved_at = CURRENT_TIMESTAMP` upon resolving (BR18) |
| **GAP-006** | Post-Resolution Edits / Comments | Insert update row for ticket #1 (Resolved) | **Allowed** (No trigger blocking updates on resolved tickets) | App must lock resolved tickets against new updates/comments (BR18) |
| **GAP-007** | Blank Strings in NOT NULL Columns | Insert `full_name = ''` (empty string) | **Allowed** (Empty string is not SQL `NULL`) | App form validation must check `trim($val) !== ''` |
| **GAP-008** | Role Case Variations | Insert `role = 'technician'` (lowercase) | **Allowed** (collation `utf8mb4_unicode_ci` is case-insensitive) | App strict comparison `in_array($role, ROLES, true)` ensures canonical casing |

---

## 4. Canonical Reporting Queries (R1–R5) Verification

Queries from `database/03_reports.sql` were executed against `it_helpdesk_week2_test`.

### Summary of Report Results on Seed Data

| Report | Description | Canonical SQL Clause | Expected Result | Actual Result | Verification Status |
|---|---|---|---|---|:---:|
| **R1** | Ticket List | `INNER JOIN` (tickets, users, categories, priorities) | 14 tickets ordered `created_at DESC` | Exactly 14 tickets returned; newest is ticket #10 (created 2026-11-30 15:08:25) | **Verified** |
| **R2** | Technician Workload | `LEFT OUTER JOIN` (with filter in `ON` clause) | 3 active techs; zero-ticket techs shown; inactive tech 5 excluded | Ben Cruz: 0 tickets<br/>Grace Lim: 2 tickets<br/>Rico Ramos: 2 tickets | **Verified** |
| **R3** | Recurring Equipment Under Warranty | `INTERSECT` (`tickets >= 3 / 90d` ∩ `warranty active`) | Only equipment 1 (`LNV-E14-0001`); excludes expired equipment 2 | Exactly 1 item: ID 1 Lenovo ThinkPad E14 (Warranty: 2027-09-26) | **Verified** |
| **R4** | Slower Than Average Tickets | Subquery (`TIMESTAMPDIFF > AVG()`) | Resolved tickets slower than avg (~32.00h), ordered DESC | Exactly 2 tickets:<br/>1. Ticket #12 (70.00h)<br/>2. Ticket #2 (60.00h) | **Verified** |
| **R5** | SLA Overview | `v_ticket_sla` ordered by state priority | All 4 SLA states represented; overdue hours calculated | 14 tickets:<br/>• Breached: 3<br/>• At Risk: 2<br/>• On Track: 5<br/>• Met: 4 | **Verified** |

### Note on R1 vs. `tickets/index.php` (For Lester)
* In `tickets/index.php`, Lester implemented the UI table with additional `LEFT JOIN users a ON a.user_id = t.assigned_to` and `LEFT JOIN v_ticket_sla s ON s.ticket_id = t.ticket_id`.
* The `ORDER BY t.created_at DESC` clause is preserved.
* The only difference is that `t.created_at` is omitted from the `SELECT` list in `tickets/index.php` (it displays `t.due_at` instead). This is documented neutrally for Lester in issue tracking.

---

## 5. Screenshot Evidence Catalog

### Captured and staged

| Screenshot File | Location | Test / Feature Illustrated |
|---|---|---|
| `CON-001-bad-role.png` | `docs/evidence/week2/constraints/` | CHECK constraint failure on `users.role = 'Manager'` |
| `CON-002-duplicate-serial.png` | `docs/evidence/week2/constraints/` | UNIQUE key collision on `equipment.serial_number = 'LNV-E14-0001'` |
| `CON-003-delete-referenced-user.png` | `docs/evidence/week2/constraints/` | FK `ON DELETE RESTRICT` failure when deleting a referenced user |
| `CON-004-bad-priority-hours.png` | `docs/evidence/week2/constraints/` | CHECK constraint failure on `priorities.resolution_hours = 0` |
| `CON-005-bad-ticket-status.png` | `docs/evidence/week2/constraints/` | CHECK constraint failure on invalid `tickets.status` |
| `CON-006-bad-equipment-status.png` | `docs/evidence/week2/constraints/` | CHECK constraint failure on invalid `equipment.status` |
| `CON-007-duplicate-pk.png` | `docs/evidence/week2/constraints/` | Primary key collision on duplicate `department_id` |
| `CON-008-duplicate-username.png` | `docs/evidence/week2/constraints/` | UNIQUE key collision on duplicate `users.username` |
| `CON-009-delete-department.png` | `docs/evidence/week2/constraints/` | FK `ON DELETE RESTRICT` failure when deleting a referenced department |

### Waived capture

These files are retained for traceability but were waived by the task owner and are intentionally not included in this PR. *(Note: the waived `CON-004`–`CON-009` draft filenames below were superseded by the captured `CON-004`–`CON-009` constraint screenshots listed in the table above.)*

| Screenshot File | Location | Test / Feature Illustrated |
|---|---|---|
| `CON-004-pk-composite-skill.png` | `docs/evidence/week2/constraints/` | Composite primary key collision on `technician_skills(2, 1)` |
| `CON-005-not-null-default.png` | `docs/evidence/week2/constraints/` | Default value verification (`is_active = 1`) |
| `CON-006-fk-invalid-parent.png` | `docs/evidence/week2/constraints/` | Invalid foreign key parent `department_id = 999` |
| `CON-007-fk-update-cascade.png` | `docs/evidence/week2/constraints/` | `ON UPDATE CASCADE` propagation to child rows |
| `CON-008-trigger-due-at.png` | `docs/evidence/week2/constraints/` | Trigger `trg_tickets_bi` calculating `due_at` |
| `CON-009-view-ticket-sla.png` | `docs/evidence/week2/constraints/` | View `v_ticket_sla` SLA categories |
| `REP-001-r1-ticket-list.png` | `docs/evidence/week2/reports/` | Query R1 output |
| `REP-002-r2-tech-workload.png` | `docs/evidence/week2/reports/` | Query R2 output |
| `REP-003-r3-recurring-warranty.png` | `docs/evidence/week2/reports/` | Query R3 output using `INTERSECT` |
| `REP-004-r4-slow-tickets.png` | `docs/evidence/week2/reports/` | Query R4 output |
| `REP-005-r5-sla-overview.png` | `docs/evidence/week2/reports/` | Query R5 output |
| `ROLE-001-unauth-redirect.png` | `docs/evidence/week2/roles/` | Unauthenticated redirect to login |
| `ROLE-002-employee-403.png` | `docs/evidence/week2/roles/` | Employee receives HTTP 403 |
| `ROLE-003-technician-403.png` | `docs/evidence/week2/roles/` | Technician receives HTTP 403 |
| `ROLE-004-admin-200.png` | `docs/evidence/week2/roles/` | Admin allowed with HTTP 200 |
