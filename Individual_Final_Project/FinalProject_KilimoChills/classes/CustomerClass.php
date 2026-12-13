<?php
/*
 * AI Contribution: 8%
 * Independent Contribution: 92%
 *
 * AI-assisted sections:
 * Helped with handling of password hashing and verification.
 * Helped with debugging the SQL queries for fetching customer data and checking for existing emails
 * Independently developed:
 * City and market joins, terms timestamp, failed login tracking, paged list Customer model structure, register and login queries
 * All builtfrom lab work and the course material, with some modifications to suit the project requirements
 *
 */
require_once __DIR__ . "/../core/db_class.php";

class Customer extends Database
{
    // Saves a new customer with a hashed password, values are already checked
    public function addCustomer($name, $email, $pass, $cityId, $marketId, $contact, $account_type, $role)
    {
        $hashed_pass = password_hash($pass, PASSWORD_BCRYPT);
        // terms_accepted_at records when they ticked "I agree"
        $sql = "INSERT INTO kc_customer (
                    customer_name, customer_email, customer_pass, customer_contact,
                    city_id, market_id, account_type, user_role, terms_accepted_at
                ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, NOW())";

        return $this->execute(
            $sql,
            [$name, $email, $hashed_pass, $contact, $cityId, $marketId, $account_type, $role]
        );
    }

    // City and market names come from their own tables
    private function locationColumns()
    {
        return "ci.city_name AS customer_city, 'Kenya' AS customer_country, mk.market_name AS customer_market";
    }

    // Joins the city and market names
    private function locationJoins()
    {
        return "LEFT JOIN kc_cities ci ON ci.city_id = c.city_id
                LEFT JOIN kc_markets mk ON mk.market_id = c.market_id";
    }

    // Every customer, newest first, with their applications, bookings and total paid
    // the password is never selected
    public function getAllCustomers($type = null, $page = null)
    {
        $sql = "SELECT c.customer_id, c.customer_name, c.customer_email, c.customer_contact,
                    c.city_id, c.market_id, " . $this->locationColumns() . ",
                    c.account_type, c.user_role, c.created_at,
                    (SELECT COUNT(*) FROM kc_applications a WHERE a.customer_id = c.customer_id) AS application_count,
                    (SELECT COUNT(*) FROM kc_bookings b WHERE b.customer_id = c.customer_id) AS booking_count,
                    (SELECT COALESCE(SUM(p.amount), 0) FROM kc_payments p
                        WHERE p.customer_id = c.customer_id AND p.pay_status = 'completed') AS total_paid
                FROM kc_customer c " . $this->locationJoins();
        $params = [];
        if ($type) {
            $sql .= " WHERE c.account_type IN (?, 'both')";
            $params[] = $type;
        }
        $sql .= " ORDER BY c.customer_id DESC";
        return $page ? $this->fetchPage($sql, $params, $page) : $this->fetchAll($sql, $params);
    }

    // Get one customer's public details by ID
    public function getCustomerById($id)
    {
        $sql = "SELECT c.customer_id, c.customer_name, c.customer_email, c.customer_contact,
                    c.city_id, c.market_id, " . $this->locationColumns() . ",
                    c.account_type, c.user_role, c.created_at
                FROM kc_customer c " . $this->locationJoins() . "
                WHERE c.customer_id = ?";
        return $this->fetchOne($sql, [$id]);
    }

    // Check if email already exists during registration
    public function emailExists($email)
    {
        $sql = "SELECT 1 FROM kc_customer WHERE customer_email = ? LIMIT 1";
        $result = $this->fetchOne($sql, [$email]);
        return !empty($result);
    }

    // Retrieve customer details matching the given email
    public function getCustomerByEmail($email)
    {
        $sql = "SELECT customer_id, customer_name, customer_email, customer_pass, user_role, account_type
                FROM kc_customer WHERE customer_email = ?";
        return $this->fetchOne($sql, [$email]);
    }

    // Check the credentials of a customer during login
    public function findByEmail($email, $pass)
    {
        $customer = $this->getCustomerByEmail($email);

        if ($customer && password_verify($pass, $customer['customer_pass'])) {
            return $customer;
        }

        return false;
    }

    // Profile

    // Saves the details a customer can change themselves
    public function updateProfile($id, $name, $contact, $cityId, $marketId)
    {
        return $this->execute(
            "UPDATE kc_customer SET customer_name = ?, customer_contact = ?, city_id = ?, market_id = ? WHERE customer_id = ?",
            [$name, $contact, $cityId, $marketId, $id]
        );
    }

    // Password hash, only used to check the current password
    public function getPasswordHash($id)
    {
        $row = $this->fetchOne("SELECT customer_pass FROM kc_customer WHERE customer_id = ?", [$id]);
        return $row['customer_pass'] ?? '';
    }

    // Saves a new hashed password
    public function updatePassword($id, $newPass)
    {
        return $this->execute("UPDATE kc_customer SET customer_pass = ? WHERE customer_id = ?", [password_hash($newPass, PASSWORD_BCRYPT), $id]);
    }

    // Name, role and password hash, checked on every page
    public function getSessionInfo($id)
    {
        return $this->fetchOne("SELECT customer_name, user_role, customer_pass FROM kc_customer WHERE customer_id = ?", [$id]);
    }

    // Things waiting for the customer, to pay or to update
    public function pendingActions($customer_id)
    {
        $row = $this->fetchOne(
            "SELECT
                (SELECT COUNT(*) FROM kc_bookings b JOIN kc_units u ON u.unit_id = b.unit_id
                    WHERE b.customer_id = ? AND b.booking_status = 'confirmed' AND u.unit_status = 'active') AS storage_to_pay,
                (SELECT COUNT(*) FROM kc_applications WHERE customer_id = ? AND app_status = 'approved') AS franchise_to_pay,
                (SELECT COUNT(*) FROM kc_applications WHERE customer_id = ? AND app_status = 'info_requested') AS info_needed",
            [$customer_id, $customer_id, $customer_id]
        );
        return array_sum(array_map('intval', $row ?: []));
    }

    // Wrong passwords for an email in the last few minutes
    public function recentFailedLogins($email, $minutes)
    {
        $row = $this->fetchOne(
            "SELECT COUNT(*) AS total FROM kc_login_attempts
            WHERE email = ? AND attempted_at > (NOW() - INTERVAL ? MINUTE)",
            [$email, (int)$minutes]
        );
        return (int)($row['total'] ?? 0);
    }

    // Saves a wrong password attempt
    public function recordFailedLogin($email, $ip)
    {
        return $this->execute("INSERT INTO kc_login_attempts (email, ip_address) VALUES (?, ?)", [$email, $ip]);
    }

    // Successful login, start counting from zero again
    public function clearFailedLogins($email)
    {
        return $this->execute("DELETE FROM kc_login_attempts WHERE email = ?", [$email]);
    }

    // Change a customer's role (1 = admin, 2 = customer, 3 = site manager)
    public function updateRole($id, $role)
    {
        $sql = "UPDATE kc_customer SET user_role = ? WHERE customer_id = ?";
        return $this->execute($sql, [$role, $id]);
    }

    // Customers by account type for the dashboard
    public function countByType()
    {
        $rows = $this->fetchAll("SELECT account_type, COUNT(*) AS total FROM kc_customer WHERE user_role = 2 GROUP BY account_type");
        $counts = ['franchisee' => 0, 'vendor' => 0, 'both' => 0, 'all' => 0];
        foreach ($rows as $row) {
            $counts[$row['account_type']] = (int)$row['total'];
            $counts['all'] += (int)$row['total'];
        }
        return $counts;
    }

    // Email addresses of all administrators (for notifications)
    public function getAdminEmails()
    {
        $rows = $this->fetchAll("SELECT customer_email FROM kc_customer WHERE user_role = 1");
        return array_column($rows, 'customer_email');
    }
}
