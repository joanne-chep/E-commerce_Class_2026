<?php
/*
 * AI Contribution: 1%
 * Independent Contribution: 99%
 *
 * AI-assisted sections:
 * - Logout only by button (POST), clearing only KilimoChills values
 *
 * Independently developed:
 * Logout from my lab
 * Logout only by button implemented as POST, clearing only KilimoChills values
 *
 */
// Logs the user out, only the kc_ session values are cleared
// so payment_integration on the same localhost stays logged in
require_once __DIR__ . "/../core/core.php";

// Logout only works from the Log out button
if ($_SERVER['REQUEST_METHOD'] !== 'POST' || !check_csrf()) {
    redirect(is_logged_in() ? "../view/dashboard.php" : "../view/login.php");
}

end_user_session();

// The page after logout is not cached either
header("Cache-Control: no-store, no-cache, must-revalidate, max-age=0");

$_SESSION['success'] = "You have been logged out.";
redirect("../view/login.php");
