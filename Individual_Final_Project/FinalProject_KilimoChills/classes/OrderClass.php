<?php
/*
 * AI Contribution: 8%
 * Independent Contribution: 92%
 *
 * AI-assisted sections:
 * Generated ideas on how to handle units in maintenance, and how to present the unvailable units to the customer in the booking form and payment form
 * Learnt the use of retired units instead of deleting them when they had customers.
 *
 * Independently developed:
 * Saves payments, marks things paid, receipts, sales totals; blocks paying for a unit that is closed
 */
require_once __DIR__ . "/../core/db_class.php";

class OrderClass extends Database
{
    // Creates a "pending" payment before the customer is sent to Paystack
    public function createPending($customer_id, $payment_for, $application_id, $booking_id, $amount, $currency, $reference)
    {
        $sql = "INSERT INTO kc_payments (customer_id, payment_for, application_id, booking_id, amount, currency, merchant_reference)
                VALUES (?, ?, ?, ?, ?, ?, ?)";
        if ($this->execute($sql, [$customer_id, $payment_for, $application_id, $booking_id, $amount, $currency, $reference])) {
            return (int)$this->getConnection()->lastInsertId();
        }
        return false;
    }

    // M-Pesa

    // Saves an M-Pesa payment the customer reported, waiting for an admin to match it
    public function createMpesaClaim($customer_id, $payment_for, $application_id, $booking_id, $amount, $currency, $reference, $method, $phone, $code)
    {
        $sql = "INSERT INTO kc_payments (customer_id, payment_for, application_id, booking_id, amount, currency,
                    merchant_reference, payment_method, payment_account, confirmation_code, pay_status)
                VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, 'awaiting_verification')";
        if ($this->execute($sql, [$customer_id, $payment_for, $application_id, $booking_id, $amount, $currency,
                                $reference, $method, $phone, $code])) {
            return (int)$this->getConnection()->lastInsertId();
        }
        return false;
    }

    // An M-Pesa code can only be used once
    public function codeExists($code)
    {
        return !empty($this->fetchOne("SELECT 1 FROM kc_payments WHERE confirmation_code = ? LIMIT 1", [$code]));
    }

    // A payment for this item that is still waiting for the admin
    public function getAwaiting($payment_for, $item_id)
    {
        $column = $payment_for === 'franchise' ? 'application_id' : 'booking_id';
        return $this->fetchOne("SELECT * FROM kc_payments WHERE payment_for = ? AND $column = ? AND pay_status = 'awaiting_verification'
                                ORDER BY pay_id DESC LIMIT 1", [$payment_for, $item_id]);
    }

    // Who checked the payment and when
    public function setVerification($pay_id, $admin_id, $note)
    {
        return $this->execute("UPDATE kc_payments SET verified_by = ?, verified_at = NOW(), review_note = ? WHERE pay_id = ?",
                            [$admin_id, $note, $pay_id]);
    }

    // Saves Paystack's ID for the payment
    public function setTrackingId($pay_id, $tracking_id)
    {
        return $this->execute("UPDATE kc_payments SET order_tracking_id = ? WHERE pay_id = ?", [$tracking_id, $pay_id]);
    }

    // One payment by our reference
    public function getByReference($reference)
    {
        return $this->fetchOne("SELECT * FROM kc_payments WHERE merchant_reference = ?", [$reference]);
    }

    // One payment by Paystack's ID
    public function getByTrackingId($tracking_id)
    {
        return $this->fetchOne("SELECT * FROM kc_payments WHERE order_tracking_id = ?", [$tracking_id]);
    }

    // Saves a payment's new status, a completed payment also marks
    // the application or booking paid, returns true only the first time
    public function applyStatus($pay_id, $status, $method, $account, $code, $tracking_id)
    {
        $pdo = $this->getConnection();
        try {
            $pdo->beginTransaction();
            $stmt = $pdo->prepare("SELECT * FROM kc_payments WHERE pay_id = ? FOR UPDATE");
            $stmt->execute([$pay_id]);
            $pay = $stmt->fetch(PDO::FETCH_ASSOC);
            if (!$pay || $pay['pay_status'] === 'completed') {
                $pdo->commit();
                return false;
            }

            $pdo->prepare(
                "UPDATE kc_payments SET pay_status = ?, payment_method = ?, payment_account = ?, confirmation_code = ?,
                        order_tracking_id = COALESCE(?, order_tracking_id),
                        paid_at = IF(? = 'completed', NOW(), paid_at)
                WHERE pay_id = ?"
            )->execute([$status, $method, $account, $code, $tracking_id, $status, $pay_id]);

            $newlyCompleted = false;
            if ($status === 'completed') {
                if ($pay['payment_for'] === 'franchise' && $pay['application_id']) {
                    $pdo->prepare("UPDATE kc_applications SET app_status = 'paid' WHERE application_id = ? AND app_status = 'approved'")
                        ->execute([$pay['application_id']]);
                }
                if ($pay['payment_for'] === 'storage' && $pay['booking_id']) {
                    $pdo->prepare("UPDATE kc_bookings SET booking_status = 'paid', updated_at = NOW() WHERE booking_id = ? AND booking_status = 'confirmed'")
                        ->execute([$pay['booking_id']]);
                }
                $newlyCompleted = true;
            }
            $pdo->commit();
            return $newlyCompleted;
        } catch (Exception $e) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            return false;
        }
    }

    // Full receipt, payment + customer + what was paid for
    public function getPaymentById($pay_id)
    {
        $sql = "SELECT pay.*, c.customer_name, c.customer_email, c.customer_contact,
                    a.business_name,
                    COALESCE(CONCAT(am.market_name, ', ', ac.city_name), ac.city_name, a.site_details) AS preferred_location,
                    pk.package_title, pk.unit_cost, pk.royalty_percent,
                    b.crates, b.days, b.start_date, b.produce_type, u.unit_name, um.market_name
                FROM kc_payments pay
                JOIN kc_customer c ON pay.customer_id = c.customer_id
                LEFT JOIN kc_applications a ON pay.application_id = a.application_id
                LEFT JOIN kc_packages pk ON a.package_id = pk.package_id
                LEFT JOIN kc_bookings b ON pay.booking_id = b.booking_id
                LEFT JOIN kc_units u ON b.unit_id = u.unit_id
                LEFT JOIN kc_markets um ON um.market_id = u.market_id
                LEFT JOIN kc_cities ac ON ac.city_id = a.city_id
                LEFT JOIN kc_markets am ON am.market_id = a.market_id
                WHERE pay.pay_id = ?";
        return $this->fetchOne($sql, [$pay_id]);
    }

    // What a payment row was for, in words
    private function itemSql()
    {
        return "CASE WHEN pay.payment_for = 'franchise'
                    THEN CONCAT('Franchise onboarding: ', COALESCE(pk.package_title, ''))
                    ELSE CONCAT('Cold storage: ', COALESCE(b.crates, 0), ' crate(s) x ', COALESCE(b.days, 0), ' day(s)') END";
    }

    // A customer's payments, newest first
    public function getPaymentsByCustomer($customer_id)
    {
        $sql = "SELECT pay.*, " . $this->itemSql() . " AS item
                FROM kc_payments pay
                LEFT JOIN kc_applications a ON pay.application_id = a.application_id
                LEFT JOIN kc_packages pk ON a.package_id = pk.package_id
                LEFT JOIN kc_bookings b ON pay.booking_id = b.booking_id
                WHERE pay.customer_id = ? AND pay.pay_status <> 'pending'
                ORDER BY pay.pay_id DESC";
        return $this->fetchAll($sql, [$customer_id]);
    }

    // All payments for the admin
    // true for completed only, or a status name
    public function getAllPayments($onlyCompleted = false, $page = null)
    {
        $sql = "SELECT pay.*, c.customer_name, c.customer_email, " . $this->itemSql() . " AS item
                FROM kc_payments pay
                JOIN kc_customer c ON pay.customer_id = c.customer_id
                LEFT JOIN kc_applications a ON pay.application_id = a.application_id
                LEFT JOIN kc_packages pk ON a.package_id = pk.package_id
                LEFT JOIN kc_bookings b ON pay.booking_id = b.booking_id";
        $params = [];
        if ($onlyCompleted === true) {
            $sql .= " WHERE pay.pay_status = 'completed'";
        } elseif (is_string($onlyCompleted)) {
            $sql .= " WHERE pay.pay_status = ?";
            $params[] = $onlyCompleted;
        }
        $sql .= " ORDER BY pay.pay_id DESC";
        return $page ? $this->fetchPage($sql, $params, $page) : $this->fetchAll($sql, $params);
    }

    // M-Pesa codes waiting for the admin
    public function countAwaiting()
    {
        $row = $this->fetchOne("SELECT COUNT(*) AS total FROM kc_payments WHERE pay_status = 'awaiting_verification'");
        return (int)($row['total'] ?? 0);
    }

    // Totals of completed payments, split by franchise / storage
    public function getSalesTotals()
    {
        $rows = $this->fetchAll("SELECT payment_for, COUNT(*) AS n, COALESCE(SUM(amount), 0) AS total
                                FROM kc_payments WHERE pay_status = 'completed' GROUP BY payment_for");
        $t = ['franchise' => 0.0, 'storage' => 0.0, 'franchise_n' => 0, 'storage_n' => 0, 'all' => 0.0];
        foreach ($rows as $r) {
            $t[$r['payment_for']] = (float)$r['total'];
            $t[$r['payment_for'] . '_n'] = (int)$r['n'];
            $t['all'] += (float)$r['total'];
        }
        return $t;
    }

    // Monthly totals for the last 12 months
    public function getSalesByMonth()
    {
        $sql = "SELECT DATE_FORMAT(paid_at, '%Y-%m') AS month,
                    SUM(CASE WHEN payment_for = 'franchise' THEN amount ELSE 0 END) AS franchise,
                    SUM(CASE WHEN payment_for = 'storage' THEN amount ELSE 0 END) AS storage,
                    SUM(amount) AS total
                FROM kc_payments
                WHERE pay_status = 'completed' AND paid_at >= DATE_SUB(CURDATE(), INTERVAL 12 MONTH)
                GROUP BY DATE_FORMAT(paid_at, '%Y-%m')
                ORDER BY month DESC";
        return $this->fetchAll($sql);
    }
}
