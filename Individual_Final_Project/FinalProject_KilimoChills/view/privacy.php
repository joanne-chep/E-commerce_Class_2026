<?php
/*
 * AI Contribution: 0%
 * Independent Contribution: 100%
 *
 *
 * Independently developed:
 *I did this on my own with the help of the business owner where we had discussions about the privacy policy they want to implement
 * Although the one on the site has not yet been approved legally, it stands as a test
 */
// Privacy Policy, written for Kenya's Data Protection Act, 2019
$pageTitle = "Privacy Policy";
$activePage = "";
require_once __DIR__ . "/layout/header.php";
$contactEmail = $siteContent['contact_email'] ?? 'kilimochillssolution@gmail.com';
?>

<main>
    <section class="page-hero">
        <div class="container">
            <span class="eyebrow">Legal</span>
            <h1>Privacy Policy</h1>
            <p>Last updated: 12 December 2026</p>
        </div>
    </section>

    <section class="section">
        <div class="container legal">
            <nav class="legal-toc">
                <strong>On this page</strong>
                <a href="#p1">1. Who we are</a>
                <a href="#p2">2. What we collect</a>
                <a href="#p3">3. Why we use it</a>
                <a href="#p4">4. Who we share it with</a>
                <a href="#p5">5. How we protect it</a>
                <a href="#p6">6. How long we keep it</a>
                <a href="#p7">7. Your rights</a>
                <a href="#p8">8. Cookies</a>
            </nav>

            <div class="legal-body">
                <h2 id="p1">1. Who we are</h2>
                <p>KilimoChills Solution provides solar-powered shared cold storage in Kenyan markets. We are the data controller for the personal data collected on this website. We handle it under Kenya's Data Protection Act, 2019. Contact us about your data at <a href="mailto:<?php echo e($contactEmail); ?>"><?php echo e($contactEmail); ?></a>.</p>

                <h2 id="p2">2. What we collect</h2>
                <ul>
                    <li><strong>Account details:</strong> your name, email, M-Pesa phone number, city, market and account type. Your password is stored only as a secure hash, so nobody at KilimoChills can read it.</li>
                    <li><strong>Storage bookings:</strong> the produce, number of crates, dates and market you request.</li>
                    <li><strong>Franchise applications:</strong> business details, National ID number, KRA PIN, business registration number, site details, funding plan, references and the documents you upload.</li>
                    <li><strong>Payments:</strong> amount, M-Pesa confirmation code, the number that paid and the date. We never collect your M-Pesa PIN or card numbers.</li>
                    <li><strong>Technical data:</strong> your IP address on failed logins (to stop break-in attempts) and the date you accepted these policies.</li>
                </ul>

                <h2 id="p3">3. Why we use it</h2>
                <ul>
                    <li>To create and secure your account and log you in (to carry out our contract with you).</li>
                    <li>To process storage bookings, payments and receipts.</li>
                    <li>To review franchise applications and carry out due diligence (our legitimate interest, and Know-Your-Customer checks).</li>
                    <li>To send you emails about your account, bookings and applications.</li>
                    <li>To meet legal and tax duties, such as keeping payment records.</li>
                </ul>
                <p>We do not sell your data and we do not use it for advertising.</p>

                <h2 id="p4">4. Who we share it with</h2>
                <ul>
                    <li>KilimoChills administrators and the site manager of your market, only what they need to serve you.</li>
                    <li>Paystack, our payment provider, and Safaricom M-Pesa, when you pay. Card numbers are entered on Paystack's page and never reach KilimoChills.</li>
                    <li>Our web hosting provider, which stores the website and database.</li>
                    <li>Government authorities, only when the law requires it.</li>
                </ul>

                <h2 id="p5">5. How we protect it</h2>
                <ul>
                    <li>Passwords are hashed and never stored as plain text.</li>
                    <li>Sessions end after 15 minutes of inactivity and when the browser closes. Accounts lock after 5 wrong passwords.</li>
                    <li>Uploaded documents are stored in a protected folder that only administrators can open through the site.</li>
                    <li>Every form is protected against forged requests, and every page checks that you are allowed to see the record you asked for.</li>
                </ul>

                <h2 id="p6">6. How long we keep it</h2>
                <p>We keep account data while your account is open. Payment records are kept for 7 years, as Kenyan tax law requires. Documents from franchise applications that are not approved are deleted 12 months after the decision.</p>

                <h2 id="p7">7. Your rights</h2>
                <p>Under the Data Protection Act you have the right to be told how your data is used, to see a copy of it, to have wrong data corrected, to object to its use, and to ask for it to be deleted where we no longer need it. Email us and we will reply within 30 days. If you are not happy with our answer, you can complain to the Office of the Data Protection Commissioner (ODPC).</p>

                <h2 id="p8">8. Cookies</h2>
                <p>We use one cookie: the session cookie that keeps you logged in. It is deleted when you close your browser. We do not use tracking or advertising cookies.</p>
            </div>
        </div>
    </section>
</main>

<?php require_once __DIR__ . "/layout/footer.php"; ?>
