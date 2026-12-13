<?php
/*
 * AI Contribution: 0%
 * Independent Contribution: 100%
 *
 *
 * Independently developed:
 * Footer layout
 * Developed independently because I already had an understanding of the workflow from the labs and the team project
 */
// Public site footer
$siteContent = $siteContent ?? [];
?>
<footer class="site-footer">
    <div class="container">
        <div class="footer-grid">
            <div>
                <a href="<?php echo app_url('index.php'); ?>" class="logo mb-2">
                    <img src="<?php echo app_url('images/logo_white.png'); ?>" alt="KilimoChills Solution">
                </a>
                <p class="mt-2">Solar-powered shared cold storage for informal urban market vendors. Pay as you go with M-Pesa.</p>
            </div>
            <div>
                <h4>Company</h4>
                <a href="<?php echo app_url('view/about.php'); ?>">About us</a>
                <a href="<?php echo app_url('view/about.php#awards'); ?>">Press &amp; awards</a>
                <a href="<?php echo app_url('view/partners.php'); ?>">Invest &amp; partner</a>
                <a href="<?php echo app_url('view/contact.php'); ?>">Contact</a>
            </div>
            <div>
                <h4>Get started</h4>
                <a href="<?php echo app_url('view/franchise.php'); ?>">Become a franchisee</a>
                <a href="<?php echo app_url('view/storage.php'); ?>">Apply for storage</a>
                <a href="<?php echo app_url('view/register.php'); ?>">Create an account</a>
                <a href="<?php echo app_url('view/login.php'); ?>">Log in</a>
            </div>
            <div>
                <h4>Contact</h4>
                <p><?php echo e($siteContent['contact_phone'] ?? ''); ?></p>
                <a href="mailto:<?php echo e($siteContent['contact_email'] ?? ''); ?>"><?php echo e($siteContent['contact_email'] ?? ''); ?></a>
                <?php if (!empty($siteContent['instagram_url'])): ?>
                    <a href="<?php echo e($siteContent['instagram_url']); ?>" target="_blank" rel="noopener" class="social-link"><?php echo icon('instagram'); ?> @kilimochills.solution</a>
                <?php endif; ?>
                <p><?php echo e($siteContent['contact_address'] ?? ''); ?></p>
            </div>
        </div>
        <div class="footer-bottom">
            <span>&copy; <?php echo date('Y'); ?> KilimoChills Solution. All prices in Kenyan shillings (KES).</span>
            <span><a href="<?php echo app_url('view/terms.php'); ?>">Terms &amp; Conditions</a> &middot; <a href="<?php echo app_url('view/privacy.php'); ?>">Privacy Policy</a></span>
        </div>
    </div>
</footer>

<script src="<?php echo app_url('js/main.js'); ?>"></script>
<script src="<?php echo app_url('js/validate.js'); ?>"></script>
</body>
</html>
