<?php
// Franchise packages: add, edit, hide and remove
require_once __DIR__ . "/../../core/core.php";
require_once __DIR__ . "/../../controller/PackageController.php";

require_admin();

$packageController = new PackageController();

$edit_mode = false;
$edit = null;
if (isset($_GET['edit_id'])) {
    $edit = $packageController->getPackageById($_GET['edit_id']);
    $edit_mode = (bool)$edit;
}
$packages = $packageController->getAllPackages();

// Current value for a form field when editing
function pkg_val($edit, $key, $default = '')
{
    return $edit ? ($edit[$key] ?? $default) : $default;
}

$pageTitle = "Franchise Packages";
$adminPage = "packages";
require_once __DIR__ . "/../layout/admin_header.php";
?>

<h1>Franchise packages</h1>
<p class="lead">Franchise packages shown on the Franchise page. All amounts in KES. The onboarding fee is what approved applicants pay online.</p>

<div class="card mb-3">
    <h2 class="section-title"><?php echo $edit_mode ? 'Edit: ' . e($edit['package_title']) : 'Add a new package'; ?></h2>
    <form action="../../actions/<?php echo $edit_mode ? 'update_package_action.php' : 'add_package_action.php'; ?>" method="POST" enctype="multipart/form-data" data-validate novalidate>
        <?php echo csrf_field(); ?>
        <?php if ($edit_mode): ?>
            <input type="hidden" name="package_id" value="<?php echo (int)$edit['package_id']; ?>">
            <input type="hidden" name="old_image" value="<?php echo e($edit['package_image']); ?>">
        <?php endif; ?>

        <div class="form-row">
            <div class="form-group">
                <label for="package_title">Package title</label>
                <input type="text" id="package_title" name="package_title" required maxlength="100" value="<?php echo e(pkg_val($edit, 'package_title')); ?>" placeholder="e.g. KilimoChills Franchise Unit">
                <div class="field-error" data-for="package_title"></div>
            </div>
            <div class="form-group">
                <label for="package_tier">Tier</label>
                <input type="text" id="package_tier" name="package_tier" required maxlength="30" value="<?php echo e(pkg_val($edit, 'package_tier')); ?>" placeholder="e.g. Standard">
                <div class="field-error" data-for="package_tier"></div>
            </div>
        </div>
        <div class="form-row">
            <div class="form-group">
                <label for="package_price">Onboarding fee (KES) <span class="hint">- paid online after approval</span></label>
                <input type="number" id="package_price" name="package_price" required min="1" step="0.01" value="<?php echo e(pkg_val($edit, 'package_price')); ?>">
                <div class="field-error" data-for="package_price"></div>
            </div>
            <div class="form-group">
                <label for="unit_cost">Unit cost (KES)</label>
                <input type="number" id="unit_cost" name="unit_cost" required min="0" step="0.01" value="<?php echo e(pkg_val($edit, 'unit_cost', '0')); ?>">
            </div>
        </div>
        <div class="form-row">
            <div class="form-group">
                <label for="royalty_percent">Royalty (% of unit revenue)</label>
                <input type="number" id="royalty_percent" name="royalty_percent" required min="0" max="100" step="0.01" value="<?php echo e(pkg_val($edit, 'royalty_percent', '0')); ?>">
            </div>
            <div class="form-group">
                <label for="package_capacity">Storage capacity</label>
                <input type="text" id="package_capacity" name="package_capacity" required maxlength="150" value="<?php echo e(pkg_val($edit, 'package_capacity')); ?>" placeholder="e.g. One solar-powered shared cold storage unit">
                <div class="field-error" data-for="package_capacity"></div>
            </div>
        </div>
        <div class="form-group">
            <label for="package_desc">Description</label>
            <textarea id="package_desc" name="package_desc" required><?php echo e(pkg_val($edit, 'package_desc')); ?></textarea>
            <div class="field-error" data-for="package_desc"></div>
        </div>
        <div class="form-row">
            <div class="form-group">
                <label for="package_benefits">Benefits <span class="hint">(one per line)</span></label>
                <textarea id="package_benefits" name="package_benefits"><?php echo e(pkg_val($edit, 'package_benefits')); ?></textarea>
            </div>
            <div class="form-group">
                <label for="package_requirements">Requirements <span class="hint">(one per line)</span></label>
                <textarea id="package_requirements" name="package_requirements"><?php echo e(pkg_val($edit, 'package_requirements')); ?></textarea>
            </div>
        </div>
        <div class="form-row">
            <div class="form-group">
                <label for="package_training">Training included</label>
                <input type="text" id="package_training" name="package_training" maxlength="255" value="<?php echo e(pkg_val($edit, 'package_training')); ?>">
            </div>
            <div class="form-group">
                <label for="package_support">Support included</label>
                <input type="text" id="package_support" name="package_support" maxlength="255" value="<?php echo e(pkg_val($edit, 'package_support')); ?>">
            </div>
        </div>
        <div class="form-row">
            <div class="form-group">
                <label for="package_keywords">Search keywords</label>
                <input type="text" id="package_keywords" name="package_keywords" maxlength="255" value="<?php echo e(pkg_val($edit, 'package_keywords')); ?>">
            </div>
            <div class="form-group">
                <label for="package_image">Image <span class="hint">(JPG, PNG, GIF or WEBP, max 3 MB<?php echo $edit_mode ? '; leave empty to keep the current one' : ''; ?>)</span></label>
                <input type="file" id="package_image" name="package_image" accept="image/jpeg,image/png,image/gif,image/webp">
            </div>
        </div>
        <div class="form-group">
            <label class="checkbox-line"><input type="checkbox" name="is_active" value="1" <?php echo pkg_val($edit, 'is_active', 1) ? 'checked' : ''; ?>> Show this package on the website</label>
        </div>

        <button type="submit" class="btn btn-primary"><?php echo $edit_mode ? 'Save changes' : 'Add package'; ?></button>
        <?php if ($edit_mode): ?><a href="package.php" class="btn btn-outline">Cancel</a><?php endif; ?>
    </form>
</div>

<div class="table-wrap">
    <table class="table">
        <thead><tr><th>Image</th><th>Package</th><th>Capacity</th><th class="num">Onboarding / unit / royalty</th><th>Visible</th><th></th></tr></thead>
        <tbody>
            <?php if ($packages): ?>
                <?php foreach ($packages as $p): ?>
                    <tr>
                        <td><img src="<?php echo package_image_url($p['package_image']); ?>" alt="" style="width:72px;height:48px;object-fit:cover;border-radius:6px;"></td>
                        <td><strong><?php echo e($p['package_title']); ?></strong><br><span class="note-small"><?php echo e($p['package_tier']); ?></span></td>
                        <td><?php echo e($p['package_capacity']); ?></td>
                        <td class="num"><?php echo money($p['package_price']); ?><br><span class="note-small"><?php echo money($p['unit_cost']); ?> &middot; <?php echo rtrim(rtrim($p['royalty_percent'], '0'), '.'); ?>%</span></td>
                        <td><?php echo $p['is_active'] ? '<span class="badge badge-approved">Visible</span>' : '<span class="badge badge-muted">Hidden</span>'; ?></td>
                        <td class="num">
                            <a href="package.php?edit_id=<?php echo (int)$p['package_id']; ?>" class="btn btn-outline btn-sm">Edit</a>
                            <form action="../../actions/delete_package_action.php" method="POST" class="inline-form" onsubmit="return confirm('Remove this package? If it already has applications it will be hidden instead.');">
                                <?php echo csrf_field(); ?>
                                <input type="hidden" name="package_id" value="<?php echo (int)$p['package_id']; ?>">
                                <button type="submit" class="btn btn-danger btn-sm">Remove</button>
                            </form>
                        </td>
                    </tr>
                <?php endforeach; ?>
            <?php else: ?>
                <tr><td colspan="6" class="empty-state">No packages yet. Add your first one above.</td></tr>
            <?php endif; ?>
        </tbody>
    </table>
</div>

<?php require_once __DIR__ . "/../layout/admin_footer.php"; ?>
