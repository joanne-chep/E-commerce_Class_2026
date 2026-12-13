<?php
/*
 * AI Contribution: 0%
 * Independent Contribution: 100%
 *
 * Independently developed:
 * Package edit form
 * Based on my lab's update product action
 * This was easy to build because of the understanding I already had from the labs
 */
// Admin updates a franchise package
require_once __DIR__ . "/../core/core.php";
require_once __DIR__ . "/../controller/PackageController.php";

require_admin();

if ($_SERVER['REQUEST_METHOD'] !== 'POST' || !check_csrf()) {
    redirect("../view/admin/package.php");
}

$id = $_POST['package_id'] ?? '';

// Keep the old image unless a new one was chosen
$filename = isset($_POST['old_image']) ? basename($_POST['old_image']) : '';
[$newFilename, $uploadError] = save_package_image('package_image');
if ($uploadError) {
    $_SESSION['error'] = $uploadError;
    redirect("../view/admin/package.php?edit_id=" . (int)$id);
}
if ($newFilename) {
    $filename = $newFilename;
}

$controller = new PackageController();
$result = $controller->updatePackage($id, [
    'title'        => $_POST['package_title'] ?? '',
    'tier'         => $_POST['package_tier'] ?? '',
    'price'        => $_POST['package_price'] ?? '',
    'unit_cost'    => $_POST['unit_cost'] ?? 0,
    'royalty'      => $_POST['royalty_percent'] ?? 0,
    'capacity'     => $_POST['package_capacity'] ?? '',
    'desc'         => $_POST['package_desc'] ?? '',
    'benefits'     => $_POST['package_benefits'] ?? '',
    'requirements' => $_POST['package_requirements'] ?? '',
    'training'     => $_POST['package_training'] ?? '',
    'support'      => $_POST['package_support'] ?? '',
    'keywords'     => $_POST['package_keywords'] ?? '',
    'image'        => $filename,
    'is_active'    => $_POST['is_active'] ?? 0,
]);

if ($result) {
    $_SESSION['success'] = "Package updated successfully.";
    redirect("../view/admin/package.php");
}
$_SESSION['error'] = "Failed to update package.";
redirect("../view/admin/package.php?edit_id=" . (int)$id);
