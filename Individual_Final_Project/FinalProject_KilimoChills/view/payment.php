<?php
/*
 * AI Contribution: 0%
 * Independent Contribution: 100%
 *
 * Independently developed:
 * I did this on my own because the foundation had already beenn set from the my lab's payment page
 * Checkout page with a cancel button
 * paystack test mode decision
 */
// Checkout for an approved application or a confirmed booking
// Paystack (M-Pesa or card) implemented

require_once __DIR__ . "/../core/core.php";
require_once __DIR__ . "/../core/paystack.php";
require_once __DIR__ . "/../controller/OrderController.php";
require_once __DIR__ . "/../controller/CustomerController.php";

require_login();

$type = $_GET['type'] ?? '';
$id = isset($_GET['id']) ? (int)$_GET['id'] : 0;

$orders = new OrderController();
$payable = $orders->getPayable(get_user_id(), $type, $id);
if (is_string($payable)) {
    $_SESSION['error'] = $payable;
    redirect("dashboard.php");
}
[$for, $appId, $bookingId, $amount, $description, $payItem] = $payable;
$mpesa = $orders->getMpesaDetails();
$reference = $orders->paymentReference($for, $appId ?: $bookingId);
$awaiting = $orders->getAwaiting($for, $appId ?: $bookingId);
$myPhone = format_ke_phone((new CustomerController())->getCustomerById(get_user_id())['customer_contact'] ?? '');

$pageTitle = "Checkout";
require_once __DIR__ . "/layout/header.php";
?>

<main>
    <section class="section section-grey">
        <div class="container">
            <div class="form-card">
                <p class="mb-2"><a href="dashboard.php">&larr; Back to my dashboard</a></p>
                <div class="card">
                    <h1 style="font-size:1.6rem;" class="mb-1">Checkout</h1>
                    <p class="text-muted mb-2"><?php echo $for === 'franchise' ? 'Your application has been approved. Pay the onboarding fee to secure your franchise.' : 'Your storage is confirmed. Pay to secure your space.'; ?></p>

                    <?php show_flash(); ?>

                    <div class="table-wrap mb-2">
                        <table class="table">
                            <tbody>
                                <?php if ($for === 'franchise'): ?>
                                    <tr><th scope="row">Item</th><td>Franchise onboarding fee &middot; <?php echo e($payItem['package_title']); ?></td></tr>
                                    <tr><th scope="row">Application</th><td>#<?php echo (int)$payItem['application_id']; ?> &middot; <?php echo e($payItem['business_name']); ?></td></tr>
                                    <tr><th scope="row">Location</th><td><?php echo e($payItem['preferred_location']); ?></td></tr>
                                <?php else: ?>
                                    <tr><th scope="row">Item</th><td>Cold storage &middot; booking #<?php echo (int)$payItem['booking_id']; ?></td></tr>
                                    <tr><th scope="row">Unit</th><td><?php echo e($payItem['unit_name'] . ' at ' . $payItem['market_name']); ?></td></tr>
                                    <tr><th scope="row">Storage</th><td><?php echo (int)$payItem['crates']; ?> crate(s) &times; <?php echo (int)$payItem['days']; ?> day(s) at <?php echo money($payItem['price_per_crate_day']); ?>, from <?php echo e(date('j M Y', strtotime($payItem['start_date']))); ?></td></tr>
                                <?php endif; ?>
                                <tr><th scope="row">Receipt sent to</th><td><?php echo e($_SESSION['kc_customer_email']); ?></td></tr>
                                <tr><th scope="row">Amount due</th><td><strong style="font-size:1.25rem;color:var(--green);"><?php echo money($amount); ?></strong></td></tr>
                            </tbody>
                        </table>
                    </div>

                    <?php if ($awaiting): ?>
                        <div class="alert alert-info">
                            <strong>We have your M-Pesa code <?php echo e($awaiting['confirmation_code']); ?>.</strong>
                            Our team is matching it with our M-Pesa statement. Your receipt will appear on your dashboard and in your email once it is confirmed.
                        </div>
                    <?php else: ?>

                        <?php if (Paystack::isConfigured()): ?>
                            <form action="../actions/start_payment_action.php" method="POST">
                                <?php echo csrf_field(); ?>
                                <input type="hidden" name="type" value="<?php echo e($for); ?>">
                                <input type="hidden" name="id" value="<?php echo (int)($appId ?: $bookingId); ?>">
                                <button type="submit" class="btn btn-green btn-lg btn-block" data-loading="Opening Paystack...">
                                    Pay <?php echo money($amount); ?> with M-Pesa or card
                                </button>
                            </form>
                            <p class="text-center mt-2"><a href="dashboard.php" class="btn btn-outline btn-block">Cancel and go back</a></p>
                            <p class="note-small mt-2 text-center">You'll go to Paystack's secure page to pay with <strong>M-Pesa</strong> or <strong>Visa / Mastercard</strong>. KilimoChills never sees your PIN or card number.</p>

                        <?php elseif ($mpesa['number'] === ''): ?>
                            <div class="alert alert-warning">Online payment is being set up. Please check back soon or <a href="contact.php">contact us</a>.</div>
                        <?php endif; ?>

                        <?php if ($mpesa['number'] !== ''): ?>
                            <h2 class="form-section"><?php echo Paystack::isConfigured() ? 'Or pay to our M-Pesa ' . ($mpesa['type'] === 'paybill' ? 'Paybill' : 'Till') . ' directly' : 'Pay with M-Pesa'; ?></h2>
                            <ol class="mpesa-steps">
                                <li>Open <strong>M-Pesa</strong> on your phone and choose <strong>Lipa na M-Pesa</strong>.</li>
                                <?php if ($mpesa['type'] === 'paybill'): ?>
                                    <li>Choose <strong>Pay Bill</strong> and enter business number <strong class="mpesa-number"><?php echo e($mpesa['number']); ?></strong>.</li>
                                    <li>For the account number, enter <strong class="mpesa-number"><?php echo e($reference); ?></strong>.</li>
                                <?php else: ?>
                                    <li>Choose <strong>Buy Goods and Services</strong> and enter till number <strong class="mpesa-number"><?php echo e($mpesa['number']); ?></strong>.</li>
                                <?php endif; ?>
                                <li>Enter the amount <strong><?php echo money($amount); ?></strong>, then your M-Pesa PIN. Check that the name shown is <strong><?php echo e($mpesa['name']); ?></strong>.</li>
                                <li>Enter the 10-character code from the M-Pesa SMS (like <strong>SLK4H7XQ2B</strong>) below.</li>
                            </ol>
                            <form action="../actions/submit_mpesa_action.php" method="POST" data-validate novalidate>
                                <?php echo csrf_field(); ?>
                                <input type="hidden" name="type" value="<?php echo e($for); ?>">
                                <input type="hidden" name="id" value="<?php echo (int)($appId ?: $bookingId); ?>">
                                <div class="form-row">
                                    <div class="form-group">
                                        <label for="mpesa_code">M-Pesa confirmation code</label>
                                        <input type="text" id="mpesa_code" name="mpesa_code" required maxlength="12" pattern="[A-Za-z0-9]{10}" placeholder="SLK4H7XQ2B" style="text-transform:uppercase;" autocomplete="off" value="<?php echo e(old('mpesa_code')); ?>">
                                        <div class="field-error" data-for="mpesa_code"></div>
                                    </div>
                                    <div class="form-group">
                                        <label for="mpesa_phone">Phone number you paid from</label>
                                        <input type="tel" id="mpesa_phone" name="mpesa_phone" required maxlength="16" value="<?php echo e(old('mpesa_phone', $myPhone)); ?>">
                                        <div class="field-error" data-for="mpesa_phone"></div>
                                    </div>
                                </div>
                                <button type="submit" class="btn btn-outline btn-block" data-loading="Sending...">I have paid, send my code</button>
                            </form>
                            <?php unset($_SESSION['old']); ?>
                        <?php endif; ?>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </section>
</main>

<?php require_once __DIR__ . "/layout/footer.php"; ?>
