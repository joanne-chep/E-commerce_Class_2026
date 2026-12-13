<?php
/*
 * AI Contribution: 8%
 * Independent Contribution: 92%
 *
 * AI-assisted sections:
 * Hellped with the debugging of the SQL queries for fetching package data and checking for existing packages
 *
 * Independently developed:
 * Based on my lab's product model (add, edit, delete, list)
 * Franchise package fields (fees, royalty, unit cost)
 */
require_once __DIR__ . "/../core/db_class.php";

class PackageClass extends Database
{
    // Adds a new franchise package
    public function addPackage($data)
    {
        $sql = "INSERT INTO kc_packages (
                    package_title, package_tier, package_price, unit_cost, royalty_percent, package_capacity, package_desc,
                    package_benefits, package_requirements, package_training, package_support,
                    package_image, package_keywords, is_active
                ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)";
        return $this->execute($sql, [
            $data['title'], $data['tier'], $data['price'], $data['unit_cost'], $data['royalty'], $data['capacity'], $data['desc'],
            $data['benefits'], $data['requirements'], $data['training'], $data['support'],
            $data['image'], $data['keywords'], $data['is_active'],
        ]);
    }

    // Updates an existing franchise package
    public function updatePackage($id, $data)
    {
        $sql = "UPDATE kc_packages
                SET package_title = ?, package_tier = ?, package_price = ?, unit_cost = ?, royalty_percent = ?, package_capacity = ?,
                    package_desc = ?, package_benefits = ?, package_requirements = ?,
                    package_training = ?, package_support = ?, package_image = ?,
                    package_keywords = ?, is_active = ?
                WHERE package_id = ?";
        return $this->execute($sql, [
            $data['title'], $data['tier'], $data['price'], $data['unit_cost'], $data['royalty'], $data['capacity'], $data['desc'],
            $data['benefits'], $data['requirements'], $data['training'], $data['support'],
            $data['image'], $data['keywords'], $data['is_active'], $id,
        ]);
    }

    // Deletes a package, one with applications is hidden instead
    public function deletePackage($id)
    {
        $row = $this->fetchOne("SELECT COUNT(*) AS total FROM kc_applications WHERE package_id = ?", [$id]);
        if ((int)($row['total'] ?? 0) > 0) {
            $this->execute("UPDATE kc_packages SET is_active = 0 WHERE package_id = ?", [$id]);
            return 'hidden';
        }
        return $this->execute("DELETE FROM kc_packages WHERE package_id = ?", [$id]) ? 'deleted' : false;
    }

    // Gets a single package by its ID
    public function getPackageById($id)
    {
        return $this->fetchOne("SELECT * FROM kc_packages WHERE package_id = ?", [$id]);
    }

    // Gets every package (admin view), cheapest first
    public function getAllPackages()
    {
        return $this->fetchAll("SELECT * FROM kc_packages ORDER BY package_price ASC");
    }

    // Gets only packages visible to the public, cheapest first
    public function getActivePackages($limit = 0)
    {
        $sql = "SELECT * FROM kc_packages WHERE is_active = 1 ORDER BY package_price ASC";
        if ((int)$limit > 0) {
            $sql .= " LIMIT " . (int)$limit;
        }
        return $this->fetchAll($sql);
    }

    // Gets several active packages by ID (used by the comparison page)
    public function getPackagesByIds($ids)
    {
        if (empty($ids)) {
            return [];
        }
        $placeholders = implode(",", array_fill(0, count($ids), "?"));
        $sql = "SELECT * FROM kc_packages
                WHERE is_active = 1 AND package_id IN ($placeholders)
                ORDER BY package_price ASC";
        return $this->fetchAll($sql, array_values($ids));
    }

    // Searches active packages by title, tier, description or keywords
    public function searchPackages($query)
    {
        $term = '%' . $query . '%';
        $sql = "SELECT * FROM kc_packages
                WHERE is_active = 1
                AND (package_title LIKE ? OR package_tier LIKE ? OR package_desc LIKE ? OR package_keywords LIKE ?)
                ORDER BY package_price ASC";
        return $this->fetchAll($sql, [$term, $term, $term, $term]);
    }
}
