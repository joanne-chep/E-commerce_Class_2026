<?php
/*
 * AI Contribution: 10%
 * Independent Contribution: 90%
 *
 * AI-assisted sections:
 *I still needed to understand how to verify an M-Pesa code, so I asked for help and guidance on how to do it
 * Helpeed with the initial code structure and logic for verifying an M-Pesa code
 *
 * Independently developed:
 * Admin confirming an M-Pesa code
 * Kept for when the business gets a Till
 */
// Admin confirms or rejects an M-Pesa code after checking the M-Pesa statement
require_once __DIR__ . "/../core/core.php";
require_once __DIR__ . "/../controller/OrderController.php";

require_admin();

if ($_SERVER['REQUEST_METHOD'] !== 'POST' || !check_csrf()) {
    redirect("../view/admin/orders.php");
}

$result = (new OrderController())->verifyMpesaPayment($_POST['pay_id'] ?? '', $_POST['decision'] ?? '', $_POST['review_note'] ?? '', get_user_id());

if ($result['success']) {
    $_SESSION['success'] = $result['message'];
} else {
    $_SESSION['error'] = $result['error'];
}
redirect("../view/admin/orders.php?status=awaiting_verification");
