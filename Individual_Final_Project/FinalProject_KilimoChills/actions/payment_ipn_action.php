<?php
/*
 * AI Contribution: 2%
 * Independent Contribution: 98%
 *
 * AI-assisted sections:
 * helped in basic understanding of the Paystack webhook and signature verification
 *
 * Independently developed:
 * Paystack webhook with signature check
 * Added the webhook address in Paystack
 */
// Paystack calls this address when a payment succeeds
// so it is saved even if the customer closes the page
require_once __DIR__ . "/../core/core.php";
require_once __DIR__ . "/../controller/OrderController.php";

$raw = file_get_contents('php://input');
$signature = $_SERVER['HTTP_X_PAYSTACK_SIGNATURE'] ?? '';

// Only Paystack can sign this, it knows the secret key
if ($_SERVER['REQUEST_METHOD'] !== 'POST' || !Paystack::validSignature($raw, $signature)) {
    http_response_code(401);
    exit();
}

$event = json_decode($raw, true);
$reference = $event['data']['reference'] ?? '';

if (($event['event'] ?? '') === 'charge.success' && preg_match('/^[A-Za-z0-9\-]{1,60}$/', $reference)) {
    try {
        // Checked again with Paystack before saving
        (new OrderController())->confirmPayment($reference);
    } catch (Exception $e) {
        error_log("KilimoChills webhook failed: " . $e->getMessage());
        http_response_code(500);
        exit();
    }
}
http_response_code(200);
