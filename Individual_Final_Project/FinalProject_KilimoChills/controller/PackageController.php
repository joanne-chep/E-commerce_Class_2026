<?php
/*
 * AI Contribution: 8%
 * Independent Contribution: 92%
 *
 * AI-assisted sections:
 * Debbugging code and connection to the classes packageclass.php
 * Independently developed:
 * Based on my lab's product controller
 * Cleaning package form values
 *
 */
require_once __DIR__ . "/../classes/PackageClass.php";

class PackageController
{
    private $packageModel;

    public function __construct()
    {
        $this->packageModel = new PackageClass();
    }

    // Cleans and checks the package form data
    private function cleanPackageData($data)
    {
        $clean = [
            'title'        => clean_text($data['title'] ?? ''),
            'tier'         => clean_text($data['tier'] ?? ''),
            'price'        => clean_amount($data['price'] ?? '', 1),
            'unit_cost'    => clean_amount($data['unit_cost'] ?? '0'),
            'royalty'      => clean_amount($data['royalty'] ?? '0', 0, 100),
            'capacity'     => clean_text($data['capacity'] ?? ''),
            'desc'         => clean_multiline($data['desc'] ?? ''),
            'benefits'     => clean_multiline($data['benefits'] ?? ''),
            'requirements' => clean_multiline($data['requirements'] ?? ''),
            'training'     => clean_text($data['training'] ?? ''),
            'support'      => clean_text($data['support'] ?? ''),
            'image'        => clean_text($data['image'] ?? ''),
            'keywords'     => clean_text($data['keywords'] ?? ''),
            'is_active'    => !empty($data['is_active']) ? 1 : 0,
        ];

        if ($clean['title'] === '' || $clean['tier'] === '' || $clean['capacity'] === '' || $clean['desc'] === ''
            || $clean['price'] === false || $clean['price'] <= 0
            || $clean['unit_cost'] === false || $clean['unit_cost'] < 0
            || $clean['royalty'] === false || $clean['royalty'] < 0 || $clean['royalty'] > 100) {
            return false;
        }
        if (strlen($clean['title']) > 100 || strlen($clean['tier']) > 30 || strlen($clean['capacity']) > 150) {
            return false;
        }
        $clean['image'] = $clean['image'] !== '' ? $clean['image'] : null;
        return $clean;
    }

    // Adds a new package
    public function addPackage($data)
    {
        $clean = $this->cleanPackageData($data);
        return $clean ? $this->packageModel->addPackage($clean) : false;
    }

    // Updates an existing package
    public function updatePackage($id, $data)
    {
        $cleanId = filter_var($id, FILTER_VALIDATE_INT);
        $clean = $this->cleanPackageData($data);
        if (!$cleanId || $cleanId <= 0 || !$clean) {
            return false;
        }
        return $this->packageModel->updatePackage($cleanId, $clean);
    }

    // Deletes or hides a package
    public function deletePackage($id)
    {
        $cleanId = filter_var($id, FILTER_VALIDATE_INT);
        return ($cleanId && $cleanId > 0) ? $this->packageModel->deletePackage($cleanId) : false;
    }

    // Gets one package by ID
    public function getPackageById($id)
    {
        $cleanId = filter_var($id, FILTER_VALIDATE_INT);
        return ($cleanId && $cleanId > 0) ? $this->packageModel->getPackageById($cleanId) : false;
    }

    // All packages (admin)
    public function getAllPackages()
    {
        return $this->packageModel->getAllPackages();
    }

    // Packages visible to visitors
    public function getActivePackages($limit = 0)
    {
        return $this->packageModel->getActivePackages((int)$limit);
    }

    // Packages chosen for comparison (2 to 3 IDs)
    public function getPackagesForComparison($ids)
    {
        $cleanIds = [];
        foreach ((array)$ids as $id) {
            $clean = filter_var($id, FILTER_VALIDATE_INT);
            if ($clean && $clean > 0) {
                $cleanIds[$clean] = $clean;
            }
        }
        return $this->packageModel->getPackagesByIds(array_slice($cleanIds, 0, 3));
    }

    // Search by keyword
    public function searchPackages($query)
    {
        $cleanQuery = trim(strip_tags($query));
        return $cleanQuery === '' ? [] : $this->packageModel->searchPackages($cleanQuery);
    }
}
