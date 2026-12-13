<?php
/*
 * AI Contribution: 5%
 * Independent Contribution: 95%
 *
 * AI-assisted sections:
 * Helped in understanding how to keep typed values and field errors after a failed form
 *
 * Independently developed:
 * Register flow from my lab
 * No automatic login after registering
 * Keeping typed values and field errors after a failed form
 */
// Handles the registration form
// Registering does not log the user in, logging in is needed after account creation
require_once __DIR__ . "/../core/core.php";
require_once __DIR__ . "/../controller/CustomerController.php";

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    redirect("../view/register.php");
}

if (!check_csrf()) {
    $_SESSION['error'] = "Your form expired. Please try again.";
    redirect("../view/register.php");
}

$controller = new CustomerController();
$result = $controller->register($_POST);

if ($result['success']) {
    unset($_SESSION['old'], $_SESSION['field_errors']);
    $_SESSION['success'] = "Your account has been created. Please log in to continue.";
    $_SESSION['prefill_email'] = $result['data']['email'];
    redirect("../view/login.php");
}

// Keep what was typed (not the password) and the errors for each field
$_SESSION['old'] = [
    'name'         => $result['data']['name'] ?? '',
    'email'        => $result['data']['email'] ?? '',
    'contact'      => $result['data']['contact_raw'] ?? '',
    'city_id'      => (string)($_POST['city_id'] ?? ''),
    'market_id'    => (string)($_POST['market_id'] ?? ''),
    'type'         => $_POST['account_type'] ?? '',
    'agree_terms'  => ($_POST['agree_terms'] ?? '') === '1',
];
$_SESSION['field_errors'] = $result['errors'];
$_SESSION['error'] = count($result['errors']) > 1
    ? "Please fix the highlighted fields below."
    : $result['error'];
redirect("../view/register.php");
