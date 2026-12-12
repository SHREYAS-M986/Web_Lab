<?php
/**
 * Database and application configuration for Event Registration
 */
// Suppress deprecation notices (e.g. PDO SSL constants on PHP 8.5) so they
// don't emit output before headers are set.
error_reporting(E_ALL & ~E_DEPRECATED);

// ---------------------------------------------------------------------------
// DATABASE CONFIGURATION
// ---------------------------------------------------------------------------

$dbHostInfo = getenv('DB_HOST') ?: '127.0.0.1';
$dbPort = getenv('DB_PORT') ?: '';
$dbName = getenv('DB_NAME') ?: 'event_registration';
$dbUser = getenv('DB_USER') ?: 'root';
$dbPass = getenv('DB_PASS') ?: '';
$dbSsl = getenv('DB_SSL') === 'true';
// Aiven requires TLS; enforce SSL for Aiven hosts even when DB_SSL is unset/'false'.
// Re-evaluated after host parsing below (in case DB_HOST is a URI).

// Parse DB_HOST if it's in URI format (e.g., mysql://user:pass@host:port)
$dbHost = '127.0.0.1';
$portPart = '';
if (strpos($dbHostInfo, '://') !== false) {
    $uriParts = parse_url($dbHostInfo);
    if (isset($uriParts['host'])) {
        $dbHost = $uriParts['host'];
    }
    if (isset($uriParts['port'])) {
        $portPart = ";port={$uriParts['port']}";
    }
    if (isset($uriParts['user']) && empty($dbUser)) {
        $dbUser = $uriParts['user'];
    }
    if (isset($uriParts['pass']) && empty($dbPass)) {
        $dbPass = $uriParts['pass'];
    }
    if (isset($uriParts['path']) && empty($dbName)) {
        $dbName = ltrim($uriParts['path'], '/');
    }
} else {
    $dbHost = $dbHostInfo;
    if (!empty($dbPort)) {
        $portPart = ";port={$dbPort}";
    }
}

if (strpos($dbHost, 'aivencloud.com') !== false) {
    $dbSsl = true;
}

$dbDsn ="mysql:host={$dbHost}{$portPart};dbname={$dbName};charset=utf8mb4";
$dbOptions = [
    PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
    PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
    PDO::ATTR_EMULATE_PREPARES => false,
];

if ($dbSsl) {
    $caPath = getenv('DB_SSL_CA');
    if (!empty($caPath)) {
        if (defined('PDO::MYSQL_ATTR_SSL_CA')) {
            $dbOptions[PDO::MYSQL_ATTR_SSL_CA] = $caPath;
        }
    }
    // Disable server cert verification for Aiven managed SSL (no CA file needed)
    if (defined('PDO::MYSQL_ATTR_SSL_VERIFY_SERVER_CERT')) {
        $dbOptions[PDO::MYSQL_ATTR_SSL_VERIFY_SERVER_CERT] = false;
    }
}

// ---------------------------------------------------------------------------
// APPLICATION SETTINGS (with defined() checks to prevent multiple definitions)
// ---------------------------------------------------------------------------

if (!defined('APP_NAME')) define('APP_NAME', 'Online Event Registration');
if (!defined('APP_VERSION')) define('APP_VERSION', '1.0.0');
if (!defined('CURRENCY_SYMBOL')) define('CURRENCY_SYMBOL', '₹');
if (!defined('CURRENCY_CODE')) define('CURRENCY_CODE', 'INR');
if (!defined('MIN_AGE')) define('MIN_AGE', 16);
if (!defined('MAX_EVENTS')) define('MAX_EVENTS', 5);

// Payment modes
if (!defined('PAYMENT_UPI')) define('PAYMENT_UPI', 'UPI');
if (!defined('PAYMENT_CARD')) define('PAYMENT_CARD', 'Card');
if (!defined('PAYMENT_NET_BANKING')) define('PAYMENT_NET_BANKING', 'Net Banking');
if (!defined('PAYMENT_CASH')) define('PAYMENT_CASH', 'Cash at Venue');

if (!defined('PAYMENT_MODES')) {
    define('PAYMENT_MODES', [
        PAYMENT_UPI,
        PAYMENT_CARD,
        PAYMENT_NET_BANKING,
        PAYMENT_CASH,
    ]);
}

// CSRF settings
if (!defined('CSRF_TOKEN_NAME')) define('CSRF_TOKEN_NAME', 'registration_csrf');
if (!defined('CSRF_TIMEOUT')) define('CSRF_TIMEOUT', 3600);

// LocalStorage keys
if (!defined('LOCAL_STORAGE_HIGH_SCORE')) define('LOCAL_STORAGE_HIGH_SCORE', 'evt_high_score');
if (!defined('LOCAL_STORAGE_MUTED')) define('LOCAL_STORAGE_MUTED', 'evt_muted');

// Registration ID format
if (!defined('REGISTRATION_ID_PREFIX')) define('REGISTRATION_ID_PREFIX', 'EVT-2026-');
if (!defined('REGISTRATION_ID_LENGTH')) define('REGISTRATION_ID_LENGTH', 6);

// ---------------------------------------------------------------------------
// INPUT FIELD LABELS AND MESSAGES
// ---------------------------------------------------------------------------

$labels = [
    'full_name'       => 'Full Name',
    'date_of_birth'   => 'Date of Birth',
    'gender'          => 'Gender',
    'college_organisation' => 'College / Organisation',
    'email'           => 'Email Address',
    'mobile_number'   => 'Mobile Number (10 digits)',
    'address'         => 'Address',
    'city'            => 'City',
    'state'           => 'State',
    'pincode'         => 'PIN Code',
];

$validationMessages = [
    'full_name'       => 'Please enter your full name',
    'date_of_birth'   => 'Please enter a valid date of birth',
    'email'           => 'Please enter a valid email address',
    'mobile_number'   => 'Please enter a valid 10-digit Indian mobile number',
    'pincode'         => 'Please enter a valid 6-digit PIN code',
    'city'            => 'Please enter your city',
    'state'           => 'Please enter your state',
];

return [
    'dbDsn' => $dbDsn,
    'dbOptions' => $dbOptions,
    'labels' => $labels,
    'validationMessages' => $validationMessages,
    'events' => [
        1 => ['name' => 'Hackathon', 'fee' => 500.00],
        2 => ['name' => 'UI/UX Design', 'fee' => 350.00],
        3 => ['name' => 'Coding Contest', 'fee' => 400.00],
        4 => ['name' => 'Paper Presentation', 'fee' => 250.00],
        5 => ['name' => 'Gaming', 'fee' => 600.00],
    ],
];
