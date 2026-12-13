<?php
/*
 * AI Contribution: 10%
 * Independent Contribution: 90%
 *
 * AI-assisted sections:
 *For additional features I cosulted AI to help me understand how to open uploaded documents for the admin or owner only
 * Which was happening outside the application itself
 *
 * Independently developed:
 * Opening uploaded documents for the admin or owner only
 */
// Opens an uploaded application document
// only for admins or the applicant who uploaded it
require_once __DIR__ . "/../core/core.php";
require_once __DIR__ . "/../controller/ApplicationController.php";

require_login();

$doc = (new ApplicationController())->getDocumentById($_GET['doc_id'] ?? '');

if (!$doc || (!is_admin() && (int)$doc['customer_id'] !== (int)get_user_id())) {
    $_SESSION['error'] = "That document is not available.";
    redirect(is_admin() ? "../view/admin/applications.php" : "../view/dashboard.php");
}

$path = __DIR__ . "/../uploads/applications/" . basename($doc['stored_name']);
if (!is_file($path)) {
    $_SESSION['error'] = "That document file is missing.";
    redirect(is_admin() ? "../view/admin/applications.php?view=" . (int)$doc['application_id'] : "../view/dashboard.php");
}

// Show the file in the browser
ob_end_clean();
header("Content-Type: " . $doc['mime_type']);
header("Content-Length: " . filesize($path));
header('Content-Disposition: inline; filename="' . preg_replace('/[^A-Za-z0-9._-]/', '_', $doc['original_name']) . '"');
readfile($path);
exit();
