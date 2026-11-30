<?php
/**
 * reports/index.php — management reports (Admin)
 * OWNER: Lauren (page layout) · Myrson (queries)
 *
 * Use Bootstrap nav-tabs, one tab per report. Copy queries EXACTLY from
 * database/03_reports.sql so the paper and the app match.
 *
 *   Tab 1  SLA Overview          — v_ticket_sla (R5), counts per sla_state + table
 *   Tab 2  Technician Workload   — LEFT OUTER JOIN (R2)
 *   Tab 3  Recurring Equipment   — INTERSECT (R3), equipment under warranty w/ >= 3 tickets / 90 days
 *   Tab 4  Slower than Average   — subquery (R4)
 *   (Ticket list R1 lives in tickets/index.php)
 *
 * Nice to have: "Print" button (window.print()) for the paper's screenshots.
 */
require_once __DIR__ . '/../includes/auth.php';
require_role(['Admin']);

/*
 * Report data loaded verbatim from database/03_reports.sql (handoff to Lauren):
 *   $sla       — R5 rows: ticket_id, title, status, due_at, sla_state, overdue_hours
 *   $slaCounts — counts keyed by 'Breached', 'At Risk', 'On Track', 'Met'
 *   $workload  — R2 rows: user_id, full_name, open_tickets
 *   $recurring — R3 rows: equipment_id, equipment_type, brand, model, serial_number, warranty_expiry
 *   $slow      — R4 rows: ticket_id, title, resolution_hours
 */
$runReport = static function (string $sql): array {
    $stmt = db()->prepare($sql);
    $stmt->execute();
    return $stmt->fetchAll();
};

// R5. SLA Overview (from view v_ticket_sla)
$sla = $runReport(<<<'SQL'
SELECT ticket_id, title, status, due_at, sla_state, overdue_hours
FROM v_ticket_sla
ORDER BY FIELD(sla_state, 'Breached', 'At Risk', 'On Track', 'Met'), due_at
SQL);

$slaCounts = [
    'Breached' => 0,
    'At Risk'  => 0,
    'On Track' => 0,
    'Met'      => 0,
];
foreach ($sla as $row) {
    if (isset($slaCounts[$row['sla_state']])) {
        $slaCounts[$row['sla_state']]++;
    }
}

// R2. Technician Workload (LEFT OUTER JOIN)
$workload = $runReport(<<<'SQL'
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

// R3. Recurring Equipment Still Under Warranty (INTERSECT — display version)
$recurring = $runReport(<<<'SQL'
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

// R4. Tickets Slower Than Average (subquery)
$slow = $runReport(<<<'SQL'
SELECT
    t.ticket_id,
    t.title,
    ROUND(TIMESTAMPDIFF(MINUTE, t.created_at, t.resolved_at) / 60, 2) AS resolution_hours
FROM tickets t
WHERE t.status = 'Resolved'
  AND TIMESTAMPDIFF(MINUTE, t.created_at, t.resolved_at) > (
        SELECT AVG(TIMESTAMPDIFF(MINUTE, t2.created_at, t2.resolved_at))
        FROM tickets t2
        WHERE t2.status = 'Resolved'
  )
ORDER BY resolution_hours DESC
SQL);

$pageTitle = 'Reports';
require __DIR__ . '/../includes/header.php';
?>

<h1 class="h3 mb-3">Reports</h1>

<!-- ===== TABS ===== -->
<!-- TODO(Reports): ul.nav.nav-tabs + div.tab-content with 4 panes -->

<?php require __DIR__ . '/../includes/footer.php'; ?>

