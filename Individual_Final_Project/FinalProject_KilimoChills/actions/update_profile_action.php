<?php
/*
 * AI Contribution: 0%
 * Independent Contribution: 100%
 *
 * Independently developed:
 * - Asked for a profile page so users can edit their names
 * Used the foundation knowledge from webtech and the team projects
 */
// Saves the My profile page: details or a new password
require_once __DIR__ . "/../core/core.php";
require_once __DIR__ . "/../controller/CustomerController.php";

require_login();

if ($_SERVER['REQUEST_METHOD'] !== 'POST' || !check_csrf()) {
    redirect("../view/profile.php");
}

$controller = new CustomerController();

if (($_POST['do'] ?? '') === 'password') {
    $result = $controller->changePassword(get_user_id(), $_POST['current_pass'] ?? '', $_POST['new_pass'] ?? '', $_POST['confirm_pass'] ?? '');
    if ($result['success']) {
        // New session ID after a password change
        session_regenerate_id(true);
        // This browser stays in, other browsers are logged out
        unset($_SESSION['kc_pass_sig']);
        $_SESSION['success'] = "Your password has been changed. Any other device that was logged in has been logged out.";
    } else {
        $_SESSION['field_errors'] = $result['errors'];
        $_SESSION['error'] = $result['error'];
    }
    redirect("../view/profile.php");
}

$result = $controller->updateProfile(get_user_id(), $_POST);
if ($result['success']) {
    $_SESSION['kc_customer_name'] = $result['name'];
    $_SESSION['success'] = "Your details have been saved.";
} else {
    $_SESSION['old'] = [
        'customer_name'    => clean_text($_POST['customer_name'] ?? ''),
        'customer_contact' => clean_text($_POST['customer_contact'] ?? ''),
        'city_id'          => (string)($_POST['city_id'] ?? ''),
        'market_id'        => (string)($_POST['market_id'] ?? ''),
    ];
    $_SESSION['field_errors'] = $result['errors'];
    $_SESSION['error'] = count($result['errors']) > 1 ? "Please fix the highlighted fields below." : $result['error'];
}
redirect("../view/profile.php");
