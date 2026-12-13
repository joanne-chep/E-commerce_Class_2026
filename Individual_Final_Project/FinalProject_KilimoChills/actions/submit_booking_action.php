<?php
/*
 * AI Contribution: 2%
 * Independent Contribution: 98%
 *
 * AI-assisted sections:
 * Understanding the process of sending a cold storage request
 *
 * Independently developed:
 * Storage request
 */
// Vendor sends a cold storage request
require_once __DIR__ . "/../core/core.php";
require_once __DIR__ . "/../controller/BookingController.php";

require_login();

if ($_SERVER['REQUEST_METHOD'] !== 'POST' || !check_csrf()) {
    redirect("../view/storage.php");
}
if (is_staff()) {
    $_SESSION['error'] = "Staff accounts cannot book storage. Use a customer account.";
    redirect("../view/storage.php");
}

$controller = new BookingController();
$result = $controller->requestStorage(get_user_id(), $_POST);

if ($result['success']) {
    unset($_SESSION['old']);
    $_SESSION['success'] = "Storage request #" . $result['booking_id'] . " sent! We'll confirm a unit and price, so watch your email and dashboard.";
    redirect("../view/dashboard.php");
}
$_SESSION['old'] = $_POST;
$_SESSION['error'] = $result['error'];
redirect("../view/storage.php#request");
