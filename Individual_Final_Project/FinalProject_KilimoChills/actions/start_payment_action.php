<?php
/*
 * AI Contribution: 2%
 * Independent Contribution: 98%
 *
 * AI-assisted sections:
 *Helped making a connection to other code files with the controller and core files
 *
 * Independently developed:
 * Starting a Paystack payment
 * Set up the Paystack account and test keys
 */
// Customer clicked Pay, start the Paystack payment and send them to Paystack's page
require_once __DIR__ . "/../core/core.php";
require_once __DIR__ . "/../controller/OrderController.php";

require_login();

$type = $_POST['type'] ?? '';
$id = isset($_POST['id']) ? (int)$_POST['id'] : 0;

if ($_SERVER['REQUEST_METHOD'] !== 'POST' || !check_csrf()) {
    redirect("../view/dashboard.php");
}

$controller = new OrderController();
$result = $controller->startPayment(get_user_id(), $type, $id);

if ($result['success']) {
    redirect($result['redirect_url']);
}
$_SESSION['error'] = $result['error'];
redirect("../view/payment.php?type=" . urlencode($type) . "&id=" . $id);
