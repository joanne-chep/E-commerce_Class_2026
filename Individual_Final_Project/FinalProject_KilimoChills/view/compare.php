<?php
// Compares 2 or 3 franchise packages side by side
require_once __DIR__ . "/../core/core.php";
require_once __DIR__ . "/../controller/PackageController.php";

$ids = isset($_GET['ids']) ? explode(",", (string)$_GET['ids']) : [];
$packageController = new PackageController();
$packages = $packageController->getPackagesForComparison($ids);

// With fewer than two valid packages, compare everything that is available
if (count($packages) < 2) {
    $packages = $packageController->getActivePackages(3);
}

$pageTitle = "Compare packages";
$activePage = "franchises";
require_once __DIR__ . "/layout/header.php";

// Rows of the comparison table: label => function returning the cell HTML
$rows = [
    'Onboarding fee' => function ($p) { return '<strong>' . money($p['package_price']) . '</strong>'; },
    'Unit cost'    => function ($p) { return money($p['unit_cost']); },
    'Royalty'      => function ($p) { return rtrim(rtrim($p['royalty_percent'], '0'), '.') . '%'; },
    'Capacity'     => function ($p) { return e($p['package_capacity']); },
    'Best for'     => function ($p) { return e($p['package_desc']); },
    'Training'     => function ($p) { return e($p['package_training'] ?: '-'); },
    'Support'      => function ($p) { return e($p['package_support'] ?: '-'); },
    'What you get' => function ($p) {
        $html = '<ul class="check-list small">';
        foreach (lines_to_list($p['package_benefits']) as $item) { $html .= '<li>' . e($item) . '</li>'; }
        return $html . '</ul>';
    },
    'Requirements' => function ($p) {
        $html = '<ul class="check-list small">';
        foreach (lines_to_list($p['package_requirements']) as $item) { $html .= '<li>' . e($item) . '</li>'; }
        return $html . '</ul>';
    },
];
?>

<main>
    <section class="section">
        <div class="container">
            <p class="mb-2"><a href="franchise.php">&larr; All franchise packages</a></p>
            <h1 class="section-title">Compare franchise packages</h1>

            <?php if ($packages): ?>
                <div class="table-wrap">
                    <table class="table compare-table">
                        <thead>
                            <tr>
                                <th></th>
                                <?php foreach ($packages as $p): ?>
                                    <th scope="col">
                                        <span class="package-tier"><?php echo e($p['package_tier']); ?></span><br>
                                        <?php echo e($p['package_title']); ?>
                                    </th>
                                <?php endforeach; ?>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($rows as $label => $cell): ?>
                                <tr>
                                    <th scope="row"><?php echo e($label); ?></th>
                                    <?php foreach ($packages as $p): ?><td><?php echo $cell($p); ?></td><?php endforeach; ?>
                                </tr>
                            <?php endforeach; ?>
                            <tr>
                                <th scope="row"></th>
                                <?php foreach ($packages as $p): ?>
                                    <td><a href="apply.php?pkg_id=<?php echo (int)$p['package_id']; ?>" class="btn btn-primary btn-sm">Apply Now</a></td>
                                <?php endforeach; ?>
                            </tr>
                        </tbody>
                    </table>
                </div>
            <?php else: ?>
                <div class="card empty-state">There are no packages to compare yet.</div>
            <?php endif; ?>
        </div>
    </section>
</main>

<?php require_once __DIR__ . "/layout/footer.php"; ?>
