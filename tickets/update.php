<?php
/**
 * tickets/update.php — POST handler: add comment OR change status
 * OWNER: Lester
 * No HTML output; always redirects back to view.php?id=N
 *
 * POST: csrf, ticket_id, action ('comment' | 'status'), comment, new_status
 *
 * Common checks:
 *   - ticket exists; if status = 'Resolved' -> reject (BR18, resolved is final)
 *
 * action = 'comment':
 *   INSERT ticket_updates (ticket_id, user_id, old_status=NULL, new_status=NULL, comment)   (BR9)
 *
 * action = 'status' (assigned Technician or Admin only):
 *   - Delegates BR16 (Open -> In Progress -> Resolved) and BR18 (lock resolved tickets),
 *     setting resolved_at and inserting the ticket_updates row in one transaction via:
 *       CALL sp_update_ticket_status(?, ?, ?, ?)
 */
require_once __DIR__ . '/../includes/auth.php';
require_login();

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    redirect(BASE_URL . '/tickets/index.php');
}
verify_csrf();

$sql = "SELECT t.ticket_id, t.status, t.created_by, t.assigned_to
        FROM tickets t
        WHERE t.ticket_id = ?";

$ticketId = (int)($_POST['ticket_id'] ?? 0);
$action   = $_POST['action'] ?? '';

$stmt = db()->prepare($sql);
$stmt->execute([$ticketId]);
$ticket = $stmt->fetch();

if (!$ticket) {
    redirect(BASE_URL . '/tickets/index.php');
}

if (has_role('Employee') && (int)current_user()['user_id'] !== (int)$ticket['created_by']) {
    http_response_code(403);
    require __DIR__ . '/../errors/403.php';
    exit;
}

if ($action === 'comment') {
    if ($ticket['status'] === 'Resolved') {
        flash('danger', 'You cannot update a resolved ticket');
        redirect(BASE_URL . '/tickets/view.php?id=' . $ticketId);
    }

    $comment = trim($_POST['comment'] ?? '');
    if ($comment === '') {
        flash('danger', 'Comment cannot be empty');
        redirect(BASE_URL . '/tickets/view.php?id=' . $ticketId);
    } else {
        $sql = "INSERT INTO ticket_updates (ticket_id, user_id, old_status, new_status, comment)
                VALUES (?, ?, NULL, NULL, ?)";
        $stmt = db()->prepare($sql);
        $stmt->execute([$ticketId, current_user()['user_id'], $comment]);
        flash('success', 'Comment Added');
    }
} elseif ($action === 'status') {
    $canChangeStatus = (has_role('Technician') &&
        (int)$ticket['assigned_to'] === (int)current_user()['user_id']) || has_role('Admin');

    if (!$canChangeStatus) {
        http_response_code(403);
        require __DIR__ . '/../errors/403.php';
        exit;
    }

    $newStatus = $_POST['new_status'] ?? '';
    $comment   = trim($_POST['comment'] ?? '');
    $comment   = $comment === '' ? null : $comment;

    try {
        $stmt = db()->prepare('CALL sp_update_ticket_status(?, ?, ?, ?)');
        $stmt->execute([$ticketId, (int)current_user()['user_id'], $newStatus, $comment]);
        $updated = $stmt->fetch();
        $stmt->closeCursor();

        flash('success', 'Status updated to ' . ($updated['status'] ?? $newStatus) . '.');
    } catch (PDOException $e) {
        if ($e->getCode() === '45000') {
            flash('danger', $e->errorInfo[2] ?? 'Invalid status change.');
        } else {
            error_log($e->getMessage());
            flash('danger', 'Unable to update ticket right now. Please try again.');
        }
    }
} else {
    flash('danger', 'Invalid action.');
}

redirect(BASE_URL . '/tickets/view.php?id=' . $ticketId);

