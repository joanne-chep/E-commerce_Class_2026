<?php
/*
 * AI Contribution: 8%
 * Independent Contribution: 92%
 *
 * AI-assisted sections:
 * Idea of retiring used units instead of deleting them, and the queries for checking for duplicate unit names
 *
 * Independently developed:
 * Storage units and bookings queries, paged list
 * Unit names unique per market, retiring used units
 */
require_once __DIR__ . "/../core/db_class.php";

class BookingClass extends Database
{
    // Units

    // All units with how many crates are booked and in storage today
    public function getAllUnits($onlyActive = false)
    {
        $sql = "SELECT u.*, m.market_name, m.city_id, c.city_name AS city,
                    COALESCE((SELECT SUM(b.crates) FROM kc_bookings b
                                WHERE b.unit_id = u.unit_id AND b.booking_status = 'paid'
                                    AND CURDATE() BETWEEN b.start_date AND DATE_ADD(b.start_date, INTERVAL b.days - 1 DAY)), 0) AS crates_in_use,
                    (SELECT COUNT(DISTINCT b.customer_id) FROM kc_bookings b
                        WHERE b.unit_id = u.unit_id AND b.booking_status = 'paid'
                        AND CURDATE() BETWEEN b.start_date AND DATE_ADD(b.start_date, INTERVAL b.days - 1 DAY)) AS vendors_now
                FROM kc_units u
                JOIN kc_markets m ON m.market_id = u.market_id
                JOIN kc_cities c ON c.city_id = m.city_id";
        if ($onlyActive) {
            $sql .= " WHERE u.unit_status = 'active'";
        }
        $sql .= " ORDER BY u.unit_id ASC";
        return $this->fetchAll($sql);
    }

    // One unit with its market
    public function getUnitById($id)
    {
        return $this->fetchOne(
            "SELECT u.*, m.market_name, m.city_id, c.city_name AS city
            FROM kc_units u
            JOIN kc_markets m ON m.market_id = u.market_id
            JOIN kc_cities c ON c.city_id = m.city_id
            WHERE u.unit_id = ?",
            [$id]
        );
    }

    // Adds a unit
    public function addUnit($d)
    {
        $sql = "INSERT INTO kc_units (unit_name, market_id, location_note, capacity_crates, price_per_crate_day, unit_status, launched_on)
                VALUES (?, ?, ?, ?, ?, ?, ?)";
        return $this->execute($sql, [$d['name'], $d['market_id'], $d['location'], $d['capacity'], $d['price'], $d['status'], $d['launched']]);
    }

    // Updates a unit
    public function updateUnit($id, $d)
    {
        $sql = "UPDATE kc_units SET unit_name = ?, market_id = ?, location_note = ?, capacity_crates = ?,
                    price_per_crate_day = ?, unit_status = ?, launched_on = ?
                WHERE unit_id = ?";
        return $this->execute($sql, [$d['name'], $d['market_id'], $d['location'], $d['capacity'], $d['price'], $d['status'], $d['launched'], $id]);
    }

    // Another unit with the same name in the same market
    public function unitNameExists($marketId, $name, $exceptId = 0)
    {
        return !empty($this->fetchOne(
            "SELECT 1 FROM kc_units WHERE market_id = ? AND LOWER(unit_name) = LOWER(?) AND unit_id <> ? LIMIT 1",
            [$marketId, $name, $exceptId]
        ));
    }

    // Deletes a unit never booked, a used unit is retired instead
    public function removeUnit($id)
    {
        $row = $this->fetchOne("SELECT COUNT(*) AS total FROM kc_bookings WHERE unit_id = ?", [$id]);
        if ((int)($row['total'] ?? 0) > 0) {
            $this->execute("UPDATE kc_units SET unit_status = 'retired' WHERE unit_id = ?", [$id]);
            return 'retired';
        }
        return $this->execute("DELETE FROM kc_units WHERE unit_id = ?", [$id]) ? 'deleted' : false;
    }

    // Number of units deployed
    public function countDeployedUnits()
    {
        $row = $this->fetchOne("SELECT COUNT(*) AS total FROM kc_units WHERE unit_status IN ('active','maintenance')");
        return (int)($row['total'] ?? 0);
    }

    // Busiest day's crates on a unit between two dates, stops over-booking
    public function peakCratesBooked($unit_id, $start, $days, $excludeBooking = 0)
    {
        $rows = $this->fetchAll(
            "SELECT start_date, days, crates FROM kc_bookings
            WHERE unit_id = ? AND booking_status IN ('confirmed','paid') AND booking_id <> ?
            AND start_date <= DATE_ADD(?, INTERVAL ? - 1 DAY)
            AND DATE_ADD(start_date, INTERVAL days - 1 DAY) >= ?",
            [$unit_id, $excludeBooking, $start, $days, $start]
        );
        $peak = 0;
        $day = new DateTime($start);
        for ($i = 0; $i < $days; $i++) {
            $total = 0;
            foreach ($rows as $r) {
                $from = new DateTime($r['start_date']);
                $to = (clone $from)->modify('+' . ((int)$r['days'] - 1) . ' days');
                if ($day >= $from && $day <= $to) {
                    $total += (int)$r['crates'];
                }
            }
            $peak = max($peak, $total);
            $day->modify('+1 day');
        }
        return $peak;
    }

    // Bookings

    // Requested market and assigned unit are joined by ID
    private function bookingSelect()
    {
        return "SELECT b.*, u.unit_name, u.price_per_crate_day, u.location_note AS unit_location, u.unit_status AS unit_status,
                    um.market_name AS market_name, uc.city_name AS unit_city,
                    CONCAT(bm.market_name, ', ', bc.city_name) AS preferred_market,
                    c.customer_name, c.customer_email, c.customer_contact,
                    DATE_ADD(b.start_date, INTERVAL b.days - 1 DAY) AS end_date,
                    (SELECT pay.pay_id FROM kc_payments pay
                        WHERE pay.booking_id = b.booking_id AND pay.pay_status = 'completed'
                        ORDER BY pay.pay_id DESC LIMIT 1) AS pay_id
                FROM kc_bookings b
                JOIN kc_customer c ON b.customer_id = c.customer_id
                LEFT JOIN kc_markets bm ON bm.market_id = b.market_id
                LEFT JOIN kc_cities bc ON bc.city_id = bm.city_id
                LEFT JOIN kc_units u ON b.unit_id = u.unit_id
                LEFT JOIN kc_markets um ON um.market_id = u.market_id
                LEFT JOIN kc_cities uc ON uc.city_id = um.city_id";
    }

    // Saves a new storage request as pending
    public function addBooking($customer_id, $unit_id, $market_id, $produce, $crates, $start, $days, $amount, $note)
    {
        $sql = "INSERT INTO kc_bookings (customer_id, unit_id, market_id, produce_type, crates, start_date, days, total_amount, vendor_note)
                VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)";
        if ($this->execute($sql, [$customer_id, $unit_id, $market_id, $produce, $crates, $start, $days, $amount, $note])) {
            return (int)$this->getConnection()->lastInsertId();
        }
        return false;
    }

    // One booking with its market and unit
    public function getBookingById($id)
    {
        return $this->fetchOne($this->bookingSelect() . " WHERE b.booking_id = ?", [$id]);
    }

    // A vendor's bookings, newest first
    public function getBookingsByCustomer($customer_id)
    {
        return $this->fetchAll($this->bookingSelect() . " WHERE b.customer_id = ? ORDER BY b.booking_id DESC", [$customer_id]);
    }

    // With $page it returns one page (admin list), without it every row (CSV export)
    public function getAllBookings($status = null, $page = null)
    {
        $sql = $this->bookingSelect() . ($status ? " WHERE b.booking_status = ?" : "") . " ORDER BY b.booking_id DESC";
        $params = $status ? [$status] : [];
        return $page ? $this->fetchPage($sql, $params, $page) : $this->fetchAll($sql, $params);
    }

    // Staff decision on a booking
    public function updateBooking($id, $status, $unit_id, $amount, $note)
    {
        $sql = "UPDATE kc_bookings SET booking_status = ?, unit_id = ?, total_amount = ?, staff_note = ?, updated_at = NOW()
                WHERE booking_id = ?";
        return $this->execute($sql, [$status, $unit_id, $amount, $note, $id]);
    }

    // Vendor cancels their own request before paying
    public function cancelByCustomer($id, $customer_id)
    {
        return $this->execute(
            "UPDATE kc_bookings SET booking_status = 'cancelled', updated_at = NOW()
            WHERE booking_id = ? AND customer_id = ? AND booking_status IN ('requested','confirmed')",
            [$id, $customer_id]
        );
    }

    // Paid bookings whose storage period has ended become "completed"
    public function completeFinishedBookings()
    {
        return $this->execute(
            "UPDATE kc_bookings SET booking_status = 'completed', updated_at = NOW()
            WHERE booking_status = 'paid' AND DATE_ADD(start_date, INTERVAL days - 1 DAY) < CURDATE()"
        );
    }

    // Number of bookings in each status
    public function countByStatus()
    {
        $rows = $this->fetchAll("SELECT booking_status, COUNT(*) AS total FROM kc_bookings GROUP BY booking_status");
        $counts = ['requested' => 0, 'confirmed' => 0, 'paid' => 0, 'completed' => 0, 'declined' => 0, 'cancelled' => 0];
        foreach ($rows as $row) {
            $counts[$row['booking_status']] = (int)$row['total'];
        }
        return $counts;
    }

    // Vendors who have paid for storage at least once
    public function countVendorsServed()
    {
        $row = $this->fetchOne("SELECT COUNT(DISTINCT customer_id) AS total FROM kc_bookings WHERE booking_status IN ('paid','completed')");
        return (int)($row['total'] ?? 0);
    }
}
