<?php
/**
 * equipment/view.php?id=N — equipment detail + its ticket history
 * OWNER: Miguel
 *
 * Shows: all equipment fields, current holder, warranty state,
 *        list of tickets WHERE equipment_id = N (newest first),
 *        "Recurring issue" badge if >= 3 tickets in last 90 days (BR15)
 */
require_once __DIR__ . '/../includes/auth.php';
require_role(['Admin', 'Technician']);

$pdo = db();
$id  = (int)($_GET['id'] ?? 0);


$st = $pdo->prepare(
    'SELECT e.*, u.full_name AS holder_name, d.department_name AS holder_department
       FROM equipment e
       LEFT JOIN users u       ON u.user_id = e.assigned_user_id
       LEFT JOIN departments d ON d.department_id = u.department_id
      WHERE e.equipment_id = ?'
);
$st->execute([$id]);
$eq = $st->fetch(PDO::FETCH_ASSOC);

if (!$eq) {
    flash('danger', 'Equipment not found.');
    redirect(BASE_URL . '/equipment/index.php');
}

// ---- Ticket history, newest first (SLA state comes from v_ticket_sla) ----
$st = $pdo->prepare(
    'SELECT t.ticket_id, t.title, t.status, t.created_at, t.due_at,
            p.priority_name, c.category_name, tech.full_name AS assignee_name,
            s.sla_state
       FROM tickets t
       JOIN priorities p        ON p.priority_id = t.priority_id
       JOIN categories c        ON c.category_id = t.category_id
       JOIN v_ticket_sla s      ON s.ticket_id = t.ticket_id
       LEFT JOIN users tech     ON tech.user_id = t.assigned_to
      WHERE t.equipment_id = ?
      ORDER BY t.created_at DESC, t.ticket_id DESC'
);
$st->execute([$id]);
$tickets = $st->fetchAll(PDO::FETCH_ASSOC);

// ---- BR15: recurring issue = 3 or more tickets in the last 90 days ----
$st = $pdo->prepare(
    'SELECT COUNT(*) FROM tickets
      WHERE equipment_id = ? AND created_at >= DATE_SUB(NOW(), INTERVAL 90 DAY)'
);
$st->execute([$id]);
$recentCount = (int)$st->fetchColumn();
$recurring   = $recentCount >= 3;

// ---- Warranty state ----
$today = new DateTimeImmutable('today');
$exp   = $eq['warranty_expiry'] ? new DateTimeImmutable($eq['warranty_expiry']) : null;
if ($exp === null) {
    $warrantyLabel = 'No warranty on record'; $warrantyClass = 'text-bg-secondary';
} elseif ($exp < $today) {
    $warrantyLabel = 'Expired';               $warrantyClass = 'text-bg-danger';
} elseif ($exp <= $today->modify('+30 days')) {
    $warrantyLabel = 'Expiring soon';         $warrantyClass = 'text-bg-warning';
} else {
    $warrantyLabel = 'Under warranty';        $warrantyClass = 'text-bg-success';
}

if (!function_exists('equipment_badge')) {
    function equipment_badge(string $status): string
    {
        return match ($status) {
            'In Stock'     => 'text-bg-success',
            'Assigned'     => 'text-bg-primary',
            'Under Repair' => 'text-bg-warning',
            'Retired'      => 'text-bg-secondary',
            default        => 'text-bg-light',
        };
    }
}

$pageTitle = 'Equipment #' . $id;
require __DIR__ . '/../includes/header.php';
?>

<div class="d-flex justify-content-between align-items-center mb-3">
    <h1 class="h3 mb-0">
        <?= e($eq['brand']) ?> <?= e($eq['model']) ?>
        <?php if ($recurring): ?>
            <span class="badge text-bg-danger ms-2" title="<?= $recentCount ?> tickets in the last 90 days">
                <i class="bi bi-exclamation-triangle"></i> Recurring issue
            </span>
        <?php endif; ?>
    </h1>
    <div class="d-flex gap-2">
        <a class="btn btn-outline-secondary" href="index.php"><i class="bi bi-arrow-left"></i> Back to list</a>
        <?php if (has_role('Admin')): ?>
            <a class="btn btn-primary" href="form.php?id=<?= (int)$eq['equipment_id'] ?>"><i class="bi bi-pencil"></i> Edit</a>
        <?php endif; ?>
    </div>
</div>

<!-- ===== DETAILS CARD ===== -->
<div class="card mb-4">
    <div class="card-header fw-semibold">Details</div>
    <div class="card-body">
        <dl class="row mb-0">
            <dt class="col-sm-3">Type</dt>
            <dd class="col-sm-9"><?= e($eq['equipment_type']) ?></dd>

            <dt class="col-sm-3">Brand / Model</dt>
            <dd class="col-sm-9"><?= e($eq['brand']) ?> <?= e($eq['model']) ?></dd>

            <dt class="col-sm-3">Serial number</dt>
            <dd class="col-sm-9"><code><?= e($eq['serial_number']) ?></code></dd>

            <dt class="col-sm-3">Status</dt>
            <dd class="col-sm-9"><span class="badge <?= equipment_badge((string)$eq['status']) ?>"><?= e($eq['status']) ?></span></dd>

            <dt class="col-sm-3">Warranty</dt>
            <dd class="col-sm-9">
                <?= $exp ? e($exp->format('Y-m-d')) . ' ' : '' ?>
                <span class="badge <?= $warrantyClass ?>"><?= e($warrantyLabel) ?></span>
            </dd>

            <dt class="col-sm-3">Current holder</dt>
            <dd class="col-sm-9">
                <?php if ($eq['holder_name']): ?>
                    <?= e($eq['holder_name']) ?>
                    <span class="text-muted">(<?= e($eq['holder_department']) ?>)</span>
                <?php else: ?>
                    <span class="text-muted">Unassigned</span>
                <?php endif; ?>
            </dd>

            <dt class="col-sm-3">Tickets (last 90 days)</dt>
            <dd class="col-sm-9"><?= $recentCount ?></dd>
        </dl>
    </div>
</div>

<!-- ===== RELATED TICKETS TABLE ===== -->
<div class="card">
    <div class="card-header fw-semibold">Ticket history (<?= count($tickets) ?>)</div>
    <div class="table-responsive">
        <table class="table table-hover align-middle mb-0">
            <thead class="table-light">
                <tr>
                    <th>#</th><th>Title</th><th>Category</th><th>Priority</th>
                    <th>Status</th><th>SLA</th><th>Assigned to</th><th>Created</th>
                </tr>
            </thead>
            <tbody>
            <?php if (!$tickets): ?>
                <tr><td colspan="8" class="text-center text-muted py-4">No tickets for this equipment.</td></tr>
            <?php endif; ?>
            <?php foreach ($tickets as $t): ?>
                <tr>
                    <td><?= (int)$t['ticket_id'] ?></td>
                    <td><a href="<?= e(BASE_URL) ?>/tickets/view.php?id=<?= (int)$t['ticket_id'] ?>"><?= e($t['title']) ?></a></td>
                    <td><?= e($t['category_name']) ?></td>
                    <td><?= e($t['priority_name']) ?></td>
                    <td><span class="badge <?= status_badge($t['status']) ?>"><?= e($t['status']) ?></span></td>
                    <td><span class="badge <?= sla_badge($t['sla_state']) ?>"><?= e($t['sla_state']) ?></span></td>
                    <td><?= $t['assignee_name'] ? e($t['assignee_name']) : '<span class="text-muted">Unassigned</span>' ?></td>
                    <td><?= e(date('Y-m-d H:i', strtotime($t['created_at']))) ?></td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</div>

<?php require __DIR__ . '/../includes/footer.php'; ?>