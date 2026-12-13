<?php
/*
 * AI Contribution: 12%
 * Independent Contribution: 88%
 *
 * AI-assisted sections:
 *Helped with the addition of due diligence checklist and the queries for checking for duplicate national ID or KRA PIN
 *
 * Independently developed:
 * Foundation from the lab handling of the cart
 * Application queries, documents table, due diligence checklist, duplicate ID check
 * The idea that an approved application replaces the cart from my lab
 *
 */
// franchise applications and their review, this replaces the cart in payment_integration(lab6)
require_once __DIR__ . "/../core/db_class.php";

class ApplicationClass extends Database
{
    // Joins the package and customer so pages get names and prices
    private function baseSelect()
    {
        return "SELECT a.*,
                    COALESCE(CONCAT(am.market_name, ', ', ac.city_name), ac.city_name, a.site_details) AS preferred_location,
                    am.market_name AS preferred_market_name, ac.city_name AS preferred_city_name,
                    p.package_title, p.package_tier, p.package_price, p.package_image,
                    c.customer_name, c.customer_email, c.customer_contact, cc.city_name AS customer_city,
                    p.unit_cost, p.royalty_percent,
                    (SELECT pay.pay_id FROM kc_payments pay
                        WHERE pay.application_id = a.application_id AND pay.pay_status = 'completed'
                        ORDER BY pay.pay_id DESC LIMIT 1) AS pay_id
                FROM kc_applications a
                JOIN kc_packages p ON a.package_id = p.package_id
                JOIN kc_customer c ON a.customer_id = c.customer_id
                LEFT JOIN kc_cities cc ON cc.city_id = c.city_id
                LEFT JOIN kc_cities ac ON ac.city_id = a.city_id
                LEFT JOIN kc_markets am ON am.market_id = a.market_id";
    }

    // Saves a new application with status "pending"
    // $d holds the cleaned form from ApplicationController
    public function addApplication($customer_id, $package_id, $d)
    {
        $sql = "INSERT INTO kc_applications
                    (customer_id, package_id, city_id, market_id, business_name, business_type, site_details,
                    years_experience, funding_plan, applicant_message,
                    national_id, kra_pin, business_reg_no, site_ownership,
                    referee_1_name, referee_1_phone, referee_2_name, referee_2_phone, declaration_at)
                VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, NOW())";
        if ($this->execute($sql, [$customer_id, $package_id, $d['city_id'], $d['market_id'], $d['business_name'], $d['business_type'],
                                $d['site_details'], $d['experience'], $d['funding'], $d['message'],
                                $d['national_id'], $d['kra_pin'], $d['business_reg_no'], $d['site_ownership'],
                                $d['referee_1_name'], $d['referee_1_phone'], $d['referee_2_name'], $d['referee_2_phone']])) {
            return (int)$this->getConnection()->lastInsertId();
        }
        return false;
    }

    // Stops a second open application for the same package
    public function hasOpenApplication($customer_id, $package_id)
    {
        $sql = "SELECT application_id FROM kc_applications
                WHERE customer_id = ? AND package_id = ? AND app_status IN ('pending','info_requested','approved')";
        return !empty($this->fetchOne($sql, [$customer_id, $package_id]));
    }

    // Gets one application with package and customer details
    public function getApplicationById($id)
    {
        return $this->fetchOne($this->baseSelect() . " WHERE a.application_id = ?", [$id]);
    }

    // Gets all applications of one customer (customer dashboard)
    public function getApplicationsByCustomer($customer_id)
    {
        return $this->fetchAll($this->baseSelect() . " WHERE a.customer_id = ? ORDER BY a.submitted_at DESC", [$customer_id]);
    }

    // Gets all applications, optionally filtered by status (admin review page)
    // With $page it returns one page (admin list), without it every row (CSV export)
    public function getAllApplications($status = null, $page = null)
    {
        $sql = $this->baseSelect() . ($status ? " WHERE a.app_status = ?" : "") . " ORDER BY a.submitted_at DESC";
        $params = $status ? [$status] : [];
        return $page ? $this->fetchPage($sql, $params, $page) : $this->fetchAll($sql, $params);
    }

    // Admin decision: approve, reject or ask for more information
    public function reviewApplication($id, $status, $note)
    {
        $sql = "UPDATE kc_applications
                SET app_status = ?, admin_note = ?, reviewed_at = NOW()
                WHERE application_id = ? AND app_status <> 'paid'";
        return $this->execute($sql, [$status, $note, $id]);
    }

    // Applicant answers a request for more information, it goes back to pending
    public function updateApplicantDetails($id, $customer_id, $d)
    {
        $sql = "UPDATE kc_applications
                SET business_name = ?, business_type = ?, city_id = ?, market_id = ?, site_details = ?, years_experience = ?,
                    funding_plan = ?, applicant_message = ?, national_id = ?, kra_pin = ?, business_reg_no = ?,
                    site_ownership = ?, referee_1_name = ?, referee_1_phone = ?, referee_2_name = ?, referee_2_phone = ?,
                    declaration_at = NOW(), app_status = 'pending'
                WHERE application_id = ? AND customer_id = ? AND app_status = 'info_requested'";
        return $this->execute($sql, [$d['business_name'], $d['business_type'], $d['city_id'], $d['market_id'], $d['site_details'],
                                    $d['experience'], $d['funding'], $d['message'], $d['national_id'], $d['kra_pin'],
                                    $d['business_reg_no'], $d['site_ownership'], $d['referee_1_name'], $d['referee_1_phone'],
                                    $d['referee_2_name'], $d['referee_2_phone'], $id, $customer_id]);
    }

    // Documents

    // Saves a document, replacing an older one of the same type
    // returns the old file name so it can be deleted
    public function saveDocument($application_id, $docType, $doc)
    {
        $old = $this->fetchOne("SELECT stored_name FROM kc_application_documents WHERE application_id = ? AND doc_type = ?",
                            [$application_id, $docType]);
        if ($old) {
            $this->execute("DELETE FROM kc_application_documents WHERE application_id = ? AND doc_type = ?", [$application_id, $docType]);
        }
        $this->execute(
            "INSERT INTO kc_application_documents (application_id, doc_type, stored_name, original_name, mime_type, file_size)
            VALUES (?, ?, ?, ?, ?, ?)",
            [$application_id, $docType, $doc['stored_name'], $doc['original_name'], $doc['mime_type'], $doc['file_size']]
        );
        return $old['stored_name'] ?? null;
    }

    // Documents of one application, keyed by type
    public function getDocuments($application_id)
    {
        $rows = $this->fetchAll("SELECT doc_id, doc_type, original_name, mime_type, file_size, uploaded_at
                                FROM kc_application_documents WHERE application_id = ?", [$application_id]);
        $docs = [];
        foreach ($rows as $row) {
            $docs[$row['doc_type']] = $row;
        }
        return $docs;
    }

    // One document with the owner of its application
    public function getDocumentById($doc_id)
    {
        return $this->fetchOne("SELECT d.*, a.customer_id FROM kc_application_documents d
                                JOIN kc_applications a ON a.application_id = d.application_id
                                WHERE d.doc_id = ?", [$doc_id]);
    }

    // Due diligence

    // Other applications by different customers using the same ID number or KRA PIN
    public function countSharedIdentity($application_id, $customer_id, $nationalId, $kraPin)
    {
        $row = $this->fetchOne("SELECT COUNT(*) AS total FROM kc_applications
                                WHERE application_id <> ? AND customer_id <> ? AND (national_id = ? OR kra_pin = ?)",
                            [$application_id, $customer_id, $nationalId, $kraPin]);
        return (int)($row['total'] ?? 0);
    }

    // Saves the admin's ticks on the checklist
    public function saveChecklist($id, $checks, $admin_id)
    {
        $sql = "UPDATE kc_applications
                SET dd_id_checked = ?, dd_kra_checked = ?, dd_funds_checked = ?, dd_site_checked = ?,
                    dd_references_checked = ?, dd_checked_by = ?, dd_updated_at = NOW()
                WHERE application_id = ?";
        return $this->execute($sql, [$checks['dd_id_checked'], $checks['dd_kra_checked'], $checks['dd_funds_checked'],
                                    $checks['dd_site_checked'], $checks['dd_references_checked'], $admin_id, $id]);
    }

    // Number of applications in each status (admin dashboard)
    public function countByStatus()
    {
        $rows = $this->fetchAll("SELECT app_status, COUNT(*) AS total FROM kc_applications GROUP BY app_status");
        $counts = ['pending' => 0, 'info_requested' => 0, 'approved' => 0, 'rejected' => 0, 'paid' => 0];
        foreach ($rows as $row) {
            $counts[$row['app_status']] = (int)$row['total'];
        }
        return $counts;
    }
}
