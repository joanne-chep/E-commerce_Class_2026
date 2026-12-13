<?php
/*
 * AI Contribution: 0%
 * Independent Contribution: 100%
 *
 * Independently developed:
 * Contact form and details layout
 *I did this work independently as I aleady understand how to implement a contact form and display the contact details
 * This was from the team project and making a connection to the footer.php
 */
// company contact details and a message form
$pageTitle = "Contact";
$activePage = "contact";
require_once __DIR__ . "/layout/header.php";

// Pre-fill name and email for logged-in users
$defaultName = $_SESSION['kc_customer_name'] ?? '';
$defaultEmail = $_SESSION['kc_customer_email'] ?? '';
?>

<main>
    <section class="page-hero">
        <div class="container">
            <span class="eyebrow">Get in touch</span>
            <h1>Contact KilimoChills</h1>
            <p>Questions about storage, the franchise or a payment? Send us a message. Investors and partners: please use the <a href="partners.php" style="color:#93c5fd;">partner enquiry form</a>.</p>
        </div>
    </section>

    <section class="section">
        <div class="container grid-contact">
            <div>
                <div class="card card-grey mb-2">
                    <h3>Phone</h3><p><?php echo e($siteContent['contact_phone'] ?? ''); ?></p>
                </div>
                <div class="card card-grey mb-2">
                    <h3>Email</h3><p><a href="mailto:<?php echo e($siteContent['contact_email'] ?? ''); ?>"><?php echo e($siteContent['contact_email'] ?? ''); ?></a></p>
                </div>
                <?php if (!empty($siteContent['instagram_url'])): ?>
                <div class="card card-grey mb-2">
                    <h3>Instagram</h3><p><a href="<?php echo e($siteContent['instagram_url']); ?>" target="_blank" rel="noopener">@kilimochills.solution</a></p>
                </div>
                <?php endif; ?>
                <div class="card card-grey">
                    <h3>Office</h3><p><?php echo e($siteContent['contact_address'] ?? ''); ?></p>
                </div>
            </div>

            <div class="card">
                <h2 class="section-title">Send a message</h2>
                <?php show_flash(); ?>
                <form action="../actions/send_message_action.php" method="POST" data-validate novalidate>
                    <?php echo csrf_field(); ?>
            <p class="required-note">Fields marked <span>*</span> are required.</p>
                    <input type="hidden" name="enquiry_type" value="general">
                    <div class="form-row">
                        <div class="form-group">
                            <label for="sender_name">Full name</label>
                            <input type="text" id="sender_name" name="sender_name" required maxlength="100" value="<?php echo e(old('sender_name', $defaultName)); ?>">
                            <div class="field-error" data-for="sender_name"></div>
                        </div>
                        <div class="form-group">
                            <label for="sender_email">Email</label>
                            <input type="email" id="sender_email" name="sender_email" required maxlength="100" value="<?php echo e(old('sender_email', $defaultEmail)); ?>">
                            <div class="field-error" data-for="sender_email"></div>
                        </div>
                    </div>
                    <div class="form-row">
                        <div class="form-group">
                            <label for="sender_phone">Phone <span class="hint">(optional)</span></label>
                            <input type="tel" id="sender_phone" name="sender_phone" maxlength="20" value="<?php echo e(old('sender_phone')); ?>">
                            <div class="field-error" data-for="sender_phone"></div>
                        </div>
                        <div class="form-group">
                            <label for="subject">Subject</label>
                            <input type="text" id="subject" name="subject" required maxlength="150" value="<?php echo e(old('subject')); ?>">
                            <div class="field-error" data-for="subject"></div>
                        </div>
                    </div>
                    <div class="form-group">
                        <label for="message_body">Message</label>
                        <textarea id="message_body" name="message_body" required maxlength="3000"><?php echo e(old('message_body')); ?></textarea>
                        <div class="field-error" data-for="message_body"></div>
                    </div>
                    <button type="submit" class="btn btn-primary" data-loading="Sending...">Send message</button>
                </form>
                <?php unset($_SESSION['old']); ?>
            </div>
        </div>
    </section>
</main>

<?php require_once __DIR__ . "/layout/footer.php"; ?>
