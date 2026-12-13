<?php
/*
 * AI Contribution: 5%
 * Independent Contribution: 95%
 *
 * AI-assisted sections:
 * Heled in checking the workflow of the application submission
 * Ensuring that no staff account can submit an application
 * This is even after the admin upgraded a user to staff, they can't apply for a franchise
 *
 * Independently developed:
 *Passing files and phone to the controller
 *Staff accounts can't apply
 *Decided staff can't apply for a franchise
 */
// Customer submits a franchise application
require_once __DIR__ . "/../core/core.php";
require_once __DIR__ . "/../controller/ApplicationController.php";
require_once __DIR__ . "/../controller/CustomerController.php";

require_login();

$package_id = isset($_POST['package_id']) ? (int)$_POST['package_id'] : 0;

if ($_SERVER['REQUEST_METHOD'] !== 'POST' || !check_csrf()) {
    redirect("../view/franchise.php");
}

if (is_staff()) {
    $_SESSION['error'] = "Staff accounts can't apply for a franchise. Please use a separate customer account.";
    redirect("../view/single_package.php?pkg_id=" . $package_id);
}

$controller = new ApplicationController();
// Referees can't use the applicant's own number
$me = (new CustomerController())->getCustomerById(get_user_id());
$result = $controller->submitApplication(get_user_id(), $package_id, $_POST, $me['customer_contact'] ?? '');

if ($result['success']) {
    unset($_SESSION['old']);
    $_SESSION['success'] = "Application submitted! We will review it and update its status on your dashboard.";
    redirect("../view/dashboard.php");
}

$_SESSION['old'] = $_POST;
$_SESSION['error'] = $result['error'] . " For your security, please attach your documents again.";
redirect("../view/apply.php?pkg_id=" . $package_id);
