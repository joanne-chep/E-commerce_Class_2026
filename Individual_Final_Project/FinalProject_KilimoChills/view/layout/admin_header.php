<?php
/*
 * AI Contribution: 0%
 * Independent Contribution: 100%
 * Independently developed:
 * Based on my lab's admin pages
 * Admin page header
 *Developed independently because I already had an understanding of the workflow from the labs and the team project
 */
// Top of every admin page: header and sidebar
require_once __DIR__ . "/../../core/core.php";
require_staff();

require_once __DIR__ . "/header.php";
?>
<div class="admin-layout">
    <?php require_once __DIR__ . "/sidebar.php"; ?>
    <main class="admin-main">
        <?php show_flash(); ?>
