<?php
/*
 * AI Contribution: 0%
 * Independent Contribution: 100%
 *
 * AI-assisted sections:
 *
 * Independently developed:
 * Marking enquiries as read
 */
// Admin marks a contact message as read
require_once __DIR__ . "/../core/core.php";
require_once __DIR__ . "/../controller/ContentController.php";

require_staff();

if ($_SERVER['REQUEST_METHOD'] === 'POST' && check_csrf()) {
    $controller = new ContentController();
    $controller->markEnquiryRead($_POST['message_id'] ?? '');
    $_SESSION['success'] = "Message marked as read.";
}
redirect("../view/admin/messages.php");
