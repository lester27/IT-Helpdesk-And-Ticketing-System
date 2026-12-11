<?php
/**
 * tickets/view.php?id=N — ticket detail + history
 * OWNER: Lester
 *
 * Access: Employee only if created_by = me; Technician and Admin can view all.
 *
 * Sections:
 *   1. Ticket info: title, description, category, priority, status badge,
 *      creator, assignee, equipment, created_at, due_at, resolved_at,
 *      SLA badge + overdue_hours (from v_ticket_sla)
 *   2. Timeline: ticket_updates ORDER BY created_at, joined to users for names.
 *      Rows with old_status/new_status show "Open -> In Progress"; NULL = plain comment.
 *   3. Action forms (hidden when status = 'Resolved' — BR18):
 *        - Add comment          -> POST update.php (action=comment)       anyone who can view
 *        - Change status        -> POST update.php (action=status)        assigned Technician / Admin
 *        - Assign technician    -> POST assign.php                        Admin only (BR17)
 */
require_once __DIR__ . '/../includes/auth.php';
require_login();

$id = (int)($_GET['id'] ?? 0);

$sql = "SELECT t.ticket_id, t.title, c.category_name, t.category_id, p.priority_name,
               t.status, t.created_by AS creator_id, u.full_name AS creator_name,
               t.due_at, t.description, t.created_at, t.resolved_at, t.assigned_to AS assigned_to_id,
               a.full_name AS assigned_to, s.sla_state, s.overdue_hours,
               t.equipment_id, eq.equipment_type, eq.brand AS equipment_brand,
               eq.model AS equipment_model, eq.serial_number AS equipment_serial
        FROM tickets t
        INNER JOIN users u       ON u.user_id       = t.created_by
        INNER JOIN categories c  ON c.category_id   = t.category_id
        INNER JOIN priorities p  ON p.priority_id   = t.priority_id
        LEFT JOIN users a        ON a.user_id       = t.assigned_to
        LEFT JOIN v_ticket_sla s ON s.ticket_id     = t.ticket_id
        LEFT JOIN equipment eq   ON eq.equipment_id = t.equipment_id
        WHERE t.ticket_id = ?";

$stmt = db()->prepare($sql);
$stmt->execute([$id]);
$ticket = $stmt->fetch();

if (!$ticket) {
    flash('danger', 'Ticket not found.');
    redirect(BASE_URL . '/tickets/index.php');
}

if (has_role('Employee') && (int)current_user()['user_id'] !== (int)$ticket['creator_id']) {
    http_response_code(403);
    require __DIR__ . '/../errors/403.php';
    exit;
}

$sql = "SELECT tu.update_id, tu.user_id, tu.old_status,
               tu.new_status, tu.comment, tu.created_at,
               u.full_name AS author_name
        FROM ticket_updates tu
        INNER JOIN users u ON u.user_id = tu.user_id
        WHERE tu.ticket_id = ?
        ORDER BY tu.created_at";

$stmt = db()->prepare($sql);
$stmt->execute([$id]);
$updates = $stmt->fetchAll();

$technicians = [];

if (has_role('Admin')) {
    $sql = "SELECT u.user_id, u.full_name, COUNT(t.ticket_id) AS open_tickets
        FROM users u
        JOIN technician_skills s ON s.user_id = u.user_id AND s.category_id = ?
        LEFT JOIN tickets t ON t.assigned_to = u.user_id AND t.status <> 'Resolved'
        WHERE u.role = 'Technician' AND u.is_active = TRUE
        GROUP BY u.user_id, u.full_name
        ORDER BY open_tickets, u.full_name";

    $stmt = db()->prepare($sql);
    $stmt->execute([$ticket['category_id']]);
    $technicians = $stmt->fetchAll();
}

$nextStatus = NEXT_STATUS_MAP[$ticket['status']] ?? null;

$canChangeStatus = (has_role('Technician')
    && (int)$ticket['assigned_to_id'] === (int)current_user()['user_id']) || has_role('Admin');

$pageTitle = 'Ticket #' . $id;
require __DIR__ . '/../includes/header.php';
?>

<div class="ticket-view-page">

<!-- ===== TICKET HEADER (title, badges) ===== -->
<div class="d-flex flex-wrap justify-content-between align-items-start gap-2 mb-3">
    <div>
        <h1 class="h3 mb-1">Ticket #<?= (int)$ticket['ticket_id'] ?> · <?= e($ticket['title']) ?></h1>
        <div class="d-flex flex-wrap gap-2 align-items-center">
            <span class="badge <?= status_badge($ticket['status']) ?>">
                <?= e($ticket['status']) ?>
            </span>
            <span class="badge <?= sla_badge($ticket['sla_state']) ?>">
                SLA: <?= e($ticket['sla_state']) ?>
            </span>
        </div>
    </div>
    <a class="btn btn-outline-secondary btn-sm" href="index.php">
        <i class="bi bi-arrow-left"></i> Back to Tickets
    </a>
</div>

<div class="row g-4">
    <div class="col-lg-8">
        <!-- ===== DETAILS CARD ===== -->
        <div class="card mb-4">
            <div class="card-header fw-semibold">Ticket Information</div>
            <div class="card-body">
                <dl class="row mb-0">
                    <dt class="col-sm-3">Ticket ID</dt>
                    <dd class="col-sm-9">#<?= (int)$ticket['ticket_id'] ?></dd>

                    <dt class="col-sm-3">Title</dt>
                    <dd class="col-sm-9"><?= e($ticket['title']) ?></dd>

                    <dt class="col-sm-3">Category</dt>
                    <dd class="col-sm-9"><?= e($ticket['category_name']) ?></dd>

                    <dt class="col-sm-3">Priority</dt>
                    <dd class="col-sm-9"><?= e($ticket['priority_name']) ?></dd>

                    <dt class="col-sm-3">Status</dt>
                    <dd class="col-sm-9">
                        <span class="badge <?= status_badge($ticket['status']) ?>">
                            <?= e($ticket['status']) ?>
                        </span>
                    </dd>

                    <dt class="col-sm-3">Creator</dt>
                    <dd class="col-sm-9"><?= e($ticket['creator_name']) ?></dd>

                    <dt class="col-sm-3">Assignee</dt>
                    <dd class="col-sm-9"><?= e($ticket['assigned_to'] ?? '—') ?></dd>

                    <dt class="col-sm-3">Due Date</dt>
                    <dd class="col-sm-9"><?= e(format_datetime($ticket['due_at'])) ?></dd>

                    <dt class="col-sm-3">Description</dt>
                    <dd class="col-sm-9"><?= nl2br(e($ticket['description'])) ?></dd>

                    <dt class="col-sm-3">Created At</dt>
                    <dd class="col-sm-9"><?= e(format_datetime($ticket['created_at'])) ?></dd>

                    <dt class="col-sm-3">Resolved At</dt>
                    <dd class="col-sm-9"><?= e(format_datetime($ticket['resolved_at'])) ?></dd>

                    <dt class="col-sm-3">SLA State</dt>
                    <dd class="col-sm-9">
                        <span class="badge <?= sla_badge($ticket['sla_state']) ?>">
                            <?= e($ticket['sla_state']) ?>
                        </span>
                    </dd>

                    <dt class="col-sm-3">Overdue Hours</dt>
                    <dd class="col-sm-9">
                        <?= (float)$ticket['overdue_hours'] > 0
                            ? e(number_format((float)$ticket['overdue_hours'], 2) . ' hrs')
                            : '—' ?>
                    </dd>

                    <dt class="col-sm-3">Equipment</dt>
                    <dd class="col-sm-9 mb-0">
                        <?php if (!empty($ticket['equipment_id'])): ?>
                            <?php $eqLabel = $ticket['equipment_brand'] . ' ' . $ticket['equipment_model'] . ' (' . $ticket['equipment_serial'] . ')'; ?>
                            <?php if (has_role('Admin', 'Technician')): ?>
                                <a href="<?= BASE_URL ?>/equipment/view.php?id=<?= (int)$ticket['equipment_id'] ?>">
                                    <?= e($eqLabel) ?>
                                </a>
                            <?php else: ?>
                                <?= e($eqLabel) ?>
                            <?php endif; ?>
                        <?php else: ?>
                            —
                        <?php endif; ?>
                    </dd>
                </dl>
            </div>
        </div>

        <!-- ===== TIMELINE (list-group) ===== -->
        <div class="card mb-4">
            <div class="card-header fw-semibold">Ticket History</div>
            <ul class="list-group list-group-flush">
                <?php if (!$updates): ?>
                    <li class="list-group-item text-muted text-center py-3">No updates yet.</li>
                <?php endif; ?>

                <?php foreach ($updates as $u): ?>
                    <li class="list-group-item">
                        <div class="d-flex w-100 justify-content-between">
                            <h6 class="mb-1 fw-semibold"><?= e($u['author_name']) ?></h6>
                            <small class="text-muted"><?= e(format_datetime($u['created_at'])) ?></small>
                        </div>
                        <?php if ($u['comment'] !== null): ?>
                            <p class="mb-1"><?= nl2br(e($u['comment'])) ?></p>
                        <?php endif; ?>
                        <?php if ($u['new_status'] !== null): ?>
                            <small class="text-muted">
                                Status change: <?= e($u['old_status']) ?> &rarr; <?= e($u['new_status']) ?>
                            </small>
                        <?php endif; ?>
                    </li>
                <?php endforeach; ?>
            </ul>
        </div>

        <!-- ===== ADD COMMENT FORM ===== -->
        <?php if ($ticket['status'] !== 'Resolved'): ?>
            <div class="card">
                <div class="card-header fw-semibold">Add Comment</div>
                <div class="card-body">
                    <form method="post" action="update.php">
                        <?= csrf_field() ?>
                        <input type="hidden" name="ticket_id" value="<?= (int)$ticket['ticket_id'] ?>">
                        <input type="hidden" name="action" value="comment">

                        <textarea name="comment" class="form-control" rows="3" placeholder="Write a comment..." required></textarea>

                        <button type="submit" class="btn btn-primary mt-2">Submit</button>
                    </form>
                </div>
            </div>
        <?php endif; ?>
    </div>

    <div class="col-lg-4">
        <?php if ($ticket['status'] === 'Resolved'): ?>
            <div class="card">
                <div class="card-body text-muted">
                    <i class="bi bi-lock me-1"></i>
                    This ticket is resolved and locked against further edits or comments (BR18).
                </div>
            </div>
        <?php endif; ?>

        <!-- ===== STATUS CHANGE FORM (next status only — BR16) ===== -->
        <?php if ($canChangeStatus && $nextStatus !== null): ?>
            <div class="card mb-3">
                <div class="card-header fw-semibold">Change Status</div>
                <div class="card-body">
                    <form method="post" action="update.php">
                        <?= csrf_field() ?>
                        <input type="hidden" name="ticket_id" value="<?= (int)$ticket['ticket_id'] ?>">
                        <input type="hidden" name="action" value="status">
                        <input type="hidden" name="new_status" value="<?= e($nextStatus) ?>">

                        <textarea name="comment" class="form-control" rows="2" placeholder="Optional notes"></textarea>

                        <button type="submit" class="btn btn-primary mt-2"
                            <?= $nextStatus === 'Resolved'
                                ? 'data-confirm="Mark this ticket as Resolved? Resolved tickets are locked and cannot be edited or reopened."'
                                : '' ?>>
                            Move to <?= e($nextStatus) ?>
                        </button>
                    </form>
                </div>
            </div>
        <?php endif; ?>

        <!-- ===== ASSIGN FORM (Admin only — BR17) ===== -->
        <?php if (has_role('Admin') && $ticket['status'] !== 'Resolved'): ?>
            <div class="card">
                <div class="card-header fw-semibold">Assign Technician</div>
                <div class="card-body">
                    <?php if (empty($technicians)): ?>
                        <p class="text-muted small mb-2">
                            No active technicians are qualified for this category yet.
                        </p>
                        <a href="<?= BASE_URL ?>/users/index.php?role=Technician" class="btn btn-outline-primary btn-sm">
                            Manage Technician Skills
                        </a>
                    <?php else: ?>
                        <form method="post" action="assign.php">
                            <?= csrf_field() ?>
                            <input type="hidden" name="ticket_id" value="<?= (int)$ticket['ticket_id'] ?>">

                            <select name="technician_id" class="form-select" required>
                                <option value="">Select technician</option>
                                <?php foreach ($technicians as $tech): ?>
                                    <option value="<?= (int)$tech['user_id'] ?>" <?= (int)$ticket['assigned_to_id'] === (int)$tech['user_id'] ? 'selected' : '' ?>>
                                        <?= e($tech['full_name']) ?> (<?= (int)$tech['open_tickets'] ?> open)
                                    </option>
                                <?php endforeach; ?>
                            </select>
                            <button type="submit" class="btn btn-primary mt-2">Assign</button>
                        </form>
                        <div class="form-text mt-2">
                            Need to qualify another technician?
                            <a href="<?= BASE_URL ?>/users/index.php?role=Technician">Manage skills</a>
                        </div>
                    <?php endif; ?>
                </div>
            </div>
        <?php endif; ?>
    </div>
</div>

</div>

<?php require __DIR__ . '/../includes/footer.php'; ?>

