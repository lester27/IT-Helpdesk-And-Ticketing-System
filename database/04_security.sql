-- =====================================================================
-- IT Helpdesk / Ticketing System — LEAST-PRIVILEGE APPLICATION USER
-- COMP 018 Database Administration · BSIT 3-5 · PUP CCIS
--
-- Target: MySQL 8.0.31+  or  MariaDB 10.4+ (XAMPP default)
-- Run as root AFTER 01_schema.sql (and 02_seed.sql).
-- Re-running this file safely resets the helpdesk_app accounts and grants.
--
-- Privilege design (Principle of Least Privilege):
--   - SELECT, INSERT, UPDATE on it_helpdesk.* (all tables and v_ticket_sla)
--   - DELETE ONLY on it_helpdesk.technician_skills
--     (required by users/skills.php when an Admin removes a qualification)
--   - EXECUTE ONLY on sp_assign_ticket and sp_update_ticket_status
--     (required by tickets/assign.php and tickets/update.php)
--   - NO DELETE on users, departments, categories, priorities, equipment,
--     tickets, or ticket_updates (reinforces BR4 / soft-delete in DB grants)
--   - NO DROP, ALTER, CREATE, CREATE ROUTINE, ALTER ROUTINE, INDEX, TRIGGER, or GRANT OPTION anywhere
--
-- Why views and triggers still work:
--   v_ticket_sla and trg_tickets_bi execute in DEFINER security context
--   (the root/DBA account that ran 01_schema.sql), so helpdesk_app can query
--   v_ticket_sla and insert tickets (firing trg_tickets_bi) without needing
--   CREATE VIEW or TRIGGER privileges.
--
-- SECURITY NOTE:
--   'helpdesk_dev_pass' is for local XAMPP development and demo only.
--   Change it to a strong random password before any non-local deployment.
-- =====================================================================

-- Create separate accounts for socket ('localhost') and TCP ('127.0.0.1')
-- because config/db.php connects to 127.0.0.1 while CLI tools often use localhost.
DROP USER IF EXISTS 'helpdesk_app'@'localhost';
DROP USER IF EXISTS 'helpdesk_app'@'127.0.0.1';

CREATE USER 'helpdesk_app'@'localhost' IDENTIFIED BY 'helpdesk_dev_pass';
CREATE USER 'helpdesk_app'@'127.0.0.1' IDENTIFIED BY 'helpdesk_dev_pass';

-- Base DML privileges on the application database (no DELETE, no DDL)
GRANT SELECT, INSERT, UPDATE ON it_helpdesk.* TO 'helpdesk_app'@'localhost';
GRANT SELECT, INSERT, UPDATE ON it_helpdesk.* TO 'helpdesk_app'@'127.0.0.1';

-- Narrow table-level DELETE solely for managing the technician_skills junction
GRANT DELETE ON it_helpdesk.technician_skills TO 'helpdesk_app'@'localhost';
GRANT DELETE ON it_helpdesk.technician_skills TO 'helpdesk_app'@'127.0.0.1';

-- Narrow procedure-level EXECUTE solely for ticket workflow stored procedures (BR16–BR18)
GRANT EXECUTE ON PROCEDURE it_helpdesk.sp_assign_ticket TO 'helpdesk_app'@'localhost';
GRANT EXECUTE ON PROCEDURE it_helpdesk.sp_assign_ticket TO 'helpdesk_app'@'127.0.0.1';
GRANT EXECUTE ON PROCEDURE it_helpdesk.sp_update_ticket_status TO 'helpdesk_app'@'localhost';
GRANT EXECUTE ON PROCEDURE it_helpdesk.sp_update_ticket_status TO 'helpdesk_app'@'127.0.0.1';

FLUSH PRIVILEGES;

-- Inspect resulting grants
SHOW GRANTS FOR 'helpdesk_app'@'localhost';
SHOW GRANTS FOR 'helpdesk_app'@'127.0.0.1';
