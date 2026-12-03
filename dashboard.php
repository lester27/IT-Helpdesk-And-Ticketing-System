<?php
/**
 * dashboard.php — role-based landing page
 * OWNER: Lauren (page layout) · Myrson (queries)
 *
 * EMPLOYEE   : count of my Open / In Progress / Resolved tickets,
 *              table of my unresolved tickets with due_at + SLA badge (v_ticket_sla)
 * TECHNICIAN : my assigned unresolved tickets sorted by due_at,
 *              counts of my At Risk / Breached tickets
 * ADMIN      : unassigned tickets count (assigned_to IS NULL),
 *              At Risk / Breached counts (v_ticket_sla),
 *              technician workload mini-table (reports query R2),
 *              recurring-equipment alert (reports query R3)
 */
require_once __DIR__ . '/includes/auth.php';
require_login();

$user   = current_user();
$userId = (int)$user['user_id'];

/*
 * Role-scoped dashboard data loaded in PHP (handoff to Lauren):
 * Only queries belonging to the logged-in user's role are executed.
 *
 * EMPLOYEE:
 *   $myStatusCounts — ['Open' => int, 'In Progress' => int, 'Resolved' => int]
 *   $myOpenTickets  — unresolved tickets created by me, ordered by due_at ASC:
 *                     ticket_id, title, category_name, priority_name, status,
 *                     assigned_to, due_at, sla_state, overdue_hours
 *
 * TECHNICIAN:
 *   $assignedTickets — unresolved tickets assigned to me, ordered by due_at ASC:
 *                      ticket_id, title, category_name, priority_name, status,
 *                      created_by, due_at, sla_state, overdue_hours
 *   $mySlaCounts     — ['Breached' => int, 'At Risk' => int, 'On Track' => int]
 *                      (unresolved assigned tickets only)
 *
 * ADMIN:
 *   $unassignedCount — int count of unresolved tickets with assigned_to IS NULL
 *   $slaCounts       — ['Breached' => int, 'At Risk' => int, 'On Track' => int]
 *                      (unresolved tickets only, from v_ticket_sla)
 *   $workload        — R2 verbatim (database/03_reports.sql):
 *                      user_id, full_name, open_tickets
 *   $recurring       — R3 display version verbatim (database/03_reports.sql):
 *                      equipment_id, equipment_type, brand, model, serial_number, warranty_expiry
 */
if (has_role('Employee')) {
    $myStatusCounts = [
        'Open'        => 0,
        'In Progress' => 0,
        'Resolved'    => 0,
    ];
    $stmt = db()->prepare(
        'SELECT status, COUNT(*) AS cnt
         FROM tickets
         WHERE created_by = ?
         GROUP BY status'
    );
    $stmt->execute([$userId]);
    foreach ($stmt->fetchAll() as $row) {
        if (isset($myStatusCounts[$row['status']])) {
            $myStatusCounts[$row['status']] = (int)$row['cnt'];
        }
    }

    $stmt = db()->prepare(
        "SELECT t.ticket_id, t.title, c.category_name, p.priority_name,
                t.status, a.full_name AS assigned_to, t.due_at,
                s.sla_state, s.overdue_hours
         FROM tickets t
         INNER JOIN categories c  ON c.category_id = t.category_id
         INNER JOIN priorities p  ON p.priority_id = t.priority_id
         LEFT JOIN users a        ON a.user_id     = t.assigned_to
         LEFT JOIN v_ticket_sla s ON s.ticket_id   = t.ticket_id
         WHERE t.created_by = ?
           AND t.status <> 'Resolved'
         ORDER BY t.due_at ASC"
    );
    $stmt->execute([$userId]);
    $myOpenTickets = $stmt->fetchAll();

} elseif (has_role('Technician')) {
    $stmt = db()->prepare(
        "SELECT t.ticket_id, t.title, c.category_name, p.priority_name,
                t.status, u.full_name AS created_by, t.due_at,
                s.sla_state, s.overdue_hours
         FROM tickets t
         INNER JOIN users u       ON u.user_id     = t.created_by
         INNER JOIN categories c  ON c.category_id = t.category_id
         INNER JOIN priorities p  ON p.priority_id = t.priority_id
         LEFT JOIN v_ticket_sla s ON s.ticket_id   = t.ticket_id
         WHERE t.assigned_to = ?
           AND t.status <> 'Resolved'
         ORDER BY t.due_at ASC"
    );
    $stmt->execute([$userId]);
    $assignedTickets = $stmt->fetchAll();

    $mySlaCounts = [
        'Breached' => 0,
        'At Risk'  => 0,
        'On Track' => 0,
    ];
    foreach ($assignedTickets as $row) {
        if (isset($mySlaCounts[$row['sla_state']])) {
            $mySlaCounts[$row['sla_state']]++;
        }
    }

} elseif (has_role('Admin')) {
    $stmt = db()->prepare(
        "SELECT COUNT(*)
         FROM tickets
         WHERE assigned_to IS NULL
           AND status <> 'Resolved'"
    );
    $stmt->execute();
    $unassignedCount = (int)$stmt->fetchColumn();

    $slaCounts = [
        'Breached' => 0,
        'At Risk'  => 0,
        'On Track' => 0,
    ];
    $stmt = db()->prepare(
        "SELECT sla_state, COUNT(*) AS cnt
         FROM v_ticket_sla
         WHERE status <> 'Resolved'
         GROUP BY sla_state"
    );
    $stmt->execute();
    foreach ($stmt->fetchAll() as $row) {
        if (isset($slaCounts[$row['sla_state']])) {
            $slaCounts[$row['sla_state']] = (int)$row['cnt'];
        }
    }

    // R2. Technician Workload (verbatim from database/03_reports.sql)
    $stmt = db()->prepare(<<<'SQL'
SELECT
    u.user_id,
    u.full_name,
    COUNT(t.ticket_id) AS open_tickets
FROM users u
LEFT OUTER JOIN tickets t
       ON t.assigned_to = u.user_id
      AND t.status <> 'Resolved'
WHERE u.role = 'Technician'
  AND u.is_active = TRUE
GROUP BY u.user_id, u.full_name
ORDER BY open_tickets ASC, u.full_name
SQL);
    $stmt->execute();
    $workload = $stmt->fetchAll();

    // R3. Recurring Equipment Still Under Warranty (verbatim display version from database/03_reports.sql)
    $stmt = db()->prepare(<<<'SQL'
SELECT e.equipment_id, e.equipment_type, e.brand, e.model, e.serial_number, e.warranty_expiry
FROM equipment e
WHERE e.equipment_id IN (
    SELECT t.equipment_id
    FROM tickets t
    WHERE t.equipment_id IS NOT NULL
      AND t.created_at >= NOW() - INTERVAL 90 DAY
    GROUP BY t.equipment_id
    HAVING COUNT(*) >= 3
    INTERSECT
    SELECT e2.equipment_id
    FROM equipment e2
    WHERE e2.warranty_expiry >= CURDATE()
)
SQL);
    $stmt->execute();
    $recurring = $stmt->fetchAll();
}

$pageTitle = 'Dashboard';
require __DIR__ . '/includes/header.php';
?>

<h1 class="h3 mb-4">Welcome, <?= e($user['full_name']) ?></h1>

<?php if (has_role('Employee')): ?>
    <!-- ===== EMPLOYEE DASHBOARD ===== -->
    <!-- TODO: summary cards (Bootstrap .card in .row/.col) -->
    <!-- TODO: "My open tickets" table with status + SLA badges -->
    <!-- TODO: "Report a problem" button -> tickets/create.php -->

<?php elseif (has_role('Technician')): ?>
    <!-- ===== TECHNICIAN DASHBOARD ===== -->
    <!-- TODO: "Assigned to me" table sorted by due_at -->
    <!-- TODO: At Risk / Breached counters -->

<?php elseif (has_role('Admin')): ?>
    <!-- ===== ADMIN DASHBOARD ===== -->
    <!-- TODO: Unassigned / At Risk / Breached counter cards -->
    <!-- TODO: Technician workload table (R2) -->
    <!-- TODO: Recurring equipment under warranty alert (R3) -->
<?php endif; ?>

<?php require __DIR__ . '/includes/footer.php'; ?>

