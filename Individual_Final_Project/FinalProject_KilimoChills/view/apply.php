<?php
/*
 * AI Contribution: 5%
 * Independent Contribution: 95%
 *
 * AI-assisted sections:
 * Helped in implementing a through application form for the franchise
 *Ideas on how to prevent the staff from applying for a franchise
 * Independently developed:
 * Franchise application form
 */
// Franchise application form, ?pkg_id= for a new one
// ?app_id= to update one after the admin asks for more information
require_once __DIR__ . "/../core/core.php";
require_once __DIR__ . "/../controller/PackageController.php";
require_once __DIR__ . "/../controller/ApplicationController.php";
require_once __DIR__ . "/../controller/LocationController.php";

$pkg_id = isset($_GET['pkg_id']) ? filter_var($_GET['pkg_id'], FILTER_VALIDATE_INT) : null;
$app_id = isset($_GET['app_id']) ? filter_var($_GET['app_id'], FILTER_VALIDATE_INT) : null;

// Visitors must register or log in first; bring them back here afterwards
if (!is_logged_in()) {
    $_SESSION['kc_after_login'] = "../view/apply.php?" . ($app_id ? "app_id=" . (int)$app_id : "pkg_id=" . (int)$pkg_id);
    $_SESSION['error'] = "Please log in or create an account to apply for a franchise.";
    redirect("login.php");
}
// Admins and site managers review applications, so they can't make one
if (is_staff()) {
    $_SESSION['error'] = "Staff accounts can't apply for a franchise. Please use a separate customer account.";
    redirect("franchise.php");
}

$packageController = new PackageController();
$applicationController = new ApplicationController();
$application = null;

if ($app_id) {
    // Editing an application that needs more information
    $application = $applicationController->getApplicationById($app_id);
    if (!$application || (int)$application['customer_id'] !== (int)get_user_id() || $application['app_status'] !== 'info_requested') {
        $_SESSION['error'] = "That application cannot be edited.";
        redirect("dashboard.php");
    }
    $pkg = $packageController->getPackageById($application['package_id']);
} else {
    $pkg = $pkg_id ? $packageController->getPackageById($pkg_id) : null;
    if (!$pkg || (int)$pkg['is_active'] !== 1) {
        $_SESSION['error'] = "Please choose a franchise package first.";
        redirect("franchise.php");
    }
}

// Value for a field: what was just typed, else the saved application, else empty
function field_value($key, $application)
{
    if (isset($_SESSION['old'][$key])) {
        return $_SESSION['old'][$key];
    }
    return $application[$key] ?? '';
}

// The same lists the controller checks against
$businessTypes = ApplicationController::BUSINESS_TYPES;
$fundingPlans = ApplicationController::FUNDING_PLANS;
$locations = new LocationController();
$cities = $locations->getCities();
$marketsByCity = $locations->getMarketsByCity();
$chosenCity = (string)field_value('city_id', $application);
$chosenMarket = (string)field_value('market_id', $application);
$siteOptions = ApplicationController::SITE_OWNERSHIP;
$documentTypes = ApplicationController::DOCUMENT_TYPES;
$uploaded = $application ? $applicationController->getDocuments($application['application_id']) : [];

$pageTitle = "Apply: " . $pkg['package_title'];
$activePage = "franchises";
require_once __DIR__ . "/layout/header.php";
?>

<main>
    <section class="section section-grey">
        <div class="container">
            <div class="form-card">
                <p class="mb-2"><a href="single_package.php?pkg_id=<?php echo (int)$pkg['package_id']; ?>">&larr; Back to package</a></p>

                <div class="card">
                    <div class="flex-between mb-2">
                        <div>
                            <h1 style="font-size:1.5rem;"><?php echo $application ? 'Update your application' : 'Franchise application'; ?></h1>
                            <p class="text-muted"><?php echo e($pkg['package_title']); ?> &middot; onboarding fee <?php echo money($pkg['package_price']); ?></p>
                        </div>
                        <span class="package-tier"><?php echo e($pkg['package_tier']); ?></span>
                    </div>

                    <?php show_flash(); ?>

                    <?php if ($application && $application['admin_note']): ?>
                        <div class="alert alert-info"><strong>Information requested by KilimoChills:</strong><br><?php echo nl2br(e($application['admin_note'])); ?></div>
                    <?php endif; ?>

                    <div class="alert alert-info">
                        Applying as <strong><?php echo e($_SESSION['kc_customer_name']); ?></strong> (<?php echo e($_SESSION['kc_customer_email']); ?>).
                        No payment is taken now. You pay only after your application is approved.
                    </div>

                    <form action="../actions/<?php echo $application ? 'update_application_action.php' : 'submit_application_action.php'; ?>" method="POST" enctype="multipart/form-data" data-validate novalidate>
                        <?php echo csrf_field(); ?>
            <p class="required-note">Fields marked <span>*</span> are required.</p>
                        <input type="hidden" name="package_id" value="<?php echo (int)$pkg['package_id']; ?>">
                        <?php if ($application): ?><input type="hidden" name="application_id" value="<?php echo (int)$application['application_id']; ?>"><?php endif; ?>

                        <h2 class="form-section">1. Your business</h2>
                        <div class="form-group">
                            <label for="business_name">Business or applicant name</label>
                            <input type="text" id="business_name" name="business_name" required minlength="3" maxlength="150" value="<?php echo e(field_value('business_name', $application)); ?>">
                            <div class="field-error" data-for="business_name"></div>
                        </div>

                        <div class="form-row">
                            <div class="form-group">
                                <label for="business_type">Type of business</label>
                                <select id="business_type" name="business_type" required>
                                    <option value="">Select one</option>
                                    <?php $chosenType = field_value('business_type', $application); ?>
                                    <?php foreach ($businessTypes as $type): ?>
                                        <option value="<?php echo e($type); ?>" <?php echo $chosenType === $type ? 'selected' : ''; ?>><?php echo e($type); ?></option>
                                    <?php endforeach; ?>
                                </select>
                                <div class="field-error" data-for="business_type"></div>
                            </div>
                            <div class="form-group">
                                <label for="years_experience">Years in business / agriculture</label>
                                <input type="number" id="years_experience" name="years_experience" min="0" max="80" required value="<?php echo e(field_value('years_experience', $application) === '' ? '0' : field_value('years_experience', $application)); ?>">
                                <div class="field-error" data-for="years_experience"></div>
                            </div>
                        </div>

                        <div class="form-row">
                            <div class="form-group">
                                <label for="national_id">National ID number</label>
                                <input type="text" id="national_id" name="national_id" required inputmode="numeric" pattern="\d{7,8}" maxlength="8" placeholder="12345678" value="<?php echo e(field_value('national_id', $application)); ?>">
                                <div class="field-error" data-for="national_id"></div>
                            </div>
                            <div class="form-group">
                                <label for="kra_pin">KRA PIN</label>
                                <input type="text" id="kra_pin" name="kra_pin" required maxlength="11" pattern="[AaPp]\d{9}[A-Za-z]" placeholder="A123456789Z" style="text-transform:uppercase;" value="<?php echo e(field_value('kra_pin', $application)); ?>">
                                <div class="field-error" data-for="kra_pin"></div>
                            </div>
                        </div>
                        <div class="form-group">
                            <label for="business_reg_no">Business registration number <span class="hint">(required for registered businesses and groups)</span></label>
                            <input type="text" id="business_reg_no" name="business_reg_no" maxlength="30" placeholder="e.g. PVT-AB1234CD or BN-XY7890" style="text-transform:uppercase;" value="<?php echo e(field_value('business_reg_no', $application)); ?>">
                        </div>

                        <h2 class="form-section">2. The site</h2>
                        <div class="form-group">
                            <label>Where would you run the unit?</label>
                            <div class="form-row">
                                <div>
                                    <select id="city_id" name="city_id" required data-market-filter="market_id" aria-label="City or town">
                                        <option value="">Choose a city or town</option>
                                        <?php foreach ($cities as $c): ?>
                                            <option value="<?php echo (int)$c['city_id']; ?>" <?php echo $chosenCity === (string)$c['city_id'] ? 'selected' : ''; ?>><?php echo e($c['city_name']); ?></option>
                                        <?php endforeach; ?>
                                    </select>
                                    <div class="field-error" data-for="city_id"></div>
                                </div>
                                <div>
                                    <select id="market_id" name="market_id" aria-label="Market">
                                        <option value="">Another market (describe below)</option>
                                        <?php foreach ($marketsByCity as $cityName => $markets): ?>
                                            <?php foreach ($markets as $m): ?>
                                                <option value="<?php echo (int)$m['market_id']; ?>" data-city="<?php echo (int)$m['city_id']; ?>" <?php echo $chosenMarket === (string)$m['market_id'] ? 'selected' : ''; ?>><?php echo e($m['market_name']); ?></option>
                                            <?php endforeach; ?>
                                        <?php endforeach; ?>
                                    </select>
                                </div>
                            </div>
                        </div>
                        <div class="form-group">
                            <label for="site_details">Site details <span class="hint">(where exactly, e.g. "plot beside Gate B", required if you chose "Another market")</span></label>
                            <input type="text" id="site_details" name="site_details" maxlength="255" value="<?php echo e(field_value('site_details', $application)); ?>">
                            <div class="field-error" data-for="site_details"></div>
                        </div>

                        <div class="form-group">
                            <label for="site_ownership">Do you have the site?</label>
                            <select id="site_ownership" name="site_ownership" required>
                                <option value="">Select one</option>
                                <?php $chosenSite = field_value('site_ownership', $application); ?>
                                <?php foreach ($siteOptions as $value => $label): ?>
                                    <option value="<?php echo e($value); ?>" <?php echo $chosenSite === $value ? 'selected' : ''; ?>><?php echo e($label); ?></option>
                                <?php endforeach; ?>
                            </select>
                            <div class="field-error" data-for="site_ownership"></div>
                        </div>

                        <h2 class="form-section">3. Funding</h2>
                        <div class="form-group">
                            <label for="funding_plan">How do you plan to fund the unit cost (<?php echo money($pkg['unit_cost']); ?>)?</label>
                            <select id="funding_plan" name="funding_plan" required>
                                <option value="">Select one</option>
                                <?php $chosenFunding = field_value('funding_plan', $application); ?>
                                <?php foreach ($fundingPlans as $plan): ?>
                                    <option value="<?php echo e($plan); ?>" <?php echo $chosenFunding === $plan ? 'selected' : ''; ?>><?php echo e($plan); ?></option>
                                <?php endforeach; ?>
                            </select>
                            <div class="field-error" data-for="funding_plan"></div>
                        </div>

                        <h2 class="form-section">4. Referees</h2>
                        <p class="note-small mb-2">Two people who know you or your business, not relatives. We may call them.</p>
                        <?php foreach ([1, 2] as $n): ?>
                            <div class="form-row">
                                <div class="form-group">
                                    <label for="referee_<?php echo $n; ?>_name">Referee <?php echo $n; ?> full name</label>
                                    <input type="text" id="referee_<?php echo $n; ?>_name" name="referee_<?php echo $n; ?>_name" required maxlength="100" value="<?php echo e(field_value('referee_' . $n . '_name', $application)); ?>">
                                    <div class="field-error" data-for="referee_<?php echo $n; ?>_name"></div>
                                </div>
                                <div class="form-group">
                                    <label for="referee_<?php echo $n; ?>_phone">Referee <?php echo $n; ?> phone</label>
                                    <?php $refPhone = field_value('referee_' . $n . '_phone', $application); ?>
                                    <input type="tel" id="referee_<?php echo $n; ?>_phone" name="referee_<?php echo $n; ?>_phone" required maxlength="16" placeholder="0712 345 678" value="<?php echo e(isset($_SESSION['old']) ? $refPhone : ($refPhone ? format_ke_phone($refPhone) : '')); ?>">
                                    <div class="field-error" data-for="referee_<?php echo $n; ?>_phone"></div>
                                </div>
                            </div>
                        <?php endforeach; ?>

                        <h2 class="form-section">5. Documents</h2>
                        <p class="note-small mb-2">PDF, JPG or PNG, 2 MB each at most. Only KilimoChills administrators can open them.</p>
                        <?php foreach ($documentTypes as $type => $label): ?>
                            <div class="form-group">
                                <label for="doc_<?php echo e($type); ?>"><?php echo e($label); ?>
                                    <?php if ($type === 'business_cert'): ?><span class="hint">(registered businesses and groups only)</span><?php endif; ?>
                                </label>
                                <?php if (isset($uploaded[$type])): ?>
                                    <p class="note-small">Uploaded: <a href="../actions/view_document_action.php?doc_id=<?php echo (int)$uploaded[$type]['doc_id']; ?>" target="_blank"><?php echo e($uploaded[$type]['original_name']); ?></a>. Choose a new file only to replace it.</p>
                                <?php endif; ?>
                                <input type="file" id="doc_<?php echo e($type); ?>" name="doc_<?php echo e($type); ?>" accept=".pdf,.jpg,.jpeg,.png" <?php echo (!isset($uploaded[$type]) && $type !== 'business_cert') ? 'required' : ''; ?>>
                            </div>
                        <?php endforeach; ?>

                        <h2 class="form-section">6. Anything else</h2>
                        <div class="form-group">
                            <label for="applicant_message">Tell us about your plans <span class="hint">(optional)</span></label>
                            <textarea id="applicant_message" name="applicant_message" maxlength="3000" placeholder="Who will you serve? Do you already have a site? Any questions?"><?php echo e(field_value('applicant_message', $application)); ?></textarea>
                        </div>

                        <div class="form-group">
                            <label class="checkbox-line agree-line">
                                <input type="checkbox" name="declaration" value="1" required>
                                <span>I declare that the information and documents I have given are true and my own. I understand KilimoChills will verify them, and that false information means my application will be rejected. I accept the <a href="terms.php" target="_blank">Terms &amp; Conditions</a>.</span>
                            </label>
                        </div>

                        <p class="note-small mb-2">Your contact details (phone, city and country) are taken from your account.</p>
                        <button type="submit" class="btn btn-primary btn-lg" data-loading="Submitting..."><?php echo $application ? 'Send updated application' : 'Submit application'; ?></button>
                    </form>
                    <?php unset($_SESSION['old']); ?>
                </div>
            </div>
        </div>
    </section>
</main>

<?php require_once __DIR__ . "/layout/footer.php"; ?>
