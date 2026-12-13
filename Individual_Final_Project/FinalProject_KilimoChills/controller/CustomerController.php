<?php
/*
 * AI Contribution: 10%
 * Independent Contribution: 90%
 *
 * AI-assisted sections:
 * Login lockout after 5 tries
 * debbugging code when the customer class was connected to the controller
 * Independently developed:
 * Controller structure from my lab
 * One door registration and login rule
 * Field by field registration checks
 * Profile and password change rules, city and market optional for staff
 */
// This file receives plain data, applies business rules and returns results
require_once __DIR__ . "/../classes/CustomerClass.php";
require_once __DIR__ . "/NotificationController.php";
require_once __DIR__ . "/LocationController.php";

class CustomerController
{
    private $customer;

    public function __construct()
    {
        $this->customer = new Customer();
    }

    // Cleans and checks every sign-up field
    public function validateRegistration($input)
    {
        $data = [
            'name'         => format_name($input['customer_name'] ?? ''),
            'email'        => normalize_email($input['customer_email'] ?? ''),
            'pass'         => (string)($input['customer_pass'] ?? ''),
            'contact'      => normalize_ke_phone($input['customer_contact'] ?? ''),
            'contact_raw'  => clean_text($input['customer_contact'] ?? ''),
            'city_id'      => $input['city_id'] ?? '',
            'market_id'    => $input['market_id'] ?? '',
            'account_type' => $input['account_type'] ?? '',
        ];
        $errors = [];

        if (!in_array($data['account_type'], ['franchisee', 'vendor', 'both'], true)) {
            $errors['account_type'] = "Please choose how you are joining.";
        }
        if ($e = name_error($data['name'])) {
            $errors['customer_name'] = $e;
        }
        if ($e = email_error($data['email'])) {
            $errors['customer_email'] = $e;
        } elseif ($this->customer->emailExists($data['email'])) {
            $errors['customer_email'] = "An account with this email already exists. Please log in instead.";
        }
        if ($data['contact'] === false) {
            $errors['customer_contact'] = "Please enter a valid Kenyan mobile number, e.g. 0712 345 678.";
        }

        // City must be one of ours, the market is optional but must be in that city
        $locations = new LocationController();
        $city = $locations->validCity($data['city_id']);
        if (!$city) {
            $errors['city_id'] = "Please choose your city or town.";
        }
        $market = null;
        if ((string)$data['market_id'] !== '') {
            $market = $city ? $locations->validMarket($data['market_id'], $city['city_id']) : null;
            if (!$market) {
                $errors['market_id'] = "Please choose a market in your city.";
            }
        } elseif (in_array($data['account_type'], ['vendor', 'both'], true)) {
            $errors['market_id'] = "Vendors: please choose the market where you sell.";
        }
        $data['city_id'] = $city ? (int)$city['city_id'] : null;
        $data['market_id'] = $market ? (int)$market['market_id'] : null;

        if ($e = password_error($data['pass'], $data['email'], $data['name'])) {
            $errors['customer_pass'] = $e;
        }
        if (($input['agree_terms'] ?? '') !== '1') {
            $errors['agree_terms'] = "Please accept the Terms & Conditions and Privacy Policy to continue.";
        }
        return [$data, $errors];
    }

    // Registers a customer, they must log in afterwards
    public function register($input)
    {
        [$data, $errors] = $this->validateRegistration($input);
        if ($errors) {
            return ['success' => false, 'errors' => $errors, 'error' => reset($errors), 'data' => $data];
        }

        $result = $this->customer->addCustomer(
            $data['name'], $data['email'], $data['pass'],
            $data['city_id'], $data['market_id'], $data['contact'],
            $data['account_type'], ROLE_CUSTOMER
        );

        if ($result) {
            (new NotificationController())->welcome($data['name'], $data['email']);
            return ['success' => true, 'data' => $data];
        }

        return ['success' => false, 'errors' => [], 'error' => 'Registration failed. Please try again.', 'data' => $data];
    }

    // Handle user login
    // 5 wrong passwords in 15 minutes locks the email for 15 minutes
    public function login($email, $pass, $ip = '')
    {
        $email = normalize_email($email);
        $failures = $this->customer->recentFailedLogins($email, 15);
        if ($failures >= 5) {
            return ['success' => false, 'error' => 'Too many wrong attempts. Please wait 15 minutes and try again.'];
        }

        $customer = $this->customer->findByEmail($email, (string)$pass);

        if ($customer) {
            $this->customer->clearFailedLogins($email);
            return ['success' => true, 'customer' => $customer];
        }

        $this->customer->recordFailedLogin($email, substr((string)$ip, 0, 45));
        $left = 4 - $failures;
        $error = 'Invalid email or password! Try again.';
        if ($left <= 2) {
            $error .= $left > 0 ? " $left attempt(s) left before a 15 minute lock." : " Your account is locked for 15 minutes.";
        }
        return ['success' => false, 'error' => $error];
    }

    // All customers for the admin page (optionally by account type)
    public function getAllCustomers($type = null, $page = null)
    {
        $type = in_array($type, ['franchisee', 'vendor'], true) ? $type : null;
        return $this->customer->getAllCustomers($type, $page);
    }

    // One customer by ID
    public function getCustomerById($id)
    {
        $cleanId = filter_var($id, FILTER_VALIDATE_INT);
        return ($cleanId && $cleanId > 0) ? $this->customer->getCustomerById($cleanId) : false;
    }

    // Change a customer's role but an admin cannot demote themselves
    public function updateRole($id, $role, $current_admin_id)
    {
        $cleanId = filter_var($id, FILTER_VALIDATE_INT);
        $cleanRole = (int)$role;

        if (!$cleanId || !in_array($cleanRole, [1, 2, 3], true)) {
            return false;
        }
        if ((int)$cleanId === (int)$current_admin_id && $cleanRole !== 1) {
            return false;
        }
        return $this->customer->updateRole($cleanId, $cleanRole);
    }

    // Profile: name, phone, city and market, checked like registration
    public function updateProfile($customer_id, $input)
    {
        $me = $this->getCustomerById($customer_id);
        if (!$me) {
            return ['success' => false, 'errors' => [], 'error' => "Account not found."];
        }
        $name = format_name($input['customer_name'] ?? '');
        $contact = normalize_ke_phone($input['customer_contact'] ?? '');
        $errors = [];

        if ($e = name_error($name)) {
            $errors['customer_name'] = $e;
        }
        if ($contact === false) {
            $errors['customer_contact'] = "Please enter a valid Kenyan mobile number, e.g. 0712 345 678.";
        }
        // Staff accounts don't need a city or market, customers need a city
        $isStaff = (int)$me['user_role'] !== ROLE_CUSTOMER;
        $locations = new LocationController();
        $city = $locations->validCity($input['city_id'] ?? '');
        if (!$city && !($isStaff && (string)($input['city_id'] ?? '') === '')) {
            $errors['city_id'] = "Please choose your city or town.";
        }
        $market = null;
        if ((string)($input['market_id'] ?? '') !== '') {
            $market = $city ? $locations->validMarket($input['market_id'], $city['city_id']) : null;
            if (!$market) {
                $errors['market_id'] = "Please choose a market in your city.";
            }
        } elseif (in_array($me['account_type'], ['vendor', 'both'], true) && (int)$me['user_role'] === ROLE_CUSTOMER) {
            // Staff accounts don't sell in a market, so only customers must choose one
            $errors['market_id'] = "Vendors: please choose the market where you sell.";
        }
        if ($errors) {
            return ['success' => false, 'errors' => $errors, 'error' => reset($errors)];
        }

        $this->customer->updateProfile((int)$customer_id, $name, $contact, $city ? (int)$city['city_id'] : null, $market ? (int)$market['market_id'] : null);
        return ['success' => true, 'name' => $name];
    }

    // Change password: the current password must be right first
    public function changePassword($customer_id, $current, $new, $confirm)
    {
        $me = $this->getCustomerById($customer_id);
        $hash = $me ? $this->customer->getPasswordHash((int)$customer_id) : '';
        $errors = [];
        if (!$me || !password_verify((string)$current, $hash)) {
            $errors['current_pass'] = "Your current password is not correct.";
        } elseif ($e = password_error((string)$new, $me['customer_email'], $me['customer_name'])) {
            $errors['new_pass'] = $e;
        } elseif ((string)$new !== (string)$confirm) {
            $errors['confirm_pass'] = "The two new passwords don't match.";
        } elseif (password_verify((string)$new, $hash)) {
            $errors['new_pass'] = "Your new password must be different from the current one.";
        }
        if ($errors) {
            return ['success' => false, 'errors' => $errors, 'error' => reset($errors)];
        }
        $this->customer->updatePassword((int)$customer_id, (string)$new);
        return ['success' => true];
    }

    // Number shown on the My Dashboard button
    public function pendingActions($customer_id)
    {
        return $this->customer->pendingActions((int)$customer_id);
    }

    // Customers by account type
    public function countByType()
    {
        return $this->customer->countByType();
    }
}
