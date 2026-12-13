<?php
/*
 * AI Contribution: 8%
 * Independent Contribution: 92%
 *
 * AI-assisted sections:
 * Debbugging code
 *
 * Independently developed:
 * Booking and unit rules (crates, days, dates, market)
 * 14 day and 50 crate limits as per the brief from the business owner
 * Booking status changes and notifications
 * Unit form cleaning and validation
 */
// Controller for cold storage units and vendor storage bookings
require_once __DIR__ . "/../classes/BookingClass.php";
require_once __DIR__ . "/NotificationController.php";
require_once __DIR__ . "/LocationController.php";

class BookingController
{
    private $model;

    // Limits for one booking request
    const MAX_CRATES = 50;
    const MAX_DAYS = 14;

    public function __construct()
    {
        $this->model = new BookingClass();
        // finished paid bookings become "completed"
        $this->model->completeFinishedBookings();
    }

    // Units

    public function getAllUnits($onlyActive = false)
    {
        return $this->model->getAllUnits($onlyActive);
    }

    // One unit
    public function getUnitById($id)
    {
        $cleanId = filter_var($id, FILTER_VALIDATE_INT);
        return $cleanId ? $this->model->getUnitById($cleanId) : false;
    }

    // Cleans and checks the unit form
    private function cleanUnit($data)
    {
        $market = (new LocationController())->validMarket($data['market_id'] ?? '');
        $d = [
            'name'      => clean_text($data['unit_name'] ?? ''),
            'market_id' => $market ? (int)$market['market_id'] : null,
            'capacity'  => clean_int($data['capacity_crates'] ?? '', 1, 100000),
            'price'     => clean_amount($data['price_per_crate_day'] ?? '', 1, 100000),
            'location'  => clean_text($data['location_note'] ?? ''),
            'status'    => in_array($data['unit_status'] ?? '', ['active', 'maintenance', 'planned', 'retired'], true) ? $data['unit_status'] : 'active',
            'launched'  => null,
        ];
        $launched = clean_text($data['launched_on'] ?? '');
        if ($launched !== '') {
            $date = DateTime::createFromFormat('Y-m-d', $launched);
            if (!$date || $date->format('Y-m-d') !== $launched) {
                return [null, "Please enter a valid launch date."];
            }
            $d['launched'] = $launched;
        }
        if ($d['name'] === '' || text_length($d['name']) > 100) {
            return [null, "Please enter a unit name (up to 100 characters)."];
        }
        if (!$d['market_id']) {
            return [null, "Please choose the market the unit is in."];
        }
        if (text_length($d['location']) > 150) {
            return [null, "The location note is too long (150 characters at most)."];
        }
        $d['location'] = $d['location'] !== '' ? $d['location'] : null;
        if ($d['capacity'] === false) {
            return [null, "Capacity must be a whole number of crates (1 or more)."];
        }
        if ($d['price'] === false) {
            return [null, "Price per crate per day must be an amount in KES, e.g. 50."];
        }
        return [$d, null];
    }

    // Adds or updates a unit
    public function saveUnit($id, $data)
    {
        [$d, $error] = $this->cleanUnit($data);
        if ($error) {
            return ['success' => false, 'error' => $error];
        }
        $cleanId = clean_int($id, 1, PHP_INT_MAX);
        if ($this->model->unitNameExists($d['market_id'], $d['name'], $cleanId ?: 0)) {
            $market = (new LocationController())->getMarketById($d['market_id']);
            return ['success' => false, 'error' => "There is already a unit called " . $d['name'] . " at " . ($market['market_name'] ?? 'this market') . "."];
        }
        $ok = $cleanId ? $this->model->updateUnit($cleanId, $d) : $this->model->addUnit($d);
        return $ok ? ['success' => true] : ['success' => false, 'error' => "The unit could not be saved."];
    }

    // Delete if never booked, otherwise retire
    public function removeUnit($id)
    {
        $cleanId = clean_int($id, 1, PHP_INT_MAX);
        return $cleanId ? $this->model->removeUnit($cleanId) : false;
    }

    // Units deployed
    public function countDeployedUnits()
    {
        return $this->model->countDeployedUnits();
    }

    // Bookings

    // Vendor submits a storage request 
    public function requestStorage($customer_id, $data)
    {
        $unit_id = clean_int($data['unit_id'] ?? '', 1, PHP_INT_MAX) ?: null;
        $produce = clean_text($data['produce_type'] ?? '');
        $crates  = clean_int($data['crates'] ?? '', 1, self::MAX_CRATES);
        $days    = clean_int($data['days'] ?? '', 1, self::MAX_DAYS);
        $start   = clean_text($data['start_date'] ?? '');
        $note    = clean_multiline($data['vendor_note'] ?? '');

        // Either a unit or one of our markets
        $unit = $unit_id ? $this->model->getUnitById($unit_id) : null;
        if ($unit_id && (!$unit || $unit['unit_status'] !== 'active')) {
            return ['success' => false, 'error' => "That storage unit is not taking bookings right now."];
        }
        $marketId = $unit ? (int)$unit['market_id'] : null;
        if (!$unit) {
            $market = (new LocationController())->validMarket($data['market_id'] ?? '');
            if (!$market) {
                return ['success' => false, 'error' => "Please choose your market from the list."];
            }
            $marketId = (int)$market['market_id'];
        }
        if ($produce === '' || text_length($produce) > 100) {
            return ['success' => false, 'error' => "Please tell us what produce you want to store (up to 100 characters)."];
        }
        if (!preg_match("/\p{L}/u", $produce)) {
            return ['success' => false, 'error' => "Please describe the produce in words, e.g. Tomatoes."];
        }
        if ($crates === false) {
            return ['success' => false, 'error' => "Number of crates must be a whole number between 1 and " . self::MAX_CRATES . "."];
        }
        if ($days === false) {
            return ['success' => false, 'error' => "Number of days must be a whole number between 1 and " . self::MAX_DAYS . "."];
        }
        $startDate = DateTime::createFromFormat('Y-m-d', $start);
        if (!$startDate || $startDate->format('Y-m-d') !== $start || $start < date('Y-m-d')) {
            return ['success' => false, 'error' => "Please choose a start date from today onwards."];
        }
        if ($start > date('Y-m-d', strtotime('+6 months'))) {
            return ['success' => false, 'error' => "Bookings can start at most 6 months from today."];
        }
        if (text_length($note) > 1000) {
            return ['success' => false, 'error' => "Your note is too long (1,000 characters at most)."];
        }

        // Estimated price when a unit was chosen, staff confirm the final amount
        $amount = $unit ? $crates * $days * (float)$unit['price_per_crate_day'] : 0;

        $id = $this->model->addBooking($customer_id, $unit ? (int)$unit['unit_id'] : null, $marketId, $produce, $crates, $start, $days, $amount, $note !== '' ? $note : null);
        if (!$id) {
            return ['success' => false, 'error' => "Your request could not be saved. Please try again."];
        }
        $booking = $this->model->getBookingById($id);
        if ($booking) {
            (new NotificationController())->bookingReceived($booking);
        }
        return ['success' => true, 'booking_id' => $id];
    }

    // Staff confirm (unit and price), decline or reopen a request
    public function reviewBooking($booking_id, $status, $unit_id, $note)
    {
        $booking = $this->getBookingById($booking_id);
        if (!$booking || in_array($booking['booking_status'], ['paid', 'completed'], true)) {
            return ['success' => false, 'error' => "This booking can no longer be changed."];
        }
        if (!in_array($status, ['confirmed', 'declined', 'requested'], true)) {
            return ['success' => false, 'error' => "Invalid status."];
        }
        $note = clean_multiline($note);
        // A declined vendor must be told why
        if ($status === 'declined' && $note === '') {
            return ['success' => false, 'error' => "Please write the reason, so the vendor knows why the request was not accepted."];
        }
        $unitId = clean_int($unit_id, 1, PHP_INT_MAX) ?: null;
        $amount = (float)$booking['total_amount'];

        if ($status === 'confirmed') {
            $unit = $unitId ? $this->model->getUnitById($unitId) : null;
            if (!$unit || $unit['unit_status'] !== 'active') {
                return ['success' => false, 'error' => "Choose an active unit to confirm the booking."];
            }
            $already = $this->model->peakCratesBooked($unitId, $booking['start_date'], (int)$booking['days'], (int)$booking['booking_id']);
            if ($already + (int)$booking['crates'] > (int)$unit['capacity_crates']) {
                $free = max(0, (int)$unit['capacity_crates'] - $already);
                return ['success' => false, 'error' => "Not enough space: {$unit['unit_name']} has only $free crate(s) free on the busiest day of this booking."];
            }
            $amount = (int)$booking['crates'] * (int)$booking['days'] * (float)$unit['price_per_crate_day'];
        }

        $ok = $this->model->updateBooking((int)$booking['booking_id'], $status, $unitId ?: $booking['unit_id'], $amount, $note !== '' ? $note : null);
        if (!$ok) {
            return ['success' => false, 'error' => "The booking could not be updated."];
        }
        $updated = $this->model->getBookingById((int)$booking['booking_id']);
        if ($updated && $status !== 'requested') {
            (new NotificationController())->bookingStatus($updated);
        }
        return ['success' => true];
    }

    // Vendor cancels their own request
    public function cancelByCustomer($booking_id, $customer_id)
    {
        $cleanId = filter_var($booking_id, FILTER_VALIDATE_INT);
        return $cleanId ? $this->model->cancelByCustomer($cleanId, $customer_id) : false;
    }

    // One booking
    public function getBookingById($id)
    {
        $cleanId = filter_var($id, FILTER_VALIDATE_INT);
        return ($cleanId && $cleanId > 0) ? $this->model->getBookingById($cleanId) : false;
    }

    // A vendor's bookings
    public function getBookingsByCustomer($customer_id)
    {
        return $this->model->getBookingsByCustomer((int)$customer_id);
    }

    // All bookings for staff
    public function getAllBookings($status = null, $page = null)
    {
        $valid = ['requested', 'confirmed', 'paid', 'completed', 'declined', 'cancelled'];
        return $this->model->getAllBookings(in_array($status, $valid, true) ? $status : null, $page);
    }

    // Bookings in each status
    public function countByStatus()
    {
        return $this->model->countByStatus();
    }

    // Vendors who have paid for storage
    public function countVendorsServed()
    {
        return $this->model->countVendorsServed();
    }
}
