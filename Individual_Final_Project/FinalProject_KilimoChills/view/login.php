<?php
/*
 * AI Contribution: 7%
 * Independent Contribution: 93%
 *
 * AI-assisted sections:
 * Helped in debugging, checking workflow validation
 * Helped in connecting to login_action.php and login_action.php to the controller
 *
 * Independently developed:
 * Email filled in after registering
 * Login codes from my lab helped build a foundation for securing the system
 */
// Login page for everyone
require_once __DIR__ . "/../core/core.php";

if (is_logged_in()) {
    redirect(is_staff() ? "admin/dashboard.php" : "dashboard.php");
}

// ?next=storage / franchise: where to go after logging in
$nextPages = ['storage' => "../view/storage.php#request", 'franchise' => "../view/franchise.php"];
if (isset($_GET['next'], $nextPages[$_GET['next']])) {
    $_SESSION['kc_after_login'] = $nextPages[$_GET['next']];
}

// Email to show again after registering or after a wrong password
$prefillEmail = $_SESSION['prefill_email'] ?? '';
unset($_SESSION['prefill_email']);

$pageTitle = "Log in";
require_once __DIR__ . "/layout/header.php";
?>

<main class="auth-split">
    <?php
    $authTitle = "Welcome back to KilimoChills";
    $authPoints = ["Track your storage bookings and payments", "Follow your franchise application step by step", "Download and print your receipts any time"];
    require __DIR__ . "/layout/auth_panel.php";
    ?>
    <section class="auth-form-side">
    <div class="auth-card">
        <div class="auth-head">
            <h1>Log in</h1>
            <p>Enter the email and password you registered with.</p>
        </div>

        <?php show_flash(); ?>

        <form action="../actions/login_action.php" method="POST" class="no-stars" data-validate novalidate>
            <?php echo csrf_field(); ?>
            <div class="form-group">
                <label for="customer_email">Email address</label>
                <input type="email" id="customer_email" name="customer_email" required maxlength="100" autocomplete="email" value="<?php echo e($prefillEmail); ?>">
                <div class="field-error" data-for="customer_email"></div>
            </div>
            <div class="form-group">
                <label for="customer_pass">Password</label>
                <input type="password" id="customer_pass" name="customer_pass" required autocomplete="current-password">
                <div class="field-error" data-for="customer_pass"></div>
            </div>
            <button type="submit" class="btn btn-primary btn-block" data-loading="Logging in...">Log in</button>
        </form>

        <div class="auth-foot">New to KilimoChills? <a href="register.php">Create an account</a></div>
    </div>
    </section>
</main>

<?php require_once __DIR__ . "/layout/footer.php"; ?>
