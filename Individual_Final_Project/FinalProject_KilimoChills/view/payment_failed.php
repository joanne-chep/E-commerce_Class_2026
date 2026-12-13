<?php
/*
 * AI Contribution: 0%
 * Independent Contribution: 100%
 *
 *
 * Independently developed:
 * Failed or cancelled payment page
 * I developed this alone because I already had an idea of how the page should work
 * And all the other payment related pages were already developed and all I needed to do was make a connection
 */
// Shown when a payment was cancelled or did not go through
require_once __DIR__ . "/../core/core.php";

require_login();

$type = in_array($_GET['type'] ?? '', ['franchise', 'storage'], true) ? $_GET['type'] : '';
$id = isset($_GET['id']) ? (int)$_GET['id'] : 0;

$pageTitle = "Payment not completed";
require_once __DIR__ . "/layout/header.php";
?>

<main>
    <section class="section section-grey">
        <div class="container">
            <div class="form-card">
                <div class="card text-center">
                    <div class="icon-badge amber" style="margin:0 auto 14px;"><?php echo icon('cash'); ?></div>
                    <h1 style="font-size:1.6rem;">Payment not completed</h1>
                    <?php show_flash(); ?>
                    <p class="text-muted">Nothing was charged for this attempt. If money did leave your M-Pesa or card, the payment will be confirmed automatically and appear on your dashboard, or contact us with your M-Pesa confirmation code.</p>
                    <div class="hero-actions mt-3" style="justify-content:center;">
                        <?php if ($type && $id): ?><a href="payment.php?type=<?php echo $type; ?>&amp;id=<?php echo $id; ?>" class="btn btn-primary">Try again</a><?php endif; ?>
                        <a href="dashboard.php" class="btn btn-outline">My dashboard</a>
                        <a href="contact.php" class="btn btn-outline">Contact us</a>
                    </div>
                </div>
            </div>
        </div>
    </section>
</main>

<?php require_once __DIR__ . "/layout/footer.php"; ?>
