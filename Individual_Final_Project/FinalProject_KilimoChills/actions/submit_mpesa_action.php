<?php
/*
 * AI Contribution: 8%
 * Independent Contribution: 92%
 *
 * AI-assisted sections:
 * I used AI to understand if M-pesa could be used to pay for storage requests and how to implement it.
 * I also used AI to understand how to save the M-Pesa code and phone number in the database.
 *
 * Independently developed:
 * I implemented the M-Pesa payment system for storage requests, allowing customers to submit their M-Pesa code and phone number after making a payment.
 * I also ensured that the submitted information is saved in the database for verification purposes.
 * This part will only be implemented when the business gets a Till or Paybill number, which is currently not available.
 * I identified that working with M-Pesa is a bit tricky and requires a lot of testing. 
 * This is because of the need to check the M-Pesa statement to confirm the payment, which is not as straightforward as other payment methods.
 */
// Customer sends the M-Pesa code after paying to the KilimoChills Till / Paybill
require_once __DIR__ . "/../core/core.php";
require_once __DIR__ . "/../controller/OrderController.php";

require_login();

$type = $_POST['type'] ?? '';
$id = isset($_POST['id']) ? (int)$_POST['id'] : 0;

if ($_SERVER['REQUEST_METHOD'] !== 'POST' || !check_csrf()) {
    redirect("../view/dashboard.php");
}

$result = (new OrderController())->submitMpesaCode(get_user_id(), $type, $id, $_POST['mpesa_code'] ?? '', $_POST['mpesa_phone'] ?? '');

if ($result['success']) {
    $_SESSION['success'] = "Thank you! We received your M-Pesa code and will send your receipt once it is confirmed.";
    redirect("../view/dashboard.php#payments");
}
$_SESSION['error'] = $result['error'];
$_SESSION['old'] = ['mpesa_code' => clean_text($_POST['mpesa_code'] ?? ''), 'mpesa_phone' => clean_text($_POST['mpesa_phone'] ?? '')];
redirect("../view/payment.php?type=" . urlencode($type) . "&id=" . $id);
