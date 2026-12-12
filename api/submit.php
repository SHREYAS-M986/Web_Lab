<?php
/**
 * submit.php — Process event registration form (Cookie-Based Operation)
 *
 * Features:
 *   - CSRF validation via HttpOnly Secure cookie (not PHP sessions)
 *   - Input sanitisation and validation
 *   - PDO prepared statements
 *   - Fee calculation on server (never trust client)
 *   - Duplicate email + event rejection
 *   - Post/Redirect/Get pattern with cookie redirects
 *   - Form error persistence via signed cookies
 *   - Registration access verification via cookies
 */

require_once __DIR__ . '/includes/config.php';
require_once __DIR__ . '/includes/functions.php';

// ---------------------------------------------------------------------------
// Initialise: CSRF check, config (no session_start!)
// ---------------------------------------------------------------------------

// --- CSRF Token Validation from Cookie ---
$csrfTokenFromCookie = getCookieVal('registration_csrf');
$csrfTokenFromPost = $_POST['csrf_token'] ?? '';

if (!isset($csrfTokenFromPost) || $csrfTokenFromPost !== $csrfTokenFromCookie) {
    // Invalid or missing CSRF — redirect back with error via cookie
    $errors = $_COOKIE['reg_errors'] ?? [];
    $errorMsg = 'invalid_csrf';
    setCookieSecure('reg_errors', json_encode(array_merge($errors, ['invalid_csrf' => 'Invalid CSRF token. Please try again.'])), 3600);
    header('Location: /?error=invalid_csrf');
    exit;
}

// --- Config & Database ---
$cfg = getConfig();
try {
    $db = getDb();
} catch (PDOException $e) {
    require_once __DIR__ . '/error.php';
    exit;
}

// Rotate CSRF token for next form (set new cookie)
$newCsrfToken = bin2hex(random_bytes(32));
setCookieSecure('registration_csrf', $newCsrfToken, 3600);

// --- Form Data (sanitised) ---
$form = [
    'full_name'       => sanitizeString($_POST['full_name'] ?? '', 150),
    'date_of_birth'   => sanitizeDate($_POST['date_of_birth'] ?? ''),
    'gender'          => sanitizeGender($_POST['gender'] ?? ''),
    'college_organisation' => sanitizeString($_POST['college_organisation'] ?? '', 200),
    'email'           => strtolower(sanitizeEmail($_POST['email'] ?? '')),
    'mobile_number'   => sanitizeMobile($_POST['mobile_number'] ?? ''),
    'address'         => sanitizeString($_POST['address'] ?? '', 500),
    'city'            => sanitizeString($_POST['city'] ?? '', 100),
    'state'           => sanitizeString($_POST['state'] ?? '', 100),
    'pincode'         => sanitizePincode($_POST['pincode'] ?? ''),
    'selected_events' => array_map('intval', $_POST['selected_events'] ?? []),
    'total_fee'       => floatval($_POST['total_fee'] ?? 0),
    'payment_mode'    => sanitizePaymentMode($_POST['payment_mode'] ?? ''),
];

// --- Validation ---
$errors = [];

// Require at least one event
if (empty($form['selected_events'])) {
    $errors['selected_events'] = 'Please select at least one event';
}

// Full name validation
if (empty($form['full_name'])) {
    $errors['full_name'] = 'Full name is required';
} elseif (!preg_match('/^[A-Za-z\s\'\-.]{2,100}$/', $form['full_name'])) {
    $errors['full_name'] = 'Full name must contain letters, spaces, hyphens, or apostrophes';
}

// Date of birth validation
if (empty($form['date_of_birth'])) {
    $errors['date_of_birth'] = 'Date of birth is required';
} else {
    $dob = DateTime::createFromFormat('Y-m-d', $form['date_of_birth']);
    if (!$dob || $dob->format('Y-m-d') !== $form['date_of_birth']) {
        $errors['date_of_birth'] = 'Invalid date of birth format';
    } else {
        $age = floor((time() - strtotime($form['date_of_birth'])) / (365.25 * 86400));
        if ($age < 16 || $age > 100) {
            $errors['date_of_birth'] = 'You must be between 16 and 100 years old';
        }
    }
}

// Email validation
if (empty($form['email'])) {
    $errors['email'] = 'Email is required';
} elseif (!filter_var($form['email'], FILTER_VALIDATE_EMAIL)) {
    $errors['email'] = 'Invalid email format';
} else {
    // Check for duplicate email + event combination
    if (!checkDuplicateRegistration($db, $form['email'], $form['selected_events'])) {
        $errors['email'] = 'This email is already registered for one of the selected events';
    }
}

// Mobile number validation (Indian: 10 digits, starts with 6-9)
if (empty($form['mobile_number'])) {
    $errors['mobile_number'] = 'Mobile number is required';
} elseif (!preg_match('/^[6-9]\d{9}$/', $form['mobile_number'])) {
    $errors['mobile_number'] = 'Invalid Indian mobile number (10 digits, starts with 6-9)';
}

// City validation
if (empty($form['city'])) {
    $errors['city'] = 'City is required';
}

// State validation
if (empty($form['state'])) {
    $errors['state'] = 'State is required';
}

// PIN code validation (6 digits)
if (empty($form['pincode'])) {
    $errors['pincode'] = 'PIN code is required';
} elseif (!preg_match('/^\d{6}$/', $form['pincode'])) {
    $errors['pincode'] = 'Invalid PIN code (6 digits)';
}

// Payment mode validation
if (empty($form['payment_mode']) || !in_array($form['payment_mode'], $cfg['PAYMENT_MODES'])) {
    $errors['payment_mode'] = 'Valid payment mode is required';
}

// Terms checkbox
if (empty($_POST['terms'])) {
    $errors['terms'] = 'You must agree to the terms and conditions';
}

// --- If validation errors, return to form with values kept via cookies ---
if (!empty($errors)) {
    // Set old values for form repopulation
    $oldName = $form['full_name'];
    $oldEmail = $form['email'];
    $oldMobile = $form['mobile_number'];
    $oldAddress = $form['address'];
    $oldCity = $form['city'];
    $oldState = $form['state'];
    $oldPincode = $form['pincode'];
    $oldGender = $form['gender'];
    $oldCollege = $form['college_organisation'];

    // Store errors and old values in signed cookie (not session)
    $errorCookie = [];
    foreach ($errors as $field => $message) {
        $errorCookie[$field] = $message;
    }
    setCookieSecure('reg_errors', json_encode($errorCookie), 3600);

    // Store old values in cookies (short-lived, 1 hour)
    setCookieSecure('old_full_name', $oldName, 3600);
    setCookieSecure('old_email', $oldEmail, 3600);
    setCookieSecure('old_mobile_number', $oldMobile, 3600);
    setCookieSecure('old_address', $oldAddress, 3600);
    setCookieSecure('old_city', $oldCity, 3600);
    setCookieSecure('old_state', $oldState, 3600);
    setCookieSecure('old_pincode', $oldPincode, 3600);
    setCookieSecure('old_gender', $oldGender, 3600);
    setCookieSecure('old_college_organisation', $oldCollege, 3600);

    // Redirect back to index with error flag
    header('Location: /?error=validation');
    exit;
}

// --- Calculate Total Fee from Server (NEVER trust client total) ---
$serverTotal = 0.00;
foreach ($form['selected_events'] as $eventId) {
    $event = getEventById($eventId, $db);
    if ($event) {
        $serverTotal += $event['fee'];
    }
}

// Use server-calculated total (not client-submitted)
$form['total_fee'] = $serverTotal;

// --- Generate Registration ID ---
$registrationId = generateRegistrationId($db);

// --- Insert Registration into Database ---
$stmt = $db->prepare(
    "INSERT INTO registrations (
        registration_id, full_name, date_of_birth, gender,
        college_organisation, email, mobile_number, address,
        city, state, pincode, selected_events,
        total_fee, payment_mode, payment_status,
        csrf_token, ip_address, user_agent
    ) VALUES (
        :reg_id, :name, :dob, :gen,
        :college, :email, :mobile, :addr,
        :city, :state, :pincode, :events,
        :fee, :paymode, 'Pending',
        :csrf, :ip, :ua
    )"
);

// Prepare selected events as JSON
$eventsJson = json_encode($form['selected_events']);

// Get user IP and agent
$ipAddress = $_SERVER['REMOTE_ADDR'] ?? '0.0.0.0';
$userAgent = $_SERVER['HTTP_USER_AGENT'] ?? '';

$stmt->bindParam(':reg_id', $registrationId, PDO::PARAM_STR);
$stmt->bindParam(':name', $form['full_name'], PDO::PARAM_STR);
$stmt->bindParam(':dob', $form['date_of_birth'], PDO::PARAM_STR);
$stmt->bindParam(':gen', $form['gender'], PDO::PARAM_STR);
$stmt->bindParam(':college', $form['college_organisation'], PDO::PARAM_STR);
$stmt->bindParam(':email', $form['email'], PDO::PARAM_STR);
$stmt->bindParam(':mobile', $form['mobile_number'], PDO::PARAM_STR);
$stmt->bindParam(':addr', $form['address'], PDO::PARAM_STR);
$stmt->bindParam(':city', $form['city'], PDO::PARAM_STR);
$stmt->bindParam(':state', $form['state'], PDO::PARAM_STR);
$stmt->bindParam(':pincode', $form['pincode'], PDO::PARAM_STR);
$stmt->bindParam(':events', $eventsJson, PDO::PARAM_STR);
$stmt->bindParam(':fee', $form['total_fee'], PDO::PARAM_STR);
$stmt->bindParam(':paymode', $form['payment_mode'], PDO::PARAM_STR);
$stmt->bindParam(':csrf', $newCsrfToken, PDO::PARAM_STR);
$stmt->bindParam(':ip', $ipAddress, PDO::PARAM_STR);
$stmt->bindParam(':ua', $userAgent, PDO::PARAM_STR);

try {
    $stmt->execute();
    $registrationId = $form['registration_id'] ?? $registrationId;
} catch (PDOException $e) {
    error_log("Registration DB error: " . $e->getMessage());
    die('Database error. Please try again later.');
}

// --- Post/Redirect/Get: Redirect to confirmation page ---
// Pass registration ID as query parameter (will be verified via cookie on confirmation page)
$confirmUrl = 'confirmation.php?reg=' . urlencode($registrationId);
header('Location: ' . $confirmUrl);
exit;

// ---------------------------------------------------------------------------
// Helper Functions
// ---------------------------------------------------------------------------

/**
 * Check for duplicate email + event registration
 */
function checkDuplicateRegistration($db, $email, $selectedEvents) {
    if (empty($selectedEvents)) {
        return true; // No events selected, can't be duplicate
    }

    $ids = array_map('intval', $selectedEvents);
    $placeholders = implode(',', array_fill(0, count($ids), '?'));
    $eventIds = implode(',', $ids);

    $stmt = $db->prepare(
        "SELECT COUNT(*) as cnt FROM registrations
         WHERE email = :email AND FIND_IN_SET(id, :event_ids)"
    );
    $stmt->bindValue(':email', $email, PDO::PARAM_STR);
    $stmt->bindValue(':event_ids', $eventIds, PDO::PARAM_STR);
    $stmt->execute();

    $result = $stmt->fetch();
    return $result['cnt'] == 0; // true if no duplicates found
}

/**
 * Generate unique registration ID like EVT-2026-XXXXXX
 */
function generateRegistrationId($db = null) {
    for ($i = 0; $i < 100; $i++) {
        $suffix = sprintf('%06d', random_int(0, 999999));
        $id = 'EVT-2026-' . $suffix;

        // If database connection provided, check for uniqueness
        if ($db !== null) {
            $stmt = $db->prepare("SELECT COUNT(*) as cnt FROM registrations WHERE registration_id = :id");
            $stmt->bindParam(':id', $id, PDO::PARAM_STR);
            $stmt->execute();
            $result = $stmt->fetch();
            if ($result['cnt'] == 0) {
                return $id;
            }
        } else {
            // No DB check, just return generated ID
            return $id;
        }
    }
    // Fallback after max attempts
    return 'EVT-2026-' . date('His') . sprintf('%04d', random_int(0, 9999));
}

/**
 * Get event by ID from database
 */
function getEventById($id, $db) {
    $stmt = $db->prepare("SELECT * FROM events WHERE id = :id");
    $stmt->bindParam(':id', $id, PDO::PARAM_INT);
    $stmt->execute();
    return $stmt->fetch();
}

/**
 * Sanitise string input
 */
function sanitizeString($value, $maxLen = 255) {
    $value = trim($value);
    $value = strip_tags($value);
    $value = htmlspecialchars($value, ENT_QUOTES, 'UTF-8');
    $value = mb_substr($value, 0, $maxLen, 'UTF-8');
    return $value;
}

/**
 * Sanitise and validate date
 */
function sanitizeDate($value) {
    if (!empty($value)) {
        $value = trim($value);
        if (preg_match('/^\d{4}-\d{2}-\d{2}$/', $value)) {
            return $value;
        }
    }
    return '';
}

/**
 * Sanitise gender input
 */
function sanitizeGender($value) {
    $allowed = ['Male', 'Female', 'Other', 'Prefer not to say'];
    $value = trim($value);
    return in_array($value, $allowed) ? $value : 'Prefer not to say';
}

/**
 * Sanitise and validate Indian mobile number
 */
function sanitizeMobile($value) {
    $value = trim($value);
    if (preg_match('/^[6-9]\d{9}$/', $value)) {
        return $value;
    }
    return '';
}

/**
 * Sanitise and validate PIN code
 */
function sanitizePincode($value) {
    $value = trim($value);
    if (preg_match('/^\d{6}$/', $value)) {
        return $value;
    }
    return '';
}

/**
 * Sanitise payment mode
 */
function sanitizePaymentMode($value) {
    $allowed = ['UPI', 'Card', 'Net Banking', 'Cash at Venue'];
    $value = trim($value);
    return in_array($value, $allowed) ? $value : 'UPI';
}