<?php
?>
<aside class="auth-panel" style="background-image: linear-gradient(160deg, rgba(15,37,68,0.94) 0%, rgba(30,58,95,0.88) 55%, rgba(37,99,235,0.78) 100%), url('<?php echo site_image('hero'); ?>');">
    <div class="auth-panel-body">
        <span class="eyebrow">Solar cold storage &middot; Pay with M-Pesa</span>
        <h2><?php echo e($authTitle); ?></h2>
        <ul class="auth-points">
            <?php foreach ($authPoints as $point): ?>
                <li><?php echo e($point); ?></li>
            <?php endforeach; ?>
        </ul>
    </div>

    <div class="auth-stats">
        <div><strong><?php echo e($siteContent['traction_vendors'] ?? ''); ?></strong><span>Vendors served</span></div>
        <div><strong><?php echo e($siteContent['traction_units'] ?? ''); ?></strong><span>Unit deployed</span></div>
        <div><strong><?php echo e($siteContent['traction_margin'] ?? ''); ?></strong><span>Gross margin</span></div>
    </div>
</aside>
