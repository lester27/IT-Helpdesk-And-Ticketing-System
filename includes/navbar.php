<?php
/**
 * includes/navbar.php — role-aware navigation
 * Navbar consistency update
 *
 * Menu by role:
 * Employee   : Dashboard, Tickets, New Ticket
 * Technician : Dashboard, Tickets, Equipment
 * Admin      : Dashboard, Tickets, Equipment, Users, Departments, Reports
 */

$u = current_user();

if (!function_exists('nav_active')) {
    function nav_active(string $target, array $except = []): string {
        $script = str_replace('\\', '/', $_SERVER['SCRIPT_NAME']);

        if (substr($target, -1) === '/') {
            $match = basename(dirname($script)) === trim($target, '/')
                  && !in_array(basename($script), $except, true);
        } else {
            $match = substr($script, -(strlen($target) + 1)) === '/' . $target;
        }

        return $match ? ' active' : '';
    }
}
?>

<nav class="navbar navbar-expand-lg navbar-dark">
    <div class="container">

        <!-- Logo and IT Helpdesk -->
        <a class="navbar-brand d-flex align-items-center"
           href="<?= BASE_URL ?>/dashboard.php">

            <img
                src="<?= BASE_URL ?>/assets/images/logo2.png"
                alt="IT Helpdesk Logo"
                class="navbar-logo"
            >

            <span>IT Helpdesk</span>
        </a>

        <!-- Mobile username: visible even when collapsed -->
        <span class="navbar-mobile-user">
            <?= e($u['full_name']) ?>
        </span>

        <!-- Hamburger button -->
        <button class="navbar-toggler"
                type="button"
                data-bs-toggle="collapse"
                data-bs-target="#mainNav"
                aria-controls="mainNav"
                aria-expanded="false"
                aria-label="Toggle navigation">

            <span class="navbar-toggler-icon"></span>
        </button>

        <!-- Collapsible navigation -->
        <div class="collapse navbar-collapse" id="mainNav">

            <ul class="navbar-nav me-auto">

                <li class="nav-item">
                    <a class="nav-link<?= nav_active('dashboard.php') ?>"
                       href="<?= BASE_URL ?>/dashboard.php">
                        Dashboard
                    </a>
                </li>

                <li class="nav-item">
                    <a class="nav-link<?= nav_active('tickets/', ['create.php']) ?>"
                       href="<?= BASE_URL ?>/tickets/index.php">
                        Tickets
                    </a>
                </li>

                <?php if (has_role('Employee')): ?>
                    <li class="nav-item">
                        <a class="nav-link<?= nav_active('tickets/create.php') ?>"
                           href="<?= BASE_URL ?>/tickets/create.php">
                            New Ticket
                        </a>
                    </li>
                <?php endif; ?>

                <?php if (has_role('Technician', 'Admin')): ?>
                    <li class="nav-item">
                        <a class="nav-link<?= nav_active('equipment/') ?>"
                           href="<?= BASE_URL ?>/equipment/index.php">
                            Equipment
                        </a>
                    </li>
                <?php endif; ?>

                <?php if (has_role('Admin')): ?>

                    <li class="nav-item">
                        <a class="nav-link<?= nav_active('users/') ?>"
                           href="<?= BASE_URL ?>/users/index.php">
                            Users
                        </a>
                    </li>

                    <li class="nav-item">
                        <a class="nav-link<?= nav_active('departments/') ?>"
                           href="<?= BASE_URL ?>/departments/index.php">
                            Departments
                        </a>
                    </li>

                    <li class="nav-item">
                        <a class="nav-link<?= nav_active('reports/') ?>"
                           href="<?= BASE_URL ?>/reports/index.php">
                            Reports
                        </a>
                    </li>

                <?php endif; ?>

            </ul>

            <!-- User information and logout -->
            <div class="navbar-user-section">

                <div class="navbar-user-info">

                    <span class="navbar-user-name">
                        <?= e($u['full_name']) ?>
                    </span>

                    <span class="badge navbar-user-role">
                        <?= e($u['role']) ?>
                    </span>

                </div>

                <button type="button"
                        class="btn btn-outline-light btn-sm navbar-theme-toggle"
                        id="themeToggle"
                        aria-label="Switch to dark mode"
                        aria-pressed="false"
                        title="Switch to dark mode">
                    <i class="bi bi-moon-stars" id="themeToggleIcon" aria-hidden="true"></i>
                    <span class="d-lg-none ms-1" id="themeToggleLabel">Dark Mode</span>
                </button>

                <a class="btn btn-outline-light btn-sm navbar-logout"
                   href="<?= BASE_URL ?>/logout.php">

                    <i class="bi bi-box-arrow-right me-1"></i>
                    Logout

                </a>

            </div>

        </div>
    </div>
</nav>
