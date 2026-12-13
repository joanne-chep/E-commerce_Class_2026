<?php
/*
 * AI Contribution: 0%
 * Independent Contribution: 100%
 *
 * AI-assisted sections:
 *
 * Independently developed:
 * Saving website text
 * I decided to do this part on my own because I already had a good understanding of how to save website text
 * Making a connection to the database and saving the text was not a problem
 */
// Admin saves the website text
require_once __DIR__ . "/../core/core.php";
require_once __DIR__ . "/../controller/ContentController.php";

require_admin();

if ($_SERVER['REQUEST_METHOD'] !== 'POST' || !check_csrf()) {
    redirect("../view/admin/content.php");
}

$controller = new ContentController();
$controller->updateContent($_POST['content'] ?? []);

$_SESSION['success'] = "Website content saved.";
redirect("../view/admin/content.php");
