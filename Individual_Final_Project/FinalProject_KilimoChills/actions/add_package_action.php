<?php
/*
 * AI Contribution: 0%
 * Independent Contribution: 100%
 *
 * AI-assisted sections:
 *
 * Independently developed:
 * Package form with image upload
 * Based on my lab's add product action
 * I already knew how this worked from the labs, so I decided to do this part on my own
 */
// Admin adds a franchise package, the image is optional
require_once __DIR__ . "/../core/core.php";
require_once __DIR__ . "/../controller/PackageController.php";

require_admin();

if ($_SERVER['REQUEST_METHOD'] !== 'POST' || !check_csrf()) {
    redirect("../view/admin/package.php");
}

[$filename, $uploadError] = save_package_image('package_image');
if ($uploadError) {
    $_SESSION['error'] = $uploadError;
    redirect("../view/admin/package.php");
}

$controller = new PackageController();
$result = $controller->addPackage([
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
    $_SESSION['success'] = "Package added successfully.";
} else {
    $_SESSION['error'] = "Failed to add package. Check that title, tier, price, capacity and description are filled in.";
}
redirect("../view/admin/package.php");
