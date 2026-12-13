<?php
/*
 * AI Contribution: 0%
 * Independent Contribution: 100%
 *
 * Independently developed:
 * Header from my lab
 * Menus, logout button, My Dashboard badge
 * Developed independently because I already had an understanding of the workflow from the labs and the team project
 */
// Site header: logo, menu and account buttons
require_once __DIR__ . "/../../core/core.php";
require_once __DIR__ . "/../../controller/ContentController.php";
require_once __DIR__ . "/icons.php";

// Website text (used by many pages and the footer)
if (!isset($siteContent)) {
    $contentController = new ContentController();
    $siteContent = $contentController->getAllContent();
}

$pageTitle  = $pageTitle ?? "KilimoChills Solution";
$activePage = $activePage ?? "";

$navItems = [
    'home'      => ['index.php', 'Home'],
    'about'     => ['view/about.php', 'About'],
    'franchise' => ['view/franchise.php', 'Franchise'],
    'storage'   => ['view/storage.php', 'Vendor Storage'],
    'partners'  => ['view/partners.php', 'Invest & Partner'],
    'contact'   => ['view/contact.php', 'Contact'],
];
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?php echo e($pageTitle); ?> | KilimoChills Solution</title>
    <meta name="description" content="KilimoChills: solar-powered shared cold storage for informal market vendors in Kenya, paid as you go with M-Pesa. Franchise opportunities launching 2027.">
    <link rel="icon" href="<?php echo app_url('images/logo.png'); ?>" type="image/png">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&family=Plus+Jakarta+Sans:wght@700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="<?php echo app_url('css/style.css'); ?>">
</head>
<body>

<header class="site-header">
    <div class="container header-inner">
        <a href="<?php echo app_url('index.php'); ?>" class="logo" aria-label="KilimoChills Solution home">
            <img src="<?php echo app_url('images/logo.png'); ?>" alt="KilimoChills Solution">
        </a>

        <button class="nav-toggle" type="button" aria-label="Open menu" aria-expanded="false">&#9776;</button>

        <nav class="main-nav" aria-label="Main">
            <?php foreach ($navItems as $navKey => $navItem): ?>
                <a href="<?php echo app_url($navItem[0]); ?>" class="<?php echo $activePage === $navKey ? 'active' : ''; ?>"><?php echo e($navItem[1]); ?></a>
            <?php endforeach; ?>

            <div class="nav-actions">
                <?php if (is_logged_in()): ?>
                    <?php if (is_staff()): ?>
                        <a href="<?php echo app_url('view/admin/dashboard.php'); ?>" class="btn btn-dark btn-sm">Admin</a>
                    <?php else: ?>
                        <?php
                        // Badge: things waiting for this customer
                        require_once __DIR__ . "/../../controller/CustomerController.php";
                        $pendingCount = (new CustomerController())->pendingActions(get_user_id());
                        ?>
                        <a href="<?php echo app_url('view/dashboard.php'); ?>" class="btn btn-dark btn-sm nav-dashboard">My Dashboard<?php if ($pendingCount > 0): ?> <span class="nav-count" title="Needs your attention"><?php echo (int)$pendingCount; ?></span><?php endif; ?></a>
                    <?php endif; ?>
                    <form action="<?php echo app_url('actions/logout_action.php'); ?>" method="POST" class="inline-form"><?php echo csrf_field(); ?><button type="submit" class="btn btn-outline btn-sm">Log out</button></form>
                <?php else: ?>
                    <a href="<?php echo app_url('view/login.php'); ?>" class="btn btn-outline btn-sm">Log in</a>
                    <a href="<?php echo app_url('view/register.php'); ?>" class="btn btn-primary btn-sm">Register</a>
                <?php endif; ?>
            </div>
        </nav>
    </div>
</header>
