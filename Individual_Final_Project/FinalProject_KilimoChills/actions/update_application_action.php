<?php
/*
 * AI Contribution: 6%
 * Independent Contribution: 94%
 *
 * AI-assisted sections:
 *Helped in the debugging of the code when my application was not updating
 * My work was not updating because I was not sending the contact number to the controller, which I fixed with the help of AI
 *
 * Independently developed:
 * Updating an application after more information is asked for
 * I decided to do this par on my own because I already had a good understanding of how to update an application
 * The oly issue came when my application was not updating and I had to debug it, which I did with the help of AI
 */
// Applicant answers the admin's request for more information
// the application goes back to pending
require_once __DIR__ . "/../core/core.php";
require_once __DIR__ . "/../controller/ApplicationController.php";
require_once __DIR__ . "/../controller/CustomerController.php";

require_login();

if ($_SERVER['REQUEST_METHOD'] !== 'POST' || !check_csrf()) {
    redirect("../view/dashboard.php");
}

$application_id = isset($_POST['application_id']) ? (int)$_POST['application_id'] : 0;

$controller = new ApplicationController();
$application = $controller->getApplicationById($application_id);

if (!$application || (int)$application['customer_id'] !== (int)get_user_id() || $application['app_status'] !== 'info_requested') {
    $_SESSION['error'] = "This application cannot be updated.";
    redirect("../view/dashboard.php");
}

$me = (new CustomerController())->getCustomerById(get_user_id());
$result = $controller->updateApplicantDetails($application_id, get_user_id(), $_POST, $me['customer_contact'] ?? '');

if ($result['success']) {
    $_SESSION['success'] = "Thanks! Your updated application has been sent for review.";
    redirect("../view/dashboard.php");
}
$_SESSION['old'] = $_POST;
$_SESSION['error'] = $result['error'];
redirect("../view/apply.php?app_id=" . $application_id);
