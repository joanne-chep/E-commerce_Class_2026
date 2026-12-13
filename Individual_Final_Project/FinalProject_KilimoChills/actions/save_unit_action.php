<?php
/*
 * AI Contribution: 2%
 * Independent Contribution: 98%
 *
 * AI-assisted sections:
 * AI assisted in understanding how to save a storage unit and its location note
 * Independently developed:
 * Saving a storage unit and its location note
 */
// Admin or site manager can add or update a cold storage unit
require_once __DIR__ . "/../core/core.php";
require_once __DIR__ . "/../controller/BookingController.php";

require_staff();

if ($_SERVER['REQUEST_METHOD'] !== 'POST' || !check_csrf()) {
    redirect("../view/admin/units.php");
}

$controller = new BookingController();
$id = $_POST['unit_id'] ?? '';
$result = $controller->saveUnit($id, $_POST);
if ($result['success']) {
    $_SESSION['success'] = $id ? "Unit updated." : "Unit added.";
    redirect("../view/admin/units.php");
}
$_SESSION['error'] = $result['error'];
redirect("../view/admin/units.php" . ($id ? "?edit_id=" . (int)$id : ""));
