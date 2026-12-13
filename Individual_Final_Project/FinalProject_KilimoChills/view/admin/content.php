<?php
// Edit the website text and contact details
require_once __DIR__ . "/../../core/core.php";
require_once __DIR__ . "/../../controller/ContentController.php";

require_admin();

$contentController = new ContentController();
$rows = $contentController->getContentRows();

$pageTitle = "Website Content";
$adminPage = "content";
require_once __DIR__ . "/../layout/admin_header.php";
?>

<h1>Website content</h1>
<p class="lead">Homepage text, traction numbers, impact counter, About page, franchise economics and contact details. Changes appear as soon as you save. For lists, put one item per line.</p>

<form action="../../actions/update_content_action.php" method="POST">
    <?php echo csrf_field(); ?>
    <?php
    $groups = [];
    foreach ($rows as $row) { $groups[$row['content_group']][] = $row; }
    foreach ($groups as $group => $groupRows): ?>
        <div class="card mb-3">
            <h2 class="section-title"><?php echo e($group); ?></h2>
            <?php foreach ($groupRows as $row): ?>
                <div class="form-group">
                    <label for="c_<?php echo e($row['content_key']); ?>"><?php echo e($row['content_label']); ?></label>
                    <?php if (strlen($row['content_value']) > 80 || strpos($row['content_value'], "\n") !== false): ?>
                        <textarea id="c_<?php echo e($row['content_key']); ?>" name="content[<?php echo e($row['content_key']); ?>]"><?php echo e($row['content_value']); ?></textarea>
                    <?php else: ?>
                        <input type="text" id="c_<?php echo e($row['content_key']); ?>" name="content[<?php echo e($row['content_key']); ?>]" value="<?php echo e($row['content_value']); ?>">
                    <?php endif; ?>
                </div>
            <?php endforeach; ?>
        </div>
    <?php endforeach; ?>
    <button type="submit" class="btn btn-primary btn-lg">Save all content</button>
</form>


<?php require_once __DIR__ . "/../layout/admin_footer.php"; ?>
