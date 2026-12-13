<?php
/*
 * AI Contribution: 2%
 * Independent Contribution: 98%
 *
 * AI-assisted sections:
 *
 *
 * Independently developed:
 * Adding cities, adding and hiding markets
 * Ensured that the submitted information is saved in the database for verification purposes
 */
// Admin can add or update a market/ add or hide a city
require_once __DIR__ . "/../core/core.php";
require_once __DIR__ . "/../controller/LocationController.php";

require_staff();

if ($_SERVER['REQUEST_METHOD'] !== 'POST' || !check_csrf()) {
    redirect("../view/admin/markets.php");
}

$controller = new LocationController();
$do = $_POST['do'] ?? '';

if ($do === 'add_city') {
    $result = $controller->addCity($_POST['city_name'] ?? '');
} elseif ($do === 'toggle_city') {
    $ok = $controller->setCityActive($_POST['city_id'] ?? '', !empty($_POST['active']));
    $result = $ok ? ['success' => true, 'message' => "City updated."] : ['success' => false, 'error' => "The city could not be updated."];
} else {
    $result = $controller->saveMarket($_POST['market_id'] ?? '', $_POST['city_id'] ?? '', $_POST['market_name'] ?? '', !empty($_POST['is_active']));
}

if ($result['success']) {
    $_SESSION['success'] = $result['message'];
    redirect("../view/admin/markets.php");
}
$_SESSION['error'] = $result['error'];
redirect("../view/admin/markets.php" . (!empty($_POST['market_id']) ? "?edit_id=" . (int)$_POST['market_id'] : ""));
