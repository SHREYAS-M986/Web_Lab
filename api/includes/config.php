<?php
/**
 * Database and application configuration for Event Registration
 *
 * Database credentials should come from environment variables:
 *   DB_HOST, DB_NAME, DB_USER, DB_PASS
 * For Aiven SSL support, set DB_SSL=true and provide CA certificate path
 */

// ---------------------------------------------------------------------------
// DATABASE CONFIGURATION
// ---------------------------------------------------------------------------

// Read from environment variables (never hardcode credentials!)
$dbHost = getenv('DB_HOST') ?: '127.0.0.1';
$dbName = getenv('DB_NAME') ?: 'event_registration';
$dbUser = getenv('DB_USER') ?: 'root';
$dbPass = getenv('DB_PASS') ?: '';
$dbSsl = getenv('DB_SSL') === 'true';

// PDO dsn - enable SSL if configured
$dbDsn = "mysql:host={$dbHost};dbname={$dbName};charset=utf8mb4";
$dbOptions = [
    PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
    PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
    PDO::ATTR_EMULATE_PREPARES => false,
];

if ($dbSsl) {
    // SSL for Aiven etc.
    $dbOptions[PDO::MYSQL_ATTR_SSL] = [
        PDO::MYSQL_ATTR_SSL_KEY => getenv('DB_SSL_KEY') ?: '',
        PDO::MYSQL_ATTR_SSL_CERT => getenv('DB_SSL_CERT') ?: '',
        PDO::MYSQL_ATTR_SSL_CA => getenv('DB_SSL_CA') ?: '',
    ];
}

// ---------------------------------------------------------------------------
// APPLICATION SETTINGS
// ---------------------------------------------------------------------------

// Event fees and definitions (must match database seeds)
define('APP_NAME', 'Online Event Registration');
define('APP_VERSION', '1.0.0');
define('CURRENCY_SYMBOL', '₹');
define('CURRENCY_CODE', 'INR');

// Minimum age for registration
define('MIN_AGE', 16);

// Maximum number of events a participant can select
define('MAX_EVENTS', 5);

// Payment modes (record choice only, never collect sensitive data)
define('PAYMENT_UPI', 'UPI');
define('PAYMENT_CARD', 'Card');
define('PAYMENT_NET_BANKING', 'Net Banking');
define('PAYMENT_CASH', 'Cash at Venue');

// Allowed payment modes
define('PAYMENT_MODES', [
    PAYMENT_UPI,
    PAYMENT_CARD,
    PAYMENT_NET_BANKING,
    PAYMENT_CASH,
]);

// CSRF settings
define('CSRF_TOKEN_NAME', 'registration_csrf');
define('CSRF_TIMEOUT', 3600); // seconds

// LocalStorage keys (frontend only)
define('LOCAL_STORAGE_HIGH_SCORE', 'evt_high_score');
define('LOCAL_STORAGE_MUTED', 'evt_muted');

// Registration ID format: EVT-2026-XXXXXX
define('REGISTRATION_ID_PREFIX', 'EVT-2026-');
define('REGISTRATION_ID_LENGTH', 6);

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