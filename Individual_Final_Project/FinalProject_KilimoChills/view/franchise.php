<?php
/*
 * AI Contribution: 8%
 * Independent Contribution: 92%
 *
 * AI-assisted sections:
 * I used AI to develop the returns calculator and the calculations behind it
 *
 * Independently developed:
 *Page layout and content, the franchisee package display, the "what we provide" section, and the "how to apply" section
 */
// Franchise page: costs, projected returns with a calculator,
// what we provide and how to apply
require_once __DIR__ . "/../core/core.php";
require_once __DIR__ . "/../controller/PackageController.php";

$packages = (new PackageController())->getActivePackages();
$pkg = $packages[0] ?? null;

$pageTitle = "Become a Franchisee";
$activePage = "franchise";
require_once __DIR__ . "/layout/header.php";

// Projection inputs (editable in Admin > Website content)
$revenue = (float)preg_replace('/[^0-9.]/', '', $siteContent['proj_revenue'] ?? '0');
$margin = (float)preg_replace('/[^0-9.]/', '', $siteContent['proj_gross_margin'] ?? '0') / 100;
$feePerVendor = (float)preg_replace('/[^0-9.]/', '', $siteContent['proj_fee_per_vendor'] ?? '0');
$royalty = $pkg ? (float)$pkg['royalty_percent'] / 100 : 0;
$unitCost = $pkg ? (float)$pkg['unit_cost'] : 0;
$onboarding = $pkg ? (float)$pkg['package_price'] : 0;
$investment = $unitCost + $onboarding;

$grossProfit = $revenue * $margin;
$royaltyPaid = $revenue * $royalty;
$franchiseeProfit = $grossProfit - $royaltyPaid;
$paybackMonths = $franchiseeProfit > 0 ? $investment / ($franchiseeProfit / 12) : 0;

$provides = [];
foreach (lines_to_list($siteContent['franchise_provides'] ?? '') as $line) {
    $parts = array_map('trim', explode('|', $line, 2));
    $provides[] = ['title' => $parts[0], 'text' => $parts[1] ?? ''];
}
$provideIcons = ['school', 'gear', 'badge', 'support', 'shield', 'handshake'];
$royaltyLabel = $pkg ? rtrim(rtrim($pkg['royalty_percent'], '0'), '.') . '%' : '';
?>

<main>
    <section class="page-hero">
        <div class="container">
            <span class="eyebrow">Franchise opportunity &middot; launching 2027</span>
            <h1>Run a KilimoChills cold storage unit in your market</h1>
            <p>A proven, solar-powered business serving market vendors who pay as they go with M-Pesa. Apply now; every application is reviewed and approved before any payment is taken.</p>
            <div class="hero-actions mt-3">
                <?php if ($pkg): ?><a href="apply.php?pkg_id=<?php echo (int)$pkg['package_id']; ?>" class="btn btn-primary btn-lg">Apply to become a franchisee</a><?php endif; ?>
                <a href="#returns" class="btn btn-ghost btn-lg">See projected returns</a>
            </div>
        </div>
    </section>

    <?php show_flash(); ?>

    <?php if ($pkg): ?>
    <section class="section">
        <div class="container">
            <div class="section-head">
                <span class="kicker">The package</span>
                <h2><?php echo e($pkg['package_title']); ?></h2>
                <p><?php echo e($pkg['package_desc']); ?></p>
            </div>
            <div class="econ">
                <div><span>Unit cost</span><strong><?php echo money($unitCost); ?></strong><small>&asymp; US$<?php echo number_format($unitCost / USD_TO_KES); ?></small></div>
                <div><span>Onboarding fee</span><strong><?php echo money($onboarding); ?></strong><small>&asymp; US$<?php echo number_format($onboarding / USD_TO_KES); ?> &middot; paid online after approval</small></div>
                <div><span>Royalty</span><strong><?php echo $royaltyLabel; ?></strong><small>of unit revenue</small></div>
                <div class="hl"><span>Total to start</span><strong><?php echo money($investment); ?></strong><small>unit + onboarding</small></div>
            </div>
            <p class="note-small mt-2">US dollar figures are approximate, at about KES <?php echo USD_TO_KES; ?> to US$1. The onboarding fee is paid through this website (M-Pesa or card) once your application is approved; the unit cost is arranged with KilimoChills during onboarding.</p>
        </div>
    </section>

    <section class="section section-navy" id="returns">
        <div class="container">
            <div class="section-head">
                <span class="eyebrow">Projected returns</span>
                <h2>What one unit can earn</h2>
                <p>Based on the performance of our pilot unit. These are projections, not guarantees; your results depend on your market, pricing and costs.</p>
            </div>
            <div class="econ" style="margin-bottom:28px;">
                <div><span>Yearly revenue per unit</span><strong><?php echo money($revenue); ?></strong><small>pilot unit benchmark</small></div>
                <div><span>Gross margin</span><strong><?php echo round($margin * 100); ?>%</strong><small>after direct operating costs</small></div>
                <div><span>Royalty (<?php echo $royaltyLabel; ?>)</span><strong><?php echo money($royaltyPaid); ?></strong><small>per year</small></div>
                <div class="hl"><span>Franchisee profit</span><strong><?php echo money($franchiseeProfit); ?></strong><small>per year, before rent &amp; tax &middot; payback &asymp; <?php echo $paybackMonths > 0 ? round($paybackMonths) : '-'; ?> months</small></div>
            </div>

            <div class="card" style="color:var(--navy);">
                <h3 class="mb-2">Try your own numbers</h3>
                <div class="calc" id="calc"
                    data-margin="<?php echo $margin; ?>" data-royalty="<?php echo $royalty; ?>" data-investment="<?php echo $investment; ?>">
                    <div>
                        <label for="c-vendors">Vendors using the unit <output id="o-vendors">100</output></label>
                        <input type="range" id="c-vendors" min="10" max="200" step="5" value="100">
                        <label for="c-spend">Average spend per vendor per month (KES) <output id="o-spend"><?php echo number_format($feePerVendor); ?></output></label>
                        <input type="range" id="c-spend" min="1000" max="15000" step="100" value="<?php echo (int)$feePerVendor; ?>">
                        <p class="note-small">Gross margin of <?php echo round($margin * 100); ?>% and royalty of <?php echo $royaltyLabel; ?> are applied automatically.</p>
                    </div>
                    <div class="calc-rows">
                        <div><span>Monthly revenue</span><strong id="r-rev">-</strong></div>
                        <div><span>Gross profit</span><strong id="r-gp">-</strong></div>
                        <div><span>Royalty to KilimoChills</span><strong id="r-roy">-</strong></div>
                        <div><span>Your monthly profit</span><strong id="r-profit">-</strong></div>
                        <div class="total"><span>Payback on <?php echo money($investment); ?></span><span id="r-payback">-</span></div>
                    </div>
                </div>
            </div>
        </div>
    </section>
    <?php endif; ?>

    <section class="section">
        <div class="container">
            <div class="section-head">
                <span class="kicker">What KilimoChills provides</span>
                <h2>Everything you need to run a unit from day one</h2>
            </div>
            <div class="grid-4">
                <?php foreach ($provides as $i => $p): ?>
                    <div class="card card-flat">
                        <div class="icon-badge <?php echo ['', 'green', 'amber', 'navy'][$i % 4]; ?>"><?php echo icon($provideIcons[$i % count($provideIcons)]); ?></div>
                        <h3><?php echo e($p['title']); ?></h3>
                        <p><?php echo e($p['text']); ?></p>
                    </div>
                <?php endforeach; ?>
            </div>
        </div>
    </section>

    <section class="section section-grey">
        <div class="container split">
            <div>
                <span class="kicker">Who we're looking for</span>
                <h2 class="mb-2" style="font-size:clamp(1.6rem,3vw,2.2rem);">The ideal KilimoChills franchisee</h2>
                <ul class="check-list">
                    <?php foreach (lines_to_list($siteContent['ideal_franchisee'] ?? '') as $item): ?><li><?php echo e($item); ?></li><?php endforeach; ?>
                </ul>
            </div>
            <div class="photo"><img src="<?php echo site_image('market'); ?>" alt="Fresh produce stored in crates inside a cold room"></div>
        </div>
    </section>

    <section class="section" id="how">
        <div class="container">
            <div class="section-head">
                <span class="kicker">How to apply</span>
                <h2>Application first, payment only after approval</h2>
                <p>This protects the KilimoChills brand and makes sure every franchisee is set up to succeed.</p>
            </div>
            <div class="steps">
                <div class="card step"><h3>Create an account</h3><p>Register in two minutes as a prospective franchisee.</p></div>
                <div class="card step"><h3>Submit your application</h3><p>Tell us about your business, your preferred market and how you plan to fund the unit.</p></div>
                <div class="card step"><h3>We review it</h3><p>Our team approves, declines or follows up for more information. You get an email at every step.</p></div>
                <div class="card step"><h3>Pay the onboarding fee</h3><p>Once approved, pay securely with M-Pesa or Visa/Mastercard.</p></div>
                <div class="card step"><h3>Site visit &amp; training</h3><p>We confirm your site and train you and your team.</p></div>
                <div class="card step"><h3>Launch your unit</h3><p>Your KilimoChills unit opens and vendors start storing with you.</p></div>
            </div>

            <?php if (count($packages) > 0): ?>
                <div class="grid-3 mt-4">
                    <?php $showCompare = count($packages) > 1; foreach ($packages as $pkg) { include __DIR__ . "/layout/package_card.php"; } ?>
                </div>
            <?php endif; ?>
        </div>
    </section>
</main>

<div class="compare-bar" id="compare-bar">
    <span><strong id="compare-count">0</strong> selected (up to 3)</span>
    <a href="compare.php" id="compare-link" data-base="compare.php" class="btn btn-primary btn-sm">Compare</a>
</div>

<script>
// Franchise returns calculator
(function () {
    var box = document.getElementById("calc");
    if (!box) { return; }
    var margin = parseFloat(box.dataset.margin), royalty = parseFloat(box.dataset.royalty), investment = parseFloat(box.dataset.investment);
    var v = document.getElementById("c-vendors"), s = document.getElementById("c-spend");
    // Money in KES
    function kes(n) { return "KES " + Math.round(n).toLocaleString(); }
    // Works out the projection when a number changes
    function update() {
        var rev = v.value * s.value, gp = rev * margin, roy = rev * royalty, profit = gp - roy;
        document.getElementById("o-vendors").textContent = v.value;
        document.getElementById("o-spend").textContent = Number(s.value).toLocaleString();
        document.getElementById("r-rev").textContent = kes(rev);
        document.getElementById("r-gp").textContent = kes(gp);
        document.getElementById("r-roy").textContent = kes(roy);
        document.getElementById("r-profit").textContent = kes(profit);
        document.getElementById("r-payback").textContent = profit > 0 ? "≈ " + Math.ceil(investment / profit) + " months" : "not reached";
    }
    v.addEventListener("input", update); s.addEventListener("input", update); update();
})();
</script>

<?php require_once __DIR__ . "/layout/footer.php"; ?>
