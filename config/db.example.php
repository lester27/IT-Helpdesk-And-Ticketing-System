<?php
/**
 * DATABASE CONFIG — TEMPLATE
 *
 * 1. Copy this file to  config/db.php
 * 2. Edit the values to match your local XAMPP MySQL/MariaDB.
 * 3. NEVER commit config/db.php (it is in .gitignore).
 */

return [
    'host'     => '127.0.0.1',
    'port'     => 3306,
    'database' => 'it_helpdesk',
    'username' => 'root',              // Dev default; after running database/04_security.sql, switch to:
    'password' => '',                  // 'username' => 'helpdesk_app', 'password' => 'helpdesk_dev_pass'
    'charset'  => 'utf8mb4',
];

