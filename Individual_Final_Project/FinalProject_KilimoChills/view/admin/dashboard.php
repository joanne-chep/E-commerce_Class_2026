<?php
// Admin dashboard: key numbers, occupancy and what needs attention
require_once __DIR__ . "/../../core/core.php";
require_once __DIR__ . "/../../controller/ApplicationController.php";
require_once __DIR__ . "/../../controller/BookingController.php";
require_once __DIR__ . "/../../controller/OrderController.php";
require_once __DIR__ . "/../../controller/CustomerController.php";
require_once __DIR__ . "/../../controller/ContentController.php";

require_staff();

$appCounts = (new ApplicationController())->countByStatus();
$bookingController = new BookingController();
$bookingCounts = $bookingController->countByStatus();
$units = $bookingController->getAllUnits();
$newRequests = array_slice($bookingController->getAllBookings('requested', 1)['rows'], 0, 6);
$customerCounts = (new CustomerController())->countByType();
$unread = (new ContentController())->countUnreadEnquiries();

$orderController = new OrderController();
$totals = is_admin() ? $orderController->getSalesTotals() : null;
$byMonth = is_admin() ? $orderController->getSalesByMonth() : [];
$pendingApps = is_admin() ? array_slice((new ApplicationController())->getAllApplications('pending', 1)['rows'], 0, 6) : [];

$capacity = 0; $inUse = 0;
foreach ($units as $u) { if ($u['unit_status'] === 'active') { $capacity += (int)$u['capacity_crates']; $inUse += (int)$u['crates_in_use']; } }
$occupancy = $capacity > 0 ? round($inUse / $capacity * 100) : 0;

$pageTitle = "Admin dashboard";
$adminPage = "dashboard";
require_once __DIR__ . "/../layout/admin_header.php";
?>

<h1>Dashboard</h1>
<p class="lead">Welcome back, <?php echo e($_SESSION['kc_customer_name']); ?>.</p>

<div class="grid-4 mb-3">
    <?php if (is_admin()): ?>
        <div class="card stat green"><span>Total received</span><strong style="font-size:1.35rem;"><?php echo money($totals['all']); ?></strong></div>
        <div class="card stat amber"><span>Applications to review</span><strong><?php echo $appCounts['pending']; ?></strong></div>
    <?php else: ?>
        <div class="card stat green"><span>Vendors registered</span><strong><?php echo $customerCounts['vendor'] + $customerCounts['both']; ?></strong></div>
        <div class="card stat"><span>Active bookings</span><strong><?php echo $bookingCounts['paid']; ?></strong></div>
    <?php endif; ?>
    <div class="card stat blue"><span>Storage requests</span><strong><?php echo $bookingCounts['requested']; ?></strong></div>
    <div class="card stat"><span>Occupancy today</span><strong><?php echo $occupancy; ?>%</strong></div>
</div>

<div class="grid-2 mb-3">
    <div class="card">
        <div class="flex-between mb-2">
            <h2 class="section-title" style="margin:0;">Units &amp; occupancy</h2>
            <a href="units.php">Manage units</a>
        </div>
        <div class="table-wrap"><table class="table">
            <thead><tr><th>Unit</th><th>Status</th><th>In use today</th><th></th></tr></thead>
            <tbody>
                <?php foreach ($units as $u): $pct = $u['capacity_crates'] > 0 ? round($u['crates_in_use'] / $u['capacity_crates'] * 100) : 0; ?>
                    <tr>
                        <td><strong><?php echo e($u['unit_name']); ?></strong><br><span class="note-small"><?php echo e($u['market_name']); ?></span></td>
                        <td><span class="badge badge-<?php echo e($u['unit_status']); ?>"><?php echo e(ucfirst($u['unit_status'])); ?></span></td>
                        <td><?php echo (int)$u['crates_in_use']; ?> / <?php echo (int)$u['capacity_crates']; ?> crates<br><span class="note-small"><?php echo (int)$u['vendors_now']; ?> vendor(s)</span></td>
                        <td style="width:30%;"><div class="bar"><i class="<?php echo $pct >= 90 ? 'full' : ($pct >= 70 ? 'warn' : ''); ?>" style="width:<?php echo $pct; ?>%"></i></div></td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table></div>
    </div>

    <div class="card">
        <div class="flex-between mb-2">
            <h2 class="section-title" style="margin:0;">New storage requests</h2>
            <a href="bookings.php?status=requested">All requests</a>
        </div>
        <?php if ($newRequests): ?>
            <div class="table-wrap"><table class="table">
                <tbody>
                    <?php foreach ($newRequests as $b): ?>
                        <tr>
                            <td><strong><?php echo e($b['customer_name']); ?></strong><br><span class="note-small"><?php echo (int)$b['crates']; ?> crate(s) &middot; <?php echo e($b['preferred_market']); ?> &middot; from <?php echo e(date('j M', strtotime($b['start_date']))); ?></span></td>
                            <td class="num"><a href="bookings.php?view=<?php echo (int)$b['booking_id']; ?>" class="btn btn-outline btn-sm">Review</a></td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table></div>
        <?php else: ?>
            <p class="text-muted">No new requests.</p>
        <?php endif; ?>
        <?php if ($unread): ?><div class="alert alert-info mt-2"><?php echo $unread; ?> unread enquiry/enquiries. <a href="messages.php">Read</a></div><?php endif; ?>
    </div>
</div>

<?php if (is_admin()): ?>
<div class="grid-2">
    <div class="card">
        <div class="flex-between mb-2">
            <h2 class="section-title" style="margin:0;">Payments by month</h2>
            <a href="../../actions/export_csv_action.php?type=payments" class="btn btn-outline btn-sm">Export CSV</a>
        </div>
        <div class="grid-2 mb-2">
            <div class="card-grey card stat"><span>Franchise fees</span><strong style="font-size:1.2rem;"><?php echo money($totals['franchise']); ?></strong><div class="note-small"><?php echo $totals['franchise_n']; ?> payment(s)</div></div>
            <div class="card-grey card stat"><span>Storage</span><strong style="font-size:1.2rem;"><?php echo money($totals['storage']); ?></strong><div class="note-small"><?php echo $totals['storage_n']; ?> payment(s)</div></div>
        </div>
        <?php if ($byMonth): ?>
            <div class="table-wrap"><table class="table">
                <thead><tr><th>Month</th><th class="num">Franchise</th><th class="num">Storage</th><th class="num">Total</th></tr></thead>
                <tbody>
                    <?php foreach ($byMonth as $m): ?>
                        <tr><td><?php echo e(date('M Y', strtotime($m['month'] . '-01'))); ?></td><td class="num"><?php echo money($m['franchise']); ?></td><td class="num"><?php echo money($m['storage']); ?></td><td class="num"><strong><?php echo money($m['total']); ?></strong></td></tr>
                    <?php endforeach; ?>
                </tbody>
            </table></div>
        <?php else: ?>
            <p class="text-muted">No payments yet.</p>
        <?php endif; ?>
    </div>

    <div class="card">
        <div class="flex-between mb-2">
            <h2 class="section-title" style="margin:0;">Franchise applications</h2>
            <a href="applications.php">Review all</a>
        </div>
        <div class="toolbar">
            <?php foreach ($appCounts as $status => $n): ?>
                <a href="applications.php?status=<?php echo e($status); ?>" class="badge badge-<?php echo e($status); ?>" style="text-decoration:none;"><?php echo e(status_label($status)); ?>: <?php echo (int)$n; ?></a>
            <?php endforeach; ?>
        </div>
        <?php if ($pendingApps): ?>
            <div class="table-wrap"><table class="table">
                <tbody>
                    <?php foreach ($pendingApps as $a): ?>
                        <tr>
                            <td><strong><?php echo e($a['customer_name']); ?></strong><br><span class="note-small"><?php echo e($a['preferred_location']); ?> &middot; <?php echo e($a['funding_plan']); ?></span></td>
                            <td class="num"><a href="applications.php?view=<?php echo (int)$a['application_id']; ?>" class="btn btn-outline btn-sm">Review</a></td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table></div>
        <?php else: ?>
            <p class="text-muted">Nothing waiting for review.</p>
        <?php endif; ?>
    </div>
</div>
<?php endif; ?>

<?php require_once __DIR__ . "/../layout/admin_footer.php"; ?>
