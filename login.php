<?php
/**
 * login.php — login form
 * OWNER: Lauren (page design) · Harold (login logic)
 */

require_once __DIR__ . '/includes/auth.php';

if (is_logged_in()) {
    redirect(BASE_URL . '/dashboard.php');
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();

    if (attempt_login(trim($_POST['username'] ?? ''), $_POST['password'] ?? '')) {
        redirect(BASE_URL . '/dashboard.php');
    }

    flash('danger', 'Invalid username or password.');
    redirect(BASE_URL . '/login.php');
}

$pageTitle = 'Login';
require __DIR__ . '/includes/header.php';
?>

<!-- ===== RESPONSIVE IT HELPDESK LOGIN ===== -->

<div class="login-page">

    <div class="login-card row g-0">

        <!-- LEFT PANEL: LOGO AND SYSTEM NAME -->
        <div class="col-12 col-md-5 login-brand">

            <div class="login-brand-content">

                <img
                    src="<?= BASE_URL ?>/assets/images/logo.png"
                    alt="IT Helpdesk Logo"
                    class="login-logo"
                >

                <h2 class="login-brand-title">
                    IT HELPDESK
                </h2>

            </div>

        </div>

        <!-- RIGHT PANEL: LOGIN FORM -->
        <div class="col-12 col-md-7 login-form-panel">

            <div class="login-content">

                <p class="login-subtitle">
                    Sign in to access the IT Helpdesk System.
                </p>

                <form method="post">

                    <?= csrf_field() ?>

                    <!-- USERNAME -->
                    <div class="mb-4">

                        <label for="username" class="login-label">
                            Username
                        </label>

                        <input
                            type="text"
                            class="form-control login-input"
                            id="username"
                            name="username"
                            placeholder="Enter your username"
                            autocomplete="username"
                            required
                            autofocus
                        >

                    </div>

                    <!-- PASSWORD -->
                    <div class="mb-3">

                        <label for="password" class="login-label">
                            Password
                        </label>

                        <div class="password-wrapper">

                            <input
                                type="password"
                                class="form-control login-input"
                                id="password"
                                name="password"
                                placeholder="Enter your password"
                                autocomplete="current-password"
                                required
                            >

                            <button
                                type="button"
                                class="password-toggle"
                                id="togglePassword"
                                aria-label="Show password"
                                title="Show password"
                            >
                                <i class="bi bi-eye" id="togglePasswordIcon"></i>
                            </button>

                        </div>

                    </div>

                    <!-- FORGOT PASSWORD -->
                    <div class="forgot-password-container">

                        <a
                            href="<?= BASE_URL ?>/forgot-password.php"
                            class="forgot-password-link"
                        >
                            Forgot Password?
                        </a>

                    </div>

                    <!-- SIGN IN BUTTON -->
                    <div class="login-button-container">

                        <button
                            type="submit"
                            class="btn login-button"
                        >
                            Sign In
                        </button>

                    </div>

                </form>

            </div>

        </div>

    </div>

</div>

<!-- SHOW / HIDE PASSWORD SCRIPT -->
<script>
document.addEventListener('DOMContentLoaded', function () {

    const passwordInput = document.getElementById('password');
    const toggleButton = document.getElementById('togglePassword');
    const toggleIcon = document.getElementById('togglePasswordIcon');

    toggleButton.addEventListener('click', function () {

        if (passwordInput.type === 'password') {

            passwordInput.type = 'text';

            toggleIcon.classList.remove('bi-eye');
            toggleIcon.classList.add('bi-eye-slash');

            toggleButton.setAttribute('aria-label', 'Hide password');
            toggleButton.setAttribute('title', 'Hide password');

        } else {

            passwordInput.type = 'password';

            toggleIcon.classList.remove('bi-eye-slash');
            toggleIcon.classList.add('bi-eye');

            toggleButton.setAttribute('aria-label', 'Show password');
            toggleButton.setAttribute('title', 'Show password');

        }

    });

});
</script>

<?php require __DIR__ . '/includes/footer.php'; ?>
