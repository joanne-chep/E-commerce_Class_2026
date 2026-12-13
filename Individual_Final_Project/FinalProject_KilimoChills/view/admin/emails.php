<?php
// Every automatic email the site has sent
require_once __DIR__ . "/../../core/core.php";
require_once __DIR__ . "/../../controller/NotificationController.php";

require_admin();

$emails = (new NotificationController())->getLog();
$openId = isset($_GET['view']) ? (int)$_GET['view'] : 0;

$pageTitle = "Emails sent";
$adminPage = "emails";
require_once __DIR__ . "/../layout/admin_header.php";
?>

<h1>Emails sent</h1>
<p class="lead">Confirmation emails sent to customers and staff.</p>

<div class="table-wrap">
    <table class="table">
        <thead><tr><th>When</th><th>To</th><th>Subject</th><th>Status</th><th></th></tr></thead>
        <tbody>
            <?php if ($emails): foreach ($emails as $m): ?>
                <tr>
                    <td><?php echo e(date('j M Y, g:i a', strtotime($m['created_at']))); ?></td>
                    <td><?php echo e($m['recipient']); ?></td>
                    <td><?php echo e($m['subject']); ?>
                        <?php if ($openId === (int)$m['email_id']): ?><pre style="white-space:pre-wrap;font-family:inherit;background:var(--bg);padding:12px;border-radius:8px;margin-top:8px;"><?php echo e($m['body']); ?></pre><?php endif; ?>
</td>
                    <td><span class="badge <?php echo $m['send_status'] === 'sent' ? 'badge-paid' : 'badge-failed'; ?>"><?php echo $m['send_status'] === 'sent' ? 'Sent' : 'Not delivered'; ?></span></td>
                    <td class="num"><a href="emails.php?view=<?php echo (int)$m['email_id']; ?>" class="btn btn-outline btn-sm">Read</a></td>
                </tr>
            <?php endforeach; else: ?>
                <tr><td colspan="5" class="empty-state">No emails yet.</td></tr>
            <?php endif; ?>
        </tbody>
    </table>
</div>

<?php require_once __DIR__ . "/../layout/admin_footer.php"; ?>
