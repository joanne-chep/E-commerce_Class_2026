<?php
/*
 * AI Contribution: 0%
 * Independent Contribution: 100%
 *
 *
 * Independently developed:
 * This was a build up from the lab work
 * Page layout and sections, live figures, where units and franchises are open
 * Business content and figures from the business plan and business owner
 */
// Home page: banner, live figures, problem and solution, how it works,
// franchise, awards and partner banner
require_once "core/core.php";
require_once "controller/BookingController.php";
require_once "controller/PackageController.php";
require_once "controller/LocationController.php";

$bookingController = new BookingController();
$packages = (new PackageController())->getActivePackages(1);
$mainPackage = $packages[0] ?? null;

$pageTitle = "Solar-powered cold storage for market vendors";
$activePage = "home";
require_once "view/layout/header.php";

// Live figures from the database plus the admin's starting numbers
$impactUnits = $bookingController->countDeployedUnits();
$impactVendors = (int)($siteContent['impact_vendors_base'] ?? 0) + $bookingController->countVendorsServed();
$impactKg = (int)preg_replace('/\D/', '', $siteContent['impact_kg_saved'] ?? '0');

// Where vendors can book now, and where franchise applications are open
$openMarkets = [];
foreach ($bookingController->getAllUnits(true) as $u) {
    $openMarkets[$u['market_name'] . ', ' . $u['city']] = true;
}
$openMarkets = array_keys($openMarkets);
$franchiseCities = array_column((new LocationController())->getCities(), 'city_name');

// Awards
$awards = [];
foreach (lines_to_list($siteContent['awards'] ?? '') as $line) {
    $parts = array_map('trim', explode('|', $line, 2));
    $awards[] = ['name' => $parts[0], 'note' => $parts[1] ?? ''];
}
?>

<main>
    <section class="hero">
        <div class="container hero-grid">
            <div>
                <span class="eyebrow">Solar cold storage &middot; Pay as you go with M-Pesa</span>
                <h1><?php echo e($siteContent['hero_title'] ?? ''); ?></h1>
                <p class="lead"><?php echo e($siteContent['hero_text'] ?? ''); ?></p>
                <div class="hero-actions">
                    <a href="view/franchise.php" class="btn btn-primary btn-lg">Become a franchisee</a>
                    <a href="view/storage.php" class="btn btn-ghost btn-lg">Apply for storage</a>
                    <a href="view/about.php" class="text-link-light">Learn more about us &rarr;</a>
                </div>
            </div>
            <div class="hero-photo">
                <img src="<?php echo site_image('hero'); ?>" alt="Market vendors next to a KilimoChills solar cold storage unit">
            </div>
        </div>
    </section>

    <section class="traction" aria-label="Traction">
        <div class="container traction-grid">
            <div><strong><span data-count="<?php echo $impactUnits; ?>"><?php echo number_format($impactUnits); ?></span></strong><span><?php echo $impactUnits === 1 ? 'Unit deployed' : 'Units deployed'; ?></span></div>
            <div><strong><span data-count="<?php echo $impactVendors; ?>"><?php echo number_format($impactVendors); ?></span>+</strong><span>Vendors served</span></div>
            <div><strong><?php echo e($siteContent['traction_arr'] ?? ''); ?></strong><span>Annual recurring revenue</span></div>
            <div><strong><?php echo e($siteContent['traction_margin'] ?? ''); ?></strong><span>Gross margin</span></div>
        </div>
    </section>

    <div class="container"><?php show_flash(); ?></div>

    <section class="section">
        <div class="container">
            <div class="section-head">
                <span class="kicker">The problem &amp; our answer</span>
                <h2>Fresh produce, wasted every day in the market</h2>
            </div>
            <div class="ps-grid">
                <div class="ps-card">
                    <span class="tag">The problem</span>
                    <h3 class="mb-1">No affordable way to keep produce cool</h3>
                    <p>Informal market vendors sell tomatoes, greens and fruit that spoil within days. Grid power is unreliable and costly, and a fridge is out of reach for traders who earn day to day, so unsold stock is thrown away and income goes with it.</p>
                </div>
                <div class="ps-card">
                    <span class="tag tag-blue">Our solution</span>
                    <h3 class="mb-1">Shared, solar-powered cold rooms in the market</h3>
                    <p>KilimoChills places solar cold storage units right where vendors trade. Vendors rent space by the crate and pay as they go through M-Pesa; no electricity bill, no big upfront cost, and produce that lasts long enough to sell.</p>
                </div>
            </div>
        </div>
    </section>

    <section class="section section-grey">
        <div class="container">
            <div class="section-head">
                <span class="kicker">How it works for vendors</span>
                <h2>Cold storage as simple as buying airtime</h2>
            </div>
            <div class="vsteps">
                <div class="vstep">
                    <span class="step-no">01</span>
                    <h3>Bring your crates</h3>
                    <p>Drop your produce at the KilimoChills unit inside your market; no long trips, no extra transport.</p>
                </div>
                <div class="vstep">
                    <span class="step-no">02</span>
                    <h3>Pay with M-Pesa</h3>
                    <p>Pay per crate, per day, in small amounts from your phone; and never an electricity bill.</p>
                </div>
                <div class="vstep">
                    <span class="step-no">03</span>
                    <h3>Sell fresh for longer</h3>
                    <p>Solar-powered cooling keeps produce fresh, so you sell more and throw away less.</p>
                </div>
            </div>
            <div class="open-line mt-3">
                <?php if ($openMarkets): ?>
                    <span><strong>Taking bookings now:</strong> <?php echo e(implode(' · ', $openMarkets)); ?></span>
                <?php endif; ?>
                <a href="view/storage.php" class="btn btn-primary">See units and prices</a>
            </div>
        </div>
    </section>

    <?php if ($mainPackage): ?>
    <section class="section">
        <div class="container split">
            <div class="photo"><img src="<?php echo site_image('unit'); ?>" alt="A KilimoChills solar cold storage unit"></div>
            <div>
                <span class="kicker">Franchise opportunity &middot; launching 2027</span>
                <h2 class="mb-2" style="font-size:clamp(1.6rem,3vw,2.2rem);">Own a KilimoChills unit in your market</h2>
                <p class="text-muted mb-2">We provide the unit, the training, the systems and the brand. You bring the site and the drive to serve your market community.</p>
                <div class="econ econ-3">
                    <div><span>Unit cost</span><strong><?php echo short_number($mainPackage['unit_cost']); ?></strong><small>KES</small></div>
                    <div><span>Onboarding</span><strong><?php echo short_number($mainPackage['package_price']); ?></strong><small>KES, after approval</small></div>
                    <div class="hl"><span>Royalty</span><strong><?php echo rtrim(rtrim($mainPackage['royalty_percent'], '0'), '.'); ?>%</strong><small>of unit revenue</small></div>
                </div>
                <?php if ($franchiseCities): ?>
                    <p class="open-cities mt-2"><strong>Open for applications in:</strong> <?php echo e(implode(', ', $franchiseCities)); ?></p>
                <?php endif; ?>
                <div class="hero-actions mt-3">
                    <a href="view/franchise.php" class="btn btn-primary">See projected returns</a>
                    <a href="view/apply.php?pkg_id=<?php echo (int)$mainPackage['package_id']; ?>" class="btn btn-outline">Apply now</a>
                </div>
            </div>
        </div>
    </section>
    <?php endif; ?>

    <?php if ($awards): ?>
    <section class="section section-grey" id="awards">
        <div class="container">
            <div class="section-head">
                <span class="kicker">Press &amp; awards</span>
                <h2>Recognised for innovation and impact</h2>
            </div>
            <div class="awards">
                <?php foreach ($awards as $a): ?>
                    <div class="award">
                        <div class="medal"><?php echo icon('badge'); ?></div>
                        <div><strong><?php echo e($a['name']); ?></strong><?php if ($a['note']): ?><span><?php echo e($a['note']); ?></span><?php endif; ?></div>
                    </div>
                <?php endforeach; ?>
            </div>
        </div>
    </section>
    <?php endif; ?>

    <section class="section">
        <div class="container">
            <div class="cta-band">
                <div>
                    <h2>Investor, NGO or county government?</h2>
                    <p>Talk to us about partnering to bring cold storage to more markets.</p>
                </div>
                <a href="view/partners.php" class="btn btn-light btn-lg">Partner with us</a>
            </div>
        </div>
    </section>
</main>

<?php require_once "view/layout/footer.php"; ?>
