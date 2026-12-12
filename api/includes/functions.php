<?php
/**
 * api/includes/functions.php — Shared utility functions for Event Registration
 *
 * Provides:
 *   - Database connection with SSL support and auto-table creation
 *   - Signed HttpOnly Secure cookie management (replacing sessions)
 *   - CSRF token management via cookies
 *   - Data sanitisation helpers
 *   - Registration ID generation
 */

/**
 * Get PDO database connection with environment variable support
 * Supports SSL for Aiven and other cloud MySQL providers
 * Automatically creates tables if they do not exist
 *
 * @return PDO Database connection instance
 */
function getDb() {
    static $pdo = null;
    if ($pdo !== null) return $pdo;

    $dbHostInfo = getenv('DB_HOST') ?: '127.0.0.1';
    $dbPort = getenv('DB_PORT') ?: '';
    $dbName = getenv('DB_NAME') ?: 'event_registration';
    $dbUser = getenv('DB_USER') ?: 'root';
    $dbPass = getenv('DB_PASS') ?: '';

    // Parse DB_HOST if it's in URI format (e.g., mysql://user:pass@host:port)
    $dbHost = '127.0.0.1';
    $portPart = '';
    if (strpos($dbHostInfo, '://') !== false) {
        // Extract host and port from URI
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

    $dsn = "mysql:host={$dbHost}{$portPart};dbname={$dbName};charset=utf8mb4";

    $options = [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        PDO::ATTR_EMULATE_PREPARES => false,
    ];

    // SSL configuration for Aiven and similar cloud providers. Enforce for Aiven hosts
    // even when DB_SSL is unset/'false' (Aiven requires TLS).
    $sslMode = getenv('DB_SSL') === 'true' || strpos($dbHost, 'aivencloud.com') !== false;
    if ($sslMode) {
        $caPath = getenv('DB_SSL_CA');
        if (!empty($caPath)) {
            if (defined('PDO::MYSQL_ATTR_SSL_CA')) {
                $options[PDO::MYSQL_ATTR_SSL_CA] = $caPath;
            }
        }
        // Disable server cert verification for Aiven managed SSL (no CA file needed)
        if (defined('PDO::MYSQL_ATTR_SSL_VERIFY_SERVER_CERT')) {
            $options[PDO::MYSQL_ATTR_SSL_VERIFY_SERVER_CERT] = false;
        }
    }

    try {
        $pdo = new PDO($dsn, $dbUser, $dbPass, $options);

        // Ensure tables exist (Requirement 4)
        ensureTablesExist($pdo);

        return $pdo;
    } catch (PDOException $e) {
        error_log("Database connection failed: " . $e->getMessage());
        throw $e;
    }
}

/**
 * Automatically create database tables if they do not exist
 *
 * @param PDO $db
 */
function ensureTablesExist($db) {
    // Create events table
    $db->exec("
        CREATE TABLE IF NOT EXISTS events (
            id INT AUTO_INCREMENT PRIMARY KEY,
            name VARCHAR(100) NOT NULL,
            description TEXT,
            date DATE NOT NULL,
            venue VARCHAR(200) NOT NULL,
            fee DECIMAL(10,2) NOT NULL,
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
    ");

    // Create registrations table
    $db->exec("
        CREATE TABLE IF NOT EXISTS registrations (
            id INT AUTO_INCREMENT PRIMARY KEY,
            registration_id VARCHAR(50) NOT NULL UNIQUE,
            full_name VARCHAR(150) NOT NULL,
            date_of_birth DATE NOT NULL,
            gender VARCHAR(20) DEFAULT 'Prefer not to say',
            college_organisation VARCHAR(200) DEFAULT NULL,
            email VARCHAR(255) NOT NULL,
            mobile_number VARCHAR(15) NOT NULL,
            address TEXT DEFAULT NULL,
            city VARCHAR(100) NOT NULL,
            state VARCHAR(100) NOT NULL,
            pincode VARCHAR(10) NOT NULL,
            selected_events JSON NOT NULL,
            total_fee DECIMAL(10,2) NOT NULL,
            payment_mode VARCHAR(50) NOT NULL,
            payment_status VARCHAR(20) DEFAULT 'Pending',
            csrf_token VARCHAR(255) DEFAULT NULL,
            ip_address VARCHAR(45) DEFAULT NULL,
            user_agent TEXT DEFAULT NULL,
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
    ");

    // Seed events if empty
    $count = $db->query("SELECT COUNT(*) FROM events")->fetchColumn();
    if ($count == 0) {
        $db->exec("
            INSERT INTO events (id, name, description, date, venue, fee) VALUES
            (1, 'Hackathon', '24-hour coding challenge', '2026-03-15', 'Tech Hub, Block A', 500.00),
            (2, 'UI/UX Design', 'Design the future interface', '2026-03-16', 'Design Lab, Block B', 350.00),
            (3, 'Coding Contest', 'Competitive programming sprint', '2026-03-15', 'Main Auditorium', 400.00),
            (4, 'Paper Presentation', 'Share your research findings', '2026-03-17', 'Seminar Hall 1', 250.00),
            (5, 'Gaming', 'eSports tournament', '2026-03-17', 'Gaming Zone, Student Center', 600.00);
        ");
    }
}

/**
 * Get full configuration array
 */
function getConfig() {
    return require __DIR__ . '/config.php';
}

// ---------------------------------------------------------------------------
// SIGNED COOKIE HELPERS (Replacing PHP Sessions)
// ---------------------------------------------------------------------------

/**
 * Get cookie signing secret from environment or default
 */
function getCookieSecret() {
    return getenv('COOKIE_SECRET') ?: 'event_registration_secure_cookie_key_2026_xyz';
}

/**
 * Sign a value with HMAC SHA-256
 */
function signValue($value) {
    $secret = getCookieSecret();
    $signature = hash_hmac('sha256', $value, $secret);
    return $value . '.' . $signature;
}

/**
 * Verify and unsign a cookie value
 */
function verifyAndUnsign($signedValue) {
    if (empty($signedValue) || strpos($signedValue, '.') === false) {
        return null;
    }
    list($value, $signature) = explode('.', $signedValue, 2);
    $secret = getCookieSecret();
    $expectedSignature = hash_hmac('sha256', $value, $secret);
    if (hash_equals($expectedSignature, $signature)) {
        return $value;
    }
    return null;
}

/**
 * Set a signed HttpOnly Secure cookie
 */
function setCookieSecure($name, $value, $expireSeconds = 3600) {
    $signedValue = signValue($value);
    $options = [
        'expires' => time() + $expireSeconds,
        'path' => '/',
        'domain' => '',
        'secure' => true, // Vercel always has HTTPS
        'httponly' => true,
        'samesite' => 'Lax',
    ];
    setcookie($name, $signedValue, $options);
    $_COOKIE[$name] = $signedValue; // Immediate access in same request
}

/**
 * Get and verify a signed cookie value
 */
function getCookieVal($name) {
    if (!isset($_COOKIE[$name])) {
        return null;
    }
    return verifyAndUnsign($_COOKIE[$name]);
}

/**
 * Delete a cookie
 */
function deleteCookieSecure($name) {
    setcookie($name, '', [
        'expires' => time() - 3600,
        'path' => '/',
        'httponly' => true,
        'samesite' => 'Lax'
    ]);
    if (isset($_COOKIE[$name])) unset($_COOKIE[$name]);
}

// ---------------------------------------------------------------------------
// FORM STATE HELPERS
// ---------------------------------------------------------------------------

/**
 * Check for validation errors from previous submit
 */
function hasValidationErrors($field = null) {
    $json = getCookieVal('reg_errors');
    if (!$json) return false;

    $errors = json_decode($json, true);
    if (!is_array($errors)) return false;

    if ($field !== null) {
        return isset($errors[$field]) ? $errors[$field] : null;
    }
    return !empty($errors);
}

/**
 * Get previous input value for repopulation
 */
function oldValue($key, $default = '') {
    $val = getCookieVal('old_' . $key);
    return ($val !== null) ? $val : $default;
}

/**
 * Clear all form-related state cookies
 */
function clearFormState() {
    deleteCookieSecure('reg_errors');
    $fields = ['full_name', 'email', 'mobile_number', 'address', 'city', 'state', 'pincode', 'gender', 'college_organisation'];
    foreach ($fields as $f) {
        deleteCookieSecure('old_' . $f);
    }
}

// ---------------------------------------------------------------------------
// SANITISATION & UTILITIES
// ---------------------------------------------------------------------------

function sanitizeString($v, $l = 255) {
    return mb_substr(htmlspecialchars(strip_tags(trim($v)), ENT_QUOTES, 'UTF-8'), 0, $l, 'UTF-8');
}

function sanitizeEmail($v) {
    $v = trim($v);
    return filter_var($v, FILTER_VALIDATE_EMAIL) ? strtolower($v) : '';
}

function sanitizeDate($v) {
    $v = trim($v);
    if (preg_match('/^\d{4}-\d{2}-\d{2}$/', $v)) {
        $d = DateTime::createFromFormat('Y-m-d', $v);
        return ($d && $d->format('Y-m-d') === $v) ? $v : '';
    }
    return '';
}

function sanitizeMobile($v) {
    $v = trim($v);
    return preg_match('/^[6-9]\d{9}$/', $v) ? $v : '';
}

function sanitizePincode($v) {
    $v = trim($v);
    return preg_match('/^\d{6}$/', $v) ? $v : '';
}

function esc($v) {
    return htmlspecialchars($v, ENT_QUOTES, 'UTF-8');
}

function formError($field, $message = '') {
    if (empty($message)) return '';
    return '<span class="form-error" id="er_' . esc($field) . '">' . esc($message) . '</span>';
}

function sanitizeGender($value) {
    $allowed = ['Male', 'Female', 'Other', 'Prefer not to say'];
    $value = trim($value);
    return in_array($value, $allowed) ? $value : 'Prefer not to say';
}

function sanitizePaymentMode($value) {
    $allowed = ['UPI', 'Card', 'Net Banking', 'Cash at Venue'];
    $value = trim($value);
    return in_array($value, $allowed) ? $value : 'UPI';
}

function getEventById($id, $db) {
    $stmt = $db->prepare("SELECT * FROM events WHERE id = :id");
    $stmt->bindParam(':id', $id, PDO::PARAM_INT);
    $stmt->execute();
    return $stmt->fetch();
}

function checkDuplicateRegistration($db, $email, $selectedEvents) {
    if (empty($selectedEvents)) {
        return true;
    }
    $ids = array_map('intval', $selectedEvents);
    $eventIds = implode(',', $ids);

    $stmt = $db->prepare(
        "SELECT COUNT(*) as cnt FROM registrations
         WHERE email = :email AND FIND_IN_SET(id, :event_ids)"
    );
    $stmt->bindValue(':email', $email, PDO::PARAM_STR);
    $stmt->bindValue(':event_ids', $eventIds, PDO::PARAM_STR);
    $stmt->execute();

    $result = $stmt->fetch();
    return $result['cnt'] == 0;
}

function generateRegistrationId($db = null) {
    for ($i = 0; $i < 100; $i++) {
        $suffix = sprintf('%06d', random_int(0, 999999));
        $id = 'EVT-2026-' . $suffix;
        if ($db !== null) {
            $stmt = $db->prepare("SELECT COUNT(*) as cnt FROM registrations WHERE registration_id = :id");
            $stmt->bindParam(':id', $id, PDO::PARAM_STR);
            $stmt->execute();
            $result = $stmt->fetch();
            if ($result['cnt'] == 0) {
                return $id;
            }
        } else {
            return $id;
        }
    }
    return 'EVT-2026-' . date('His') . sprintf('%04d', random_int(0, 9999));
}
