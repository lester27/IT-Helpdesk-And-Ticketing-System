<?php
/**
 * tickets/create.php — report a new problem
 * OWNER: Lauren
 */

require_once __DIR__ . '/../includes/auth.php';
require_role(['Employee']);

$me = current_user();
$userId = (int)$me['user_id'];

// Load categories
$categories = db()->query(
    'SELECT category_id, category_name
     FROM categories
     ORDER BY category_name'
)->fetchAll();

// Load priorities
$priorities = db()->query(
    'SELECT priority_id, priority_name
     FROM priorities
     ORDER BY priority_id'
)->fetchAll();

// Load the logged-in user's non-retired equipment plus shared/unassigned non-retired equipment
$stmt = db()->prepare(
    "SELECT equipment_id, equipment_type, brand, model, serial_number, assigned_user_id
     FROM equipment
     WHERE (assigned_user_id = ? OR assigned_user_id IS NULL)
       AND status <> 'Retired'
     ORDER BY (assigned_user_id IS NULL), equipment_type, brand, model"
);
$stmt->execute([$userId]);
$equipmentList = $stmt->fetchAll();

// Form values
$title = '';
$description = '';
$categoryId = '';
$priorityId = '';
$equipmentId = '';

$errors = [];

// Handle form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();

    $title = trim($_POST['title'] ?? '');
    $description = trim($_POST['description'] ?? '');
    $categoryId = $_POST['category_id'] ?? '';
    $priorityId = $_POST['priority_id'] ?? '';
    $equipmentId = $_POST['equipment_id'] ?? '';

    // Validate title
    if ($title === '') {
        $errors[] = 'Ticket title is required.';
    } elseif (mb_strlen($title) > 255) {
        $errors[] = 'Ticket title must not exceed 255 characters.';
    }

    // Validate description
    if ($description === '') {
        $errors[] = 'Description is required.';
    }

    // Validate category
    $stmt = db()->prepare(
        'SELECT category_id FROM categories WHERE category_id = ?'
    );
    $stmt->execute([(int)$categoryId]);

    if ($categoryId === '' || !$stmt->fetch()) {
        $errors[] = 'Please select a valid category.';
    }

    // Validate priority
    $stmt = db()->prepare(
        'SELECT priority_id FROM priorities WHERE priority_id = ?'
    );
    $stmt->execute([(int)$priorityId]);

    if ($priorityId === '' || !$stmt->fetch()) {
        $errors[] = 'Please select a valid priority.';
    }

    // Validate optional equipment ownership
    $selectedEquipment = null;

    if ($equipmentId !== '') {
        $stmt = db()->prepare(
            "SELECT equipment_id
             FROM equipment
             WHERE equipment_id = ?
               AND (assigned_user_id = ? OR assigned_user_id IS NULL)
               AND status <> 'Retired'"
        );
        $stmt->execute([(int)$equipmentId, $userId]);
        $selectedEquipment = $stmt->fetch();

        if (!$selectedEquipment) {
            $errors[] = 'Selected equipment is retired or not available for your account (BR19).';
        }
    }

    // Insert ticket if validation passes
    if (empty($errors)) {
        try {
            $stmt = db()->prepare(
                'INSERT INTO tickets
                    (title, description, category_id, priority_id,
                     created_by, equipment_id)
                 VALUES (?, ?, ?, ?, ?, ?)'
            );

            $stmt->execute([
                $title,
                $description,
                (int)$categoryId,
                (int)$priorityId,
                $userId,
                $selectedEquipment ? (int)$equipmentId : null
            ]);

            $ticketId = (int)db()->lastInsertId();

            flash('success', 'Your ticket has been submitted successfully!');
            redirect(BASE_URL . '/tickets/view.php?id=' . $ticketId);

        } catch (Throwable $e) {
            error_log($e->getMessage());
            $errors[] = 'Unable to submit your ticket right now. Please try again.';
        }
    }
}

$pageTitle = 'New Ticket';
require __DIR__ . '/../includes/header.php';
?>

<div class="new-ticket-page">
    
    <!-- Page Heading -->
    <div class="mb-4">
        <a href="<?= BASE_URL ?>/tickets/index.php"
           class="text-decoration-none text-secondary small">
            <i class="bi bi-arrow-left"></i> Back to Tickets
        </a>

        <div class="mt-3">
            <h1 class="h3 fw-bold mb-1">Report a Problem</h1>
            <p class="text-secondary mb-0">
                Submit a new IT support request. Please provide complete details
                about the issue you are experiencing.
            </p>
        </div>
    </div>

    <!-- Validation Errors -->
    <?php if (!empty($errors)): ?>
        <div class="alert alert-danger" role="alert">
            <strong>Please check the following:</strong>
            <ul class="mb-0 mt-2">
                <?php foreach ($errors as $error): ?>
                    <li><?= e($error) ?></li>
                <?php endforeach; ?>
            </ul>
        </div>
    <?php endif; ?>

    <!-- Ticket Form -->
    <div class="card border-0 shadow-sm">
        <div class="card-header bg-white border-bottom py-3">
            <h2 class="h5 fw-semibold mb-0">
                <i class="bi bi-ticket-perforated me-2"></i>
                Ticket Information
            </h2>
        </div>

        <div class="card-body p-4">

            <form method="POST" action="">
                <?= csrf_field() ?>

                <!-- Ticket Title -->
                <div class="mb-4">
                    <label for="title" class="form-label fw-semibold">
                        Ticket Title <span class="text-danger">*</span>
                    </label>

                    <input
                        type="text"
                        class="form-control"
                        id="title"
                        name="title"
                        maxlength="255"
                        placeholder="e.g. Laptop won't turn on"
                        value="<?= e($title) ?>"
                        required
                    >

                    <div class="form-text">
                        Provide a short and clear title for your problem.
                    </div>
                </div>

                <!-- Description -->
                <div class="mb-4">
                    <label for="description" class="form-label fw-semibold">
                        Description <span class="text-danger">*</span>
                    </label>

                    <textarea
                        class="form-control"
                        id="description"
                        name="description"
                        rows="5"
                        placeholder="Describe the issue, including any error messages and what happened before the problem started."
                        required
                    ><?= e($description) ?></textarea>

                    <div class="form-text">
                        Include enough details to help the IT team understand your issue.
                    </div>
                </div>

                <div class="row g-3 mb-4">

                    <!-- Category -->
                    <div class="col-md-6">
                        <label for="category_id" class="form-label fw-semibold">
                            Category <span class="text-danger">*</span>
                        </label>

                        <select
                            class="form-select"
                            id="category_id"
                            name="category_id"
                            required
                        >
                            <option value="">Select a category</option>

                            <?php foreach ($categories as $category): ?>
                                <option
                                    value="<?= (int)$category['category_id'] ?>"
                                    <?= (string)$categoryId === (string)$category['category_id'] ? 'selected' : '' ?>
                                >
                                    <?= e($category['category_name']) ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>

                    <!-- Priority -->
                    <div class="col-md-6">
                        <label for="priority_id" class="form-label fw-semibold">
                            Priority <span class="text-danger">*</span>
                        </label>

                        <select
                            class="form-select"
                            id="priority_id"
                            name="priority_id"
                            required
                        >
                            <option value="">Select a priority</option>

                            <?php foreach ($priorities as $priority): ?>
                                <option
                                    value="<?= (int)$priority['priority_id'] ?>"
                                    <?= (string)$priorityId === (string)$priority['priority_id'] ? 'selected' : '' ?>
                                >
                                    <?= e($priority['priority_name']) ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>

                </div>

                <!-- Equipment -->
                <div class="mb-4">
                    <label for="equipment_id" class="form-label fw-semibold">
                        Related Equipment
                        <span class="text-secondary fw-normal">(Optional)</span>
                    </label>

                    <select
                        class="form-select"
                        id="equipment_id"
                        name="equipment_id"
                    >
                        <option value="">No specific equipment</option>

                        <?php foreach ($equipmentList as $equipment): ?>
                            <option
                                value="<?= (int)$equipment['equipment_id'] ?>"
                                <?= (string)$equipmentId === (string)$equipment['equipment_id'] ? 'selected' : '' ?>
                            >
                                <?= e(
                                    $equipment['equipment_type'] . ' - ' .
                                    $equipment['brand'] . ' ' .
                                    $equipment['model'] . ' (' .
                                    $equipment['serial_number'] . ')' .
                                    ($equipment['assigned_user_id'] === null ? ' — Shared' : '')
                                ) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>

                    <div class="form-text">
                        Shows non-retired equipment assigned to you and shared office equipment.
                    </div>
                </div>

                <hr class="my-4">

                <!-- Form Buttons -->
                <div class="d-flex flex-column flex-sm-row justify-content-end gap-2">

                    <a
                        href="<?= BASE_URL ?>/tickets/index.php"
                        class="btn btn-outline-secondary px-4"
                    >
                        Cancel
                    </a>

                    <button type="submit" class="btn btn-primary px-4">
                        <i class="bi bi-send me-2"></i>
                        Submit Ticket
                    </button>

                </div>

                <p class="text-secondary small mt-3 mb-0">
                    <span class="text-danger">*</span> Required fields
                </p>

            </form>
        </div>
    </div>
</div>

<?php require __DIR__ . '/../includes/footer.php'; ?>
