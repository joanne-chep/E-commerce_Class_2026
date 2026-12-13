<?php
// Payments, M-Pesa codes to confirm and the Till / Paybill details
require_once __DIR__ . "/../../core/core.php";
require_once __DIR__ . "/../../controller/OrderController.php";

require_admin();

$controller = new OrderController();
$showAll = isset($_GET['all']);
$awaitingTab = ($_GET['status'] ?? '') === 'awaiting_verification';
$listPage = $controller->getAllPayments($awaitingTab ? 'awaiting_verification' : !$showAll, current_page());
$payments = $listPage['rows'];
$totals = $controller->getSalesTotals();
$awaitingCount = $controller->countAwaiting();
$mpesa = $controller->getMpesaDetails();

$pageTitle = "Payments";
$adminPage = "orders";
require_once __DIR__ . "/../layout/admin_header.php";
?>

<div class="flex-between">
    <div>
        <h1>Payments</h1>
        <p class="lead"><?php echo money($totals['all']); ?> received &middot; <?php echo money($totals['franchise']); ?> franchise fees &middot; <?php echo money($totals['storage']); ?> storage</p>
    </div>
    <a href="../../actions/export_csv_action.php?type=payments" class="btn btn-outline btn-sm">Export CSV</a>
</div>

<details class="card mb-3" <?php echo $mpesa['number'] === '' ? 'open' : ''; ?>>
    <summary><strong>M-Pesa details customers pay to</strong>
        <?php if ($mpesa['number'] !== ''): ?>
            <span class="note-small">&middot; <?php echo e(ucfirst($mpesa['type'])); ?> <?php echo e($mpesa['number']); ?> (<?php echo e($mpesa['name']); ?>)</span>
        <?php else: ?>
            <span class="badge badge-pending">Not set up, customers can't pay yet</span>
        <?php endif; ?>
    </summary>
    <form action="../../actions/save_mpesa_settings_action.php" method="POST" class="mt-2">
        <?php echo csrf_field(); ?>
        <div class="form-row">
            <div class="form-group">
                <label for="mpesa_type">Type</label>
                <select id="mpesa_type" name="mpesa_type">
                    <option value="till" <?php echo $mpesa['type'] === 'till' ? 'selected' : ''; ?>>Till number (Buy Goods)</option>
                    <option value="paybill" <?php echo $mpesa['type'] === 'paybill' ? 'selected' : ''; ?>>Paybill number</option>
                </select>
            </div>
            <div class="form-group">
                <label for="mpesa_number">Number</label>
                <input type="text" id="mpesa_number" name="mpesa_number" inputmode="numeric" maxlength="7" required value="<?php echo e($mpesa['number']); ?>">
            </div>
            <div class="form-group">
                <label for="mpesa_name">Name shown on M-Pesa</label>
                <input type="text" id="mpesa_name" name="mpesa_name" maxlength="60" required value="<?php echo e($mpesa['name']); ?>">
            </div>
        </div>
        <button type="submit" class="btn btn-primary btn-sm">Save M-Pesa details</button>
    </form>
</details>

<div class="toolbar">
    <a href="orders.php?status=awaiting_verification" class="btn btn-sm <?php echo $awaitingTab ? 'btn-dark' : 'btn-outline'; ?>">To confirm (<?php echo (int)$awaitingCount; ?>)</a>
    <a href="orders.php" class="btn btn-sm <?php echo (!$showAll && !$awaitingTab) ? 'btn-dark' : 'btn-outline'; ?>">Completed</a>
    <a href="orders.php?all=1" class="btn btn-sm <?php echo $showAll ? 'btn-dark' : 'btn-outline'; ?>">All attempts</a>
</div>

<?php if ($awaitingTab): ?>
    <p class="note-small mb-2">Open your M-Pesa statement (M-Pesa app or the Safaricom business portal). Confirm a payment only when the code, amount and phone number all match.</p>
<?php endif; ?>

<div class="table-wrap">
    <table class="table">
        <thead><tr><th>Date</th><th>Receipt / code</th><th>Customer</th><th>For</th><th>Paid from</th><th>Status</th><th class="num">Amount</th><th></th></tr></thead>
        <tbody>
            <?php if ($payments): foreach ($payments as $p): ?>
                <tr>
                    <td><?php echo e(date('j M Y, g:i a', strtotime($p['paid_at'] ?: $p['created_at']))); ?></td>
                    <td>KC-<?php echo str_pad($p['pay_id'], 5, '0', STR_PAD_LEFT); ?><br><strong class="note-small"><?php echo e($p['confirmation_code'] ?: $p['merchant_reference']); ?></strong></td>
                    <td><?php echo e($p['customer_name']); ?><br><span class="note-small"><?php echo e($p['customer_email']); ?></span></td>
                    <td><?php echo e($p['item']); ?></td>
                    <td><?php echo e($p['payment_account'] ? format_ke_phone($p['payment_account']) : '-'); ?><br><span class="note-small"><?php echo e($p['payment_method'] ?: ''); ?></span></td>
                    <td><span class="badge badge-<?php echo e($p['pay_status']); ?>"><?php echo e(status_label($p['pay_status'])); ?></span>
                        <?php if (!empty($p['review_note'])): ?><br><span class="note-small"><?php echo e($p['review_note']); ?></span><?php endif; ?></td>
                    <td class="num"><?php echo money($p['amount']); ?></td>
                    <td class="num">
                        <?php if ($p['pay_status'] === 'completed'): ?>
                            <a href="../payment_success.php?pay_id=<?php echo (int)$p['pay_id']; ?>" class="btn btn-outline btn-sm">Receipt</a>
                        <?php elseif ($p['pay_status'] === 'awaiting_verification'): ?>
                            <form action="../../actions/verify_payment_action.php" method="POST" class="verify-form">
                                <?php echo csrf_field(); ?>
                                <input type="hidden" name="pay_id" value="<?php echo (int)$p['pay_id']; ?>">
                                <input type="text" name="review_note" maxlength="200" placeholder="Reason (needed to reject)">
                                <button type="submit" name="decision" value="confirm" class="btn btn-green btn-sm">Confirm</button>
                                <button type="submit" name="decision" value="reject" class="btn btn-outline btn-sm">Reject</button>
                            </form>
                        <?php endif; ?>
                    </td>
                </tr>
            <?php endforeach; else: ?>
                <tr><td colspan="8" class="empty-state"><?php echo $awaitingTab ? 'No M-Pesa codes waiting.' : 'No payments yet.'; ?></td></tr>
            <?php endif; ?>
        </tbody>
    </table>
</div>
<?php echo pagination_links($listPage); ?>

<?php require_once __DIR__ . "/../layout/admin_footer.php"; ?>
