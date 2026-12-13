<?php
/*
 * AI Contribution: 3%
 * Independent Contribution: 97%
 *
 * AI-assisted sections:
 * Debugged the SQL queries for fetching cities and markets, and checking for existing names
 * Independently developed:
 * Cities and markets queries
 *
 */
require_once __DIR__ . "/../core/db_class.php";

class LocationClass extends Database
{
    // Cities
    public function getCities($onlyActive = true)
    {
        $sql = "SELECT city_id, city_name, is_active FROM kc_cities";
        if ($onlyActive) {
            $sql .= " WHERE is_active = 1";
        }
        return $this->fetchAll($sql . " ORDER BY sort_order ASC, city_name ASC");
    }

    // One city by ID
    public function getCityById($id)
    {
        return $this->fetchOne("SELECT city_id, city_name, is_active FROM kc_cities WHERE city_id = ?", [$id]);
    }

    // Another city with the same name
    public function cityNameExists($name, $exceptId = 0)
    {
        return (bool)$this->fetchOne("SELECT city_id FROM kc_cities WHERE city_name = ? AND city_id <> ?", [$name, $exceptId]);
    }

    // Adds a city
    public function addCity($name)
    {
        $row = $this->fetchOne("SELECT COALESCE(MAX(sort_order), 0) + 1 AS next_order FROM kc_cities");
        return $this->execute("INSERT INTO kc_cities (city_name, sort_order) VALUES (?, ?)", [$name, (int)$row['next_order']]);
    }

    // Shows or hides a city
    public function setCityActive($id, $active)
    {
        return $this->execute("UPDATE kc_cities SET is_active = ? WHERE city_id = ?", [$active ? 1 : 0, $id]);
    }

    // Markets

    // Markets with their city name, grouped by city in the order cities are shown
    public function getMarkets($onlyActive = true)
    {
        $sql = "SELECT m.market_id, m.market_name, m.city_id, m.is_active, c.city_name,
                    (SELECT COUNT(*) FROM kc_units u WHERE u.market_id = m.market_id) AS unit_count
                FROM kc_markets m
                JOIN kc_cities c ON c.city_id = m.city_id";
        if ($onlyActive) {
            $sql .= " WHERE m.is_active = 1 AND c.is_active = 1";
        }
        return $this->fetchAll($sql . " ORDER BY c.sort_order ASC, c.city_name ASC, m.market_name ASC");
    }

    // One market with its city
    public function getMarketById($id)
    {
        return $this->fetchOne(
            "SELECT m.market_id, m.market_name, m.city_id, m.is_active, c.city_name
            FROM kc_markets m JOIN kc_cities c ON c.city_id = m.city_id
            WHERE m.market_id = ?",
            [$id]
        );
    }

    // Another market with the same name in that city
    public function marketNameExists($cityId, $name, $exceptId = 0)
    {
        return (bool)$this->fetchOne(
            "SELECT market_id FROM kc_markets WHERE city_id = ? AND market_name = ? AND market_id <> ?",
            [$cityId, $name, $exceptId]
        );
    }

    // Adds a market
    public function addMarket($cityId, $name)
    {
        return $this->execute("INSERT INTO kc_markets (city_id, market_name) VALUES (?, ?)", [$cityId, $name]);
    }

    // Updates a market
    public function updateMarket($id, $cityId, $name, $active)
    {
        return $this->execute(
            "UPDATE kc_markets SET city_id = ?, market_name = ?, is_active = ? WHERE market_id = ?",
            [$cityId, $name, $active ? 1 : 0, $id]
        );
    }
}
