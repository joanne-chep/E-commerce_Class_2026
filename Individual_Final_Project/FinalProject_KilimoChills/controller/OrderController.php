<?php
/*
 * AI Contribution: 8%
 * Independent Contribution: 92%
 *
 * AI-assisted sections:
 * Debbugging code and connection to the classes orderclass.php
 * helped in debugging code when retired and maintenance units were still being paid for
 * helped in understanding the working of paystack
 *
 * Independently developed:
 * Paystack checkout and verification, cancel button, M-Pesa code option
 * No payment for a unit that is not taking bookings
 * Found that a retired unit could still be paid for during testing, and debugged it
 */
// Payments: Paystack checkout, confirming payments, receipts and sales
require_once __DIR__ . "/../core/core.php";
require_once __DIR__ . "/../core/paystack.php";
require_once __DIR__ . "/../classes/OrderClass.php";
require_once __DIR__ . "/../classes/ContentClass.php";
require_once __DIR__ . "/ApplicationController.php";
require_once __DIR__ . "/BookingController.php";
require_once __DIR__ . "/CustomerController.php";
require_once __DIR__ . "/NotificationController.php";

class OrderController
{
    private $orderModel;

    public function __construct()
    {
        $this->orderModel = new OrderClass();
    }

    // What the customer owes for an approved application or confirmed booking
    // returns the details, or an error message
    public function getPayable($customer_id, $type, $id)
    {
        if ($type === 'franchise') {
            $app = (new ApplicationController())->getApplicationById($id);
            if (!$app || (int)$app['customer_id'] !== (int)$customer_id) {
                return "Application not found.";
            }
            if ($app['app_status'] !== 'approved') {
                return "You can pay once your application has been approved.";
            }
            return ['franchise', (int)$app['application_id'], null, (float)$app['package_price'],
                    "KilimoChills franchise onboarding fee for application #" . $app['application_id'], $app];
        }
        if ($type === 'storage') {
            $b = (new BookingController())->getBookingById($id);
            if (!$b || (int)$b['customer_id'] !== (int)$customer_id) {
                return "Booking not found.";
            }
            if ($b['booking_status'] !== 'confirmed' || (float)$b['total_amount'] <= 0) {
                return "You can pay once your storage booking has been confirmed.";
            }
            // No payments for a unit that has been retired or is under maintenance
            if (($b['unit_status'] ?? '') !== 'active') {
                return "This unit is not taking bookings right now, so this booking can't be paid. Please cancel it and send a new request, or contact us.";
            }
            return ['storage', null, (int)$b['booking_id'], (float)$b['total_amount'],
                    "KilimoChills cold storage for booking #" . $b['booking_id'], $b];
        }
        return "Unknown payment.";
    }

    // M-Pesa details admin saved: type (till / paybill), number and business name
    public function getMpesaDetails()
    {
        $settings = new ContentClass();
        return [
            'type'   => $settings->getSetting('mpesa_type') ?: 'till',
            'number' => $settings->getSetting('mpesa_number') ?: '',
            'name'   => $settings->getSetting('mpesa_name') ?: 'KilimoChills Solution',
        ];
    }

    // Admin saves the Till or Paybill details
    public function saveMpesaDetails($type, $number, $name)
    {
        $type = in_array($type, ['till', 'paybill'], true) ? $type : null;
        $number = preg_replace('/\s+/', '', (string)$number);
        $name = clean_text($name);
        if (!$type) {
            return "Choose Till or Paybill.";
        }
        if (!preg_match('/^\d{5,7}$/', $number)) {
            return "Till and Paybill numbers have 5 to 7 digits.";
        }
        if (text_length($name) < 3 || text_length($name) > 60) {
            return "Enter the business name customers will see on M-Pesa (3 to 60 characters).";
        }
        $settings = new ContentClass();
        $settings->setSetting('mpesa_type', $type);
        $settings->setSetting('mpesa_number', $number);
        $settings->setSetting('mpesa_name', $name);
        return null;
    }

    // Account number customers type for a Paybill, also printed on the receipt
    public function paymentReference($for, $id)
    {
        return "KC" . strtoupper(substr($for, 0, 1)) . (int)$id;
    }

    // An M-Pesa code still waiting for this item
    public function getAwaiting($for, $id)
    {
        return $this->orderModel->getAwaiting($for, (int)$id);
    }

    // Customer reports their M-Pesa code after paying to the Till / Paybill
    public function submitMpesaCode($customer_id, $type, $id, $code, $phone)
    {
        $mpesa = $this->getMpesaDetails();
        if ($mpesa['number'] === '') {
            return ['success' => false, 'error' => "M-Pesa payment is not set up yet. Please contact us."];
        }
        $payable = $this->getPayable($customer_id, $type, $id);
        if (is_string($payable)) {
            return ['success' => false, 'error' => $payable];
        }
        [$for, $appId, $bookingId, $amount] = $payable;
        $itemId = $appId ?: $bookingId;

        if ($this->orderModel->getAwaiting($for, $itemId)) {
            return ['success' => false, 'error' => "We already have your M-Pesa code for this and are confirming it."];
        }

        // M-Pesa codes are 10 letters and numbers, e.g. SLK4H7XQ2B
        $code = strtoupper(preg_replace('/\s+/', '', (string)$code));
        if (!preg_match('/^(?=.*[A-Z])(?=.*\d)[A-Z0-9]{10}$/', $code)) {
            return ['success' => false, 'error' => "Enter the 10-character code from your M-Pesa message, e.g. SLK4H7XQ2B."];
        }
        if ($this->orderModel->codeExists($code)) {
            return ['success' => false, 'error' => "This M-Pesa code has already been used."];
        }
        $phone = normalize_ke_phone($phone);
        if ($phone === false) {
            return ['success' => false, 'error' => "Enter the phone number you paid from, e.g. 0712 345 678."];
        }

        $method = "M-Pesa " . ($mpesa['type'] === 'paybill' ? "Paybill " : "Till ") . $mpesa['number'];
        $reference = $this->paymentReference($for, $itemId) . "-" . date('ymdHis');
        $payId = $this->orderModel->createMpesaClaim($customer_id, $for, $appId, $bookingId, $amount, CURRENCY, $reference, $method, $phone, $code);
        if (!$payId) {
            return ['success' => false, 'error' => "Your code could not be saved. Please try again."];
        }
        $pay = $this->orderModel->getPaymentById($payId);
        if ($pay) {
            (new NotificationController())->paymentSubmitted($pay);
        }
        return ['success' => true];
    }

    // Admin compares the code with the M-Pesa statement, then confirms or rejects it, this was the initial plan before deciding to use paystack
    // Doing the confirmation here would have been hectic and needed frequent checks of statements
    // Once the business chooses an option I would recommend a fast check via the website that is safe.
    public function verifyMpesaPayment($pay_id, $decision, $note, $admin_id)
    {
        $pay = $this->getPaymentById($pay_id);
        if (!$pay || $pay['pay_status'] !== 'awaiting_verification') {
            return ['success' => false, 'error' => "That payment is not waiting for confirmation."];
        }
        $note = clean_text($note);
        if ($decision === 'confirm') {
            $this->orderModel->applyStatus((int)$pay['pay_id'], 'completed', $pay['payment_method'], $pay['payment_account'], $pay['confirmation_code'], null);
            $this->orderModel->setVerification((int)$pay['pay_id'], $admin_id, $note !== '' ? $note : null);
            $receipt = $this->orderModel->getPaymentById((int)$pay['pay_id']);
            (new NotificationController())->paymentReceipt($receipt);
            return ['success' => true, 'message' => "Payment confirmed. The customer has been sent a receipt."];
        }
        if ($decision === 'reject') {
            if ($note === '') {
                return ['success' => false, 'error' => "Write a short reason so the customer knows what to fix."];
            }
            $this->orderModel->applyStatus((int)$pay['pay_id'], 'failed', $pay['payment_method'], $pay['payment_account'], $pay['confirmation_code'], null);
            $this->orderModel->setVerification((int)$pay['pay_id'], $admin_id, $note);
            (new NotificationController())->paymentRejected($this->orderModel->getPaymentById((int)$pay['pay_id']));
            return ['success' => true, 'message' => "Payment marked as not received. The customer has been told why."];
        }
        return ['success' => false, 'error' => "Unknown decision."];
    }

    // M-Pesa codes waiting for the admin
    public function countAwaiting()
    {
        return $this->orderModel->countAwaiting();
    }

    // Creates the payment with Paystack and returns the link to its payment page
    public function startPayment($customer_id, $type, $id)
    {
        if (!Paystack::isConfigured()) {
            return ['success' => false, 'error' => "Online payment is temporarily unavailable. Please try again later or contact us."];
        }
        $payable = $this->getPayable($customer_id, $type, $id);
        if (is_string($payable)) {
            return ['success' => false, 'error' => $payable];
        }
        [$for, $appId, $bookingId, $amount, $description] = $payable;

        $customer = (new CustomerController())->getCustomerById($customer_id);
        $reference = "KC-" . strtoupper(substr($for, 0, 1)) . ($appId ?: $bookingId) . "-" . date('ymdHis') . "-" . mt_rand(100, 999);

        $payId = $this->orderModel->createPending($customer_id, $for, $appId, $bookingId, $amount, CURRENCY, $reference);
        if (!$payId) {
            return ['success' => false, 'error' => "The payment could not be started. Please try again."];
        }

        try {
            $link = (new Paystack())->initialize(
                $customer['customer_email'], $amount, $reference,
                absolute_url("actions/payment_callback_action.php"),
                [
                    'pay_id' => $payId,
                    'description' => $description,
                    // Shows a cancel button on Paystack's page that brings the customer back here
                    'cancel_action' => absolute_url("actions/payment_callback_action.php?reference=" . rawurlencode($reference)),
                ]
            );
            return ['success' => true, 'redirect_url' => $link];
        } catch (Exception $e) {
            $this->orderModel->applyStatus($payId, 'failed', null, null, null, null);
            error_log("KilimoChills payment start failed: " . $e->getMessage());
            return ['success' => false, 'error' => "We couldn't open the payment page. Please try again in a few minutes."];
        }
    }

    // Asks Paystack what happened to a payment and saves it
    // used by the return page and the webhook
    public function confirmPayment($reference)
    {
        $pay = $this->orderModel->getByReference($reference);
        if (!$pay) {
            return null;
        }
        if ($pay['pay_status'] === 'completed') {
            return $pay;
        }

        $result = (new Paystack())->verify($reference);
        $status = $result['status'] ?? '';
        // "abandoned" means the customer cancelled on Paystack's page
        $newStatus = $status === 'success' ? 'completed' : (in_array($status, ['failed', 'reversed', 'abandoned'], true) ? ($status === 'abandoned' ? 'failed' : $status) : 'pending');

        // Safety checks: the amount and currency must match what we asked for
        if ($newStatus === 'completed') {
            $paid = ((int)($result['amount'] ?? 0)) / 100;
            if (round($paid, 2) < round((float)$pay['amount'], 2) || strtoupper($result['currency'] ?? '') !== strtoupper($pay['currency'])) {
                $newStatus = 'invalid';
            }
        }
        if ($newStatus === 'pending') {
            return $pay;
        }

        // How they paid: card ending 4081, or the M-Pesa number
        $channel = $result['channel'] ?? '';
        $auth = $result['authorization'] ?? [];
        $method = $channel === 'mobile_money' ? 'M-Pesa (Paystack)' : ($channel === 'card' ? ucfirst(strtolower(trim($auth['card_type'] ?? 'card'))) . ' card (Paystack)' : 'Paystack');
        $account = $channel === 'card'
            ? (!empty($auth['last4']) ? '**** ' . $auth['last4'] : null)
            : (normalize_ke_phone($auth['mobile_money_number'] ?? ($result['customer']['phone'] ?? '')) ?: null);

        $newlyCompleted = $this->orderModel->applyStatus(
            (int)$pay['pay_id'], $newStatus, $method, $account,
            isset($result['id']) ? 'PSK' . $result['id'] : null, null
        );

        if ($newlyCompleted) {
            $receipt = $this->orderModel->getPaymentById((int)$pay['pay_id']);
            if ($receipt) {
                (new NotificationController())->paymentReceipt($receipt);
            }
        }
        return $this->orderModel->getByReference($reference) ?: $pay;
    }

    // One payment
    public function getPaymentById($pay_id)
    {
        $cleanId = filter_var($pay_id, FILTER_VALIDATE_INT);
        return ($cleanId && $cleanId > 0) ? $this->orderModel->getPaymentById($cleanId) : null;
    }

    // A customer's payments
    public function getPaymentsByCustomer($customer_id)
    {
        return $this->orderModel->getPaymentsByCustomer((int)$customer_id);
    }

    // Payments for the admin
    public function getAllPayments($onlyCompleted = false, $page = null)
    {
        return $this->orderModel->getAllPayments($onlyCompleted, $page);
    }

    // Total sales
    public function getSalesTotals()
    {
        return $this->orderModel->getSalesTotals();
    }

    // Sales for each month
    public function getSalesByMonth()
    {
        return $this->orderModel->getSalesByMonth();
    }
}
