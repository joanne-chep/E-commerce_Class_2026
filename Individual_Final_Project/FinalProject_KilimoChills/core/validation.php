<?php
/*
 * AI Contribution: 10%
 * Independent Contribution: 90%
 *
 * AI-assisted sections:
 * Assisted with the validation rules for Kenyan phone numbers, ID numbers and KRA PINs especially for name formatting that keeps Kenyan names like Ng'eno
 *
 * Independently developed:
 * I did this file mostly because of the strict security details needed for name, email and phone numbers when creating accounts and checking out.
 * I used the lab work as a foundation, but I had to research and test the rules for Kenyan names, phones, ID numbers and KRA PINs.
 * I also had to make sure the rules were strict enough to prevent spam and fraud, but not so strict that they would reject real users.
 * I also had to make sure the rules were consistent with the database and the front-end forms. I also had to make sure the rules were compatible with PHP's string functions and regular expressions.
 *  The rules that check names, emails, Kenyan phone numbers, passwords, ID numbers and KRA PINs
 */
// Data cleaning and validation rules used by every controller
// Cleaning tidies what was typed, validation decides if it is acceptable
function clean_text($value)
{
    $value = strip_tags((string)$value);
    $value = preg_replace('/[\x00-\x1F\x7F\x{200B}-\x{200D}\x{FEFF}]/u', ' ', $value);
    $value = preg_replace('/\s+/u', ' ', $value);
    return trim($value);
}

// keeps line breaks but never more than one empty line in a row
function clean_multiline($value)
{
    $value = strip_tags(str_replace(["\r\n", "\r"], "\n", (string)$value));
    $value = preg_replace('/[\x00-\x09\x0B-\x1F\x7F\x{200B}-\x{200D}\x{FEFF}]/u', ' ', $value);
    $lines = array_map(function ($line) {
        return trim(preg_replace('/[^\S\n]+/u', ' ', $line));
    }, explode("\n", $value));
    $value = implode("\n", $lines);
    $value = preg_replace("/\n{3,}/", "\n\n", $value);
    return trim($value);
}

// Length in characters, so names with accents count correctly
function text_length($value)
{
    return function_exists('mb_strlen') ? mb_strlen($value, 'UTF-8') : strlen($value);
}

// Names

// Tidies a person's name "joaNNe" to "Joanne"
function format_name($value)
{
    $value = clean_text($value);
    $value = function_exists('mb_convert_case') ? mb_convert_case(mb_strtolower($value, 'UTF-8'), MB_CASE_TITLE, 'UTF-8') : ucwords(strtolower($value));
    // Capital after a hyphen (Mary-Jane), and after an apostrophe only after
    // one letter (O'Neil), so Ng'eno and Ng'ang'a keep a small letter
    $upper = function ($c) { return function_exists('mb_strtoupper') ? mb_strtoupper($c, 'UTF-8') : strtoupper($c); };
    $lower = function ($c) { return function_exists('mb_strtolower') ? mb_strtolower($c, 'UTF-8') : strtolower($c); };
    $value = preg_replace_callback("/-(\p{L})/u", function ($m) use ($upper) {
        return '-' . $upper($m[1]);
    }, $value);
    return preg_replace_callback("/(\p{L}+)'(\p{L})/u", function ($m) use ($upper, $lower) {
        $single = (function_exists('mb_strlen') ? mb_strlen($m[1], 'UTF-8') : strlen($m[1])) === 1;
        return $m[1] . "'" . ($single ? $upper($m[2]) : $lower($m[2]));
    }, $value);
}

// A full name, two words or more, letters only, 4 to 100 characters
// and no letter repeated 4 times
function name_error($name)
{
    if ($name === '') {
        return "Please enter your full name.";
    }
    if (text_length($name) < 4 || text_length($name) > 100) {
        return "Your full name should be between 4 and 100 characters.";
    }
    $word = "\p{L}+(?:['\-]\p{L}+)*['.]?";
    if (!preg_match("/^$word(?: $word)*$/u", $name)) {
        return "Names can only contain letters, spaces, hyphens (-) and apostrophes (').";
    }
    if (count(explode(' ', $name)) < 2) {
        return "Please enter your first and last name.";
    }
    foreach (explode(' ', $name) as $part) {
        if (text_length(preg_replace("/[^\p{L}]/u", '', $part)) < 2 && !preg_match('/^\p{L}\.$/u', $part)) { 
            return "Each part of your name should have at least two letters.";
        }
    }
    if (preg_match('/(\p{L})\1{3,}/iu', $name)) {
        return "Please enter your real name.";
    }
    return null;
}

// Emails

// Emails are stored in lower case with no space
function normalize_email($value)
{
    return strtolower(preg_replace('/\s+/', '', (string)$value));
}

// Returns an error message, or null when the email is fine
// Besides the format, it checks that the email's domain can receive mail
function email_error($email)
{
    if ($email === '') {
        return "Please enter your email address.";
    }
    if (strlen($email) > 100 || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
        return "Please enter a valid email address, e.g. joanne@gmail.com.";
    }
    $domain = substr(strrchr($email, '@'), 1);
    if (!preg_match('/^[a-z0-9.-]+\.[a-z]{2,}$/', $domain)) {
        return "Please enter a valid email address, e.g. joanne@gmail.com.";
    }
    if (function_exists('checkdnsrr') && dns_lookup_available()) {
        if (!checkdnsrr($domain, 'MX') && !checkdnsrr($domain, 'A')) {
            return "That email address doesn't look right. Please check the part after the @.";
        }
    }
    return null;
}

// True when this server can do DNS look-ups
function dns_lookup_available()
{
    static $ok = null;
    if ($ok === null) {
        $ok = function_exists('checkdnsrr') && @checkdnsrr('gmail.com', 'MX');
    }
    return $ok;
}

// Kenyan phone numbers

// Turns any common way of writing a Kenyan mobile number into 2547XXXXXXXX
function normalize_ke_phone($value)
{
    $digits = preg_replace('/\D/', '', (string)$value);
    if (preg_match('/^0([71]\d{8})$/', $digits, $m)) {
        return '254' . $m[1];
    }
    if (preg_match('/^([71]\d{8})$/', $digits, $m)) {
        return '254' . $m[1];
    }
    if (preg_match('/^254([71]\d{8})$/', $digits, $m)) {
        return '254' . $m[1];
    }
    return false;
}

// For display: "254712345678" to "0712 345 678"
function format_ke_phone($value)
{
    $value = (string)$value;
    if (preg_match('/^254(\d{3})(\d{3})(\d{3})$/', $value, $m)) {
        return '0' . $m[1] . ' ' . $m[2] . ' ' . $m[3];
    }
    return $value;
}

// Passwords

// Returns an error message, or null when the password is strong enough
function password_error($pass, $email = '', $name = '')
{
    if (strlen($pass) < 8 || strlen($pass) > 72) {
        return "Your password must be 8 to 72 characters long.";
    }
    if (!preg_match('/[A-Z]/', $pass) || !preg_match('/[a-z]/', $pass) || !preg_match('/[0-9]/', $pass) || !preg_match('/[^A-Za-z0-9]/', $pass)) {
        return "Your password must meet all five rules shown on the form.";
    }
    if (preg_match('/\s/', $pass)) {
        return "Your password can't contain spaces.";
    }
    $local = strtolower(strstr($email, '@', true) ?: '');
    if (strlen($local) >= 4 && stripos($pass, $local) !== false) {
        return "Your password shouldn't contain your email address.";
    }
    foreach (explode(' ', strtolower($name)) as $part) {
        if (strlen($part) >= 4 && stripos($pass, $part) !== false) {
            return "Your password shouldn't contain your name.";
        }
    }
    return null;
}

// Identity and tax

// Kenyan National ID number, 7 or 8 digits
function national_id_error($id)
{
    if ($id === '') {
        return "Please enter your National ID number.";
    }
    if (!preg_match('/^\d{7,8}$/', $id)) {
        return "A National ID number has 7 or 8 digits, e.g. 12345678.";
    }
    return null;
}

// "a 123 456 789 z" becomes "A123456789Z"
function normalize_kra_pin($pin)
{
    return strtoupper(preg_replace('/[\s\-]/', '', (string)$pin));
}

// KRA PIN A (person) or P (company), 9 digits, then a letter
function kra_pin_error($pin)
{
    if ($pin === '') {
        return "Please enter your KRA PIN.";
    }
    if (!preg_match('/^[AP]\d{9}[A-Z]$/', $pin)) {
        return "A KRA PIN looks like A123456789Z: A or P, 9 digits, then a letter.";
    }
    return null;
}

// Numbers

function clean_int($value, $min, $max)
{
    $value = trim((string)$value);
    if (!preg_match('/^-?\d+$/', $value)) {
        return false;
    }
    return filter_var($value, FILTER_VALIDATE_INT, ['options' => ['min_range' => $min, 'max_range' => $max]]);
}

// A money amount like 1,500.50 becomes 1500.5 (or false) Commas and spaces allowed
function clean_amount($value, $min = 0, $max = 1000000000)
{
    $value = str_replace([',', ' '], '', trim((string)$value));
    if (!preg_match('/^\d+(\.\d{1,2})?$/', $value)) {
        return false;
    }
    $amount = (float)$value;
    return ($amount >= $min && $amount <= $max) ? $amount : false;
}
?>
