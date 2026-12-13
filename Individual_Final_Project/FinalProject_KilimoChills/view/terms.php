<?php
/*
 * AI Contribution: 0%
 * Independent Contribution: 100%
 *
 * 
 * Independently developed:
 * Text of the Terms and Condition
 * I view this as a very sensitive part of the application hence I just got help from the business owner
 * It's presentation code is more like the privacy.php
 */
// Terms & Conditions for using the KilimoChills website and services
$pageTitle = "Terms & Conditions";
$activePage = "";
require_once __DIR__ . "/layout/header.php";
$contactEmail = $siteContent['contact_email'] ?? 'kilimochillssolution@gmail.com';
?>

<main>
    <section class="page-hero">
        <div class="container">
            <span class="eyebrow">Legal</span>
            <h1>Terms &amp; Conditions</h1>
            <p>Last updated: 12 December 2026</p>
        </div>
    </section>

    <section class="section">
        <div class="container legal">
            <nav class="legal-toc">
                <strong>On this page</strong>
                <a href="#t1">1. About these terms</a>
                <a href="#t2">2. Your account</a>
                <a href="#t3">3. Cold storage for vendors</a>
                <a href="#t4">4. Franchise applications</a>
                <a href="#t5">5. Payments and refunds</a>
                <a href="#t6">6. Acceptable use</a>
                <a href="#t7">7. Liability</a>
                <a href="#t8">8. Changes and contact</a>
            </nav>

            <div class="legal-body">
                <h2 id="t1">1. About these terms</h2>
                <p>These terms apply to everyone who uses the KilimoChills Solution website, creates an account, books cold storage or applies for a franchise. KilimoChills Solution operates in Kenya and these terms are governed by the laws of Kenya. By creating an account you confirm that you are at least 18 years old and that you accept these terms and our <a href="privacy.php">Privacy Policy</a>.</p>

                <h2 id="t2">2. Your account</h2>
                <ul>
                    <li>The details you give us (name, email, M-Pesa number, city and market) must be true and your own.</li>
                    <li>Keep your password private. You are responsible for anything done through your account.</li>
                    <li>For your safety you are logged out after 15 minutes of inactivity, and after 5 wrong passwords the account is locked for 15 minutes.</li>
                    <li>We may suspend an account that gives false information or misuses the service.</li>
                </ul>

                <h2 id="t3">3. Cold storage for vendors</h2>
                <ul>
                    <li>A storage request is only confirmed once a site manager approves it and payment is received.</li>
                    <li>Storage is charged per crate, per day at the price shown when you book.</li>
                    <li>Only fresh produce may be stored. No chemicals, raw meat, fish (unless the unit allows it), or illegal goods.</li>
                    <li>Produce must be collected by the end of the booked period. Produce left more than 2 days after that may be removed to protect other vendors' goods.</li>
                    <li>We keep units at a safe cooling temperature but cannot guarantee shelf life, which depends on the produce's condition when it arrived.</li>
                </ul>

                <h2 id="t4">4. Franchise applications</h2>
                <ul>
                    <li>Applying does not guarantee approval. Every application goes through a due-diligence review: identity, KRA PIN, business registration, proof of funds, site and references.</li>
                    <li>Documents you upload must be genuine. A false document leads to rejection and may be reported to the authorities.</li>
                    <li>The onboarding fee is paid only after approval. The full franchise agreement, royalties and site obligations are set out in a separate signed contract.</li>
                </ul>

                <h2 id="t5">5. Payments and refunds</h2>
                <ul>
                    <li>All prices are in Kenyan shillings (KES). Payments are made by M-Pesa to the KilimoChills Till or Paybill number shown at checkout, or by M-Pesa or card through Paystack, our payment provider.</li>
                    <li>A payment is confirmed when our team matches your M-Pesa confirmation code with our M-Pesa statement. You receive a receipt on your dashboard.</li>
                    <li>We never ask for your M-Pesa PIN and we never store card numbers.</li>
                    <li>Storage fees for days not used may be refunded if you cancel before the booking starts. Franchise onboarding fees are refundable only if KilimoChills cancels the franchise before installation.</li>
                    <li>Refunds are sent back to the M-Pesa number used to pay, within 7 working days.</li>
                </ul>

                <h2 id="t6">6. Acceptable use</h2>
                <p>You may not try to break into accounts, overload the site, upload harmful files, copy our content for commercial use, or use the site for anything illegal.</p>

                <h2 id="t7">7. Liability</h2>
                <p>We take reasonable care to keep the service running and your produce cool. We are not responsible for losses caused by events outside our control, such as extreme weather, theft from the market, or long power and network outages. Nothing in these terms removes rights you have under the Consumer Protection Act, 2012.</p>

                <h2 id="t8">8. Changes and contact</h2>
                <p>We may update these terms. The date at the top shows the latest version, and important changes will be shown on your dashboard. Questions? Email <a href="mailto:<?php echo e($contactEmail); ?>"><?php echo e($contactEmail); ?></a> or use our <a href="contact.php">contact page</a>.</p>
            </div>
        </div>
    </section>
</main>

<?php require_once __DIR__ . "/layout/footer.php"; ?>
