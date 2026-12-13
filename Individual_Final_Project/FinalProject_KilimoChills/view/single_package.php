<?php
/*
 * AI Contribution: 0%
 * Independent Contribution: 100%
 *
 *
 * Independently developed:
 * Package details layout
 * Follows my lab's single product page
 */
// One franchise package with the Apply button
require_once __DIR__ . "/../core/core.php";
require_once __DIR__ . "/../controller/PackageController.php";

$pkg_id = isset($_GET['pkg_id']) ? filter_var($_GET['pkg_id'], FILTER_VALIDATE_INT) : null;

$packageController = new PackageController();
$pkg = $pkg_id ? $packageController->getPackageById($pkg_id) : null;

// Hidden packages are only visible to admins
if (!$pkg || ((int)$pkg['is_active'] !== 1 && !is_admin())) {
    $_SESSION['error'] = "That franchise package could not be found.";
    redirect("franchise.php");
}

$pageTitle = $pkg['package_title'];
$activePage = "franchises";
require_once __DIR__ . "/layout/header.php";
?>

<main>
    <section class="section">
        <div class="container">
            <?php show_flash(); ?>
            <p class="mb-2"><a href="franchise.php">&larr; All franchise packages</a></p>

            <div class="detail-grid">
                <img src="<?php echo package_image_url($pkg['package_image']); ?>" alt="<?php echo e($pkg['package_title']); ?>">

                <div>
                    <span class="package-tier"><?php echo e($pkg['package_tier']); ?> package</span>
                    <h1 class="mt-1"><?php echo e($pkg['package_title']); ?></h1>
                    <p class="package-price mt-1"><?php echo money($pkg['package_price']); ?> <small>onboarding fee, paid after approval</small></p>
                    <p><?php echo nl2br(e($pkg['package_desc'])); ?></p>

                    <div class="detail-meta">
                        <div><span>Capacity</span><strong><?php echo e($pkg['package_capacity']); ?></strong></div>
                        <div><span>Training</span><strong><?php echo e($pkg['package_training'] ?: '-'); ?></strong></div>
                        <div><span>Support</span><strong><?php echo e($pkg['package_support'] ?: '-'); ?></strong></div>
                        <div><span>Unit cost</span><strong><?php echo money($pkg['unit_cost']); ?></strong></div>
                        <div><span>Royalty</span><strong><?php echo rtrim(rtrim($pkg['royalty_percent'], '0'), '.'); ?>% of revenue</strong></div>
                    </div>

                    <div class="hero-actions">
                        <a href="apply.php?pkg_id=<?php echo (int)$pkg['package_id']; ?>" class="btn btn-primary btn-lg">Apply for this franchise</a>
                        <a href="franchise.php#returns" class="btn btn-outline btn-lg">Projected returns</a>
                    </div>
                </div>
            </div>

            <div class="grid-2 mt-4">
                <div class="card card-grey">
                    <h3>What you get</h3>
                    <ul class="check-list mt-1">
                        <?php foreach (lines_to_list($pkg['package_benefits']) as $item): ?><li><?php echo e($item); ?></li><?php endforeach; ?>
                    </ul>
                </div>
                <div class="card card-grey">
                    <h3>Requirements</h3>
                    <ul class="check-list mt-1">
                        <?php foreach (lines_to_list($pkg['package_requirements']) as $item): ?><li><?php echo e($item); ?></li><?php endforeach; ?>
                    </ul>
                </div>
            </div>
        </div>
    </section>
</main>

<?php require_once __DIR__ . "/layout/footer.php"; ?>
