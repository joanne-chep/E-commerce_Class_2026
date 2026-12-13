<?php
/*
 * AI Contribution: 7%
 * Independent Contribution: 93%
 *
 * AI-assisted sections:
 *Helped in debugging, checking workflow validation
 *
 * Independently developed:
 * Login flow from my lab
 * Email cleaning, new session ID, browser check, lockout message
 */
// Handles login, checks the details and starts the session
require_once __DIR__ . "/../core/core.php";
require_once __DIR__ . "/../controller/CustomerController.php";

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    redirect("../view/login.php");
}

if (!check_csrf()) {
    $_SESSION['error'] = "Your form expired. Please try again.";
    redirect("../view/login.php");
}

$email = normalize_email($_POST['customer_email'] ?? '');
$pass  = (string)($_POST['customer_pass'] ?? '');   // passwords are never trimmed or changed

if ($email === '' || $pass === '') {
    $_SESSION['error'] = "Please enter both your email address and password.";
    $_SESSION['prefill_email'] = $email;
    redirect("../view/login.php");
}
if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
    $_SESSION['error'] = "Please enter a valid email address.";
    $_SESSION['prefill_email'] = $email;
    redirect("../view/login.php");
}

$controller = new CustomerController();
$result = $controller->login($email, $pass, $_SERVER['REMOTE_ADDR'] ?? '');

if (isset($result['success']) && $result['success'] === true) {
    // New session ID on login so an old one can't be reused
    session_regenerate_id(true);
    $_SESSION['kc_customer_id']    = $result['customer']['customer_id'];
    $_SESSION['kc_customer_name']  = $result['customer']['customer_name'];
    $_SESSION['kc_customer_email'] = $result['customer']['customer_email'];
    $_SESSION['kc_user_role']      = $result['customer']['user_role'];
    $_SESSION['kc_last_activity']  = time();
    $_SESSION['kc_browser']        = browser_fingerprint();
    $_SESSION['kc_pass_sig']       = hash('sha256', $result['customer']['customer_pass']);

    // Staff go to the admin dashboard, customers to theirs
    // or back to the package they were applying for
    if (in_array((int)$result['customer']['user_role'], [ROLE_ADMIN, ROLE_MANAGER], true)) {
        $next = "../view/admin/dashboard.php";
    } else {
        $next = $_SESSION['kc_after_login'] ?? "../view/dashboard.php";
    }
    unset($_SESSION['kc_after_login']);
    redirect($next);
} else {
    $_SESSION['error'] = $result['error'] ?? "Invalid email or password.";
    $_SESSION['prefill_email'] = $email;
    redirect("../view/login.php");
}
