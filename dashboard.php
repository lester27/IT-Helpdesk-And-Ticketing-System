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

<div class="dashboard-page">

<div class="d-flex flex-wrap justify-content-between align-items-center gap-3 mb-4">
    <div>
        <h1 class="h3 mb-1">Welcome, <?= e($user['full_name']) ?></h1>
        <p class="text-muted mb-0">
            <?php if (has_role('Employee')): ?>
                Here's an overview of your submitted support tickets.
            <?php elseif (has_role('Technician')): ?>
                Here's an overview of your assigned support tickets.
            <?php elseif (has_role('Admin')): ?>
                Here's an overview of the IT Helpdesk system.
            <?php endif; ?>
        </p>
    </div>

    <?php if (has_role('Employee')): ?>
        <a href="<?= BASE_URL ?>/tickets/create.php" class="btn btn-primary">
            <i class="bi bi-plus-lg me-1"></i> Report a Problem
        </a>
    <?php endif; ?>
</div>


<?php if (has_role('Employee')): ?>

    <!-- EMPLOYEE DASHBOARD -->

    <div class="row g-3 mb-4">

        <div class="col-md-4">
            <div class="card border-0 shadow-sm h-100">
                <div class="card-body">
                    <div class="d-flex justify-content-between align-items-center">
                        <div>
                            <p class="text-muted mb-1">Open Tickets</p>
                            <h2 class="fw-bold mb-0">
                                <?= (int)$myStatusCounts['Open'] ?>
                            </h2>
                        </div>
                        <i class="bi bi-inbox fs-1 text-primary"></i>
                    </div>
                    <a href="<?= BASE_URL ?>/tickets/index.php?status=Open"
                       class="small text-decoration-none d-inline-block mt-3">
                        View tickets <i class="bi bi-arrow-right"></i>
                    </a>
                </div>
            </div>
        </div>

        <div class="col-md-4">
            <div class="card border-0 shadow-sm h-100">
                <div class="card-body">
                    <div class="d-flex justify-content-between align-items-center">
                        <div>
                            <p class="text-muted mb-1">In Progress</p>
                            <h2 class="fw-bold mb-0">
                                <?= (int)$myStatusCounts['In Progress'] ?>
                            </h2>
                        </div>
                        <i class="bi bi-hourglass-split fs-1 text-warning"></i>
                    </div>
                    <a href="<?= BASE_URL ?>/tickets/index.php?status=In%20Progress"
                       class="small text-decoration-none d-inline-block mt-3">
                        View tickets <i class="bi bi-arrow-right"></i>
                    </a>
                </div>
            </div>
        </div>

        <div class="col-md-4">
            <div class="card border-0 shadow-sm h-100">
                <div class="card-body">
                    <div class="d-flex justify-content-between align-items-center">
                        <div>
                            <p class="text-muted mb-1">Resolved</p>
                            <h2 class="fw-bold mb-0">
                                <?= (int)$myStatusCounts['Resolved'] ?>
                            </h2>
                        </div>
                        <i class="bi bi-check-circle fs-1 text-success"></i>
                    </div>
                    <a href="<?= BASE_URL ?>/tickets/index.php?status=Resolved"
                       class="small text-decoration-none d-inline-block mt-3">
                        View tickets <i class="bi bi-arrow-right"></i>
                    </a>
                </div>
            </div>
        </div>

    </div>


    <!-- EMPLOYEE OPEN TICKETS TABLE -->

    <div class="card border-0 shadow-sm">
        <div class="card-header bg-white py-3 d-flex justify-content-between align-items-center">
            <div>
                <h5 class="mb-0">My Open Tickets</h5>
                <small class="text-muted">Your unresolved support requests</small>
            </div>

            <a href="<?= BASE_URL ?>/tickets/index.php"
               class="btn btn-sm btn-outline-primary">
                View All
            </a>
        </div>

        <div class="card-body p-0">
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0">
                    <thead class="table-light">
                        <tr>
                            <th class="ps-3">Ticket</th>
                            <th>Category</th>
                            <th>Priority</th>
                            <th>Status</th>
                            <th>Assigned To</th>
                            <th>Due Date</th>
                            <th>SLA</th>
                        </tr>
                    </thead>

                    <tbody>
                        <?php if (empty($myOpenTickets)): ?>
                            <tr>
                                <td colspan="7" class="text-center py-5">
                                    <i class="bi bi-inbox fs-1 text-muted"></i>
                                    <p class="fw-semibold mt-2 mb-1">No open tickets</p>
                                    <p class="text-muted small mb-0">
                                        You don't have any unresolved tickets right now.
                                    </p>
                                </td>
                            </tr>
                        <?php else: ?>

                            <?php foreach ($myOpenTickets as $ticket): ?>
                                <tr>
                                    <td class="ps-3">
                                        <a href="<?= BASE_URL ?>/tickets/view.php?id=<?= (int)$ticket['ticket_id'] ?>"
                                           class="fw-semibold text-decoration-none">
                                            #<?= (int)$ticket['ticket_id'] ?>
                                            - <?= e($ticket['title']) ?>
                                        </a>
                                    </td>

                                    <td><?= e($ticket['category_name']) ?></td>

                                    <td><?= e($ticket['priority_name']) ?></td>

                                    <td>
                                        <span class="badge <?= e(status_badge($ticket['status'])) ?>">
                                            <?= e($ticket['status']) ?>
                                        </span>
                                    </td>

                                    <td><?= e($ticket['assigned_to'] ?? 'Unassigned') ?></td>

                                    <td>
                                        <?= e(format_datetime($ticket['due_at'])) ?>
                                    </td>

                                    <td>
                                        <?php if (!empty($ticket['sla_state'])): ?>
                                            <span class="badge <?= e(sla_badge($ticket['sla_state'])) ?>">
                                                <?= e($ticket['sla_state']) ?>
                                            </span>
                                        <?php else: ?>
                                            <span class="text-muted">—</span>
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


<?php elseif (has_role('Technician')): ?>

    <!-- TECHNICIAN DASHBOARD -->

    <div class="row g-3 mb-4">

        <div class="col-md-4">
            <div class="card border-0 shadow-sm h-100">
                <div class="card-body">
                    <div class="d-flex justify-content-between align-items-center">
                        <div>
                            <p class="text-muted mb-1">Assigned Tickets</p>
                            <h2 class="fw-bold mb-0"><?= count($assignedTickets) ?></h2>
                        </div>
                        <i class="bi bi-ticket-perforated fs-1 text-primary"></i>
                    </div>
                </div>
            </div>
        </div>

        <div class="col-md-4">
            <div class="card border-0 shadow-sm h-100">
                <div class="card-body">
                    <div class="d-flex justify-content-between align-items-center">
                        <div>
                            <p class="text-muted mb-1">At Risk</p>
                            <h2 class="fw-bold text-warning mb-0">
                                <?= (int)$mySlaCounts['At Risk'] ?>
                            </h2>
                        </div>
                        <i class="bi bi-exclamation-triangle fs-1 text-warning"></i>
                    </div>
                </div>
            </div>
        </div>

        <div class="col-md-4">
            <div class="card border-0 shadow-sm h-100">
                <div class="card-body">
                    <div class="d-flex justify-content-between align-items-center">
                        <div>
                            <p class="text-muted mb-1">Breached</p>
                            <h2 class="fw-bold text-danger mb-0">
                                <?= (int)$mySlaCounts['Breached'] ?>
                            </h2>
                        </div>
                        <i class="bi bi-alarm fs-1 text-danger"></i>
                    </div>
                </div>
            </div>
        </div>

    </div>


    <!-- TECHNICIAN ASSIGNED TICKETS -->

    <div class="card border-0 shadow-sm">
        <div class="card-header bg-white py-3 d-flex justify-content-between align-items-center">
            <div>
                <h5 class="mb-0">Assigned to Me</h5>
                <small class="text-muted">Your unresolved assigned tickets, ordered by due date</small>
            </div>

            <a href="<?= BASE_URL ?>/tickets/index.php?view=mine"
               class="btn btn-sm btn-outline-primary">
                View All
            </a>
        </div>

        <div class="card-body p-0">
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0">
                    <thead class="table-light">
                        <tr>
                            <th class="ps-3">Ticket</th>
                            <th>Category</th>
                            <th>Priority</th>
                            <th>Reported By</th>
                            <th>Status</th>
                            <th>Due Date</th>
                            <th>SLA</th>
                        </tr>
                    </thead>

                    <tbody>
                        <?php if (empty($assignedTickets)): ?>
                            <tr>
                                <td colspan="7" class="text-center py-5">
                                    <i class="bi bi-clipboard-check fs-1 text-muted"></i>
                                    <p class="fw-semibold mt-2 mb-1">No assigned tickets</p>
                                    <p class="text-muted small mb-0">
                                        You currently have no unresolved assigned tickets.
                                    </p>
                                </td>
                            </tr>
                        <?php else: ?>

                            <?php foreach ($assignedTickets as $ticket): ?>
                                <tr>
                                    <td class="ps-3">
                                        <a href="<?= BASE_URL ?>/tickets/view.php?id=<?= (int)$ticket['ticket_id'] ?>"
                                           class="fw-semibold text-decoration-none">
                                            #<?= (int)$ticket['ticket_id'] ?>
                                            - <?= e($ticket['title']) ?>
                                        </a>
                                    </td>

                                    <td><?= e($ticket['category_name']) ?></td>

                                    <td><?= e($ticket['priority_name']) ?></td>

                                    <td><?= e($ticket['created_by']) ?></td>

                                    <td>
                                        <span class="badge <?= e(status_badge($ticket['status'])) ?>">
                                            <?= e($ticket['status']) ?>
                                        </span>
                                    </td>

                                    <td><?= e(format_datetime($ticket['due_at'])) ?></td>

                                    <td>
                                        <?php if (!empty($ticket['sla_state'])): ?>
                                            <span class="badge <?= e(sla_badge($ticket['sla_state'])) ?>">
                                                <?= e($ticket['sla_state']) ?>
                                            </span>
                                        <?php else: ?>
                                            <span class="text-muted">—</span>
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


<?php elseif (has_role('Admin')): ?>

    <!-- ADMIN DASHBOARD -->

    <div class="row g-3 mb-4">

        <div class="col-md-4">
            <div class="card border-0 shadow-sm h-100">
                <div class="card-body">
                    <div class="d-flex justify-content-between align-items-center">
                        <div>
                            <p class="text-muted mb-1">Unassigned Tickets</p>
                            <h2 class="fw-bold mb-0"><?= (int)$unassignedCount ?></h2>
                        </div>
                        <i class="bi bi-inbox fs-1 text-primary"></i>
                    </div>
                    <a href="<?= BASE_URL ?>/tickets/index.php?unassigned=1"
                       class="small text-decoration-none d-inline-block mt-3">
                        View unassigned tickets <i class="bi bi-arrow-right"></i>
                    </a>
                </div>
            </div>
        </div>

        <div class="col-md-4">
            <div class="card border-0 shadow-sm h-100">
                <div class="card-body">
                    <div class="d-flex justify-content-between align-items-center">
                        <div>
                            <p class="text-muted mb-1">At Risk Tickets</p>
                            <h2 class="fw-bold text-warning mb-0">
                                <?= (int)$slaCounts['At Risk'] ?>
                            </h2>
                        </div>
                        <i class="bi bi-exclamation-triangle fs-1 text-warning"></i>
                    </div>
                    <a href="<?= BASE_URL ?>/tickets/index.php?status=unresolved&sla_state=At%20Risk"
                       class="small text-decoration-none d-inline-block mt-3">
                        View at-risk tickets <i class="bi bi-arrow-right"></i>
                    </a>
                </div>
            </div>
        </div>

        <div class="col-md-4">
            <div class="card border-0 shadow-sm h-100">
                <div class="card-body">
                    <div class="d-flex justify-content-between align-items-center">
                        <div>
                            <p class="text-muted mb-1">Breached Tickets</p>
                            <h2 class="fw-bold text-danger mb-0">
                                <?= (int)$slaCounts['Breached'] ?>
                            </h2>
                        </div>
                        <i class="bi bi-alarm fs-1 text-danger"></i>
                    </div>
                    <a href="<?= BASE_URL ?>/tickets/index.php?status=unresolved&sla_state=Breached"
                       class="small text-decoration-none d-inline-block mt-3">
                        View breached tickets <i class="bi bi-arrow-right"></i>
                    </a>
                </div>
            </div>
        </div>

    </div>


    <!-- TECHNICIAN WORKLOAD -->

    <div class="card border-0 shadow-sm mb-4">
        <div class="card-header bg-white py-3">
            <h5 class="mb-0">Technician Workload</h5>
            <small class="text-muted">Number of unresolved tickets assigned to each active technician</small>
        </div>

        <div class="card-body p-0">
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0">
                    <thead class="table-light">
                        <tr>
                            <th class="ps-3">Technician</th>
                            <th>Open Tickets</th>
                            <th>Workload</th>
                        </tr>
                    </thead>

                    <tbody>
                        <?php if (empty($workload)): ?>
                            <tr>
                                <td colspan="3" class="text-center text-muted py-4">
                                    No active technicians found.
                                </td>
                            </tr>
                        <?php else: ?>

                            <?php foreach ($workload as $tech): ?>
                                <tr>
                                    <td class="ps-3">
                                        <i class="bi bi-person-circle me-2 text-muted"></i>
                                        <?= e($tech['full_name']) ?>
                                    </td>

                                    <td>
                                        <span class="badge text-bg-primary">
                                            <?= (int)$tech['open_tickets'] ?>
                                        </span>
                                    </td>

                                    <td>
                                        <?php
                                        $ticketCount = (int)$tech['open_tickets'];
                                        $workloadClass = $ticketCount >= 10
                                            ? 'text-bg-danger'
                                            : ($ticketCount >= 5 ? 'text-bg-warning' : 'text-bg-success');
                                        ?>
                                        <span class="badge <?= $workloadClass ?>">
                                            <?= $ticketCount >= 10 ? 'High' : ($ticketCount >= 5 ? 'Moderate' : 'Low') ?>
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


    <!-- RECURRING EQUIPMENT ALERT -->

    <div class="card border-0 shadow-sm mb-4">
        <div class="card-header bg-white py-3">
            <h5 class="mb-0">
                <i class="bi bi-tools me-2"></i>
                Recurring Equipment Under Warranty
            </h5>
            <small class="text-muted">
                Equipment with at least three tickets within the last 90 days and still under warranty
            </small>
        </div>

        <div class="card-body">

            <?php if (empty($recurring)): ?>

                <div class="alert alert-success mb-0">
                    <i class="bi bi-check-circle me-2"></i>
                    No recurring equipment issues detected under warranty.
                </div>

            <?php else: ?>

                <div class="alert alert-warning">
                    <i class="bi bi-exclamation-triangle me-2"></i>
                    <strong><?= count($recurring) ?> equipment item(s)</strong>
                    have recurring support issues and are still under warranty.
                </div>

                <div class="table-responsive">
                    <table class="table table-hover align-middle mb-0">
                        <thead class="table-light">
                            <tr>
                                <th>Equipment Type</th>
                                <th>Brand</th>
                                <th>Model</th>
                                <th>Serial Number</th>
                                <th>Warranty Expiry</th>
                            </tr>
                        </thead>

                        <tbody>
                            <?php foreach ($recurring as $equipment): ?>
                                <tr>
                                    <td><?= e($equipment['equipment_type']) ?></td>
                                    <td><?= e($equipment['brand'] ?? '—') ?></td>
                                    <td>
                                        <a href="<?= BASE_URL ?>/equipment/view.php?id=<?= (int)$equipment['equipment_id'] ?>"
                                           class="fw-semibold text-decoration-none">
                                            <?= e($equipment['model'] ?? '—') ?>
                                        </a>
                                    </td>
                                    <td><?= e($equipment['serial_number'] ?? '—') ?></td>
                                    <td><?= e(format_date($equipment['warranty_expiry'])) ?></td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>

            <?php endif; ?>

        </div>
    </div>

<?php endif; ?>

</div>

<?php require __DIR__ . '/includes/footer.php'; ?>