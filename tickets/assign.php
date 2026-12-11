<?php
/**
 * tickets/assign.php — POST handler: Admin assigns a Technician (BR17)
 * OWNER: Lester
 *
 * POST: csrf, ticket_id, technician_id
 *
 * Checks (all must pass):
 *   - current user is Admin (checked by require_role)
 *   - ticket exists (redirects to index if missing) and isn't already assigned to this tech
 *   - stored procedure sp_assign_ticket(p_ticket_id, p_technician_id, p_admin_id)
 *     validates unresolved status (BR18), active Technician role (BR4/BR17),
 *     qualification in technician_skills (BR17), updates tickets.assigned_to, and
 *     logs "Assigned to <name>." in ticket_updates inside one transaction.
 *
 * Query for the dropdown in view.php (qualified, active technicians + their open load):
 *   SELECT u.user_id, u.full_name, COUNT(t.ticket_id) AS open_tickets
 *   FROM users u
 *   JOIN technician_skills s ON s.user_id = u.user_id AND s.category_id = :category
 *   LEFT JOIN tickets t ON t.assigned_to = u.user_id AND t.status <> 'Resolved'
 *   WHERE u.role = 'Technician' AND u.is_active = TRUE
 *   GROUP BY u.user_id, u.full_name ORDER BY open_tickets
 */
require_once __DIR__ . '/../includes/auth.php';
require_role(['Admin']);

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    redirect(BASE_URL . '/tickets/index.php');
}
verify_csrf();

$ticketId     = (int)($_POST['ticket_id'] ?? 0);
$technicianId = (int)($_POST['technician_id'] ?? 0);

$stmt = db()->prepare('SELECT ticket_id, assigned_to FROM tickets WHERE ticket_id = ?');
$stmt->execute([$ticketId]);
$ticket = $stmt->fetch();

if (!$ticket) {
    redirect(BASE_URL . '/tickets/index.php');
}

if ($technicianId > 0 && (int)$ticket['assigned_to'] === $technicianId) {
    flash('info', 'This technician is already assigned to this ticket.');
    redirect(BASE_URL . '/tickets/view.php?id=' . $ticketId);
}

try {
    $stmt = db()->prepare('CALL sp_assign_ticket(?, ?, ?)');
    $stmt->execute([$ticketId, $technicianId, (int)current_user()['user_id']]);
    $assigned = $stmt->fetch();
    $stmt->closeCursor();

    $techName = $assigned['assigned_to'] ?? 'technician';
    flash('success', 'Assigned to ' . $techName . '.');
} catch (PDOException $e) {
    if ($e->getCode() === '45000') {
        flash('danger', $e->errorInfo[2] ?? 'Unable to assign technician.');
    } else {
        error_log($e->getMessage());
        flash('danger', 'Unable to assign technician right now. Please try again.');
    }
}

redirect(BASE_URL . '/tickets/view.php?id=' . $ticketId);

