<?php
/*
 * AI Contribution: 15%
 * Independent Contribution: 85%
 *
 * AI-assisted sections:
 * AI helped create an understand of how the code structure should look like for the CSV downloads for staff
 *
 * Independently developed:
 * Admin or site manager can download data as a CSV file which opens in Excel or Google Sheets
 */
// Admin or site manager can download data as a CSV file which opens in Excel or Google Sheets
require_once __DIR__ . "/../core/core.php";
require_once __DIR__ . "/../controller/ApplicationController.php";
require_once __DIR__ . "/../controller/BookingController.php";
require_once __DIR__ . "/../controller/OrderController.php";
require_once __DIR__ . "/../controller/CustomerController.php";
require_once __DIR__ . "/../controller/ContentController.php";

require_staff();

$type = $_GET['type'] ?? '';

// these are the only exports that a site manager can access all others are for admins only
$managerAllowed = ['bookings', 'units', 'customers', 'enquiries'];
if (!is_admin() && !in_array($type, $managerAllowed, true)) {
    $_SESSION['error'] = "That export is for administrators only.";
    redirect("../view/admin/dashboard.php");
}

switch ($type) {
    case 'applications':
        $rows = (new ApplicationController())->getAllApplications();
        $cols = ['application_id' => 'ID', 'submitted_at' => 'Submitted', 'app_status' => 'Status', 'customer_name' => 'Applicant',
                'customer_email' => 'Email', 'customer_contact' => 'Phone', 'package_title' => 'Package', 'business_name' => 'Business',
                'business_type' => 'Business type', 'preferred_location' => 'Location', 'site_details' => 'Site details', 'years_experience' => 'Years experience',
                'funding_plan' => 'Funding plan', 'admin_note' => 'Admin note', 'reviewed_at' => 'Reviewed'];
        break;
    case 'bookings':
        $rows = (new BookingController())->getAllBookings();
        $cols = ['booking_id' => 'ID', 'created_at' => 'Requested', 'booking_status' => 'Status', 'customer_name' => 'Vendor',
                'customer_contact' => 'Phone', 'customer_email' => 'Email', 'preferred_market' => 'Market', 'unit_name' => 'Unit',
                'produce_type' => 'Produce', 'crates' => 'Crates', 'start_date' => 'Start', 'end_date' => 'End', 'days' => 'Days',
                'total_amount' => 'Amount (KES)'];
        break;
    case 'payments':
        $rows = (new OrderController())->getAllPayments();
        $cols = ['pay_id' => 'ID', 'created_at' => 'Created', 'paid_at' => 'Paid', 'pay_status' => 'Status', 'payment_for' => 'For',
                'item' => 'Item', 'customer_name' => 'Customer', 'customer_email' => 'Email', 'amount' => 'Amount', 'currency' => 'Currency',
                'payment_method' => 'Method', 'confirmation_code' => 'Confirmation code', 'merchant_reference' => 'Reference',
                'order_tracking_id' => 'Tracking ID'];
        break;
    case 'customers':
        $rows = (new CustomerController())->getAllCustomers($_GET['account'] ?? null);
        $cols = ['customer_id' => 'ID', 'created_at' => 'Joined', 'customer_name' => 'Name', 'customer_email' => 'Email',
                'customer_contact' => 'Phone', 'customer_city' => 'City', 'customer_market' => 'Market', 'account_type' => 'Account type',
                'user_role' => 'Role', 'application_count' => 'Applications', 'booking_count' => 'Bookings', 'total_paid' => 'Total paid (KES)'];
        break;
    case 'enquiries':
        $rows = (new ContentController())->getAllEnquiries();
        $cols = ['enquiry_id' => 'ID', 'sent_at' => 'Received', 'enquiry_type' => 'Type', 'organisation' => 'Organisation',
                'sender_name' => 'Name', 'sender_email' => 'Email', 'sender_phone' => 'Phone', 'subject' => 'Subject',
                'message_body' => 'Message', 'is_read' => 'Read'];
        break;
    case 'units':
        $rows = (new BookingController())->getAllUnits();
        $cols = ['unit_id' => 'ID', 'unit_name' => 'Unit', 'market_name' => 'Market', 'city' => 'City', 'unit_status' => 'Status',
                'capacity_crates' => 'Capacity (crates)', 'crates_in_use' => 'Crates in use today', 'vendors_now' => 'Vendors today',
                'price_per_crate_day' => 'Price per crate per day (KES)', 'launched_on' => 'Launched'];
        break;
    default:
        $_SESSION['error'] = "Unknown export.";
        redirect("../view/admin/dashboard.php");
}

if ($type === 'customers') {
    foreach ($rows as &$r) { $r['user_role'] = role_label($r['user_role']); }
    unset($r);
}

header("Content-Type: text/csv; charset=utf-8");
header("Content-Disposition: attachment; filename=\"kilimochills_{$type}_" . date('Y-m-d') . ".csv\"");
$out = fopen("php://output", "w");
fwrite($out, "\xEF\xBB\xBF"); // so Excel reads accents correctly
fputcsv($out, array_values($cols));
foreach ($rows as $row) {
    $line = [];
    foreach (array_keys($cols) as $key) {
        $value = (string)($row[$key] ?? '');
        // Stop spreadsheet formulas being injected through form fields
        if ($value !== '' && strpos('=+-@', $value[0]) !== false && !is_numeric($value)) {
            $value = "'" . $value;
        }
        $line[] = $value;
    }
    fputcsv($out, $line);
}
fclose($out);
exit;
