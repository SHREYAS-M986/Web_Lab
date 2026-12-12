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
 *   - JSON responses for AJAX (replaces redirect/HTML error pages)
 *   - Registration access verification via cookies
 */

require_once __DIR__ . '/includes/config.php';
require_once __DIR__ . '/includes/functions.php';

// ---------------------------------------------------------------------------
// JSON response helper
// ---------------------------------------------------------------------------
function jsonResponse($data, $status = 200) {
    http_response_code($status);
    header('Content-Type: application/json');
    echo json_encode($data);
    exit;
}

// ---------------------------------------------------------------------------
// Initialise: CSRF check, config (no session_start!)
// ---------------------------------------------------------------------------

// --- CSRF Token Validation from Cookie ---
$csrfTokenFromCookie = getCookieVal('registration_csrf');
$csrfTokenFromPost = $_POST['csrf_token'] ?? '';

if (!isset($csrfTokenFromPost) || $csrfTokenFromPost !== $csrfTokenFromCookie) {
    jsonResponse(['success' => false, 'message' => 'Invalid CSRF token. Please try again.'], 400);
}

// --- Config & Database ---
$cfg = getConfig();
try {
    $db = getDb();
} catch (PDOException $e) {
    error_log("Database connection failed: " . $e->getMessage());
    jsonResponse(['success' => false, 'message' => 'Database connection error. Please try again later.'], 500);
}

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
if (empty($form['payment_mode']) || !in_array($form['payment_mode'], PAYMENT_MODES)) {
    $errors['payment_mode'] = 'Valid payment mode is required';
}

// Terms checkbox
if (empty($_POST['terms'])) {
    $errors['terms'] = 'You must agree to the terms and conditions';
}

// --- If validation errors, return JSON ---
if (!empty($errors)) {
    jsonResponse([
        'success' => false,
        'errors' => $errors,
        'message' => reset($errors),
    ], 400);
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
$stmt->bindParam(':csrf', $csrfTokenFromPost, PDO::PARAM_STR);
$stmt->bindParam(':ip', $ipAddress, PDO::PARAM_STR);
$stmt->bindParam(':ua', $userAgent, PDO::PARAM_STR);

try {
    $stmt->execute();
} catch (PDOException $e) {
    error_log("Registration DB error: " . $e->getMessage());
    jsonResponse(['success' => false, 'message' => 'Database error. Please try again later.'], 500);
}

// --- Rotate CSRF token for next form ---
$newCsrfToken = bin2hex(random_bytes(32));
setCookieSecure('registration_csrf', $newCsrfToken, 3600);

// --- JSON Success Response ---
jsonResponse(['success' => true, 'registration_id' => $registrationId], 200);
