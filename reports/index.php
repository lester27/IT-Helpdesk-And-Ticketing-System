<?php
/**
 * reports/index.php — management reports (Admin)
 * OWNER: Lauren (page layout) · Myrson (queries)
 */

require_once __DIR__ . '/../includes/auth.php';
require_role(['Admin']);

/**
 * Run a report query and return all rows.
 */
$runReport = static function (string $sql): array {
    $stmt = db()->prepare($sql);
    $stmt->execute();

    return $stmt->fetchAll();
};

// R5. SLA Overview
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

// R2. Technician Workload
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

// R3. Recurring Equipment Still Under Warranty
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

// R4. Tickets Slower Than Average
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

// R6. Equipment Watchlist (UNION)
$watchlist = $runReport(<<<'SQL'
SELECT equipment_id, equipment_type, brand, model, serial_number, status, warranty_expiry
FROM equipment
WHERE status = 'Under Repair'
UNION
SELECT equipment_id, equipment_type, brand, model, serial_number, status, warranty_expiry
FROM equipment
WHERE warranty_expiry < CURDATE()
  AND status <> 'Retired'
ORDER BY equipment_id
SQL);

// R7. Recurring Equipment with Expired Warranty (EXCEPT)
$recurringExpired = $runReport(<<<'SQL'
SELECT e.equipment_id, e.equipment_type, e.brand, e.model, e.serial_number, e.warranty_expiry
FROM equipment e
WHERE e.equipment_id IN (
    SELECT t.equipment_id
    FROM tickets t
    WHERE t.equipment_id IS NOT NULL
      AND t.created_at >= NOW() - INTERVAL 90 DAY
    GROUP BY t.equipment_id
    HAVING COUNT(*) >= 3
    EXCEPT
    SELECT e2.equipment_id
    FROM equipment e2
    WHERE e2.warranty_expiry >= CURDATE()
)
SQL);

$pageTitle = 'Reports';
require __DIR__ . '/../includes/header.php';
?>

<div class="reports-page">

<div class="d-flex flex-wrap justify-content-between align-items-center gap-3 mb-4">
    <div>
        <h1 class="h3 mb-1">Reports</h1>
        <p class="text-muted mb-0">Overview of ticket performance and equipment issues</p>
    </div>

    <button type="button" class="btn btn-outline-secondary no-print" onclick="window.print()">
        <i class="bi bi-printer me-1"></i> Print Reports
    </button>
</div>

<!-- REPORT TABS -->
<ul class="nav nav-tabs mb-4 no-print" id="reportTabs" role="tablist">

    <li class="nav-item" role="presentation">
        <button class="nav-link active"
                id="sla-tab"
                data-bs-toggle="tab"
                data-bs-target="#sla-report"
                type="button"
                role="tab">
            <i class="bi bi-clock-history me-1"></i> SLA Overview
        </button>
    </li>

    <li class="nav-item" role="presentation">
        <button class="nav-link"
                id="workload-tab"
                data-bs-toggle="tab"
                data-bs-target="#workload-report"
                type="button"
                role="tab">
            <i class="bi bi-people me-1"></i> Technician Workload
        </button>
    </li>

    <li class="nav-item" role="presentation">
        <button class="nav-link"
                id="recurring-tab"
                data-bs-toggle="tab"
                data-bs-target="#recurring-report"
                type="button"
                role="tab">
            <i class="bi bi-pc-display me-1"></i> Recurring Equipment
        </button>
    </li>

    <li class="nav-item" role="presentation">
        <button class="nav-link"
                id="slow-tab"
                data-bs-toggle="tab"
                data-bs-target="#slow-report"
                type="button"
                role="tab">
            <i class="bi bi-hourglass-split me-1"></i> Slower than Average
        </button>
    </li>

    <li class="nav-item" role="presentation">
        <button class="nav-link"
                id="watchlist-tab"
                data-bs-toggle="tab"
                data-bs-target="#watchlist-report"
                type="button"
                role="tab">
            <i class="bi bi-exclamation-diamond me-1"></i> Equipment Watchlist
        </button>
    </li>

</ul>

<div class="tab-content" id="reportTabsContent">

    <!-- TAB 1: SLA OVERVIEW -->
    <div class="tab-pane fade show active" id="sla-report" role="tabpanel" aria-labelledby="sla-tab">

        <div class="mb-3">
            <h2 class="h5 mb-1">SLA Overview</h2>
            <p class="text-muted small mb-0">
                Ticket counts grouped by their Service Level Agreement status.
            </p>
        </div>

        <div class="row g-3 mb-4">

            <div class="col-6 col-xl-3">
                <div class="card report-summary-card">
                    <div class="card-body">
                        <p class="report-label mb-2">Breached</p>
                        <p class="report-number text-danger">
                            <?= $slaCounts['Breached'] ?>
                        </p>
                    </div>
                </div>
            </div>

            <div class="col-6 col-xl-3">
                <div class="card report-summary-card">
                    <div class="card-body">
                        <p class="report-label mb-2">At Risk</p>
                        <p class="report-number text-warning">
                            <?= $slaCounts['At Risk'] ?>
                        </p>
                    </div>
                </div>
            </div>

            <div class="col-6 col-xl-3">
                <div class="card report-summary-card">
                    <div class="card-body">
                        <p class="report-label mb-2">On Track</p>
                        <p class="report-number text-success">
                            <?= $slaCounts['On Track'] ?>
                        </p>
                    </div>
                </div>
            </div>

            <div class="col-6 col-xl-3">
                <div class="card report-summary-card">
                    <div class="card-body">
                        <p class="report-label mb-2">Met</p>
                        <p class="report-number text-info">
                            <?= $slaCounts['Met'] ?>
                        </p>
                    </div>
                </div>
            </div>

        </div>

        <div class="card">
            <div class="card-header bg-white py-3">
                <strong>SLA Ticket Details</strong>
                <span class="text-muted small ms-1">(<?= count($sla) ?> records)</span>
            </div>

            <div class="table-responsive">
                <table class="table table-hover report-table mb-0">
                    <thead class="table-light">
                        <tr>
                            <th>Ticket ID</th>
                            <th>Title</th>
                            <th>Status</th>
                            <th>Due Date</th>
                            <th>SLA State</th>
                            <th>Overdue Hours</th>
                        </tr>
                    </thead>

                    <tbody>
                    <?php if (empty($sla)): ?>
                        <tr>
                            <td colspan="6">
                                <div class="report-empty">
                                    <i class="bi bi-inbox fs-2 d-block mb-2"></i>
                                    No SLA records found.
                                </div>
                            </td>
                        </tr>
                    <?php else: ?>
                        <?php foreach ($sla as $row): ?>
                            <tr>
                                <td>#<?= (int)$row['ticket_id'] ?></td>
                                <td>
                                    <a href="<?= BASE_URL ?>/tickets/view.php?id=<?= (int)$row['ticket_id'] ?>">
                                        <?= e($row['title']) ?>
                                    </a>
                                </td>
                                <td>
                                    <span class="badge <?= status_badge($row['status']) ?>">
                                        <?= e($row['status']) ?>
                                    </span>
                                </td>
                                <td><?= e(format_datetime($row['due_at'])) ?></td>
                                <td>
                                    <span class="badge <?= sla_badge($row['sla_state']) ?>">
                                        <?= e($row['sla_state']) ?>
                                    </span>
                                </td>
                                <td><?= e((string)($row['overdue_hours'] ?? 0)) ?></td>
                            </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>

    </div>

    <!-- TAB 2: TECHNICIAN WORKLOAD -->
    <div class="tab-pane fade" id="workload-report" role="tabpanel" aria-labelledby="workload-tab">

        <div class="mb-3">
            <h2 class="h5 mb-1">Technician Workload</h2>
            <p class="text-muted small mb-0">
                Number of unresolved tickets assigned to each active technician.
            </p>
        </div>

        <div class="card">
            <div class="card-header bg-white py-3">
                <strong>Active Technician Workload</strong>
                <span class="text-muted small ms-1">(<?= count($workload) ?> technicians)</span>
            </div>

            <div class="table-responsive">
                <table class="table table-hover report-table mb-0">
                    <thead class="table-light">
                        <tr>
                            <th>Technician ID</th>
                            <th>Technician Name</th>
                            <th>Open Tickets</th>
                            <th>Workload</th>
                        </tr>
                    </thead>

                    <tbody>
                    <?php if (empty($workload)): ?>
                        <tr>
                            <td colspan="4">
                                <div class="report-empty">
                                    <i class="bi bi-people fs-2 d-block mb-2"></i>
                                    No active technicians found.
                                </div>
                            </td>
                        </tr>
                    <?php else: ?>
                        <?php
                            $maxWorkload = max(array_map(
                                static fn($row) => (int) $row['open_tickets'],
                                $workload
                            ));
                        ?>
                        <?php foreach ($workload as $row): ?>
                            <?php
                                $ticketCount = (int) $row['open_tickets'];
                                $percentage = $maxWorkload > 0
                                    ? ($ticketCount / $maxWorkload) * 100
                                    : 0;
                            ?>
                            <tr>
                                <td><?= (int)$row['user_id'] ?></td>
                                <td><?= e($row['full_name']) ?></td>
                                <td>
                                    <span class="badge text-bg-primary">
                                        <?= $ticketCount ?>
                                    </span>
                                </td>
                                <td style="min-width: 150px;">
                                    <div class="progress" style="height: 8px;">
                                        <div class="progress-bar"
                                             role="progressbar"
                                             style="width: <?= $percentage ?>%;"
                                             aria-valuenow="<?= $percentage ?>"
                                             aria-valuemin="0"
                                             aria-valuemax="100">
                                        </div>
                                    </div>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>

    </div>

    <!-- TAB 3: RECURRING EQUIPMENT -->
    <div class="tab-pane fade" id="recurring-report" role="tabpanel" aria-labelledby="recurring-tab">

        <div class="mb-3">
            <h2 class="h5 mb-1">Recurring Equipment Issues</h2>
            <p class="text-muted small mb-0">
                Equipment with three or more tickets in the last 90 days, split by warranty coverage (BR15).
            </p>
        </div>

        <div class="card mb-4">
            <div class="card-header bg-white py-3">
                <strong>Under Warranty — Claim Candidates (INTERSECT)</strong>
                <span class="text-muted small ms-1">(<?= count($recurring) ?> records)</span>
            </div>

            <div class="table-responsive">
                <table class="table table-hover report-table mb-0">
                    <thead class="table-light">
                        <tr>
                            <th>Equipment ID</th>
                            <th>Type</th>
                            <th>Brand</th>
                            <th>Model</th>
                            <th>Serial Number</th>
                            <th>Warranty Expiry</th>
                        </tr>
                    </thead>

                    <tbody>
                    <?php if (empty($recurring)): ?>
                        <tr>
                            <td colspan="6">
                                <div class="report-empty">
                                    <i class="bi bi-check-circle fs-2 d-block mb-2"></i>
                                    No recurring under-warranty equipment issues found.
                                </div>
                            </td>
                        </tr>
                    <?php else: ?>
                        <?php foreach ($recurring as $row): ?>
                            <tr>
                                <td>#<?= (int)$row['equipment_id'] ?></td>
                                <td><?= e($row['equipment_type']) ?></td>
                                <td><?= e($row['brand']) ?></td>
                                <td>
                                    <a href="<?= BASE_URL ?>/equipment/view.php?id=<?= (int)$row['equipment_id'] ?>">
                                        <?= e($row['model']) ?>
                                    </a>
                                </td>
                                <td><code><?= e($row['serial_number']) ?></code></td>
                                <td><?= e(format_date($row['warranty_expiry'])) ?></td>
                            </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>

        <div class="card">
            <div class="card-header bg-white py-3">
                <strong>Warranty Expired — Replacement Candidates (EXCEPT)</strong>
                <span class="text-muted small ms-1">(<?= count($recurringExpired) ?> records)</span>
            </div>

            <div class="table-responsive">
                <table class="table table-hover report-table mb-0">
                    <thead class="table-light">
                        <tr>
                            <th>Equipment ID</th>
                            <th>Type</th>
                            <th>Brand</th>
                            <th>Model</th>
                            <th>Serial Number</th>
                            <th>Warranty Expiry</th>
                        </tr>
                    </thead>

                    <tbody>
                    <?php if (empty($recurringExpired)): ?>
                        <tr>
                            <td colspan="6">
                                <div class="report-empty">
                                    <i class="bi bi-check-circle fs-2 d-block mb-2"></i>
                                    No out-of-warranty recurring equipment issues found.
                                </div>
                            </td>
                        </tr>
                    <?php else: ?>
                        <?php foreach ($recurringExpired as $row): ?>
                            <tr>
                                <td>#<?= (int)$row['equipment_id'] ?></td>
                                <td><?= e($row['equipment_type']) ?></td>
                                <td><?= e($row['brand']) ?></td>
                                <td>
                                    <a href="<?= BASE_URL ?>/equipment/view.php?id=<?= (int)$row['equipment_id'] ?>">
                                        <?= e($row['model']) ?>
                                    </a>
                                </td>
                                <td><code><?= e($row['serial_number']) ?></code></td>
                                <td>
                                    <?= e(format_date($row['warranty_expiry'])) ?>
                                    <?php if (!empty($row['warranty_expiry'])): ?>
                                        <span class="badge text-bg-danger ms-1">Expired</span>
                                    <?php endif; ?>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>

    </div>

    <!-- TAB 4: SLOWER THAN AVERAGE -->
    <div class="tab-pane fade" id="slow-report" role="tabpanel" aria-labelledby="slow-tab">

        <div class="mb-3">
            <h2 class="h5 mb-1">Slower than Average</h2>
            <p class="text-muted small mb-0">
                Resolved tickets that took longer than the average resolution time.
            </p>
        </div>

        <div class="card">
            <div class="card-header bg-white py-3">
                <strong>Long Resolution Time Tickets</strong>
                <span class="text-muted small ms-1">(<?= count($slow) ?> records)</span>
            </div>

            <div class="table-responsive">
                <table class="table table-hover report-table mb-0">
                    <thead class="table-light">
                        <tr>
                            <th>Ticket ID</th>
                            <th>Ticket Title</th>
                            <th>Resolution Time</th>
                        </tr>
                    </thead>

                    <tbody>
                    <?php if (empty($slow)): ?>
                        <tr>
                            <td colspan="3">
                                <div class="report-empty">
                                    <i class="bi bi-check-circle fs-2 d-block mb-2"></i>
                                    No tickets slower than the average were found.
                                </div>
                            </td>
                        </tr>
                    <?php else: ?>
                        <?php foreach ($slow as $row): ?>
                            <tr>
                                <td>#<?= (int)$row['ticket_id'] ?></td>
                                <td>
                                    <a href="<?= BASE_URL ?>/tickets/view.php?id=<?= (int)$row['ticket_id'] ?>">
                                        <?= e($row['title']) ?>
                                    </a>
                                </td>
                                <td>
                                    <span class="badge text-bg-warning">
                                        <?= number_format((float) $row['resolution_hours'], 2) ?> hours
                                    </span>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>

    </div>

    <!-- TAB 5: EQUIPMENT WATCHLIST -->
    <div class="tab-pane fade" id="watchlist-report" role="tabpanel" aria-labelledby="watchlist-tab">

        <div class="mb-3">
            <h2 class="h5 mb-1">Equipment Watchlist</h2>
            <p class="text-muted small mb-0">
                Active (non-retired) equipment currently Under Repair or with an expired warranty (UNION).
            </p>
        </div>

        <div class="card">
            <div class="card-header bg-white py-3">
                <strong>Equipment Needing Attention</strong>
                <span class="text-muted small ms-1">(<?= count($watchlist) ?> records)</span>
            </div>

            <div class="table-responsive">
                <table class="table table-hover report-table mb-0">
                    <thead class="table-light">
                        <tr>
                            <th>Equipment ID</th>
                            <th>Type</th>
                            <th>Brand</th>
                            <th>Model</th>
                            <th>Serial Number</th>
                            <th>Status</th>
                            <th>Warranty Expiry</th>
                        </tr>
                    </thead>

                    <tbody>
                    <?php if (empty($watchlist)): ?>
                        <tr>
                            <td colspan="7">
                                <div class="report-empty">
                                    <i class="bi bi-check-circle fs-2 d-block mb-2"></i>
                                    No equipment currently requires attention.
                                </div>
                            </td>
                        </tr>
                    <?php else: ?>
                        <?php
                            $todayStr = date('Y-m-d');
                        ?>
                        <?php foreach ($watchlist as $row): ?>
                            <?php
                                $isExpired = !empty($row['warranty_expiry']) && $row['warranty_expiry'] < $todayStr;
                            ?>
                            <tr>
                                <td>#<?= (int)$row['equipment_id'] ?></td>
                                <td><?= e($row['equipment_type']) ?></td>
                                <td><?= e($row['brand']) ?></td>
                                <td>
                                    <a href="<?= BASE_URL ?>/equipment/view.php?id=<?= (int)$row['equipment_id'] ?>">
                                        <?= e($row['model']) ?>
                                    </a>
                                </td>
                                <td><code><?= e($row['serial_number']) ?></code></td>
                                <td>
                                    <span class="badge <?= equipment_badge($row['status']) ?>">
                                        <?= e($row['status']) ?>
                                    </span>
                                </td>
                                <td>
                                    <?= e(format_date($row['warranty_expiry'])) ?>
                                    <?php if ($isExpired): ?>
                                        <span class="badge text-bg-danger ms-1">Expired</span>
                                    <?php endif; ?>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>

    </div>

</div>

</div>

<?php require __DIR__ . '/../includes/footer.php'; ?>
