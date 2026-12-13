<?php
/*
 *
 * Independently developed:
 * Role updates
 * I also decided to do this part on my own because I already had a good understanding of how to update a user's role
 */
// Admin changes a user's role
require_once __DIR__ . "/../core/core.php";
require_once __DIR__ . "/../controller/CustomerController.php";

require_admin();

if ($_SERVER['REQUEST_METHOD'] !== 'POST' || !check_csrf()) {
    redirect("../view/admin/customers.php");
}

$controller = new CustomerController();
$result = $controller->updateRole($_POST['customer_id'] ?? '', $_POST['user_role'] ?? '', get_user_id());

if ($result) {
    $_SESSION['success'] = "Account role updated.";
} else {
    $_SESSION['error'] = "Could not update the role. (You cannot remove your own admin access.)";
}
redirect("../view/admin/customers.php");
