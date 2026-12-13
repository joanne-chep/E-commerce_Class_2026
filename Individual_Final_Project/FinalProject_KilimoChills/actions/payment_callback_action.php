<?php
/*
 * AI Contribution: 2%
 * Independent Contribution: 98%
 *
 * AI-assisted sections:
 *Payment workflow with Paystack, ideation on how to handle the return page
 *
 * Independently developed:
 * Paystack return page
 * Tested card and M-Pesa payments and cancelling
 */
// Paystack sends the customer back here after paying or cancelling
// the payment is checked with Paystack before any receipt is shown
require_once __DIR__ . "/../core/core.php";
require_once __DIR__ . "/../controller/OrderController.php";

$reference = trim($_GET['reference'] ?? ($_GET['trxref'] ?? ''));

if ($reference === '' || !preg_match('/^[A-Za-z0-9\-]{1,60}$/', $reference)) {
    $_SESSION['error'] = "Missing payment details from Paystack.";
    redirect("../view/payment_failed.php");
}

try {
    $pay = (new OrderController())->confirmPayment($reference);
} catch (Exception $e) {
    error_log("KilimoChills payment confirmation failed: " . $e->getMessage());
    $_SESSION['error'] = "We couldn't confirm your payment yet. If money left your account, it will be confirmed automatically. Check your dashboard shortly.";
    redirect("../view/payment_failed.php");
}

if ($pay && $pay['pay_status'] === 'completed') {
    redirect("../view/payment_success.php?pay_id=" . (int)$pay['pay_id']);
}

$type = $pay['payment_for'] ?? '';
$id = $pay ? (int)($pay['application_id'] ?: $pay['booking_id']) : 0;
$_SESSION['error'] = $pay && $pay['pay_status'] === 'pending'
    ? "Your payment has not been completed yet. If you approved it on your phone, wait a minute and check your dashboard."
    : "The payment was cancelled or did not go through. Nothing was charged.";
redirect("../view/payment_failed.php?type=" . urlencode($type) . "&id=" . $id);
