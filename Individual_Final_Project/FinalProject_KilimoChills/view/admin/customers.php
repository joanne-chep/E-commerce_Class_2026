<?php
// Vendor and franchisee accounts
// only admins can change roles
require_once __DIR__ . "/../../core/core.php";
require_once __DIR__ . "/../../controller/CustomerController.php";

require_staff();

$type = $_GET['type'] ?? null;
$controller = new CustomerController();
$listPage = $controller->getAllCustomers($type, current_page());
$customers = $listPage['rows'];
$counts = $controller->countByType();

$pageTitle = "Vendors & franchisees";
$adminPage = "customers";
require_once __DIR__ . "/../layout/admin_header.php";
?>

<div class="flex-between">
    <div>
        <h1>Vendors &amp; franchisees</h1>
        <p class="lead"><?php echo $counts['all']; ?> customer account(s): <?php echo $counts['vendor']; ?> vendors, <?php echo $counts['franchisee']; ?> franchisees, <?php echo $counts['both']; ?> both.</p>
    </div>
    <a href="../../actions/export_csv_action.php?type=customers<?php echo $type ? '&amp;account=' . e($type) : ''; ?>" class="btn btn-outline btn-sm">Export CSV</a>
</div>

<div class="toolbar">
    <a href="customers.php" class="btn btn-sm <?php echo !$type ? 'btn-dark' : 'btn-outline'; ?>">Everyone</a>
    <a href="customers.php?type=vendor" class="btn btn-sm <?php echo $type === 'vendor' ? 'btn-dark' : 'btn-outline'; ?>">Vendors</a>
    <a href="customers.php?type=franchisee" class="btn btn-sm <?php echo $type === 'franchisee' ? 'btn-dark' : 'btn-outline'; ?>">Franchisees</a>
</div>

<div class="table-wrap">
    <table class="table">
        <thead><tr><th>Name</th><th>Contact</th><th>Location</th><th>Type</th><th>Joined</th><th>Apps / bookings</th><th class="num">Paid</th><th>Role</th></tr></thead>
        <tbody>
            <?php if ($customers): foreach ($customers as $c): ?>
                <tr>
                    <td><strong><?php echo e($c['customer_name']); ?></strong></td>
                    <td><?php echo e($c['customer_email']); ?><br><span class="note-small"><?php echo e(format_ke_phone($c['customer_contact'])); ?></span></td>
                    <td><?php echo e($c['customer_city'] ?: '-'); ?><?php if ($c['customer_market']): ?><br><span class="note-small"><?php echo e($c['customer_market']); ?></span><?php endif; ?></td>
                    <td><?php echo e(account_type_label($c['account_type'])); ?></td>
                    <td><?php echo e(date('j M Y', strtotime($c['created_at']))); ?></td>
                    <td><?php echo (int)$c['application_count']; ?> / <?php echo (int)$c['booking_count']; ?></td>
                    <td class="num"><?php echo money($c['total_paid']); ?></td>
                    <td>
                        <?php if (is_admin() && (int)$c['customer_id'] !== (int)get_user_id()): ?>
                            <form action="../../actions/update_customer_action.php" method="POST" class="inline-form">
                                <?php echo csrf_field(); ?>
                                <input type="hidden" name="customer_id" value="<?php echo (int)$c['customer_id']; ?>">
                                <select name="user_role" data-current="<?php echo (int)$c['user_role']; ?>" style="width:auto;padding:5px 8px;"
                                        onchange="if (confirm('Change this account\'s role?')) { this.form.submit(); } else { this.value = this.dataset.current; }">
                                    <?php foreach ([ROLE_CUSTOMER, ROLE_MANAGER, ROLE_ADMIN] as $r): ?>
                                        <option value="<?php echo $r; ?>" <?php echo (int)$c['user_role'] === $r ? 'selected' : ''; ?>><?php echo e(role_label($r)); ?></option>
                                    <?php endforeach; ?>
                                </select>
                            </form>
                        <?php else: ?>
                            <?php echo e(role_label($c['user_role'])); ?>
                        <?php endif; ?>
                    </td>
                </tr>
            <?php endforeach; else: ?>
                <tr><td colspan="8" class="empty-state">No accounts yet.</td></tr>
            <?php endif; ?>
        </tbody>
    </table>
</div>
<?php echo pagination_links($listPage); ?>
<p class="note-small mt-2"><strong>Site manager</strong>: can manage storage bookings, units, vendors and enquiries, but not franchise applications, payments, packages or website content.</p>

<?php require_once __DIR__ . "/../layout/admin_footer.php"; ?>
