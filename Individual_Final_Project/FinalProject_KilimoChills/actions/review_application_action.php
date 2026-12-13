<?php
/*
 * AI Contribution: 4%
 * Independent Contribution: 96%
 *
 * AI-assisted sections:
 *I used AI to help me understand how to save the admin decision and checklist
 * Independently developed:
 * Saving the admin decision and checklist
 */
// Admin approves, rejects or asks for more information on an application
require_once __DIR__ . "/../core/core.php";
require_once __DIR__ . "/../controller/ApplicationController.php";

require_admin();

if ($_SERVER['REQUEST_METHOD'] !== 'POST' || !check_csrf()) {
    redirect("../view/admin/applications.php");
}

$application_id = $_POST['application_id'] ?? '';
$status = $_POST['app_status'] ?? '';
$note = $_POST['admin_note'] ?? '';

$controller = new ApplicationController();
$result = $controller->reviewApplication($application_id, $status, $note, $_POST['checks'] ?? [], get_user_id());

if ($result['success']) {
    $_SESSION['success'] = "Application #" . (int)$application_id . " updated to: " . status_label($status) . ".";
} else {
    $_SESSION['error'] = $result['error'];
}
redirect("../view/admin/applications.php?view=" . (int)$application_id);
