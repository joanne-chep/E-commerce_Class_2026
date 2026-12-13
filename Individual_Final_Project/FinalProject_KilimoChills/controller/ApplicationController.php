<?php
/*
 * AI Contribution: 12%
 * Independent Contribution: 88%
 *
 * AI-assisted sections:
 * Suggestions on proper due diligence checks during franchise application, and the required documents for each business type
 * Debbugging code and connection to the classes applicationclass.php
 * Independently developed:
 * Application rules: ID, KRA PIN, registration number, referees, documents
 * Approval only after every check is ticked
 */
require_once __DIR__ . "/../classes/ApplicationClass.php";
require_once __DIR__ . "/../classes/PackageClass.php";
require_once __DIR__ . "/NotificationController.php";
require_once __DIR__ . "/LocationController.php";

class ApplicationController
{
    private $applicationModel;

    // Statuses an administrator can set when reviewing
    private $reviewStatuses = ['approved', 'rejected', 'info_requested'];

    public function __construct()
    {
        $this->applicationModel = new ApplicationClass();
    }

    const BUSINESS_TYPES = ['Individual entrepreneur', 'Registered business', "Market traders' group / cooperative", 'Investor', 'Other'];
    const FUNDING_PLANS = ['Own savings', 'Investor or business partner', 'SACCO or bank loan', 'Asset financing', 'Grant or development programme', 'Still exploring options'];
    const SITE_OWNERSHIP = ['owned' => 'I own the site', 'leased' => 'I lease / rent the site', 'market_allocated' => 'Allocated by the market or county', 'not_yet' => 'No site yet'];

    // Documents asked for on the form
    const DOCUMENT_TYPES = [
        'national_id'    => 'National ID (front and back)',
        'kra_pin'        => 'KRA PIN certificate',
        'proof_of_funds' => 'Proof of funds (bank or SACCO statement, or a loan / investor letter)',
        'business_cert'  => 'Business registration certificate',
    ];

    // What the admin confirms before approving
    const DD_CHECKS = [
        'dd_id_checked'         => 'National ID matches the applicant',
        'dd_kra_checked'        => 'KRA PIN confirmed on iTax',
        'dd_funds_checked'      => 'Proof of funds covers the unit cost',
        'dd_site_checked'       => 'Site visited or confirmed',
        'dd_references_checked' => 'Both referees called',
    ];

    // Registered businesses and groups must give a registration number and certificate
    private function needsRegistration($businessType)
    {
        return in_array($businessType, ['Registered business', "Market traders' group / cooperative"], true);
    }

    // Cleans and checks the applicant's form fields
    private function cleanApplicantData($data)
    {
        $clean = [
            'business_name' => clean_text($data['business_name'] ?? ''),
            'business_type' => clean_text($data['business_type'] ?? ''),
            'city_id'       => null,
            'market_id'     => null,
            'site_details'  => clean_text($data['site_details'] ?? ''),
            'experience'    => clean_int($data['years_experience'] ?? '', 0, 80),
            'funding'       => clean_text($data['funding_plan'] ?? ''),
            'message'       => clean_multiline($data['applicant_message'] ?? ''),
        ];

        if ($clean['business_name'] === '' || text_length($clean['business_name']) < 3 || text_length($clean['business_name']) > 150) {
            return [null, "Please enter your business or applicant name (3 to 150 characters)."];
        }
        if (!preg_match("/\p{L}/u", $clean['business_name'])) {
            return [null, "The business name must contain letters."];
        }
        if (!in_array($clean['business_type'], self::BUSINESS_TYPES, true)) {
            return [null, "Please choose your type of business from the list."];
        }

        // Where the unit would go: a city, and a market if known
        $locations = new LocationController();
        $city = $locations->validCity($data['city_id'] ?? '');
        if (!$city) {
            return [null, "Please choose the city or town where you want to run the unit."];
        }
        $clean['city_id'] = (int)$city['city_id'];
        if ((string)($data['market_id'] ?? '') !== '') {
            $market = $locations->validMarket($data['market_id'], $city['city_id']);
            if (!$market) {
                return [null, "Please choose a market in " . $city['city_name'] . ", or \"Another market\"."];
            }
            $clean['market_id'] = (int)$market['market_id'];
        } elseif ($clean['site_details'] === '') {
            return [null, "You chose another market: please describe where the site is."];
        }
        if (text_length($clean['site_details']) > 255) {
            return [null, "Site details are too long (255 characters at most)."];
        }
        $clean['site_details'] = $clean['site_details'] !== '' ? $clean['site_details'] : null;

        if ($clean['experience'] === false) {
            return [null, "Years of experience must be a whole number between 0 and 80."];
        }
        if (!in_array($clean['funding'], self::FUNDING_PLANS, true)) {
            return [null, "Please choose how you plan to fund the unit."];
        }
        if (text_length($clean['message']) > 3000) {
            return [null, "Your message is too long (3,000 characters at most)."];
        }

        // Identity, tax and registration
        $clean['national_id'] = preg_replace('/\s+/', '', clean_text($data['national_id'] ?? ''));
        $clean['kra_pin'] = normalize_kra_pin(clean_text($data['kra_pin'] ?? ''));
        $clean['business_reg_no'] = strtoupper(clean_text($data['business_reg_no'] ?? ''));
        if ($e = national_id_error($clean['national_id'])) {
            return [null, $e];
        }
        if ($e = kra_pin_error($clean['kra_pin'])) {
            return [null, $e];
        }
        if ($this->needsRegistration($clean['business_type'])) {
            if (!preg_match('/^[A-Z0-9\/\-]{5,30}$/', $clean['business_reg_no'])) {
                return [null, "Please enter your business registration number, e.g. PVT-AB1234CD or BN-XY7890."];
            }
        } elseif ($clean['business_reg_no'] !== '' && !preg_match('/^[A-Z0-9\/\-]{5,30}$/', $clean['business_reg_no'])) {
            return [null, "The business registration number can only have letters, numbers, / and -."];
        }
        $clean['business_reg_no'] = $clean['business_reg_no'] !== '' ? $clean['business_reg_no'] : null;

        $clean['site_ownership'] = $data['site_ownership'] ?? '';
        if (!isset(self::SITE_OWNERSHIP[$clean['site_ownership']])) {
            return [null, "Please tell us whether you own, lease or have been allocated the site."];
        }

        // Two referees who are not the applicant and not the same person
        $applicantPhone = $data['_applicant_phone'] ?? '';
        $phones = [];
        foreach ([1, 2] as $n) {
            $name = format_name($data["referee_{$n}_name"] ?? '');
            $phone = normalize_ke_phone($data["referee_{$n}_phone"] ?? '');
            if ($e = name_error($name)) {
                return [null, "Referee $n: $e"];
            }
            if ($phone === false) {
                return [null, "Referee $n: please enter a valid Kenyan mobile number, e.g. 0712 345 678."];
            }
            if ($phone === $applicantPhone) {
                return [null, "Referee $n can't use your own phone number."];
            }
            $clean["referee_{$n}_name"] = $name;
            $clean["referee_{$n}_phone"] = $phone;
            $phones[] = $phone;
        }
        if ($phones[0] === $phones[1]) {
            return [null, "Your two referees must be different people with different numbers."];
        }

        if (($data['declaration'] ?? '') !== '1') {
            return [null, "Please tick the declaration to confirm your details are true."];
        }
        $clean['message'] = $clean['message'] !== '' ? $clean['message'] : null;
        return [$clean, null];
    }

    // Saves each chosen file, returns the saved files and any error
    private function collectDocuments($required)
    {
        $saved = [];
        foreach (array_keys(self::DOCUMENT_TYPES) as $type) {
            [$doc, $error] = save_private_document("doc_" . $type);
            if ($error) {
                $this->discard($saved);
                return [null, self::DOCUMENT_TYPES[$type] . ": " . $error];
            }
            if ($doc) {
                $saved[$type] = $doc;
            } elseif (in_array($type, $required, true)) {
                $this->discard($saved);
                return [null, "Please attach your " . self::DOCUMENT_TYPES[$type] . "."];
            }
        }
        return [$saved, null];
    }

    // Deletes files saved before an error
    private function discard($saved)
    {
        foreach ($saved as $doc) {
            delete_private_document($doc['stored_name']);
        }
    }

    // Saves the document rows
    private function storeDocuments($application_id, $saved)
    {
        foreach ($saved as $type => $doc) {
            $replaced = $this->applicationModel->saveDocument($application_id, $type, $doc);
            delete_private_document($replaced);
        }
    }

    // Documents that must be attached for this business type
    private function requiredDocuments($businessType, $existing = [])
    {
        $required = ['national_id', 'kra_pin', 'proof_of_funds'];
        if ($this->needsRegistration($businessType)) {
            $required[] = 'business_cert';
        }
        // On an update, files already uploaded don't need to be sent again
        return array_values(array_diff($required, array_keys($existing)));
    }

    // Submit a new application for an active package
    public function submitApplication($customer_id, $package_id, $data, $applicantPhone = '')
    {
        $cleanPackage = filter_var($package_id, FILTER_VALIDATE_INT);
        $packageModel = new PackageClass();
        $package = $cleanPackage ? $packageModel->getPackageById($cleanPackage) : null;

        if (!$package || (int)$package['is_active'] !== 1) {
            return ['success' => false, 'error' => "That franchise package is not available."];
        }
        if ($this->applicationModel->hasOpenApplication($customer_id, $cleanPackage)) {
            return ['success' => false, 'error' => "You already have an open application for this package. Track it from your dashboard."];
        }

        $data['_applicant_phone'] = $applicantPhone;
        [$clean, $error] = $this->cleanApplicantData($data);
        if ($error) {
            return ['success' => false, 'error' => $error];
        }

        [$saved, $error] = $this->collectDocuments($this->requiredDocuments($clean['business_type']));
        if ($error) {
            return ['success' => false, 'error' => $error];
        }

        $newId = $this->applicationModel->addApplication($customer_id, $cleanPackage, $clean);

        if (!$newId) {
            $this->discard($saved);
            return ['success' => false, 'error' => "Your application could not be saved. Please try again."];
        }
        $this->storeDocuments($newId, $saved);

        // Automatic "application received" emails to the applicant and to the admin
        $app = $this->applicationModel->getApplicationById($newId);
        if ($app) {
            (new NotificationController())->applicationReceived($app);
        }
        return ['success' => true];
    }

    // Applicant updates details after an "info requested" review
    public function updateApplicantDetails($application_id, $customer_id, $data, $applicantPhone = '')
    {
        $cleanId = filter_var($application_id, FILTER_VALIDATE_INT);
        if (!$cleanId) {
            return ['success' => false, 'error' => "Invalid application."];
        }
        $data['_applicant_phone'] = $applicantPhone;
        [$clean, $error] = $this->cleanApplicantData($data);
        if ($error) {
            return ['success' => false, 'error' => $error];
        }
        $existing = $this->applicationModel->getDocuments($cleanId);
        [$saved, $error] = $this->collectDocuments($this->requiredDocuments($clean['business_type'], $existing));
        if ($error) {
            return ['success' => false, 'error' => $error];
        }
        $this->applicationModel->updateApplicantDetails($cleanId, $customer_id, $clean);
        $this->storeDocuments($cleanId, $saved);
        return ['success' => true];
    }

    // An application's documents
    public function getDocuments($application_id)
    {
        return $this->applicationModel->getDocuments((int)$application_id);
    }

    // One document
    public function getDocumentById($doc_id)
    {
        $id = filter_var($doc_id, FILTER_VALIDATE_INT);
        return $id ? $this->applicationModel->getDocumentById($id) : false;
    }

    // Other applicants using the same ID or KRA PIN, a warning for the admin
    public function sharedIdentityCount($app)
    {
        if (empty($app['national_id']) && empty($app['kra_pin'])) {
            return 0;
        }
        return $this->applicationModel->countSharedIdentity($app['application_id'], $app['customer_id'], $app['national_id'], $app['kra_pin']);
    }

    // Admin review decision, saves the checklist first
    // An application can only be approved when every check is ticked
    public function reviewApplication($application_id, $status, $note, $checksInput = [], $admin_id = null)
    {
        $cleanId = filter_var($application_id, FILTER_VALIDATE_INT);
        $cleanNote = clean_multiline($note);

        if (!$cleanId || !in_array($status, $this->reviewStatuses, true)) {
            return ['success' => false, 'error' => "Failed to update the application."];
        }

        $checks = [];
        foreach (array_keys(self::DD_CHECKS) as $key) {
            $checks[$key] = !empty($checksInput[$key]) ? 1 : 0;
        }
        $this->applicationModel->saveChecklist($cleanId, $checks, $admin_id);

        if ($status === 'approved' && array_sum($checks) < count($checks)) {
            return ['success' => false, 'error' => "Checklist saved. Tick every due diligence check before approving."];
        }
        if ($status === 'info_requested' && $cleanNote === '') {
            return ['success' => false, 'error' => "Please write a note telling the applicant what information is needed."];
        }
        $ok = $this->applicationModel->reviewApplication($cleanId, $status, $cleanNote !== '' ? $cleanNote : null);
        if ($ok) {
            // Automatic status-update email to the applicant
            $app = $this->applicationModel->getApplicationById($cleanId);
            if ($app && $app['app_status'] === $status) {
                (new NotificationController())->applicationStatus($app);
            }
            return ['success' => true];
        }
        return ['success' => false, 'error' => "Failed to update the application."];
    }

    // One application
    public function getApplicationById($id)
    {
        $cleanId = filter_var($id, FILTER_VALIDATE_INT);
        return ($cleanId && $cleanId > 0) ? $this->applicationModel->getApplicationById($cleanId) : false;
    }

    // A customer's applications
    public function getApplicationsByCustomer($customer_id)
    {
        return $this->applicationModel->getApplicationsByCustomer((int)$customer_id);
    }

    // All applications for the admin
    public function getAllApplications($status = null, $page = null)
    {
        $valid = ['pending', 'info_requested', 'approved', 'rejected', 'paid'];
        return $this->applicationModel->getAllApplications(in_array($status, $valid, true) ? $status : null, $page);
    }

    // Applications in each status
    public function countByStatus()
    {
        return $this->applicationModel->countByStatus();
    }
}
