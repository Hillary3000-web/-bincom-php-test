<?php
// Small helper functions used by the pages.

// The database only contains Delta State.
define('DELTA_STATE_ID', 25);

// Escape text before printing it into HTML.
function e($value)
{
    return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
}

// Read an ID from $_GET or $_POST. Returns null when nothing was chosen.
// We can't use 0 to mean "nothing", because ward_id 0 is a real ward here.
function get_id($source, $key)
{
    if (!isset($source[$key]) || $source[$key] === '') {
        return null;
    }
    return (int) $source[$key];
}

// Run a SELECT and return all rows as an array.
function fetch_all_rows($conn, $sql)
{
    $result = mysqli_query($conn, $sql);
    return mysqli_fetch_all($result, MYSQLI_ASSOC);
}

// Find the first row in a list where $row[$key] == $value. Returns null if none.
function find_row($rows, $key, $value)
{
    foreach ($rows as $row) {
        if ((string) $row[$key] === (string) $value) {
            return $row;
        }
    }
    return null;
}

// All LGAs in Delta State, with how many of their polling units have results.
function get_lgas($conn)
{
    $sql = "SELECT l.lga_id, l.lga_name,
                   COUNT(DISTINCT r.polling_unit_uniqueid) AS units_with_results
            FROM lga l
            LEFT JOIN polling_unit p ON p.lga_id = l.lga_id
            LEFT JOIN announced_pu_results r ON r.polling_unit_uniqueid = p.uniqueid
            WHERE l.state_id = " . DELTA_STATE_ID . "
            GROUP BY l.lga_id, l.lga_name
            ORDER BY l.lga_name";
    return fetch_all_rows($conn, $sql);
}

// Wards that contain polling units in an LGA (used to view results).
// Built from the polling_unit table, because some polling units point to
// wards that are missing from the ward table.
function get_wards_with_polling_units($conn, $lga_id)
{
    $lga_id = (int) $lga_id;
    $sql = "SELECT p.ward_id,
                   (SELECT w.ward_name FROM ward w
                    WHERE w.lga_id = $lga_id AND w.ward_id = p.ward_id
                    ORDER BY w.uniqueid LIMIT 1) AS ward_name,
                   COUNT(DISTINCT r.polling_unit_uniqueid) AS units_with_results
            FROM polling_unit p
            LEFT JOIN announced_pu_results r ON r.polling_unit_uniqueid = p.uniqueid
            WHERE p.lga_id = $lga_id
            GROUP BY p.ward_id
            ORDER BY ward_name, p.ward_id";
    return fetch_all_rows($conn, $sql);
}

// Every ward the ward table lists for an LGA (used when adding a new polling unit).
function get_wards_for_lga($conn, $lga_id)
{
    $lga_id = (int) $lga_id;
    $sql = "SELECT uniqueid, ward_id, ward_name
            FROM ward
            WHERE lga_id = $lga_id
            ORDER BY ward_name";
    return fetch_all_rows($conn, $sql);
}

// Polling units in one ward of one LGA, with how many result rows each has.
// A ward is identified by LGA + ward_id together, because ward_id repeats across LGAs.
function get_polling_units($conn, $lga_id, $ward_id)
{
    $lga_id = (int) $lga_id;
    $ward_id = (int) $ward_id;
    $sql = "SELECT p.uniqueid, p.polling_unit_number, p.polling_unit_name,
                   COUNT(r.result_id) AS result_count
            FROM polling_unit p
            LEFT JOIN announced_pu_results r ON r.polling_unit_uniqueid = p.uniqueid
            WHERE p.lga_id = $lga_id AND p.ward_id = $ward_id
            GROUP BY p.uniqueid, p.polling_unit_number, p.polling_unit_name
            ORDER BY p.polling_unit_number, p.polling_unit_name";
    return fetch_all_rows($conn, $sql);
}

// A readable name for a ward (some wards have no name in the database).
function ward_label($ward)
{
    if ($ward['ward_name'] !== null && trim($ward['ward_name']) !== '') {
        return $ward['ward_name'];
    }
    return 'Ward ' . $ward['ward_id'];
}

// A readable name for a polling unit, e.g. "DT1708006 - Sapele Ward 8 PU".
function polling_unit_label($pu)
{
    $name = trim((string) $pu['polling_unit_name']);
    $number = trim((string) $pu['polling_unit_number']);
    if ($name === '') {
        $name = 'Polling unit #' . $pu['uniqueid'];
    }
    return $number === '' ? $name : $number . ' - ' . $name;
}

// Party codes in announced_pu_results are at most 4 characters
// (LABOUR is stored as LABO), so shorten the code the same way.
function result_party_code($partyid)
{
    return substr($partyid, 0, 4);
}
