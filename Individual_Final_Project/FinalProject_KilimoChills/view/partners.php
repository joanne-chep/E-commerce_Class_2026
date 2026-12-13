<?php
/*
 * AI Contribution: 0%
 * Independent Contribution: 100%
 *
 *
 * Independently developed:
 * I developed this on my own because it had information the business owner shared
 * I needed to understand the workflow myself
 * It was also more similar to creating a franchise application hence less work needed
 * Partner enquiry form layout
 * Partner wording from the business plan
 */
// Investor / partner enquiry form - separate from the franchise application
require_once __DIR__ . "/../core/core.php";
require_once __DIR__ . "/../controller/ContentController.php";

$types = ContentController::enquiryTypes();
unset($types['general']);

$pageTitle = "Invest & Partner";
$activePage = "partners";
require_once __DIR__ . "/layout/header.php";
?>

<main>
    <section class="page-hero">
        <div class="container">
            <span class="eyebrow">Investors &middot; NGOs &middot; County governments &middot; Development partners</span>
            <h1>Partner with KilimoChills</h1>
            <p>We're scaling solar cold storage across Kenyan markets. If you fund, regulate or support market vendors and food systems, we'd like to hear from you.</p>
        </div>
    </section>

    <section class="traction" aria-label="Traction">
        <div class="container traction-grid">
            <div><strong><?php echo e($siteContent['traction_units'] ?? ''); ?></strong><span>Unit deployed</span></div>
            <div><strong><?php echo e($siteContent['traction_vendors'] ?? ''); ?></strong><span>Vendors served</span></div>
            <div><strong><?php echo e($siteContent['traction_arr'] ?? ''); ?></strong><span>Annual recurring revenue</span></div>
            <div><strong><?php echo e($siteContent['traction_margin'] ?? ''); ?></strong><span>Gross margin</span></div>
        </div>
    </section>

    <section class="section">
        <div class="container split" style="align-items:start;">
            <div>
                <span class="kicker">Ways to work together</span>
                <h2 class="mb-2" style="font-size:clamp(1.6rem,3vw,2.2rem);">Where partners make the biggest difference</h2>
                <div class="grid-2">
                    <div class="card card-flat"><div class="icon-badge"><?php echo icon('cash'); ?></div><h3>Investors</h3><p>Back the roll-out of new units and the 2027 franchise network.</p></div>
                    <div class="card card-flat"><div class="icon-badge green"><?php echo icon('leaf'); ?></div><h3>NGOs</h3><p>Reduce food loss and raise vendor incomes in the communities you serve.</p></div>
                    <div class="card card-flat"><div class="icon-badge amber"><?php echo icon('map'); ?></div><h3>County governments</h3><p>Bring cold storage to county markets and support market traders.</p></div>
                    <div class="card card-flat"><div class="icon-badge navy"><?php echo icon('handshake'); ?></div><h3>Development partners</h3><p>Grants, research and programmes on climate-smart food systems.</p></div>
                </div>
            </div>

            <div class="card" id="enquiry">
                <h2 class="section-title">Send an enquiry</h2>
                <?php show_flash(); ?>
                <form action="../actions/send_message_action.php" method="POST" data-validate novalidate>
                    <?php echo csrf_field(); ?>
            <p class="required-note">Fields marked <span>*</span> are required.</p>
                    <input type="hidden" name="form" value="partners">
                    <div class="form-row">
                        <div class="form-group">
                            <label for="enquiry_type">I'm contacting you as</label>
                            <select id="enquiry_type" name="enquiry_type" required>
                                <?php foreach ($types as $value => $label): ?>
                                    <option value="<?php echo e($value); ?>" <?php echo old('enquiry_type') === $value ? 'selected' : ''; ?>><?php echo e($label); ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="form-group">
                            <label for="organisation">Organisation</label>
                            <input type="text" id="organisation" name="organisation" required maxlength="150" value="<?php echo e(old('organisation')); ?>">
                            <div class="field-error" data-for="organisation"></div>
                        </div>
                    </div>
                    <div class="form-row">
                        <div class="form-group">
                            <label for="sender_name">Your name</label>
                            <input type="text" id="sender_name" name="sender_name" required maxlength="100" value="<?php echo e(old('sender_name')); ?>">
                            <div class="field-error" data-for="sender_name"></div>
                        </div>
                        <div class="form-group">
                            <label for="sender_email">Email</label>
                            <input type="email" id="sender_email" name="sender_email" required maxlength="100" value="<?php echo e(old('sender_email')); ?>">
                            <div class="field-error" data-for="sender_email"></div>
                        </div>
                    </div>
                    <div class="form-group">
                        <label for="sender_phone">Phone <span class="hint">(optional)</span></label>
                        <input type="tel" id="sender_phone" name="sender_phone" maxlength="20" value="<?php echo e(old('sender_phone')); ?>">
                    </div>
                    <div class="form-group">
                        <label for="message_body">How would you like to work with us?</label>
                        <textarea id="message_body" name="message_body" required maxlength="5000"><?php echo e(old('message_body')); ?></textarea>
                        <div class="field-error" data-for="message_body"></div>
                    </div>
                    <button type="submit" class="btn btn-primary btn-lg" data-loading="Sending...">Send enquiry</button>
                    <p class="note-small mt-1">Looking to run a unit yourself? Use the <a href="franchise.php">franchise application</a> instead.</p>
                </form>
                <?php unset($_SESSION['old']); ?>
            </div>
        </div>
    </section>
</main>

<?php require_once __DIR__ . "/layout/footer.php"; ?>
