<?php
/*
 * AI Contribution: 4%
 * Independent Contribution: 96%
 * AI-assisted sections:
 * Helped in identifying the ways to end user sessions, check for idle time, and manage session security.
 * Helped in identifying the ways to generate and validate CSRF tokens for form submissions.
 * AI helped with the idea of using the user agent string and hashing it for security when checking for session hijacking.
 *
 * Independently developed:
 * I built this class myself, using PDO to connect to MySQL and run queries.
 * I used the fundation from the labs done in the course.
 * The additional functions for session management, URL handling, and form protection added to ensure security and usability across the application.
 * I also implemented the functions for formatting money, handling file uploads, and generating pagination links.
 *
 */
// Shared helpers loaded by every page and action
// Buffer output so redirects work from anywhere
ob_start();

// Log out after 15 minutes without clicking anything
define("SESSION_IDLE_LIMIT", 15 * 60);

// Start the session, the cookie ends when the browser closes
// and JavaScript cannot read it
if (session_status() === PHP_SESSION_NONE) {
    $onHttps = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off');
    ini_set('session.use_strict_mode', '1');
    ini_set('session.use_only_cookies', '1');
    session_set_cookie_params([
        'lifetime' => 0,
        'path'     => '/',
        'secure'   => $onHttps,
        'httponly' => true,
        'samesite' => 'Lax',
    ]);
    session_start();
}

// Basic browser protection on every page
header("X-Frame-Options: SAMEORIGIN");
header("X-Content-Type-Options: nosniff");
header("Referrer-Policy: same-origin");

require_once __DIR__ . "/payment_cred.php";
require_once __DIR__ . "/mail_cred.php";
require_once __DIR__ . "/validation.php";

// Clears only the kc_ session values
function end_user_session()
{
    foreach (array_keys($_SESSION) as $key) {
        if (strpos($key, 'kc_') === 0) {
            unset($_SESSION[$key]);
        }
    }
    session_regenerate_id(true);
}

// Fingerprint of the browser that logged in
function browser_fingerprint()
{
    return hash('sha256', $_SERVER['HTTP_USER_AGENT'] ?? '');
}

// Runs on every page for logged-in users
// logs out after 15 idle minutes or when used from another browser
function check_session()
{
    if (!isset($_SESSION['kc_customer_id'])) {
        return;
    }

    $idle = time() - (int)($_SESSION['kc_last_activity'] ?? 0);
    $otherBrowser = ($_SESSION['kc_browser'] ?? '') !== browser_fingerprint();

    if ($idle > SESSION_IDLE_LIMIT || $otherBrowser) {
        end_user_session();
        $_SESSION['error'] = $otherBrowser
            ? "Please log in again."
            : "You were logged out after 15 minutes of inactivity. Please log in again.";
        redirect(app_url("view/login.php"));
    }

    $_SESSION['kc_last_activity'] = time();

    // Read the account again so role and name changes apply straight away
    // and a password changed elsewhere logs this browser out
    require_once __DIR__ . "/../classes/CustomerClass.php";
    $account = (new Customer())->getSessionInfo((int)$_SESSION['kc_customer_id']);
    $passSig = $account ? hash('sha256', $account['customer_pass']) : '';
    if (!$account || (isset($_SESSION['kc_pass_sig']) && !hash_equals($_SESSION['kc_pass_sig'], $passSig))) {
        end_user_session();
        $_SESSION['error'] = "Your password was changed. Please log in again.";
        redirect(app_url("view/login.php"));
    }
    $_SESSION['kc_pass_sig'] = $passSig;
    $_SESSION['kc_user_role'] = (int)$account['user_role'];
    $_SESSION['kc_customer_name'] = $account['customer_name'];

    // Don't let the browser keep these pages, so Back after logout shows nothing
    header("Cache-Control: no-store, no-cache, must-revalidate, max-age=0");
    header("Pragma: no-cache");
    header("Expires: 0");
}

check_session();

// Link to any project file from any page
function app_url($path = "")
{
    static $prefix = null;

    if ($prefix === null) {
        $prefix = "";
        $appRoot = realpath(__DIR__ . "/..");
        $scriptFile = isset($_SERVER['SCRIPT_FILENAME']) ? realpath($_SERVER['SCRIPT_FILENAME']) : false;

        if ($appRoot && $scriptFile && strpos($scriptFile, $appRoot) === 0) {
            $relative = str_replace("\\", "/", substr($scriptFile, strlen($appRoot)));
            $folder = trim(dirname($relative), "/.");
            $depth = $folder === "" ? 0 : substr_count($folder, "/") + 1;
            $prefix = str_repeat("../", $depth);
        }
    }

    return $prefix . ltrim($path, "/");
}

// Full web address of a project file
function absolute_url($path = "")
{
    $https = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off')
        || (($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '') === 'https');
    $scheme = $https ? "https" : "http";
    $host = $_SERVER['HTTP_HOST'] ?? 'localhost';

    // Go up from the running page to the project folder
    $scriptUrl = $_SERVER['SCRIPT_NAME'] ?? '/';
    $dir = rtrim(str_replace("\\", "/", dirname($scriptUrl)), "/");
    $up = substr_count(app_url(""), "../");
    for ($i = 0; $i < $up; $i++) {
        $dir = rtrim(str_replace("\\", "/", dirname($dir)), "/");
    }
    return $scheme . "://" . $host . $dir . "/" . ltrim($path, "/");
}

// Check if the current user is authenticated
function is_logged_in()
{
    return isset($_SESSION['kc_customer_id']);
}

// Roles: 1 = administrator, 2 = customer (franchisee or vendor), 3 = site manager
define("ROLE_ADMIN", 1);
define("ROLE_CUSTOMER", 2);
define("ROLE_MANAGER", 3);

// Check if the logged-in user is an administrator
function is_admin()
{
    return isset($_SESSION['kc_user_role']) && (int)$_SESSION['kc_user_role'] === ROLE_ADMIN;
}

// Site manager (role 3), runs storage units, bookings and vendors only
function is_manager()
{
    return isset($_SESSION['kc_user_role']) && (int)$_SESSION['kc_user_role'] === ROLE_MANAGER;
}

// Admin or site manager
function is_staff()
{
    return is_admin() || is_manager();
}

// Ensure that only authenticated users can access certain pages
function require_login()
{
    if (!is_logged_in()) {
        $_SESSION['error'] = "You must log in to access this page.";
        redirect(app_url("view/login.php"));
    }
}

// Ensure that only administrators can access certain pages
function require_admin()
{
    if (!is_admin()) {
        $_SESSION['error'] = is_manager() ? "That page is for administrators only." : "Access Denied!";
        redirect(app_url(is_manager() ? "view/admin/dashboard.php" : "index.php"));
    }
}

// Ensure that only administrators or site managers can access certain pages
function require_staff()
{
    if (!is_staff()) {
        $_SESSION['error'] = "Access Denied!";
        redirect(app_url("index.php"));
    }
}

// Get the active customer's unique ID
function get_user_id()
{
    return $_SESSION['kc_customer_id'] ?? null;
}

// Get the active customer's role
function get_user_role()
{
    return $_SESSION['kc_user_role'] ?? null;
}

// Redirect utility helper
function redirect($url)
{
    header("Location: " . $url);
    exit();
}

// Escape text before printing it into HTML
function e($value)
{
    return htmlspecialchars((string)$value, ENT_QUOTES, 'UTF-8');
}

// Format an amount in Kenyan shillings, KES 193,500
function money($amount)
{
    $amount = (float)$amount;
    $decimals = (floor($amount) == $amount) ? 0 : 2;
    return CURRENCY . " " . number_format($amount, $decimals);
}

// Short format for big numbers, 9288000 becomes 9.3M
function short_number($n)
{
    $n = (float)$n;
    if ($n >= 1000000) { return rtrim(rtrim(number_format($n / 1000000, 2), "0"), ".") . "M"; }
    if ($n >= 1000) { return rtrim(rtrim(number_format($n / 1000, 1), "0"), ".") . "K"; }
    return number_format($n);
}

// Site photo by name, with a default SVG if none was uploaded
function site_image($name)
{
    $name = preg_replace('/[^a-z0-9_\-]/i', '', $name);
    foreach (['jpg', 'jpeg', 'png', 'webp'] as $ext) {
        if (is_file(__DIR__ . "/../images/site/$name.$ext")) {
            return app_url("images/site/$name.$ext");
        }
    }
    return app_url("images/site/$name.svg");
}

// URL of a package image, with a default picture if none was uploaded
function package_image_url($filename)
{
    $filename = basename((string)$filename);
    if ($filename === '' || !is_file(__DIR__ . "/../images/packages/" . $filename)) {
        return site_image("unit");
    }
    return app_url("images/packages/" . rawurlencode($filename));
}

// Prints the success / error message saved by an action, then clears it
function show_flash()
{
    foreach (['error' => 'alert-error', 'success' => 'alert-success'] as $key => $class) {
        if (!empty($_SESSION[$key])) {
            echo '<div class="alert ' . $class . '" role="alert">' . e($_SESSION[$key]) . '</div>';
            unset($_SESSION[$key]);
        }
    }
}

// Error message under one form field
function field_error($field)
{
    return e($_SESSION['field_errors'][$field] ?? '');
}

// "is-invalid" for a field that needs fixing draws a red border
function invalid_class($field)
{
    return isset($_SESSION['field_errors'][$field]) ? 'is-invalid' : '';
}

// Value the user typed before a failed form submit
function old($key, $default = '')
{
    return $_SESSION['old'][$key] ?? $default;
}

// Current page number from the address bar, 1 if missing
function current_page()
{
    return clean_int($_GET['page'] ?? 1, 1, 100000) ?: 1;
}

// Page number links under a long list, keeps the filters
function pagination_links($result)
{
    if ($result['pages'] <= 1) {
        return '';
    }
    $query = $_GET;
    $html = '<nav class="pagination" aria-label="Pages">';
    for ($i = 1; $i <= $result['pages']; $i++) {
        $query['page'] = $i;
        $class = $i === $result['page'] ? ' class="active" aria-current="page"' : '';
        $html .= '<a href="?' . e(http_build_query($query)) . '"' . $class . '>' . $i . '</a>';
    }
    return $html . '<span class="note-small">' . (int)$result['total'] . ' in total</span></nav>';
}

// Turn text stored "one item per line" into an array of items
function lines_to_list($text)
{
    $items = preg_split('/\r\n|\r|\n/', (string)$text);
    return array_values(array_filter(array_map('trim', $items), 'strlen'));
}

// Customer friendly label for an application, booking or payment status
function status_label($status)
{
    $labels = [
        // franchise applications
        'pending'        => 'Pending review',
        'info_requested' => 'Follow-up: more info needed',
        'approved'       => 'Approved, ready to pay',
        'rejected'       => 'Not approved',
        'paid'           => 'Paid',
        // storage bookings
        'requested'      => 'Requested',
        'confirmed'      => 'Confirmed, ready to pay',
        'active'         => 'Active',
        'completed'      => 'Completed',
        'declined'       => 'Not accepted',
        'cancelled'      => 'Cancelled',
        // payments
        'completed_pay'  => 'Completed',
        'failed'         => 'Failed',
        'invalid'        => 'Not completed',
        'reversed'       => 'Reversed',
        'awaiting_verification' => 'Waiting for confirmation',
    ];
    return $labels[$status] ?? ucfirst(str_replace('_', ' ', (string)$status));
}

// Account type label
function account_type_label($type)
{
    $types = ['franchisee' => 'Prospective franchisee', 'vendor' => 'Market vendor', 'both' => 'Franchisee & vendor', 'partner' => 'Partner'];
    return $types[$type] ?? ucfirst((string)$type);
}

// Role label
function role_label($role)
{
    $roles = [ROLE_ADMIN => 'Administrator', ROLE_CUSTOMER => 'Customer', ROLE_MANAGER => 'Site manager'];
    return $roles[(int)$role] ?? 'Customer';
}

// Saves an uploaded package image into images/packages/
function save_package_image($fieldName)
{
    if (!isset($_FILES[$fieldName]) || $_FILES[$fieldName]['error'] === UPLOAD_ERR_NO_FILE) {
        return [null, null];
    }
    if ($_FILES[$fieldName]['error'] !== UPLOAD_ERR_OK) {
        return [null, "The image could not be uploaded."];
    }
    if ($_FILES[$fieldName]['size'] > 3 * 1024 * 1024) {
        return [null, "Images must be 3 MB or smaller."];
    }

    $allowed = ['image/jpeg' => 'jpg', 'image/png' => 'png', 'image/gif' => 'gif', 'image/webp' => 'webp'];
    $file_type = mime_content_type($_FILES[$fieldName]['tmp_name']);
    if (!isset($allowed[$file_type])) {
        return [null, "Invalid image type. Only JPG, PNG, GIF, and WEBP formats are allowed."];
    }

    // Unique, safe filename so uploads never overwrite each other
    $filename = uniqid("pkg_") . "." . $allowed[$file_type];
    $destination = __DIR__ . "/../images/packages/" . $filename;

    if (!move_uploaded_file($_FILES[$fieldName]['tmp_name'], $destination)) {
        return [null, "Failed to save the image on the server."];
    }
    return [$filename, null];
}

// Saves an application document (PDF, JPG or PNG, 2 MB max)
// into uploads/applications, which the browser can't open directly
function save_private_document($fieldName)
{
    if (!isset($_FILES[$fieldName]) || $_FILES[$fieldName]['error'] === UPLOAD_ERR_NO_FILE) {
        return [null, null];
    }
    $file = $_FILES[$fieldName];
    if ($file['error'] !== UPLOAD_ERR_OK) {
        return [null, "A document could not be uploaded. Please try again."];
    }
    if ($file['size'] > 2 * 1024 * 1024) {
        return [null, "Each document must be 2 MB or smaller."];
    }

    // Type is read from the file itself, not from its name
    $allowed = ['application/pdf' => 'pdf', 'image/jpeg' => 'jpg', 'image/png' => 'png'];
    $type = mime_content_type($file['tmp_name']);
    if (!isset($allowed[$type])) {
        return [null, "Documents must be PDF, JPG or PNG files."];
    }

    $folder = __DIR__ . "/../uploads/applications/";
    if (!is_dir($folder)) {
        mkdir($folder, 0755, true);
    }
    $storedName = bin2hex(random_bytes(16)) . "." . $allowed[$type];
    if (!move_uploaded_file($file['tmp_name'], $folder . $storedName)) {
        return [null, "The document could not be saved on the server."]; //this only displays to admin, not the user
    }

    return [[
        'stored_name'   => $storedName,
        'original_name' => substr(clean_text(basename($file['name'])), 0, 150),
        'mime_type'     => $type,
        'file_size'     => (int)$file['size'],
    ], null];
}

// Removes a saved document file
function delete_private_document($storedName)
{
    $path = __DIR__ . "/../uploads/applications/" . basename((string)$storedName);
    if ($storedName && is_file($path)) {
        unlink($path);
    }
}

// Form protection, one token per session
function csrf_token()
{
    if (empty($_SESSION['kc_csrf'])) {
        $_SESSION['kc_csrf'] = bin2hex(random_bytes(16));
    }
    return $_SESSION['kc_csrf'];
}

// Hidden token field for every form
function csrf_field()
{
    return '<input type="hidden" name="csrf_token" value="' . e(csrf_token()) . '">';
}

// Stops a form sent without the right token
function check_csrf()
{
    $sent = $_POST['csrf_token'] ?? '';
    return is_string($sent) && hash_equals(csrf_token(), $sent);
}
?>
