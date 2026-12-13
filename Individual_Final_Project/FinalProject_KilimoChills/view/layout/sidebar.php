<?php
/*
 * AI Contribution: 0%
 * Independent Contribution: 100%
 *
 * Independently developed:
 * Admin menu and badges
 *Sidebar from my lab
 *Developed independently because I already had an understanding of the workflow from the labs and the team project
 */
// Admin menu, site managers only see the storage side
require_once __DIR__ . "/../../controller/ApplicationController.php";
require_once __DIR__ . "/../../controller/BookingController.php";
require_once __DIR__ . "/../../controller/ContentController.php";
require_once __DIR__ . "/../../controller/OrderController.php";

$adminPage = $adminPage ?? "";

$sidebarAppCounts = (new ApplicationController())->countByStatus();
$sidebarBookingCounts = (new BookingController())->countByStatus();
$sidebarUnread = (new ContentController())->countUnreadEnquiries();
$sidebarAwaiting = is_admin() ? (new OrderController())->countAwaiting() : 0;

// link, label, badge number, admin only
$adminLinks = [
    'dashboard'    => ['view/admin/dashboard.php', 'Dashboard', 0, false],
    'applications' => ['view/admin/applications.php', 'Franchise applications', $sidebarAppCounts['pending'], true],
    'bookings'     => ['view/admin/bookings.php', 'Storage bookings', $sidebarBookingCounts['requested'], false],
    'units'        => ['view/admin/units.php', 'Units & occupancy', 0, false],
    'markets'      => ['view/admin/markets.php', 'Cities & markets', 0, false],
    'orders'       => ['view/admin/orders.php' . ($sidebarAwaiting ? '?status=awaiting_verification' : ''), 'Payments', $sidebarAwaiting, true],
    'customers'    => ['view/admin/customers.php', 'Vendors & franchisees', 0, false],
    'messages'     => ['view/admin/messages.php', 'Enquiries', $sidebarUnread, false],
    'packages'     => ['view/admin/package.php', 'Franchise packages', 0, true],
    'content'      => ['view/admin/content.php', 'Website content', 0, true],
    'emails'       => ['view/admin/emails.php', 'Emails sent', 0, true],
];
?>
<aside class="admin-sidebar" aria-label="Admin">
    <div class="side-label">KilimoChills admin</div>
    <div class="who"><?php echo e($_SESSION['kc_customer_name'] ?? ''); ?> &middot; <?php echo e(role_label(get_user_role())); ?></div>
    <?php foreach ($adminLinks as $key => $link): ?>
        <?php if ($link[3] && !is_admin()) { continue; } ?>
        <a href="<?php echo app_url($link[0]); ?>" class="<?php echo $adminPage === $key ? 'active' : ''; ?>">
            <span><?php echo e($link[1]); ?></span>
            <?php if ($link[2] > 0): ?><span class="count"><?php echo (int)$link[2]; ?></span><?php endif; ?>
        </a>
    <?php endforeach; ?>
    <div class="side-label">Website</div>
    <a href="<?php echo app_url('view/profile.php'); ?>"><span>My profile</span></a>
    <a href="<?php echo app_url('index.php'); ?>"><span>View website</span></a>
    <form action="<?php echo app_url('actions/logout_action.php'); ?>" method="POST"><?php echo csrf_field(); ?><button type="submit" class="side-logout"><span>Log out</span></button></form>
</aside>
