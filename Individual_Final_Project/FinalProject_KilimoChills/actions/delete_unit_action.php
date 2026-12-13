<?php
/*
 * AI Contribution: 2%
 * Independent Contribution: 98%
 *
 * AI-assisted sections:
 * Ideation on how to delete or retire a unit
 *
 * Independently developed:
 * Deleting or retiring a unit
 * Asked for a way to remove units
 */
// Removes a unit, a unit with bookings is retired instead so its records stay
require_once __DIR__ . "/../core/core.php";
require_once __DIR__ . "/../controller/BookingController.php";

require_staff();

if ($_SERVER['REQUEST_METHOD'] !== 'POST' || !check_csrf()) {
    redirect("../view/admin/units.php");
}

$result = (new BookingController())->removeUnit($_POST['unit_id'] ?? '');

if ($result === 'deleted') {
    $_SESSION['success'] = "Unit removed.";
} elseif ($result === 'retired') {
    $_SESSION['success'] = "This unit already has bookings, so it was retired instead of deleted. It no longer takes bookings, and its records are kept.";
} else {
    $_SESSION['error'] = "The unit could not be removed.";
}
redirect("../view/admin/units.php");
