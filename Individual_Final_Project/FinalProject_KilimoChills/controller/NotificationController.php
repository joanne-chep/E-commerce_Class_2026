<?php
/*
 * AI Contribution: 15%
 * Independent Contribution: 85%
 *
 * AI-assisted sections:
 * helped in navigating the code and understanding the flow of the application
 * helped with started code on how to send emails and log them
 * helped in understanding the structure of the notification controller and the kind of emails that are sent to the customers and admins
 *
 * Independently developed:
 *  Automatic emails welcome, application, booking, payment code, payment receipt, enquiry received
 *  Admin notification emails for new application, booking, payment code, enquiry received
 *  Email log for the admin page
 */
// Writes and sends the automatic emails, each one is saved in the log
require_once __DIR__ . "/../core/core.php";
require_once __DIR__ . "/../core/mailer.php";
require_once __DIR__ . "/../classes/CustomerClass.php";
require_once __DIR__ . "/../classes/EmailClass.php";
require_once __DIR__ . "/../classes/ContentClass.php";

class NotificationController
{
    private $mailer;
    private $emailModel;

    public function __construct()
    {
        $this->mailer = new Mailer();
        $this->emailModel = new EmailClass();
    }

    // Sends one email and logs it, never stops the page if sending fails
    private function send($to, $subject, $body)
    {
        $recipients = array_values(array_filter(array_map('trim', explode(',', (string)$to)), function ($a) {
            return filter_var($a, FILTER_VALIDATE_EMAIL);
        }));
        if (!$recipients) {
            return false;
        }
        $result = $this->mailer->send($recipients, $subject, $body);
        try {
            $this->emailModel->addLog(implode(', ', $recipients), $subject, $body, $result['status'], $result['error']);
        } catch (Exception $e) {
            // Logging must never break the page
        }
        return $result['status'] === 'sent';
    }

    // Last lines of every email
    private function footer()
    {
        return "\n\nKilimoChills Solution\nSolar-powered shared cold storage for market vendors\n";
    }

    // Link to the customer dashboard
    private function dashboardLink()
    {
        return absolute_url("view/dashboard.php");
    }

    // Admin addresses: from mail_cred.php, otherwise every admin account
    private function adminRecipients()
    {
        if (ADMIN_NOTIFY_EMAILS !== '') {
            return ADMIN_NOTIFY_EMAILS;
        }
        // Every administrator and the business inbox shown on the Contact page
        $customers = new Customer();
        $emails = $customers->getAdminEmails();
        $content = (new ContentClass())->getAllContent();
        if (!empty($content['contact_email'])) {
            $emails[] = $content['contact_email'];
        }
        return implode(',', array_unique($emails));
    }

    // Email after registering
    public function welcome($name, $email)
    {
        $this->send($email, "Welcome to KilimoChills",
            "Hi $name,\n\nYour KilimoChills account is ready. From your dashboard you can apply for a franchise, request cold storage space and track payments:\n" . $this->dashboardLink() . $this->footer());
    }

    // Email when an application is sent
    public function applicationReceived($app)
    {
        $this->send($app['customer_email'], "We received your franchise application #" . $app['application_id'],
            "Hi {$app['customer_name']},\n\nThank you for applying for the {$app['package_title']}.\n\n"
            . "Business: {$app['business_name']}\nPreferred location: {$app['preferred_location']}\n\n"
            . "Our team reviews every application before any payment is taken. We'll email you as soon as the status changes, and you can track it here:\n"
            . $this->dashboardLink() . $this->footer());

        $this->send($this->adminRecipients(), "New franchise application #" . $app['application_id'] . " from " . $app['customer_name'],
            "A new franchise application is waiting for review.\n\nApplicant: {$app['customer_name']} ({$app['customer_email']}, {$app['customer_contact']})\n"
            . "Business: {$app['business_name']}\nLocation: {$app['preferred_location']}\nFunding: {$app['funding_plan']}\n\n"
            . "Review it: " . absolute_url("view/admin/applications.php?view=" . (int)$app['application_id']) . "\n");
    }

    // Email when the admin reviews an application
    public function applicationStatus($app)
    {
        $lines = [
            'approved' => "Good news! Your application has been APPROVED. You can now pay the onboarding fee of " . money($app['package_price']) . " by M-Pesa or card from your dashboard.",
            'rejected' => "After careful review we are not able to approve your application at this time.",
            'info_requested' => "We need a little more information before we can decide. Please update your application from your dashboard.",
        ];
        $line = $lines[$app['app_status']] ?? ("Your application status is now: " . status_label($app['app_status']) . ".");
        $note = $app['admin_note'] ? "\n\nNote from the KilimoChills team:\n" . $app['admin_note'] : '';
        $this->send($app['customer_email'], "Franchise application #" . $app['application_id'] . ": " . status_label($app['app_status']),
            "Hi {$app['customer_name']},\n\n$line$note\n\n" . $this->dashboardLink() . $this->footer());
    }

    // Email when a storage request is sent
    public function bookingReceived($b)
    {
        $this->send($b['customer_email'], "Storage request #" . $b['booking_id'] . " received",
            "Hi {$b['customer_name']},\n\nWe received your cold storage request:\n\n"
            . "Market: {$b['preferred_market']}\nProduce: {$b['produce_type']}\nCrates: {$b['crates']}\n"
            . "From: {$b['start_date']} for {$b['days']} day(s)\n\n"
            . "Our site team will confirm a unit and the price. You'll get an email, then you can pay by M-Pesa.\n"
            . $this->dashboardLink() . $this->footer());

        $this->send($this->adminRecipients(), "New storage request #" . $b['booking_id'] . " from " . $b['customer_name'],
            "New vendor storage request.\n\nVendor: {$b['customer_name']} ({$b['customer_contact']})\nMarket: {$b['preferred_market']}\n"
            . "Crates: {$b['crates']} from {$b['start_date']} for {$b['days']} day(s)\n\n"
            . "Manage it: " . absolute_url("view/admin/bookings.php?view=" . (int)$b['booking_id']) . "\n");
    }

    // Email when staff confirm or decline a request
    public function bookingStatus($b)
    {
        if ($b['booking_status'] === 'confirmed') {
            $line = "Your storage is CONFIRMED at {$b['unit_name']} ({$b['market_name']}).\n"
                . "{$b['crates']} crate(s) from " . date('j M Y', strtotime($b['start_date'])) . " for {$b['days']} day(s).\n"
                . (!empty($b['unit_location']) ? "Where to find it: {$b['unit_location']}\n" : "")
                . "Amount to pay: " . money($b['total_amount']) . ". Pay from your dashboard to secure your space.";
        } elseif ($b['booking_status'] === 'declined') {
            $line = "We're sorry, we couldn't accept your storage request.";
        } elseif ($b['booking_status'] === 'cancelled') {
            $line = "Your storage request has been cancelled.";
        } else {
            $line = "Your storage booking status is now: " . status_label($b['booking_status']) . ".";
        }
        $note = $b['staff_note'] ? "\n\n" . ($b['booking_status'] === 'declined' ? "Reason" : "Note from the KilimoChills team") . ":\n" . $b['staff_note'] : '';
        $this->send($b['customer_email'], "Storage booking #" . $b['booking_id'] . ": " . status_label($b['booking_status']),
            "Hi {$b['customer_name']},\n\n$line$note\n\n" . $this->dashboardLink() . $this->footer());
    }

    // Receipt email after paying
    public function paymentReceipt($p)
    {
        $item = $p['payment_for'] === 'franchise'
            ? "Franchise onboarding fee - " . $p['package_title']
            : "Cold storage - {$p['crates']} crate(s) x {$p['days']} day(s) at {$p['unit_name']}";
        $this->send($p['customer_email'], "Payment receipt KC-" . str_pad($p['pay_id'], 5, '0', STR_PAD_LEFT),
            "Hi {$p['customer_name']},\n\nThank you, we received your payment.\n\n"
            . "Receipt: KC-" . str_pad($p['pay_id'], 5, '0', STR_PAD_LEFT) . "\n"
            . "For: $item\n"
            . "Amount: {$p['currency']} " . number_format((float)$p['amount'], 2) . "\n"
            . "Method: " . ucwords(strtolower(str_replace('_', ' ', (string)$p['payment_method']))) . "\n"
            . "Confirmation code: {$p['confirmation_code']}\n"
            . "Date: {$p['paid_at']}\n\n"
            . "View or print your receipt: " . absolute_url("view/payment_success.php?pay_id=" . (int)$p['pay_id'])
            . ($p['payment_for'] === 'franchise' ? "\n\nNext: our onboarding team will contact you within 5 working days to plan your site visit and training." : "")
            . $this->footer());
    }

    // Customer sent an M-Pesa code, the admin needs to check it - this is yet to be tested on the live server
    public function paymentSubmitted($p)
    {
        $this->send($p['customer_email'], "We received your M-Pesa code " . $p['confirmation_code'],
            "Hi {$p['customer_name']},\n\nThanks! We received your M-Pesa code {$p['confirmation_code']} for "
            . $p['currency'] . " " . number_format((float)$p['amount'], 2) . ".\n"
            . "Our team will match it with our M-Pesa statement and send your receipt, usually within one working day.\n\n"
            . $this->dashboardLink() . $this->footer());
        $this->send($this->adminRecipients(), "M-Pesa payment to confirm: " . $p['confirmation_code'],
            "{$p['customer_name']} says they paid {$p['currency']} " . number_format((float)$p['amount'], 2)
            . " from {$p['payment_account']} with code {$p['confirmation_code']}.\n\n"
            . "Check it on the M-Pesa statement, then confirm or reject it:\n" . absolute_url("view/admin/orders.php?status=awaiting_verification") . "\n");
    }

    // Email when an M-Pesa code is rejected
    public function paymentRejected($p)
    {
        $this->send($p['customer_email'], "We could not confirm your M-Pesa payment",
            "Hi {$p['customer_name']},\n\nWe could not find M-Pesa code {$p['confirmation_code']} on our statement.\n"
            . "Reason: {$p['review_note']}\n\nPlease check the code and send it again from your dashboard, or reply to this email.\n\n"
            . $this->dashboardLink() . $this->footer());
    }

    // Email to the admin about a new message
    public function enquiryReceived($e)
    {
        $this->send($e['sender_email'], "We received your message: " . $e['subject'],
            "Hi {$e['sender_name']},\n\nThanks for contacting KilimoChills. We've received your message and will reply soon.\n\n---\n{$e['message_body']}" . $this->footer());
        $this->send($this->adminRecipients(), "New " . str_replace('_', ' ', $e['enquiry_type']) . " enquiry: " . $e['subject'],
            "From: {$e['sender_name']} ({$e['sender_email']}" . ($e['sender_phone'] ? ", {$e['sender_phone']}" : "") . ")\n"
            . ($e['organisation'] ? "Organisation: {$e['organisation']}\n" : "")
            . "Type: {$e['enquiry_type']}\n\n{$e['message_body']}\n\n" . absolute_url("view/admin/messages.php") . "\n");
    }

    // Emails sent, for the admin page
    public function getLog()
    {
        return $this->emailModel->getLog();
    }
}
