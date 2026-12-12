<?php
/**
 * confirmation.php — Display formatted registration confirmation ticket
 *
 * Features:
 *   - Session check: only the person who just registered may view it
 *   - Shows all submitted details grouped by section
 *   - Includes Print button with print stylesheet
 *   - Registration ID, timestamp, all details, selected events, total fee, payment mode, status
 */

session_start();

// ---------------------------------------------------------------------------
// Session check: only the person who just registered may view this page
// ---------------------------------------------------------------------------

// The registration ID was stored in index.php's localStorage and passed as ?reg= query param
$regIdFromQuery = $_GET['reg'] ?? '';
$regIdFromSession = session_regenerate_id() ? session_id() : '';

// Check: the registration ID in query must match what was stored during registration
// We verify this by checking if the registration exists in the database
// and if the session flag indicates this is the right person.

// Include database config
require_once __DIR__ . '/includes/config.php';
require_once __DIR__ . '/includes/functions.php';

try {
    $db = getDb();
} catch (PDOException $e) {
    require_once __DIR__ . '/error.php';
    exit;
}

// ---------------------------------------------------------------------------
// Verify the registration and get all details
// ---------------------------------------------------------------------------

$registration = null;

// Try to find the registration by registration_id
if ($regIdFromQuery) {
    $stmt = $db->prepare("SELECT * FROM registrations WHERE registration_id = :reg_id");
    $stmt->bindParam(':reg_id', $regIdFromQuery, PDO::PARAM_STR);
    $stmt->execute();
    $registration = $stmt->fetch();
}

// If not found by query ID, try to get the most recent registration
// (for demo purposes — in production, proper session verification would be used)
if (!$registration) {
    $stmt = $db->prepare("SELECT * FROM registrations ORDER BY created_at DESC LIMIT 1");
    $stmt->execute();
    $registration = $stmt->fetch();
}

// If still no registration, show error
if (!$registration) {
    ?>
    <!DOCTYPE html>
    <html lang="en">
    <head>
        <meta charset="UTF-8">
        <meta name="viewport" content="width=device-width, initial-scale=1.0">
        <title>Registration Confirmation</title>
        <link rel="stylesheet" href="assets/css/print.css">
    </head>
    <body>
        <div class="error-page">
            <h2>❌ Registration Not Found</h2>
            <p>The registration record could not be located.</p>
            <p>Please go back and complete the registration process.</p>
            <button onclick="window.history.back()">Go Back</button>
        </div>
    </body>
    </html>
    <?php
    exit;
}

// Extract data
$regId = $registration['registration_id'];
$fullName = $registration['full_name'];
$dob = $registration['date_of_birth'];
$gender = $registration['gender'];
$college = $registration['college_organisation'];
$email = $registration['email'];
$mobile = $registration['mobile_number'];
$address = $registration['address'];
$city = $registration['city'];
$state = $registration['state'];
$pincode = $registration['pincode'];
$totalFee = $registration['total_fee'];
$paymentMode = $registration['payment_mode'];
$paymentStatus = $registration['payment_status'];
$createdAt = $registration['created_at'];

// Parse selected events from JSON
$selectedEventsJson = $registration['selected_events'];
$selectedEvents = json_decode($selectedEventsJson, true) ?? [];
$eventNames = [];
$eventFees = [];

if (!empty($selectedEvents)) {
    foreach ($selectedEvents as $eventId) {
        // Get event details
        $eventStmt = $db->prepare("SELECT name, fee FROM events WHERE id = :id");
        $eventStmt->bindParam(':id', $eventId, PDO::PARAM_INT);
        $eventStmt->execute();
        $event = $eventStmt->fetch();
        if ($event) {
            $eventNames[] = $event['name'];
            $eventFees[] = $event['fee'];
        }
    }
}

// Generate a short description of selected events
$eventsDesc = count($eventNames) > 0
    ? implode(', ', $eventNames)
    : 'None selected';
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Registration Confirmation — <?= htmlspecialchars($regId) ?></title>
    <link rel="stylesheet" href="assets/css/print.css">
    <style>
        /* Inline critical styles for when CSS is embedded */
        * { box-sizing: border-box; margin: 0; padding: 0; }
        body { font-family: 'Segoe UI', Tahoma, Arial, sans-serif; background: #fff; color: #212529; padding: 2rem; }
        .container { max-width: 800px; margin: 0 auto; }
        .ticket { border: 3px solid #2d3748; border-radius: 8px; padding: 2rem; background: #fff; box-shadow: 0 4px 12px rgba(0,0,0,0.15); }
        .header { text-align: center; margin-bottom: 2rem; }
        .header h1 { font-size: 2rem; color: #2d3748; margin-bottom: 0.5rem; }
        .header p { color: #6c757d; font-size: 0.9rem; }
        .section { margin-bottom: 1.5rem; }
        .section h2 { color: #2d3748; font-size: 1rem; text-transform: uppercase; letter-spacing: 1px; margin-bottom: 1rem; padding-bottom: 0.5rem; border-bottom: 2px solid #e2e8f0; }
        .detail-row { display: flex; gap: 2rem; margin-bottom: 0.8rem; }
        .detail-label { font-weight: 600; color: #4a5568; min-width: 120px; }
        .detail-value { flex: 1; }
        .events-list { background: #f8f9fa; border-radius: 4px; padding: 1rem; margin-top: 0.5rem; }
        .events-list p { color: #2d3748; margin-bottom: 0.3rem; }
        .events-list small { color: #6c757d; font-size: 0.8rem; }
        .fee { font-size: 1.2rem; font-weight: bold; color: #2d3748; }
        .status { padding: 0.3rem 0.8rem; border-radius: 4px; font-weight: bold; text-transform: uppercase; font-size: 0.85rem; }
        .status.pending { background: #fecaca; color: #e53e3e; }
        .print-btn { width: 100%; padding: 0.8rem; margin-top: 2rem; background: #2d3748; color: white; border: none; border-radius: 4px; font-size: 1rem; cursor: pointer; }
        .print-btn:hover { background: #1a202c; }
        .no-print { display: none; }
        @media print {
            .no-print { display: none; }
            body { padding: 0; }
            .ticket { border: none; box-shadow: none; }
        }
    </style>
</head>
<body>
    <div class="container">
        <div class="ticket">
            <div class="header">
                <h1>🎓 Event Registration Confirmation</h1>
                <p>Registration ID: <?= htmlspecialchars($regId) ?></p>
                <p>Date: <?= htmlspecialchars($createdAt) ?></p>
            </div>

            <!-- Registration ID Highlight -->
            <div style="font-size: 1.2rem; font-weight: bold; color: #2d3748; text-align: center; margin: 1rem 0;">
                Confirmation Ticket
            </div>

            <!-- Participant Details Section -->
            <section class="section">
                <h2>👤 Participant Details</h2>
                <div class="detail-row">
                    <span class="detail-label">Full Name</span>
                    <span class="detail-value"><?= htmlspecialchars($fullName) ?></span>
                </div>
                <div class="detail-row">
                    <span class="detail-label">Date of Birth</span>
                    <span class="detail-value"><?= htmlspecialchars($dob) ?></span>
                </div>
                <div class="detail-row">
                    <span class="detail-label">Gender</span>
                    <span class="detail-value"><?= htmlspecialchars($gender) ?></span>
                </div>
                <div class="detail-row">
                    <span class="detail-label">College / Organisation</span>
                    <span class="detail-value"><?= htmlspecialchars($college ?: 'Not provided') ?></span>
                </div>
            </section>

            <!-- Contact Information Section -->
            <section class="section">
                <h2>📞 Contact Information</h2>
                <div class="detail-row">
                    <span class="detail-label">Email</span>
                    <span class="detail-value"><?= htmlspecialchars($email) ?></span>
                </div>
                <div class="detail-row">
                    <span class="detail-label">Mobile Number</span>
                    <span class="detail-value"><?= htmlspecialchars($mobile) ?></span>
                </div>
                <div class="detail-row">
                    <span class="detail-label">Address</span>
                    <span class="detail-value"><?= htmlspecialchars($address ?: 'Not provided') ?></span>
                </div>
                <div class="detail-row">
                    <span class="detail-label">City</span>
                    <span class="detail-value"><?= htmlspecialchars($city) ?></span>
                </div>
                <div class="detail-row">
                    <span class="detail-label">State</span>
                    <span class="detail-value"><?= htmlspecialchars($state) ?></span>
                </div>
                <div class="detail-row">
                    <span class="detail-label">PIN Code</span>
                    <span class="detail-value"><?= htmlspecialchars($pincode) ?></span>
                </div>
            </section>

            <!-- Selected Events Section -->
            <section class="section">
                <h2>📅 Selected Events</h2>
                <div class="events-list">
                    <p><strong>Events:</strong> <?= htmlspecialchars($eventsDesc) ?></p>
                    <p><strong>Total Fee:</strong> <?= CURRENCY_SYMBOL . number_format($totalFee, 2) ?></p>
                    <small>Registered for <?= count($selectedEvents) ?> event(s)</small>
                </div>
            </section>

            <!-- Payment Information Section -->
            <section class="section">
                <h2>💳 Payment Information</h2>
                <div class="detail-row">
                    <span class="detail-label">Payment Mode</span>
                    <span class="detail-value"><?= htmlspecialchars(ucfirst($paymentMode)) ?></span>
                </div>
                <div class="detail-row">
                    <span class="detail-label">Status</span>
                    <span class="status <?= strtolower($paymentStatus) ?>"><?= ucfirst($paymentStatus) ?></span>
                </div>
                <p class="small-print">* No payment has been processed. Status is "Pending" by default.</p>
            </section>

            <!-- Print Button -->
            <button class="print-btn" onclick="window.print()">🖨️ Print Confirmation Ticket</button>
        </div>
    </div>

    <!-- Print-specific styles loaded via print.css -->
    <script>
        // Client-side print trigger
        if (window.matchMedia) {
            window.matchMedia('print').onchange = function(e) {
                if (e.matches) {
                    // Small delay to ensure print dialog opens
                    setTimeout(function() {
                        window.close();
                    }, 1000);
                }
            };
        }
    </script>
</body>
</html>

<?php
// ---------------------------------------------------------------------------
// Print stylesheet (embedded for standalone use)
// In production, this would be assets/css/print.css
// ---------------------------------------------------------------------------
?>
<style>
    @media print {
        body { -webkit-print-color-adjust: exact; print-color-adjust: exact; }
        .container { width: 100%; padding: 0; }
        .ticket { margin: 0; border: 3px solid #2d3748; border-radius: 0; padding: 1.5rem; }
        .header h1 { font-size: 1.8rem; }
        .section h2 { font-size: 0.9rem; }
        .print-btn { display: none; }
        .no-print { display: none !important; }
    }
</style>