<?php
/*
 * AI Contribution: 8%
 * Independent Contribution: 92%
 *
 * AI-assisted sections:
 * Helped in coming up with the receipt page and how to download one
 *
 * Independently developed:
 * Follows my lab's payment success page with an addition of downloading the payment receipt
 */
// Payment receipt, can be printed
require_once __DIR__ . "/../core/core.php";
require_once __DIR__ . "/../controller/OrderController.php";

require_login();

$pay_id = isset($_GET['pay_id']) ? (int)$_GET['pay_id'] : 0;
$p = (new OrderController())->getPaymentById($pay_id);

// Customers can only see their own receipts; admins can see all
if (!$p || $p['pay_status'] !== 'completed' || ((int)$p['customer_id'] !== (int)get_user_id() && !is_admin())) {
    $_SESSION['error'] = "Receipt not found.";
    redirect(is_staff() ? "admin/dashboard.php" : "dashboard.php");
}
$receiptNo = "KC-" . str_pad($p['pay_id'], 5, '0', STR_PAD_LEFT);

$pageTitle = "Receipt " . $receiptNo;
require_once __DIR__ . "/layout/header.php";
?>

<main>
    <section class="section section-grey">
        <div class="container">
            <div class="receipt">
                <div class="alert alert-success no-print"><strong>Payment received.</strong> A copy of this receipt has been emailed to <?php echo e($p['customer_email']); ?>.</div>

                <div class="card">
                    <div class="receipt-head">
                        <img src="<?php echo app_url('images/logo.png'); ?>" alt="KilimoChills Solution" style="height:52px;">
                        <div style="text-align:right;">
                            <h1 style="font-size:1.35rem;">Payment receipt</h1>
                            <p class="text-muted"><?php echo e($receiptNo); ?></p>
                        </div>
                    </div>

                    <dl>
                        <dt>Date</dt><dd><?php echo e(date('j F Y, g:i a', strtotime($p['paid_at']))); ?></dd>
                        <dt>Paid by</dt><dd><?php echo e($p['customer_name']); ?> (<?php echo e($p['customer_email']); ?>)</dd>
                        <?php if ($p['payment_for'] === 'franchise'): ?>
                            <dt>For</dt><dd>Franchise onboarding fee &middot; <?php echo e($p['package_title']); ?></dd>
                            <dt>Business</dt><dd><?php echo e($p['business_name']); ?></dd>
                            <dt>Location</dt><dd><?php echo e($p['preferred_location']); ?></dd>
                        <?php else: ?>
                            <dt>For</dt><dd>Cold storage &middot; <?php echo (int)$p['crates']; ?> crate(s) &times; <?php echo (int)$p['days']; ?> day(s)</dd>
                            <dt>Unit</dt><dd><?php echo e($p['unit_name'] . ' at ' . $p['market_name']); ?></dd>
                            <dt>From</dt><dd><?php echo e(date('j M Y', strtotime($p['start_date']))); ?></dd>
                        <?php endif; ?>
                        <dt>Payment method</dt><dd><?php echo e($p['payment_method'] ?: '-'); ?> <?php echo $p['payment_account'] ? '(' . e(ctype_digit($p['payment_account']) ? format_ke_phone($p['payment_account']) : $p['payment_account']) . ')' : ''; ?></dd>
                        <dt>Confirmation code</dt><dd><?php echo e($p['confirmation_code'] ?: '-'); ?></dd>
                        <dt>Reference</dt><dd><?php echo e($p['merchant_reference']); ?></dd>
                        <dt>Status</dt><dd><span class="badge badge-paid">Paid</span></dd>
                    </dl>

                    <div class="receipt-total"><span>Amount paid</span><span><?php echo e($p['currency']) . ' ' . number_format((float)$p['amount'], 2); ?></span></div>
                </div>

                <div class="card mt-3 no-print">
                    <?php if ($p['payment_for'] === 'franchise'): ?>
                        <h2 class="section-title">Next steps for your franchise</h2>
                        <ul class="check-list">
                            <li>A KilimoChills onboarding officer will contact you on <?php echo e(format_ke_phone($p['customer_contact'])); ?> within 5 working days.</li>
                            <li>We visit your proposed site to confirm it's right for the unit.</li>
                            <li>We agree how the unit cost of <?php echo money($p['unit_cost']); ?> will be settled.</li>
                            <li>You and your team are booked into operator training.</li>
                        </ul>
                    <?php else: ?>
                        <h2 class="section-title">Your storage is booked</h2>
                        <p class="text-muted">Bring your crates to <?php echo e($p['unit_name']); ?> from <?php echo e(date('j M Y', strtotime($p['start_date']))); ?> and show this receipt number: <strong><?php echo e($receiptNo); ?></strong>.</p>
                    <?php endif; ?>
                    <div class="hero-actions mt-3">
                        <button type="button" class="btn btn-outline" onclick="window.print()">Print receipt</button>
                        <a href="<?php echo is_staff() ? 'admin/orders.php' : 'dashboard.php'; ?>" class="btn btn-primary">Back to dashboard</a>
                    </div>
                </div>
            </div>
        </div>
    </section>
</main>

<?php require_once __DIR__ . "/layout/footer.php"; ?>
