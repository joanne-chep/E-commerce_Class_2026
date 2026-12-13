<?php
/*
 * AI Contribution: 3%
 * Independent Contribution: 97%
 *
 * AI-assisted sections:
 * 
 *
 * Independently developed:
 * Checks that a market belongs to the chosen city
 */
// This file has lists for the dropdowns, checks that a
// chosen market really belongs to the chosen city, and admin changes.
require_once __DIR__ . "/../core/core.php";
require_once __DIR__ . "/../classes/LocationClass.php";

class LocationController
{
    private $model;

    public function __construct()
    {
        $this->model = new LocationClass();
    }

    // Cities, only active ones by default
    public function getCities($onlyActive = true)
    {
        return $this->model->getCities($onlyActive);
    }

    // Markets, only active ones by default
    public function getMarkets($onlyActive = true)
    {
        return $this->model->getMarkets($onlyActive);
    }

    // Markets grouped by city
    public function getMarketsByCity($onlyActive = true)
    {
        $grouped = [];
        foreach ($this->model->getMarkets($onlyActive) as $m) {
            $grouped[$m['city_name']][] = $m;
        }
        return $grouped;
    }

    // An active city chosen in a form, or null
    public function validCity($cityId)
    {
        $id = clean_int($cityId, 1, PHP_INT_MAX);
        if (!$id) {
            return null;
        }
        $city = $this->model->getCityById($id);
        return ($city && (int)$city['is_active'] === 1) ? $city : null;
    }

    // An active market chosen in a form, or null
    // the market must also be in that city
    public function validMarket($marketId, $cityId = null)
    {
        $id = clean_int($marketId, 1, PHP_INT_MAX);
        if (!$id) {
            return null;
        }
        $market = $this->model->getMarketById($id);
        if (!$market || (int)$market['is_active'] !== 1) {
            return null;
        }
        if ($cityId !== null && (int)$market['city_id'] !== (int)$cityId) {
            return null;
        }
        return $market;
    }

    // Admin

    public function addCity($name)
    {
        $name = format_name(clean_text($name));
        if ($name === '' || text_length($name) > 50 || !preg_match("/^\p{L}+(?:[ '\-]\p{L}+)*$/u", $name)) {
            return ['success' => false, 'error' => "Please enter a valid city or town name."];
        }
        if ($this->model->cityNameExists($name)) {
            return ['success' => false, 'error' => "$name is already on the list."];
        }
        return $this->model->addCity($name)
            ? ['success' => true, 'message' => "$name added."]
            : ['success' => false, 'error' => "The city could not be added."];
    }

    // Shows or hides a city
    public function setCityActive($cityId, $active)
    {
        $id = clean_int($cityId, 1, PHP_INT_MAX);
        return $id ? $this->model->setCityActive($id, $active) : false;
    }

    // Add or update a market
    public function saveMarket($marketId, $cityId, $name, $active)
    {
        $city = $this->validCity($cityId) ?: ($cityId ? $this->model->getCityById((int)$cityId) : null);
        $name = clean_text($name);
        // Title-case each word but keep words like "Market" readable
        $name = format_name($name);
        if (!$city) {
            return ['success' => false, 'error' => "Please choose the city."];
        }
        if ($name === '' || text_length($name) > 100 || !preg_match("/^[\p{L}0-9]+(?:[ '\-.&][\p{L}0-9]+)*\.?$/u", $name)) {
            return ['success' => false, 'error' => "Please enter a valid market name (letters, numbers, spaces and hyphens)."];
        }
        $id = $marketId ? clean_int($marketId, 1, PHP_INT_MAX) : 0;
        if ($this->model->marketNameExists((int)$city['city_id'], $name, (int)$id)) {
            return ['success' => false, 'error' => "$name is already listed in {$city['city_name']}."];
        }
        $ok = $id
            ? $this->model->updateMarket($id, (int)$city['city_id'], $name, $active)
            : $this->model->addMarket((int)$city['city_id'], $name);
        return $ok
            ? ['success' => true, 'message' => $id ? "$name updated." : "$name added to {$city['city_name']}."]
            : ['success' => false, 'error' => "The market could not be saved."];
    }

    // One market
    public function getMarketById($id)
    {
        $cleanId = clean_int($id, 1, PHP_INT_MAX);
        return $cleanId ? $this->model->getMarketById($cleanId) : null;
    }
}
