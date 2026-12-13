<?php
// Sends a message from the Contact or Invest & Partner form, no account needed
require_once __DIR__ . "/../core/core.php";
require_once __DIR__ . "/../controller/ContentController.php";

if ($_SERVER['REQUEST_METHOD'] !== 'POST' || !check_csrf()) {
    redirect("../view/contact.php");
}

// Send people back to the page they came from
$back = (($_POST['form'] ?? '') === 'partners') ? "../view/partners.php" : "../view/contact.php";

$controller = new ContentController();
$result = $controller->sendEnquiry($_POST);

if ($result['success']) {
    unset($_SESSION['old']);
    $_SESSION['success'] = "Thank you! Your message has been sent and a copy is on its way to your inbox. We will get back to you soon.";
} else {
    $_SESSION['old'] = $_POST;
    $_SESSION['error'] = $result['error'];
}
redirect($back);
