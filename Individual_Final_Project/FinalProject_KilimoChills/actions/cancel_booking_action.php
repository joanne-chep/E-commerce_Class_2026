<?php
/*
 * AI Contribution: 0%
 * Independent Contribution: 100%
 *
 * AI-assisted sections:
 *
 * Independently developed:
 * Vendor cancelling a request
 * I decided to do this part on my own because I already had a good understanding of how to cancel a request
 */
// Vendor cancels their own request before paying
require_once __DIR__ . "/../core/core.php";
require_once __DIR__ . "/../controller/BookingController.php";

require_login();

if ($_SERVER['REQUEST_METHOD'] === 'POST' && check_csrf()) {
    $controller = new BookingController();
    if ($controller->cancelByCustomer($_POST['booking_id'] ?? '', get_user_id())) {
        $_SESSION['success'] = "Storage request cancelled.";
    } else {
        $_SESSION['error'] = "This booking can no longer be cancelled.";
    }
}
redirect("../view/dashboard.php");
