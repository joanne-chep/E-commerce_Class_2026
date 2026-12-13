<?php
/*
 * AI Contribution: 0%
 * Independent Contribution: 100%
 *
 *
 * Independently developed:
 * My profile page
 * I developed the profile page to allow users to update their personal information, 
 * including name, phone number, city, market, and password. 
 * The email and account type cannot be changed here for security reasons.
 * This was done independently, and I ensured that the code is secure and follows best practices.
 */
// My profile: name, phone, city, market and password
// email and account type can't be changed here
require_once __DIR__ . "/../core/core.php";
require_once __DIR__ . "/../controller/CustomerController.php";
require_once __DIR__ . "/../controller/LocationController.php";

require_login();

$me = (new CustomerController())->getCustomerById(get_user_id());
if (!$me) {
    redirect("login.php");
}

$locations = new LocationController();
$cities = $locations->getCities();
$marketsByCity = $locations->getMarketsByCity();

// What was just typed after an error, otherwise what is saved
$name = old('customer_name', $me['customer_name']);
$phone = old('customer_contact', format_ke_phone($me['customer_contact']));
$chosenCity = (string)old('city_id', (string)$me['city_id']);
$chosenMarket = (string)old('market_id', (string)$me['market_id']);

$pageTitle = "My profile";
require_once __DIR__ . "/layout/header.php";
?>

<main>
    <section class="section section-grey" style="padding-top:36px;">
        <div class="container">
            <div class="form-card">
                <p class="mb-2"><a href="<?php echo is_staff() ? 'admin/dashboard.php' : 'dashboard.php'; ?>">&larr; Back</a></p>
                <h1 style="font-size:1.8rem;" class="mb-1">My profile</h1>
                <p class="text-muted mb-2">Keep your details up to date so we can reach you and confirm your M-Pesa payments.</p>

                <?php show_flash(); ?>

                <div class="card mb-3">
                    <h2 class="section-title">Your details</h2>
                    <form action="../actions/update_profile_action.php" method="POST" data-validate novalidate>
                        <?php echo csrf_field(); ?>
                        <input type="hidden" name="do" value="details">
                        <p class="required-note">Fields marked <span>*</span> are required.</p>

                        <div class="form-group">
                            <label for="customer_name">Full name</label>
                            <input type="text" id="customer_name" name="customer_name" required maxlength="100" autocomplete="name" class="<?php echo invalid_class('customer_name'); ?>" value="<?php echo e($name); ?>">
                            <div class="field-error" data-for="customer_name"><?php echo field_error('customer_name'); ?></div>
                        </div>

                        <div class="form-row">
                            <div class="form-group">
                                <label>Email address</label>
                                <div class="fixed-field"><?php echo e($me['customer_email']); ?> <span class="hint" style="font-weight:500;">&middot; used to log in, contact us to change it</span></div>
                            </div>
                            <div class="form-group">
                                <label for="customer_contact">M-Pesa phone number</label>
                                <input type="tel" id="customer_contact" name="customer_contact" required maxlength="16" inputmode="tel" class="<?php echo invalid_class('customer_contact'); ?>" value="<?php echo e($phone); ?>" placeholder="0712 345 678">
                                <div class="field-error" data-for="customer_contact"><?php echo field_error('customer_contact'); ?></div>
                            </div>
                        </div>

                        <div class="form-row">
                            <div class="form-group">
                                <label for="city_id">City / town<?php echo is_staff() ? ' <span class="hint">(optional)</span>' : ''; ?></label>
                                <select id="city_id" name="city_id" <?php echo is_staff() ? '' : 'required'; ?> data-market-filter="market_id" class="<?php echo invalid_class('city_id'); ?>">
                                    <option value="">Choose your city</option>
                                    <?php foreach ($cities as $c): ?>
                                        <option value="<?php echo (int)$c['city_id']; ?>" <?php echo $chosenCity === (string)$c['city_id'] ? 'selected' : ''; ?>><?php echo e($c['city_name']); ?></option>
                                    <?php endforeach; ?>
                                </select>
                                <div class="field-error" data-for="city_id"><?php echo field_error('city_id'); ?></div>
                            </div>
                            <div class="form-group">
                                <label for="market_id">Market <span class="hint">(<?php echo is_staff() ? 'optional' : (in_array($me['account_type'], ['vendor', 'both'], true) ? 'where you sell' : 'optional for franchisees'); ?>)</span></label>
                                <select id="market_id" name="market_id" class="<?php echo invalid_class('market_id'); ?>">
                                    <option value="">Choose your market</option>
                                    <?php foreach ($marketsByCity as $markets): ?>
                                        <?php foreach ($markets as $m): ?>
                                            <option value="<?php echo (int)$m['market_id']; ?>" data-city="<?php echo (int)$m['city_id']; ?>" <?php echo $chosenMarket === (string)$m['market_id'] ? 'selected' : ''; ?>><?php echo e($m['market_name']); ?></option>
                                        <?php endforeach; ?>
                                    <?php endforeach; ?>
                                </select>
                                <div class="field-error" data-for="market_id"><?php echo field_error('market_id'); ?></div>
                            </div>
                        </div>

                        <p class="note-small mb-2"><?php echo is_staff() ? 'Role: <strong>' . e(role_label($me['user_role'])) . '</strong>' : 'Account type: <strong>' . e(account_type_label($me['account_type'])) . '</strong>'; ?></p>
                        <button type="submit" class="btn btn-primary" data-loading="Saving...">Save my details</button>
                    </form>
                </div>

                <div class="card">
                    <h2 class="section-title">Change password</h2>
                    <form action="../actions/update_profile_action.php" method="POST" data-validate novalidate>
                        <?php echo csrf_field(); ?>
                        <input type="hidden" name="do" value="password">
                        <div class="form-group">
                            <label for="current_pass">Current password</label>
                            <input type="password" id="current_pass" name="current_pass" required autocomplete="current-password" class="<?php echo invalid_class('current_pass'); ?>">
                            <div class="field-error" data-for="current_pass"><?php echo field_error('current_pass'); ?></div>
                        </div>
                        <div class="form-row">
                            <div class="form-group">
                                <label for="new_pass">New password</label>
                                <input type="password" id="new_pass" name="new_pass" required maxlength="72" autocomplete="new-password" class="<?php echo invalid_class('new_pass'); ?>">
                                <div class="field-error" data-for="new_pass"><?php echo field_error('new_pass'); ?></div>
                            </div>
                            <div class="form-group">
                                <label for="confirm_pass">Type the new password again</label>
                                <input type="password" id="confirm_pass" name="confirm_pass" required maxlength="72" autocomplete="new-password" class="<?php echo invalid_class('confirm_pass'); ?>">
                                <div class="field-error" data-for="confirm_pass"><?php echo field_error('confirm_pass'); ?></div>
                            </div>
                        </div>
                        <p class="note-small mb-2">At least 8 characters, with an uppercase letter, a lowercase letter, a number and a special character.</p>
                        <button type="submit" class="btn btn-outline" data-loading="Saving...">Change password</button>
                    </form>
                </div>
                <?php unset($_SESSION['old'], $_SESSION['field_errors']); ?>
            </div>
        </div>
    </section>
</main>

<?php require_once __DIR__ . "/layout/footer.php"; ?>
