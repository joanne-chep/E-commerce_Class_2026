<?php
/*
 * AI Contribution: 0%
 * Independent Contribution: 100%
 *
 * Independently developed:
 * Storage request form and price estimate
 * What a KilimoChills unit looks like block
 * I decided to do this alone because it's the main idea of the busissness and I had better understanding
 */
require_once __DIR__ . "/../core/core.php";
require_once __DIR__ . "/../controller/BookingController.php";
require_once __DIR__ . "/../controller/LocationController.php";
require_once __DIR__ . "/../controller/CustomerController.php";

$bookingController = new BookingController();
$units = $bookingController->getAllUnits(true);

$pageTitle = "Apply for Storage";
$activePage = "storage";
require_once __DIR__ . "/layout/header.php";

$chosenUnit = (int)old('unit_id', isset($_GET['unit']) ? (int)$_GET['unit'] : 0);
$notListedSelected = !$units || (isset($_SESSION['old']) && old('unit_id') === '');
$marketsByCity = (new LocationController())->getMarketsByCity();
// Suggest the vendor's own market
$me = (is_logged_in() && !is_staff()) ? (new CustomerController())->getCustomerById(get_user_id()) : null;
$chosenMarket = (int)old('market_id', $me['market_id'] ?? 0);
?>

<main>
    <section class="page-hero">
        <div class="container">
            <span class="eyebrow">For market vendors</span>
            <h1>Keep your produce fresh. Pay only for the days you use.</h1>
            <p>Store your fruit and vegetables in a KilimoChills solar cold room inside your market. Reserve space by the crate and pay with M-Pesa.</p>
            <div class="hero-actions mt-3">
                <a href="#request" class="btn btn-green btn-lg">Apply for storage</a>
                <a href="#units" class="btn btn-ghost btn-lg">See units &amp; prices</a>
            </div>
        </div>
    </section>

    <section class="section">
        <div class="container grid-3">
            <div class="card card-flat"><div class="icon-badge green"><?php echo icon('crate'); ?></div><h3>Reserve by the crate</h3><p>Tell us how many crates, from when and for how many days.</p></div>
            <div class="card card-flat"><div class="icon-badge"><?php echo icon('shield'); ?></div><h3>We confirm your space</h3><p>Our site team confirms a unit and the price, you get an email straight away.</p></div>
            <div class="card card-flat"><div class="icon-badge amber"><?php echo icon('phone'); ?></div><h3>Pay with M-Pesa</h3><p>Pay from your dashboard. Your receipt arrives by email and stays in your account.</p></div>
        </div>
    </section>

    <section class="section section-grey" id="units">
        <div class="container">
            <div class="section-head">
                <span class="kicker">Units &amp; prices</span>
                <h2>KilimoChills units taking bookings</h2>
                <p>Availability shows space free today. If your market isn't listed yet, apply anyway, we use requests to decide where the next units go.</p>
            </div>
            <div class="unit-look">
                <img src="<?php echo site_image('unit'); ?>" alt="A KilimoChills solar cold storage unit in operation">
                <div>
                    <h3>What a KilimoChills unit looks like</h3>
                    <p>Every unit is the same insulated cold room design, cooled by solar power, so it keeps running when the grid goes off. This is our first unit in operation. Each card below says where to find the unit in its market.</p>
                </div>
            </div>
            <?php if ($units): ?>
                <div class="grid-3">
                    <?php foreach ($units as $u):
                        $free = max(0, (int)$u['capacity_crates'] - (int)$u['crates_in_use']);
                        $pct = $u['capacity_crates'] > 0 ? round($u['crates_in_use'] / $u['capacity_crates'] * 100) : 0; ?>
                        <div class="card">
                            <span class="badge badge-active mb-1">Taking bookings</span>
                            <h3 class="mt-1"><?php echo e($u['unit_name']); ?></h3>
                            <p class="mb-1"><?php echo e($u['market_name'] . ', ' . $u['city']); ?></p>
                            <?php if (!empty($u['location_note'])): ?><p class="note-small mb-2"><strong>Find it:</strong> <?php echo e($u['location_note']); ?></p><?php else: ?><div class="mb-1"></div><?php endif; ?>
                            <p class="package-price"><?php echo money($u['price_per_crate_day']); ?> <small>per crate per day</small></p>
                            <div class="bar mb-1"><i class="<?php echo $pct >= 90 ? 'full' : ($pct >= 70 ? 'warn' : ''); ?>" style="width:<?php echo $pct; ?>%"></i></div>
                            <p class="note-small mb-2"><?php echo $free; ?> of <?php echo (int)$u['capacity_crates']; ?> crates free today</p>
                            <a href="?unit=<?php echo (int)$u['unit_id']; ?>#request" class="btn btn-green btn-sm btn-block">Book space here</a>
                        </div>
                    <?php endforeach; ?>
                </div>
            <?php else: ?>
                <div class="card empty-state">No units are taking bookings right now. You can still send a request below.</div>
            <?php endif; ?>
        </div>
    </section>

    <section class="section" id="request">
        <div class="container">
            <div class="form-card">
                <div class="card">
                    <h2 class="section-title">Apply for storage</h2>
                    <?php show_flash(); ?>

                    <?php if (!is_logged_in()): ?>
                        <p class="text-muted mb-2">Create a free vendor account so you can track your bookings and payments. It takes two minutes.</p>
                        <div class="hero-actions">
                            <a href="register.php?type=vendor&amp;next=storage" class="btn btn-green">Create a vendor account</a>
                            <a href="login.php?next=storage" class="btn btn-outline">I already have an account</a>
                        </div>
                    <?php elseif (is_staff()): ?>
                        <div class="alert alert-info">You're logged in as staff. Manage requests in <a href="admin/bookings.php">Admin &rsaquo; Storage bookings</a>.</div>
                    <?php else: ?>
                        <form action="../actions/submit_booking_action.php" method="POST" data-validate novalidate id="booking-form">
                            <?php echo csrf_field(); ?>
            <p class="required-note">Fields marked <span>*</span> are required.</p>
                            <div class="form-group">
                                <label for="unit_id">Storage unit</label>
                                <select id="unit_id" name="unit_id">
                                    <?php foreach ($units as $u): ?>
                                        <option value="<?php echo (int)$u['unit_id']; ?>" data-price="<?php echo (float)$u['price_per_crate_day']; ?>" <?php echo $chosenUnit === (int)$u['unit_id'] ? 'selected' : ''; ?>>
                                            <?php echo e($u['unit_name'] . ' at ' . $u['market_name'] . ', ' . $u['city'] . ' (' . money($u['price_per_crate_day']) . '/crate/day)'); ?>
                                        </option>
                                    <?php endforeach; ?>
                                    <option value="" data-price="0" <?php echo $notListedSelected ? 'selected' : ''; ?>>Another market (no unit there yet, register my interest)</option>
                                </select>
                            </div>
                            <div class="form-group" id="market-group">
                                <label for="market_id">Your market</label>
                                <select id="market_id" name="market_id">
                                    <option value="">Choose your market</option>
                                    <?php foreach ($marketsByCity as $cityName => $markets): ?>
                                        <optgroup label="<?php echo e($cityName); ?>">
                                            <?php foreach ($markets as $m): ?>
                                                <option value="<?php echo (int)$m['market_id']; ?>" <?php echo $chosenMarket === (int)$m['market_id'] ? 'selected' : ''; ?>><?php echo e($m['market_name']); ?></option>
                                            <?php endforeach; ?>
                                        </optgroup>
                                    <?php endforeach; ?>
                                </select>
                                <div class="field-hint">Market not on the list? <a href="contact.php">Tell us</a> and we'll consider it for a new unit.</div>
                                <div class="field-error" data-for="market_id"></div>
                            </div>
                            <div class="form-group">
                                <label for="produce_type">What will you store?</label>
                                <input type="text" id="produce_type" name="produce_type" required maxlength="100" value="<?php echo e(old('produce_type')); ?>" placeholder="e.g. Tomatoes and leafy greens"
                                    data-pattern="[A-Za-z]" data-pattern-message="Describe the produce in words, e.g. Tomatoes.">
                                <div class="field-error" data-for="produce_type"></div>
                            </div>
                            <div class="form-row-3">
                                <div class="form-group">
                                    <label for="crates">Crates</label>
                                    <input type="number" id="crates" name="crates" required min="1" max="<?php echo BookingController::MAX_CRATES; ?>" value="<?php echo e(old('crates', '2')); ?>">
                                    <div class="field-error" data-for="crates"></div>
                                </div>
                                <div class="form-group">
                                    <label for="start_date">From</label>
                                    <input type="date" id="start_date" name="start_date" required min="<?php echo date('Y-m-d'); ?>" value="<?php echo e(old('start_date', date('Y-m-d'))); ?>">
                                    <div class="field-error" data-for="start_date"></div>
                                </div>
                                <div class="form-group">
                                    <label for="days">Days</label>
                                    <input type="number" id="days" name="days" required min="1" max="<?php echo BookingController::MAX_DAYS; ?>" value="<?php echo e(old('days', '3')); ?>">
                                    <div class="field-error" data-for="days"></div>
                                </div>
                            </div>
                            <div class="form-group">
                                <label for="vendor_note">Anything else? <span class="hint">(optional)</span></label>
                                <textarea id="vendor_note" name="vendor_note" maxlength="1000" style="min-height:70px;"><?php echo e(old('vendor_note')); ?></textarea>
                            </div>
                            <div class="alert alert-info" id="estimate">Estimated cost: <strong id="estimate-amount">-</strong> <span class="note-small">(confirmed by our team before you pay)</span></div>
                            <button type="submit" class="btn btn-green btn-lg" data-loading="Sending...">Send storage request</button>
                        </form>
                        <?php unset($_SESSION['old']); ?>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </section>
</main>

<script>
// Live price estimate and show "your market" only when no unit is chosen
(function () {
    var form = document.getElementById("booking-form");
    if (!form) { return; }
    var unit = document.getElementById("unit_id"), crates = document.getElementById("crates"), days = document.getElementById("days");
    var marketGroup = document.getElementById("market-group"), market = document.getElementById("market_id");
    // Updates the price estimate
    function update() {
        var opt = unit.options[unit.selectedIndex], price = parseFloat(opt.dataset.price || 0);
        var listed = unit.value !== "";
        marketGroup.style.display = listed ? "none" : "";
        market.required = !listed;
        var total = price * (parseInt(crates.value, 10) || 0) * (parseInt(days.value, 10) || 0);
        document.getElementById("estimate").style.display = listed ? "" : "none";
        document.getElementById("estimate-amount").textContent = "KES " + Math.round(total).toLocaleString();
    }
    [unit, crates, days].forEach(function (el) { el.addEventListener("input", update); el.addEventListener("change", update); });
    update();
})();
</script>

<?php require_once __DIR__ . "/layout/footer.php"; ?>
