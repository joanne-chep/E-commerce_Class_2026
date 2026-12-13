<?php
// Vendor storage requests and bookings
// confirm (price is worked out), decline or reopen
require_once __DIR__ . "/../../core/core.php";
require_once __DIR__ . "/../../controller/BookingController.php";

require_staff();

$controller = new BookingController();
$status = $_GET['status'] ?? null;
$viewId = isset($_GET['view']) ? (int)$_GET['view'] : 0;
$selected = $viewId ? $controller->getBookingById($viewId) : null;
$listPage = $controller->getAllBookings($status, current_page());
$bookings = $listPage['rows'];
$counts = $controller->countByStatus();
$units = $controller->getAllUnits(true);

$pageTitle = "Storage bookings";
$adminPage = "bookings";
require_once __DIR__ . "/../layout/admin_header.php";
?>

<div class="flex-between">
    <div>
        <h1>Storage bookings</h1>
        <p class="lead">Confirm vendor requests by assigning a unit. The vendor is emailed and can then pay with M-Pesa.</p>
    </div>
    <a href="../../actions/export_csv_action.php?type=bookings" class="btn btn-outline btn-sm">Export CSV</a>
</div>

<?php if ($selected): ?>
    <div class="card mb-3">
        <div class="flex-between mb-2">
            <h2 class="section-title" style="margin:0;">Booking #<?php echo (int)$selected['booking_id']; ?></h2>
            <span class="badge badge-<?php echo e($selected['booking_status']); ?>"><?php echo e(status_label($selected['booking_status'])); ?></span>
        </div>
        <div class="grid-2">
            <table class="table"><tbody>
                <tr><th scope="row">Vendor</th><td><?php echo e($selected['customer_name']); ?></td></tr>
                <tr><th scope="row">Phone</th><td><?php echo e(format_ke_phone($selected['customer_contact'])); ?></td></tr>
                <tr><th scope="row">Email</th><td><a href="mailto:<?php echo e($selected['customer_email']); ?>"><?php echo e($selected['customer_email']); ?></a></td></tr>
                <tr><th scope="row">Requested</th><td><?php echo e(date('j M Y, g:i a', strtotime($selected['created_at']))); ?></td></tr>
            </tbody></table>
            <table class="table"><tbody>
                <tr><th scope="row">Market</th><td><?php echo e($selected['preferred_market']); ?></td></tr>
                <tr><th scope="row">Produce</th><td><?php echo e($selected['produce_type']); ?></td></tr>
                <tr><th scope="row">Storage</th><td><?php echo (int)$selected['crates']; ?> crate<?php echo (int)$selected['crates'] === 1 ? '' : 's'; ?> for <?php echo (int)$selected['days']; ?> day<?php echo (int)$selected['days'] === 1 ? '' : 's'; ?> (<?php echo e(date('j M Y', strtotime($selected['start_date']))); ?> to <?php echo e(date('j M Y', strtotime($selected['end_date']))); ?>)</td></tr>
                <tr><th scope="row">Amount</th><td><?php echo (float)$selected['total_amount'] > 0 ? money($selected['total_amount']) : 'Set when confirmed'; ?></td></tr>
            </tbody></table>
        </div>
        <?php if ($selected['vendor_note']): ?><div class="app-note mt-2"><strong>Vendor's note:</strong> <?php echo nl2br(e($selected['vendor_note'])); ?></div><?php endif; ?>

        <?php if (in_array($selected['booking_status'], ['requested', 'confirmed', 'declined'], true)): ?>
            <form action="../../actions/review_booking_action.php" method="POST" class="mt-3">
                <?php echo csrf_field(); ?>
                <input type="hidden" name="booking_id" value="<?php echo (int)$selected['booking_id']; ?>">
                <div class="form-row">
                    <div class="form-group">
                        <label for="booking_status">Decision</label>
                        <select id="booking_status" name="booking_status">
                            <option value="confirmed">Confirm (vendor can pay)</option>
                            <option value="declined" <?php echo $selected['booking_status'] === 'declined' ? 'selected' : ''; ?>>Not accepted (write the reason below)</option>
                            <option value="requested">Back to "requested"</option>
                        </select>
                    </div>
                    <div class="form-group">
                        <label for="unit_id">Unit</label>
                        <select id="unit_id" name="unit_id">
                            <option value="">Choose a unit</option>
                            <?php foreach ($units as $u): ?>
                                <option value="<?php echo (int)$u['unit_id']; ?>" <?php echo (int)$selected['unit_id'] === (int)$u['unit_id'] ? 'selected' : ''; ?>>
                                    <?php echo e($u['unit_name'] . ' at ' . $u['market_name'] . ' (' . money($u['price_per_crate_day']) . '/crate/day, ' . max(0, $u['capacity_crates'] - $u['crates_in_use']) . ' free today)'); ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                </div>
                <div class="form-group">
                    <label for="staff_note">Note to the vendor <span class="hint">(included in the email; required when not accepted)</span></label>
                    <textarea id="staff_note" name="staff_note" style="min-height:70px;"><?php echo e($selected['staff_note']); ?></textarea>
                </div>
                <button type="submit" class="btn btn-primary">Save and email vendor</button>
                <a href="bookings.php" class="btn btn-outline">Close</a>
            </form>
        <?php elseif ($selected['pay_id']): ?>
            <div class="alert alert-success mt-2">Paid. <?php if (is_admin()): ?><a href="../payment_success.php?pay_id=<?php echo (int)$selected['pay_id']; ?>">View receipt</a><?php endif; ?></div>
        <?php endif; ?>
    </div>
<?php endif; ?>

<div class="toolbar">
    <a href="bookings.php" class="btn btn-sm <?php echo !$status ? 'btn-dark' : 'btn-outline'; ?>">All</a>
    <?php foreach ($counts as $key => $n): ?>
        <a href="bookings.php?status=<?php echo e($key); ?>" class="btn btn-sm <?php echo $status === $key ? 'btn-dark' : 'btn-outline'; ?>"><?php echo e(status_label($key)); ?> (<?php echo (int)$n; ?>)</a>
    <?php endforeach; ?>
</div>

<div class="table-wrap">
    <table class="table">
        <thead><tr><th>#</th><th>Vendor</th><th>Market / unit</th><th>Crates</th><th>Dates</th><th>Status</th><th class="num">Amount</th><th></th></tr></thead>
        <tbody>
            <?php if ($bookings): foreach ($bookings as $b): ?>
                <tr>
                    <td><?php echo (int)$b['booking_id']; ?></td>
                    <td><?php echo e($b['customer_name']); ?><br><span class="note-small"><?php echo e(format_ke_phone($b['customer_contact'])); ?></span></td>
                    <td><?php echo e($b['unit_name'] ?: '-'); ?><br><span class="note-small"><?php echo e($b['preferred_market']); ?></span></td>
                    <td><?php echo (int)$b['crates']; ?></td>
                    <td><?php echo e(date('j M', strtotime($b['start_date']))); ?> to <?php echo e(date('j M', strtotime($b['end_date']))); ?></td>
                    <td><span class="badge badge-<?php echo e($b['booking_status']); ?>"><?php echo e(status_label($b['booking_status'])); ?></span></td>
                    <td class="num"><?php echo (float)$b['total_amount'] > 0 ? money($b['total_amount']) : '-'; ?></td>
                    <td class="num"><a href="bookings.php?view=<?php echo (int)$b['booking_id']; ?><?php echo $status ? '&amp;status=' . e($status) : ''; ?>" class="btn btn-outline btn-sm">Open</a></td>
                </tr>
            <?php endforeach; else: ?>
                <tr><td colspan="8" class="empty-state">No bookings found.</td></tr>
            <?php endif; ?>
        </tbody>
    </table>
</div>
<?php echo pagination_links($listPage); ?>

<?php require_once __DIR__ . "/../layout/admin_footer.php"; ?>
