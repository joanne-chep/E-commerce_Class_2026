<?php
/*
 * AI Contribution: 2%
 * Independent Contribution: 98%
 *
 * AI-assisted sections:
 * Understanding the process of saving M-Pesa settings
 *
 * Independently developed:
 * Saving the Till or Paybill number
 * Kept for when the business gets a Till
 */
// Admin saves the Till or Paybill number customers pay to
require_once __DIR__ . "/../core/core.php";
require_once __DIR__ . "/../controller/OrderController.php";

require_admin();

if ($_SERVER['REQUEST_METHOD'] !== 'POST' || !check_csrf()) {
    redirect("../view/admin/orders.php");
}

$error = (new OrderController())->saveMpesaDetails($_POST['mpesa_type'] ?? '', $_POST['mpesa_number'] ?? '', $_POST['mpesa_name'] ?? '');
$_SESSION[$error ? 'error' : 'success'] = $error ?: "M-Pesa details saved. Customers will now see them at checkout.";
redirect("../view/admin/orders.php");
