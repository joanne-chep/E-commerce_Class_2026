<?php
/*
 * AI Contribution: 5%
 * Independent Contribution: 95%
 *
 * AI-assisted sections:
 *Assisted with implementing the idea or retiring packages with applications instead of deleting them
 *
 * Independently developed:
 * Based on my lab's delete product action
 * Hiding packages that already have applications
 */
// Admin removes a package, one with applications is hidden instead
require_once __DIR__ . "/../core/core.php";
require_once __DIR__ . "/../controller/PackageController.php";

require_admin();

if ($_SERVER['REQUEST_METHOD'] !== 'POST' || !check_csrf()) {
    redirect("../view/admin/package.php");
}

$controller = new PackageController();
$result = $controller->deletePackage($_POST['package_id'] ?? '');

if ($result === 'deleted') {
    $_SESSION['success'] = "Package removed.";
} elseif ($result === 'hidden') {
    $_SESSION['success'] = "This package already has applications, so it was hidden from the website instead of deleted.";
} else {
    $_SESSION['error'] = "Failed to remove package.";
}
redirect("../view/admin/package.php");
