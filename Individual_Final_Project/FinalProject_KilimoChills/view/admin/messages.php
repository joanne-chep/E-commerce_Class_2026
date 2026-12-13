<?php
// Contact and partner messages
require_once __DIR__ . "/../../core/core.php";
require_once __DIR__ . "/../../controller/ContentController.php";

require_staff();

$types = ContentController::enquiryTypes();
$type = $_GET['type'] ?? null;
$controller = new ContentController();
$enquiries = $controller->getAllEnquiries($type);

$pageTitle = "Enquiries";
$adminPage = "messages";
require_once __DIR__ . "/../layout/admin_header.php";
?>

<div class="flex-between">
    <div>
        <h1>Enquiries</h1>
        <p class="lead">Contact Us messages and investor / partner enquiries. Reply by email, then mark them as read.</p>
    </div>
    <a href="../../actions/export_csv_action.php?type=enquiries" class="btn btn-outline btn-sm">Export CSV</a>
</div>

<div class="toolbar">
    <a href="messages.php" class="btn btn-sm <?php echo !$type ? 'btn-dark' : 'btn-outline'; ?>">All</a>
    <?php foreach ($types as $value => $label): ?>
        <a href="messages.php?type=<?php echo e($value); ?>" class="btn btn-sm <?php echo $type === $value ? 'btn-dark' : 'btn-outline'; ?>"><?php echo e($label); ?></a>
    <?php endforeach; ?>
</div>

<?php if ($enquiries): foreach ($enquiries as $m): ?>
    <div class="card mb-2" style="<?php echo $m['is_read'] ? 'opacity:.75;' : 'border-left:4px solid var(--blue);'; ?>">
        <div class="flex-between">
            <div>
                <span class="badge <?php echo $m['enquiry_type'] === 'general' ? 'badge-muted' : 'badge-confirmed'; ?>"><?php echo e($types[$m['enquiry_type']] ?? $m['enquiry_type']); ?></span>
                <h3 class="mt-1"><?php echo e($m['subject']); ?></h3>
                <p class="note-small">
                    <?php echo e($m['sender_name']); ?><?php echo $m['organisation'] ? ' &middot; <strong>' . e($m['organisation']) . '</strong>' : ''; ?> &middot;
                    <a href="mailto:<?php echo e($m['sender_email']); ?>?subject=<?php echo rawurlencode('Re: ' . $m['subject']); ?>"><?php echo e($m['sender_email']); ?></a>
                    <?php if ($m['sender_phone']): ?> &middot; <?php echo e(format_ke_phone($m['sender_phone'])); ?><?php endif; ?>
                    &middot; <?php echo e(date('j M Y, g:i a', strtotime($m['sent_at']))); ?>
                </p>
            </div>
            <?php if (!$m['is_read']): ?>
                <form action="../../actions/mark_message_read_action.php" method="POST">
                    <?php echo csrf_field(); ?>
                    <input type="hidden" name="message_id" value="<?php echo (int)$m['enquiry_id']; ?>">
                    <button type="submit" class="btn btn-outline btn-sm">Mark as read</button>
                </form>
            <?php else: ?>
                <span class="badge badge-muted">Read</span>
            <?php endif; ?>
        </div>
        <p class="mt-1" style="color:var(--navy-2);"><?php echo nl2br(e($m['message_body'])); ?></p>
    </div>
<?php endforeach; else: ?>
    <div class="card empty-state">No enquiries yet.</div>
<?php endif; ?>

<?php require_once __DIR__ . "/../layout/admin_footer.php"; ?>
