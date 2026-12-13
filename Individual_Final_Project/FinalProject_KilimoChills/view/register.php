<?php
/*
 * AI Contribution: 7%
 * Independent Contribution: 93%
 *
 * AI-assisted sections:
 * Additional feature like the field errors, I agree box, required stars
 *
 * Independently developed:
 * Register page from my lab
 * The only way a member can get into the system is through login even after registration
 */
// Registration for franchisees and market vendors in Kenya
require_once __DIR__ . "/../core/core.php";
require_once __DIR__ . "/../controller/LocationController.php";

if (is_logged_in()) {
    redirect("dashboard.php");
}

$nextPages = ['storage' => "../view/storage.php#request", 'franchise' => "../view/franchise.php"];
if (isset($_GET['next'], $nextPages[$_GET['next']])) {
    $_SESSION['kc_after_login'] = $nextPages[$_GET['next']];
}

$locations = new LocationController();
$cities = $locations->getCities();
$marketsByCity = $locations->getMarketsByCity();

$types = ['franchisee' => 'I want to become a franchisee', 'vendor' => 'I\'m a market vendor (storage)', 'both' => 'Both'];
$chosenType = old('type', $_GET['type'] ?? 'franchisee');
if (!isset($types[$chosenType])) { $chosenType = 'franchisee'; }
$chosenCity = (string)old('city_id');
$chosenMarket = (string)old('market_id');

$pageTitle = "Create an account";
require_once __DIR__ . "/layout/header.php";
?>

<main class="auth-split">
    <?php
    $authTitle = "Fresh produce for longer. A business that lasts.";
    $authPoints = ["Market vendors: reserve cold storage by the crate and pay with M-Pesa", "Entrepreneurs: apply to run a KilimoChills unit in your market", "One account for bookings, applications, payments and receipts"];
    require __DIR__ . "/layout/auth_panel.php";
    ?>
    <section class="auth-form-side">
    <div class="auth-card wide">
        <div class="auth-head">
            <h1>Create your account</h1>
            <p>Apply for a franchise or book cold storage, and track everything in one place.</p>
        </div>

        <?php show_flash(); ?>

        <form id="registration-form" action="../actions/register_action.php" method="POST" data-validate novalidate>
            <?php echo csrf_field(); ?>
            <p class="required-note">Fields marked <span>*</span> are required.</p>

            <div class="form-group">
                <label>I am joining as</label>
                <div class="choice-row">
                    <?php foreach ($types as $value => $label): ?>
                        <label class="choice"><input type="radio" name="account_type" required value="<?php echo $value; ?>" <?php echo $chosenType === $value ? 'checked' : ''; ?>><span><?php echo e($label); ?></span></label>
                    <?php endforeach; ?>
                </div>
                <div class="field-error" data-for="account_type"><?php echo field_error('account_type'); ?></div>
            </div>

            <div class="form-group">
                <label for="customer_name">Full name</label>
                <input type="text" id="customer_name" name="customer_name" required maxlength="100" autocomplete="name"
                    class="<?php echo invalid_class('customer_name'); ?>" value="<?php echo e(old('name')); ?>" placeholder="First and last name"
                    data-pattern="^\s*[A-Za-zÀ-ÿ]+(?:['\-][A-Za-zÀ-ÿ]+)*['.]?(?:\s+[A-Za-zÀ-ÿ]+(?:['\-][A-Za-zÀ-ÿ]+)*['.]?)+\s*$"
                    data-pattern-message="Enter your first and last name using letters only.">
                <div class="field-error" data-for="customer_name"><?php echo field_error('customer_name'); ?></div>
            </div>
            <div class="form-row">
                <div class="form-group">
                    <label for="customer_email">Email address</label>
                    <input type="email" id="customer_email" name="customer_email" required maxlength="100" autocomplete="email"
                        class="<?php echo invalid_class('customer_email'); ?>" value="<?php echo e(old('email')); ?>" placeholder="name@gmail.com">
                    <div class="field-error" data-for="customer_email"><?php echo field_error('customer_email'); ?></div>
                </div>
                <div class="form-group">
                    <label for="customer_contact">M-Pesa phone number</label>
                    <input type="tel" id="customer_contact" name="customer_contact" required maxlength="16" autocomplete="tel" inputmode="tel"
                        class="<?php echo invalid_class('customer_contact'); ?>" value="<?php echo e(old('contact')); ?>" placeholder="0712 345 678"
                        data-pattern="^\s*(\+?254|0)?\s*[17](\s*\d){8}\s*$" data-pattern-message="Enter a Kenyan mobile number, e.g. 0712 345 678.">
                    <div class="field-error" data-for="customer_contact"><?php echo field_error('customer_contact'); ?></div>
                </div>
            </div>
            <div class="form-row">
                <div class="form-group">
                    <label for="city_id">City / town</label>
                    <select id="city_id" name="city_id" required class="<?php echo invalid_class('city_id'); ?>" data-market-filter="market_id">
                        <option value="">Choose your city</option>
                        <?php foreach ($cities as $c): ?>
                            <option value="<?php echo (int)$c['city_id']; ?>" <?php echo $chosenCity === (string)$c['city_id'] ? 'selected' : ''; ?>><?php echo e($c['city_name']); ?></option>
                        <?php endforeach; ?>
                    </select>
                    <div class="field-error" data-for="city_id"><?php echo field_error('city_id'); ?></div>
                </div>
                <div class="form-group">
                    <label for="market_id">Market <span class="hint" id="market-hint">(optional for franchisees)</span></label>
                    <select id="market_id" name="market_id" class="<?php echo invalid_class('market_id'); ?>">
                        <option value="">Choose your market</option>
                        <?php foreach ($marketsByCity as $cityName => $markets): ?>
                            <?php foreach ($markets as $m): ?>
                                <option value="<?php echo (int)$m['market_id']; ?>" data-city="<?php echo (int)$m['city_id']; ?>" <?php echo $chosenMarket === (string)$m['market_id'] ? 'selected' : ''; ?>><?php echo e($m['market_name']); ?></option>
                            <?php endforeach; ?>
                        <?php endforeach; ?>
                    </select>
                    <div class="field-error" data-for="market_id"><?php echo field_error('market_id'); ?></div>
                </div>
            </div>
            <div class="form-group">
                <label>Country</label>
                <div class="fixed-field">Kenya <span class="hint" style="font-weight:500;">&middot; KilimoChills currently operates in Kenya only</span></div>
            </div>
            <div class="form-group">
                <label for="customer_pass">Password</label>
                <input type="password" id="customer_pass" name="customer_pass" required maxlength="72" autocomplete="new-password" class="<?php echo invalid_class('customer_pass'); ?>">
                <div class="field-error" data-for="customer_pass"><?php echo field_error('customer_pass'); ?></div>
                <ul class="password-rules">
                    <li id="rule-length" class="invalid">At least 8 characters</li>
                    <li id="rule-upper" class="invalid">An uppercase letter (A-Z)</li>
                    <li id="rule-lower" class="invalid">A lowercase letter (a-z)</li>
                    <li id="rule-number" class="invalid">A number (0-9)</li>
                    <li id="rule-special" class="invalid">A special character (e.g. @ $ ! % * ? &amp; #)</li>
                </ul>
            </div>

            <div class="form-group">
                <label class="checkbox-line agree-line <?php echo invalid_class('agree_terms'); ?>">
                    <input type="checkbox" name="agree_terms" value="1" required <?php echo old('agree_terms') ? 'checked' : ''; ?>>
                    <span>I have read and agree to the <a href="terms.php" target="_blank">Terms &amp; Conditions</a> and the <a href="privacy.php" target="_blank">Privacy Policy</a>.</span>
                </label>
                <div class="field-error" data-for="agree_terms"><?php echo field_error('agree_terms'); ?></div>
            </div>

            <button type="submit" class="btn btn-primary btn-block btn-lg" data-loading="Creating account...">Create account</button>
        </form>
        <?php unset($_SESSION['old'], $_SESSION['field_errors']); ?>

        <div class="auth-foot">Already have an account? <a href="login.php">Log in</a></div>
    </div>
    </section>
</main>

<script src="../js/register.js"></script>
<?php require_once __DIR__ . "/layout/footer.php"; ?>
