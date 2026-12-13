<?php
// Franchise applications: approve, reject or ask for more information
require_once __DIR__ . "/../../core/core.php";
require_once __DIR__ . "/../../controller/ApplicationController.php";

require_admin();

$applicationController = new ApplicationController();
$status = $_GET['status'] ?? null;
$viewId = isset($_GET['view']) ? filter_var($_GET['view'], FILTER_VALIDATE_INT) : null;
$selected = $viewId ? $applicationController->getApplicationById($viewId) : null;
$listPage = $applicationController->getAllApplications($status, current_page());
$applications = $listPage['rows'];
$counts = $applicationController->countByStatus();
$documents = $selected ? $applicationController->getDocuments($selected['application_id']) : [];
$sharedIdentity = $selected ? $applicationController->sharedIdentityCount($selected) : 0;
$ddChecks = ApplicationController::DD_CHECKS;

$pageTitle = "Applications";
$adminPage = "applications";
require_once __DIR__ . "/../layout/admin_header.php";
?>

<div class="flex-between">
    <div>
        <h1>Franchise applications</h1>
        <p class="lead">Approve, decline or follow up. Applicants are emailed automatically and can pay only after approval.</p>
    </div>
    <a href="../../actions/export_csv_action.php?type=applications" class="btn btn-outline btn-sm">Export CSV</a>
</div>

<?php if ($selected): ?>
    <div class="card mb-3">
        <div class="flex-between mb-2">
            <div>
                <h2 class="section-title" style="margin:0;">Application #<?php echo (int)$selected['application_id']; ?></h2>
                <p class="text-muted">Submitted <?php echo e(date('j M Y, g:i a', strtotime($selected['submitted_at']))); ?></p>
            </div>
            <span class="badge badge-<?php echo e($selected['app_status']); ?>"><?php echo e(status_label($selected['app_status'])); ?></span>
        </div>

        <div class="grid-2">
            <div>
                <h3 class="mb-1">Applicant</h3>
                <table class="table">
                    <tbody>
                        <tr><th scope="row">Name</th><td><?php echo e($selected['customer_name']); ?></td></tr>
                        <tr><th scope="row">Email</th><td><a href="mailto:<?php echo e($selected['customer_email']); ?>"><?php echo e($selected['customer_email']); ?></a></td></tr>
                        <tr><th scope="row">Phone</th><td><?php echo e(format_ke_phone($selected['customer_contact'])); ?></td></tr>
                        <tr><th scope="row">Lives in</th><td><?php echo e(($selected['customer_city'] ?: '-')); ?></td></tr>
                    </tbody>
                </table>
            </div>
            <div>
                <h3 class="mb-1">Business</h3>
                <table class="table">
                    <tbody>
                        <tr><th scope="row">Package</th><td><?php echo e($selected['package_title']); ?> (<?php echo money($selected['package_price']); ?>)</td></tr>
                        <tr><th scope="row">Business</th><td><?php echo e($selected['business_name']); ?></td></tr>
                        <tr><th scope="row">Type</th><td><?php echo e($selected['business_type']); ?></td></tr>
                        <tr><th scope="row">Experience</th><td><?php echo (int)$selected['years_experience']; ?> year(s)</td></tr>
                        <tr><th scope="row">Funding plan</th><td><?php echo e($selected['funding_plan']); ?></td></tr>
                        <tr><th scope="row">Location</th><td><?php echo e($selected['preferred_location']); ?></td></tr>
                        <?php if (!empty($selected['site_details'])): ?><tr><th scope="row">Site details</th><td><?php echo e($selected['site_details']); ?></td></tr><?php endif; ?>
                        <tr><th scope="row">Site</th><td><?php echo e(ApplicationController::SITE_OWNERSHIP[$selected['site_ownership']] ?? '-'); ?></td></tr>
                    </tbody>
                </table>
            </div>
        </div>

        <div class="grid-2 mt-2">
            <div>
                <h3 class="mb-1">Identity and references</h3>
                <table class="table">
                    <tbody>
                        <tr><th scope="row">National ID</th><td><?php echo e($selected['national_id'] ?: '-'); ?></td></tr>
                        <tr><th scope="row">KRA PIN</th><td><?php echo e($selected['kra_pin'] ?: '-'); ?></td></tr>
                        <tr><th scope="row">Registration no.</th><td><?php echo e($selected['business_reg_no'] ?: '-'); ?></td></tr>
                        <?php foreach ([1, 2] as $n): ?>
                            <tr><th scope="row">Referee <?php echo $n; ?></th><td><?php echo e($selected['referee_' . $n . '_name'] ?: '-'); ?><?php if ($selected['referee_' . $n . '_phone']): ?> &middot; <?php echo e(format_ke_phone($selected['referee_' . $n . '_phone'])); ?><?php endif; ?></td></tr>
                        <?php endforeach; ?>
                        <tr><th scope="row">Declaration</th><td><?php echo $selected['declaration_at'] ? 'Signed ' . e(date('j M Y, g:i a', strtotime($selected['declaration_at']))) : '-'; ?></td></tr>
                    </tbody>
                </table>
                <?php if ($sharedIdentity > 0): ?>
                    <div class="alert alert-error">Warning: this ID number or KRA PIN also appears on <?php echo (int)$sharedIdentity; ?> application(s) from another account.</div>
                <?php endif; ?>
            </div>
            <div>
                <h3 class="mb-1">Documents</h3>
                <ul class="doc-list">
                    <?php foreach (ApplicationController::DOCUMENT_TYPES as $type => $label): ?>
                        <li>
                            <span><?php echo e($label); ?></span>
                            <?php if (isset($documents[$type])): ?>
                                <a href="../../actions/view_document_action.php?doc_id=<?php echo (int)$documents[$type]['doc_id']; ?>" target="_blank">Open</a>
                            <?php else: ?>
                                <span class="note-small <?php echo $type !== 'business_cert' ? 'doc-missing' : ''; ?>">Not uploaded</span>
                            <?php endif; ?>
                        </li>
                    <?php endforeach; ?>
                </ul>
            </div>
        </div>

        <?php if ($selected['applicant_message']): ?>
            <div class="app-note mt-2"><strong>Applicant's message:</strong><br><?php echo nl2br(e($selected['applicant_message'])); ?></div>
        <?php endif; ?>

        <?php if ($selected['app_status'] === 'paid'): ?>
            <div class="alert alert-success mt-2">This application has been paid. <a href="../payment_success.php?pay_id=<?php echo (int)$selected['pay_id']; ?>">View receipt</a></div>
        <?php else: ?>
            <form action="../../actions/review_application_action.php" method="POST" class="mt-3">
                <?php echo csrf_field(); ?>
                <input type="hidden" name="application_id" value="<?php echo (int)$selected['application_id']; ?>">
                <h3 class="mb-1">Due diligence checklist</h3>
                <p class="note-small">Every check must be ticked before the application can be approved.</p>
                <div class="dd-list">
                    <?php foreach ($ddChecks as $key => $label): ?>
                        <label class="checkbox-line"><input type="checkbox" name="checks[<?php echo e($key); ?>]" value="1" <?php echo !empty($selected[$key]) ? 'checked' : ''; ?>> <?php echo e($label); ?></label>
                    <?php endforeach; ?>
                </div>
                <div class="form-row">
                    <div class="form-group">
                        <label for="app_status">Decision</label>
                        <select id="app_status" name="app_status" required>
                            <option value="approved" <?php echo $selected['app_status'] === 'approved' ? 'selected' : ''; ?>>Approve (applicant can pay)</option>
                            <option value="info_requested" <?php echo $selected['app_status'] === 'info_requested' ? 'selected' : ''; ?>>Follow up: ask for more information</option>
                            <option value="rejected" <?php echo $selected['app_status'] === 'rejected' ? 'selected' : ''; ?>>Reject</option>
                        </select>
                    </div>
                    <div class="form-group">
                        <label for="admin_note">Note to applicant <span class="hint">(required when requesting information)</span></label>
                        <textarea id="admin_note" name="admin_note" style="min-height:70px;"><?php echo e($selected['admin_note']); ?></textarea>
                    </div>
                </div>
                <button type="submit" class="btn btn-primary">Save and email applicant</button>
                <a href="applications.php" class="btn btn-outline">Close</a>
            </form>
        <?php endif; ?>
    </div>
<?php endif; ?>

<div class="toolbar">
    <a href="applications.php" class="btn btn-sm <?php echo !$status ? 'btn-dark' : 'btn-outline'; ?>">All</a>
    <?php foreach ($counts as $key => $total): ?>
        <a href="applications.php?status=<?php echo e($key); ?>" class="btn btn-sm <?php echo $status === $key ? 'btn-dark' : 'btn-outline'; ?>">
            <?php echo e(status_label($key)); ?> (<?php echo (int)$total; ?>)
        </a>
    <?php endforeach; ?>
</div>

<div class="table-wrap">
    <table class="table">
        <thead><tr><th>#</th><th>Applicant</th><th>Package</th><th>Location</th><th>Submitted</th><th>Status</th><th></th></tr></thead>
        <tbody>
            <?php if ($applications): ?>
                <?php foreach ($applications as $a): ?>
                    <tr>
                        <td><?php echo (int)$a['application_id']; ?></td>
                        <td><?php echo e($a['customer_name']); ?><br><span class="note-small"><?php echo e($a['business_name']); ?></span></td>
                        <td><?php echo e($a['package_title']); ?></td>
                        <td><?php echo e($a['preferred_location']); ?></td>
                        <td><?php echo e(date('j M Y', strtotime($a['submitted_at']))); ?></td>
                        <td><span class="badge badge-<?php echo e($a['app_status']); ?>"><?php echo e(status_label($a['app_status'])); ?></span></td>
                        <td class="num"><a href="applications.php?view=<?php echo (int)$a['application_id']; ?><?php echo $status ? '&amp;status=' . e($status) : ''; ?>" class="btn btn-outline btn-sm">Open</a></td>
                    </tr>
                <?php endforeach; ?>
            <?php else: ?>
                <tr><td colspan="7" class="empty-state">No applications found.</td></tr>
            <?php endif; ?>
        </tbody>
    </table>
</div>
<?php echo pagination_links($listPage); ?>

<?php require_once __DIR__ . "/../layout/admin_footer.php"; ?>
