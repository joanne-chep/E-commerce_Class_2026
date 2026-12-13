<?php
/*
 * AI Contribution: 8%
 * Independent Contribution: 92%
 *
 * AI-assisted sections:
 * Helped in developing aditional features for the customer dashboard
 * Such as the updates box when the customer needs to pay or add more information to their application
 *
 * Independently developed:
 * Asked for vendors to be told when something needs them
 * Customer dashboard and the Updates box
 *
 */
// Customer dashboard: applications, bookings and payments
require_once __DIR__ . "/../core/core.php";
require_once __DIR__ . "/../controller/ApplicationController.php";
require_once __DIR__ . "/../controller/BookingController.php";
require_once __DIR__ . "/../controller/OrderController.php";

require_login();
if (is_staff()) {
    redirect("admin/dashboard.php");
}

$applications = (new ApplicationController())->getApplicationsByCustomer(get_user_id());
$bookings = (new BookingController())->getBookingsByCustomer(get_user_id());
$payments = (new OrderController())->getPaymentsByCustomer(get_user_id());

$toPay = 0;
foreach ($applications as $a) { if ($a['app_status'] === 'approved') { $toPay++; } }
foreach ($bookings as $b) { if ($b['booking_status'] === 'confirmed' && ($b['unit_status'] ?? '') === 'active') { $toPay++; } }

// Updates box: what needs the customer and recent decisions
$updates = [];
foreach ($bookings as $b) {
    if ($b['booking_status'] === 'confirmed' && ($b['unit_status'] ?? '') === 'active') {
        $updates[] = ['action', "Storage booking #{$b['booking_id']} is confirmed at {$b['unit_name']}. Pay " . money($b['total_amount']) . " to secure your space.", "payment.php?type=storage&id={$b['booking_id']}", "Pay now"];
    } elseif ($b['booking_status'] === 'declined' && strtotime($b['updated_at'] ?? $b['created_at']) > strtotime('-14 days')) {
        $updates[] = ['info', "Storage request #{$b['booking_id']} was not accepted" . ($b['staff_note'] ? ": " . $b['staff_note'] : "."), "storage.php#request", "New request"];
    }
}
foreach ($applications as $a) {
    if ($a['app_status'] === 'approved') {
        $updates[] = ['action', "Your franchise application #{$a['application_id']} was approved. Pay the onboarding fee of " . money($a['package_price']) . " to continue.", "payment.php?type=franchise&id={$a['application_id']}", "Pay now"];
    } elseif ($a['app_status'] === 'info_requested') {
        $updates[] = ['action', "We need more information on franchise application #{$a['application_id']}" . ($a['admin_note'] ? ": " . $a['admin_note'] : "."), "apply.php?app_id={$a['application_id']}", "Update application"];
    } elseif ($a['app_status'] === 'rejected' && !empty($a['reviewed_at']) && strtotime($a['reviewed_at']) > strtotime('-14 days')) {
        $updates[] = ['info', "Franchise application #{$a['application_id']} was not approved" . ($a['admin_note'] ? ": " . $a['admin_note'] : "."), "contact.php", "Contact us"];
    }
}
$activeStorage = 0;
foreach ($bookings as $b) { if ($b['booking_status'] === 'paid') { $activeStorage += (int)$b['crates']; } }
$totalPaid = 0.0;
foreach ($payments as $p) { if ($p['pay_status'] === 'completed') { $totalPaid += (float)$p['amount']; } }

// Progress steps for a franchise application
function app_steps($status)
{
    $steps = ['Submitted' => 'done', 'Reviewed' => '', 'Approved' => '', 'Paid' => ''];
    if (in_array($status, ['info_requested', 'approved', 'rejected', 'paid'], true)) { $steps['Reviewed'] = 'done'; }
    if (in_array($status, ['approved', 'paid'], true)) { $steps['Approved'] = 'done'; }
    if ($status === 'paid') { $steps['Paid'] = 'done'; }
    if ($status === 'rejected') { $steps['Approved'] = 'stop'; }
    return $steps;
}

$pageTitle = "My Dashboard";
require_once __DIR__ . "/layout/header.php";
?>

<main>
    <section class="section section-grey" style="padding-top:36px;">
        <div class="container">
            <div class="flex-between mb-2">
                <div>
                    <h1 style="font-size:1.8rem;">Hello, <?php echo e($_SESSION['kc_customer_name']); ?></h1>
                    <p class="text-muted">Your franchise applications, storage bookings and payments.</p>
                </div>
                <div class="hero-actions">
                    <a href="storage.php#request" class="btn btn-green">Book storage</a>
                    <a href="franchise.php" class="btn btn-primary">Franchise</a>
                    <a href="profile.php" class="btn btn-outline">My profile</a>
                </div>
            </div>

            <?php show_flash(); ?>

            <?php if ($updates): ?>
                <div class="card updates mb-3">
                    <h2 class="section-title">Updates</h2>
                    <ul>
                        <?php foreach ($updates as $u): ?>
                            <li class="<?php echo $u[0]; ?>">
                                <span><?php echo e($u[1]); ?></span>
                                <a href="<?php echo e($u[2]); ?>" class="btn btn-sm <?php echo $u[0] === 'action' ? 'btn-primary' : 'btn-outline'; ?>"><?php echo e($u[3]); ?></a>
                            </li>
                        <?php endforeach; ?>
                    </ul>
                </div>
            <?php endif; ?>

            <div class="grid-4 mb-3">
                <div class="card stat amber"><span>Ready to pay</span><strong><?php echo $toPay; ?></strong></div>
                <div class="card stat green"><span>Crates in storage</span><strong><?php echo $activeStorage; ?></strong></div>
                <div class="card stat blue"><span>Applications</span><strong><?php echo count($applications); ?></strong></div>
                <div class="card stat"><span>Total paid</span><strong style="font-size:1.35rem;"><?php echo money($totalPaid); ?></strong></div>
            </div>

            <div class="card mb-3" id="bookings">
                <div class="flex-between mb-2">
                    <h2 class="section-title" style="margin:0;">Storage bookings</h2>
                    <a href="storage.php#request" class="btn btn-outline btn-sm">New request</a>
                </div>
                <?php if ($bookings): ?>
                    <div class="table-wrap">
                        <table class="table">
                            <thead><tr><th>#</th><th>Unit / market</th><th>Produce</th><th>Crates</th><th>Dates</th><th>Status</th><th class="num">Amount</th><th></th></tr></thead>
                            <tbody>
                                <?php foreach ($bookings as $b): ?>
                                    <tr>
                                        <td><?php echo (int)$b['booking_id']; ?></td>
                                        <td><?php echo e($b['unit_name'] ?: 'To be assigned'); ?><br><span class="note-small"><?php echo e($b['preferred_market']); ?></span></td>
                                        <td><?php echo e($b['produce_type']); ?></td>
                                        <td><?php echo (int)$b['crates']; ?></td>
                                        <td><?php echo e(date('j M', strtotime($b['start_date']))); ?> to <?php echo e(date('j M Y', strtotime($b['end_date']))); ?><br><span class="note-small"><?php echo (int)$b['days']; ?> day(s)</span></td>
                                        <td><span class="badge badge-<?php echo e($b['booking_status']); ?>"><?php echo e(status_label($b['booking_status'])); ?></span>
                                            <?php if ($b['staff_note']): ?><div class="note-small mt-1"><?php echo $b['booking_status'] === 'declined' ? '<strong>Reason:</strong> ' : ''; ?><?php echo e($b['staff_note']); ?></div><?php endif; ?></td>
                                        <td class="num"><?php echo (float)$b['total_amount'] > 0 ? money($b['total_amount']) : '-'; ?></td>
                                        <td class="num">
                                            <?php if ($b['booking_status'] === 'confirmed' && ($b['unit_status'] ?? '') === 'active'): ?>
                                                <a href="payment.php?type=storage&amp;id=<?php echo (int)$b['booking_id']; ?>" class="btn btn-green btn-sm">Pay</a>
                                            <?php elseif ($b['booking_status'] === 'confirmed'): ?>
                                                <span class="note-small">Unit not taking bookings</span>
                                            <?php elseif ($b['pay_id']): ?>
                                                <a href="payment_success.php?pay_id=<?php echo (int)$b['pay_id']; ?>" class="btn btn-outline btn-sm">Receipt</a>
                                            <?php endif; ?>
                                            <?php if (in_array($b['booking_status'], ['requested', 'confirmed'], true)): ?>
                                                <form action="../actions/cancel_booking_action.php" method="POST" class="inline-form" onsubmit="return confirm('Cancel this storage request?');">
                                                    <?php echo csrf_field(); ?>
                                                    <input type="hidden" name="booking_id" value="<?php echo (int)$b['booking_id']; ?>">
                                                    <button type="submit" class="btn btn-danger btn-sm">Cancel</button>
                                                </form>
                                            <?php endif; ?>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                <?php else: ?>
                    <p class="text-muted">No storage bookings yet. <a href="storage.php#request">Request cold storage space</a>.</p>
                <?php endif; ?>
            </div>

            <div class="card mb-3" id="applications">
                <h2 class="section-title">Franchise applications</h2>
                <?php if ($applications): ?>
                    <?php foreach ($applications as $a): ?>
                        <div class="app-item">
                            <div style="flex:1;min-width:260px;">
                                <h3 style="font-size:1.05rem;"><?php echo e($a['package_title']); ?> <span class="text-muted" style="font-weight:500;">#<?php echo (int)$a['application_id']; ?></span></h3>
                                <p class="note-small"><?php echo e($a['business_name']); ?> &middot; <?php echo e($a['preferred_location']); ?> &middot; submitted <?php echo e(date('j M Y', strtotime($a['submitted_at']))); ?></p>
                                <div class="tracker" aria-hidden="true">
                                    <?php foreach (app_steps($a['app_status']) as $label => $state): ?><div class="<?php echo $state; ?>"><?php echo $label; ?></div><?php endforeach; ?>
                                </div>
                                <?php if ($a['admin_note']): ?><div class="app-note"><strong>Note from KilimoChills:</strong> <?php echo nl2br(e($a['admin_note'])); ?></div><?php endif; ?>
                            </div>
                            <div style="text-align:right;">
                                <span class="badge badge-<?php echo e($a['app_status']); ?>"><?php echo e(status_label($a['app_status'])); ?></span>
                                <p class="mt-1 mb-1"><strong><?php echo money($a['package_price']); ?></strong> <span class="note-small">onboarding</span></p>
                                <?php if ($a['app_status'] === 'approved'): ?>
                                    <a href="payment.php?type=franchise&amp;id=<?php echo (int)$a['application_id']; ?>" class="btn btn-primary btn-sm">Pay onboarding fee</a>
                                <?php elseif ($a['app_status'] === 'info_requested'): ?>
                                    <a href="apply.php?app_id=<?php echo (int)$a['application_id']; ?>" class="btn btn-amber btn-sm">Add information</a>
                                <?php elseif ($a['app_status'] === 'paid' && $a['pay_id']): ?>
                                    <a href="payment_success.php?pay_id=<?php echo (int)$a['pay_id']; ?>" class="btn btn-outline btn-sm">Receipt</a>
                                <?php endif; ?>
                            </div>
                        </div>
                    <?php endforeach; ?>
                <?php else: ?>
                    <p class="text-muted">No franchise applications. <a href="franchise.php">Explore the franchise</a>.</p>
                <?php endif; ?>
            </div>

            <div class="card" id="payments">
                <h2 class="section-title">Payment history</h2>
                <?php if ($payments): ?>
                    <div class="table-wrap">
                        <table class="table">
                            <thead><tr><th>Date</th><th>Receipt</th><th>For</th><th>Method</th><th>Status</th><th class="num">Amount</th><th></th></tr></thead>
                            <tbody>
                                <?php foreach ($payments as $p): ?>
                                    <tr>
                                        <td><?php echo e(date('j M Y', strtotime($p['paid_at'] ?: $p['created_at']))); ?></td>
                                        <td>KC-<?php echo str_pad($p['pay_id'], 5, '0', STR_PAD_LEFT); ?></td>
                                        <td><?php echo e($p['item']); ?></td>
                                        <td><?php echo e($p['payment_method'] ?: '-'); ?></td>
                                        <td><span class="badge badge-<?php echo e($p['pay_status']); ?>"><?php echo e(status_label($p['pay_status'])); ?></span></td>
                                        <td class="num"><?php echo money($p['amount']); ?></td>
                                        <td><?php if ($p['pay_status'] === 'completed'): ?><a href="payment_success.php?pay_id=<?php echo (int)$p['pay_id']; ?>">Receipt</a><?php endif; ?></td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                <?php else: ?>
                    <p class="text-muted">No payments yet.</p>
                <?php endif; ?>
            </div>
        </div>
    </section>
</main>

<?php require_once __DIR__ . "/layout/footer.php"; ?>
