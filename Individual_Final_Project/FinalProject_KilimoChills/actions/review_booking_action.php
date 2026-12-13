<?php
/*
 * AI Contribution: 0%
 * Independent Contribution: 100%
 *
 * AI-assisted sections:
 *
 * Independently developed:
 * Staff confirm or decline a request
 * Built some foundation from webtech class
 */
// Staff confirm, decline or reopen a storage request
require_once __DIR__ . "/../core/core.php";
require_once __DIR__ . "/../controller/BookingController.php";

require_staff();

if ($_SERVER['REQUEST_METHOD'] !== 'POST' || !check_csrf()) {
    redirect("../view/admin/bookings.php");
}

$id = (int)($_POST['booking_id'] ?? 0);
$controller = new BookingController();
$result = $controller->reviewBooking($id, $_POST['booking_status'] ?? '', $_POST['unit_id'] ?? '', $_POST['staff_note'] ?? '');

if ($result['success']) {
    $_SESSION['success'] = "Booking #$id updated: " . status_label($_POST['booking_status']) . ". The vendor has been emailed.";
} else {
    $_SESSION['error'] = $result['error'];
}
redirect("../view/admin/bookings.php?view=" . $id);
