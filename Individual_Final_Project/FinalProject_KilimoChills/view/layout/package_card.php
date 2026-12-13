<?php
/*
 * AI Contribution: 0%
 * Independent Contribution: 100%
 *
 * Independently developed:
 * Based on my lab's product card
 * Package card
 */
// One package as a card, needs $pkg
$benefits = array_slice(lines_to_list($pkg['package_benefits']), 0, 4);
?>
<article class="package-card">
    <img src="<?php echo package_image_url($pkg['package_image']); ?>" alt="<?php echo e($pkg['package_title']); ?>">
    <div class="package-body">
        <span class="package-tier"><?php echo e($pkg['package_tier']); ?></span>
        <h3><?php echo e($pkg['package_title']); ?></h3>
        <p class="package-capacity"><?php echo e($pkg['package_capacity']); ?></p>
        <p class="package-price"><?php echo money($pkg['package_price']); ?> <small>onboarding fee</small></p>
        <?php if ((float)$pkg['unit_cost'] > 0): ?>
            <p class="note-small mb-1">Unit cost <?php echo money($pkg['unit_cost']); ?> &middot; <?php echo rtrim(rtrim($pkg['royalty_percent'], '0'), '.'); ?>% royalty</p>
        <?php endif; ?>
        <?php if ($benefits): ?>
            <ul class="check-list small mt-1">
                <?php foreach ($benefits as $benefit): ?><li><?php echo e($benefit); ?></li><?php endforeach; ?>
            </ul>
        <?php endif; ?>
        <?php if (!empty($showCompare)): ?>
            <label class="compare-check"><input type="checkbox" class="compare-box" value="<?php echo (int)$pkg['package_id']; ?>"> Add to compare</label>
        <?php endif; ?>
        <div class="package-actions">
            <a href="<?php echo app_url('view/single_package.php?pkg_id=' . (int)$pkg['package_id']); ?>" class="btn btn-outline btn-sm">Details</a>
            <a href="<?php echo app_url('view/apply.php?pkg_id=' . (int)$pkg['package_id']); ?>" class="btn btn-primary btn-sm">Apply</a>
        </div>
    </div>
</article>
