<?php
/**
 * api/index.php — Main Event Registration Form
 */

require_once __DIR__ . '/includes/config.php';
require_once __DIR__ . '/includes/functions.php';

$cfg = getConfig();

// --- Database Connection with friendly error handling ---
try {
    $db = getDb();
} catch (PDOException $e) {
    require_once __DIR__ . '/error.php';
    exit;
}

// --- CSRF Token Management (Cookie-based) ---
$csrfToken = getCookieVal('registration_csrf');
if (!$csrfToken) {
    $csrfToken = bin2hex(random_bytes(32));
    setCookieSecure('registration_csrf', $csrfToken, 3600);
}

// Clear form error/old-value cookies before any output (headers not yet sent)
if (hasValidationErrors()) {
    clearFormState();
}

// Fetch events from database
$events = $db->query("SELECT * FROM events ORDER BY id ASC")->fetchAll();
// Normalise types for JS: PDO returns strings; form.js calls .toFixed() on fee.
$events = array_map(function ($e) {
    return [
        'id'          => (int) $e['id'],
        'name'        => $e['name'],
        'description' => $e['description'] ?? '',
        'date'        => $e['date'],
        'venue'       => $e['venue'],
        'fee'         => (float) $e['fee'],
    ];
}, $events);

// Labels and validation patterns for JS injection
$labels = $cfg['labels'];
$validation = [
    'namePattern' => '^[A-Za-z\s\'\-.]{2,100}$',
    'emailPattern' => '^[^\s@]+@[^\s@]+\.[^\s@]+$',
    'mobilePattern' => '^[6-9]\d{9}$',
    'pincodePattern' => '^\d{6}$',
];

?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Online Event Registration</title>
    <link rel="stylesheet" href="assets/css/style.css">
    <script>
        // Inject config for JS
        window.CFG = {
            events: <?= json_encode($events) ?>,
            app: {
                MAX_EVENTS: 5,
                feeCalculation: { currency: '₹' }
            }
        };
    </script>
</head>
<body>
    <main class="container">
        <header>
            <h1>🎓 Online Event Registration</h1>
            <p>Register for technical and cultural events</p>
        </header>

        <?php if (isset($_GET['error']) && $_GET['error'] === 'invalid_csrf'): ?>
            <div class="alert alert-error">Session expired or invalid CSRF. Please try again.</div>
        <?php endif; ?>

        <section class="form-section">
            <h2>👤 Participant Details</h2>
            <form id="registrationForm" action="submit.php" method="POST" novalidate>
                <!-- CSRF Token inside form -->
                <input type="hidden" name="csrf_token" id="csrfToken" value="<?= esc($csrfToken) ?>">

                <div class="form-grid">
                    <div class="form-group">
                        <label for="full_name"><?= $labels['full_name'] ?> <span class="required">*</span></label>
                        <input type="text" id="full_name" name="full_name" required
                            pattern="<?= $validation['namePattern'] ?>"
                            value="<?= esc(oldValue('full_name')) ?>">
                        <?= formError('full_name', hasValidationErrors('full_name')) ?>
                    </div>

                    <div class="form-group">
                        <label for="date_of_birth"><?= $labels['date_of_birth'] ?> <span class="required">*</span></label>
                        <input type="date" id="date_of_birth" name="date_of_birth" required
                            min="1924-01-01" max="2024-12-31"
                            value="<?= esc(oldValue('date_of_birth')) ?>">
                        <?= formError('date_of_birth', hasValidationErrors('date_of_birth')) ?>
                    </div>

                    <div class="form-group">
                        <label for="gender"><?= $labels['gender'] ?></label>
                        <select id="gender" name="gender">
                            <?php $oldGen = oldValue('gender', 'Male'); ?>
                            <option value="Male" <?= $oldGen === 'Male' ? 'selected' : '' ?>>Male</option>
                            <option value="Female" <?= $oldGen === 'Female' ? 'selected' : '' ?>>Female</option>
                            <option value="Other" <?= $oldGen === 'Other' ? 'selected' : '' ?>>Other</option>
                            <option value="Prefer not to say" <?= $oldGen === 'Prefer not to say' ? 'selected' : '' ?>>Prefer not to say</option>
                        </select>
                    </div>

                    <div class="form-group">
                        <label for="college_organisation"><?= $labels['college_organisation'] ?></label>
                        <input type="text" id="college_organisation" name="college_organisation"
                            value="<?= esc(oldValue('college_organisation')) ?>">
                    </div>
                </div>

                <div class="form-grid">
                    <div class="form-group">
                        <label for="email"><?= $labels['email'] ?> <span class="required">*</span></label>
                        <input type="email" id="email" name="email" required
                            value="<?= esc(oldValue('email')) ?>">
                        <?= formError('email', hasValidationErrors('email')) ?>
                    </div>

                    <div class="form-group">
                        <label for="mobile_number"><?= $labels['mobile_number'] ?> <span class="required">*</span></label>
                        <input type="tel" id="mobile_number" name="mobile_number" required
                            pattern="<?= $validation['mobilePattern'] ?>"
                            value="<?= esc(oldValue('mobile_number')) ?>">
                        <?= formError('mobile_number', hasValidationErrors('mobile_number')) ?>
                    </div>
                </div>

                <div class="form-group">
                    <label for="address"><?= $labels['address'] ?></label>
                    <textarea id="address" name="address"><?= esc(oldValue('address')) ?></textarea>
                </div>

                <div class="form-grid">
                    <div class="form-group">
                        <label for="city"><?= $labels['city'] ?> <span class="required">*</span></label>
                        <input type="text" id="city" name="city" required
                            value="<?= esc(oldValue('city')) ?>">
                        <?= formError('city', hasValidationErrors('city')) ?>
                    </div>

                    <div class="form-group">
                        <label for="state"><?= $labels['state'] ?> <span class="required">*</span></label>
                        <input type="text" id="state" name="state" required
                            value="<?= esc(oldValue('state')) ?>">
                        <?= formError('state', hasValidationErrors('state')) ?>
                    </div>

                    <div class="form-group">
                        <label for="pincode"><?= $labels['pincode'] ?> <span class="required">*</span></label>
                        <input type="text" id="pincode" name="pincode" required
                            pattern="<?= $validation['pincodePattern'] ?>"
                            value="<?= esc(oldValue('pincode')) ?>">
                        <?= formError('pincode', hasValidationErrors('pincode')) ?>
                    </div>
                </div>

                <!-- Event Selection -->
                <section class="form-section-inner">
                    <h2>📅 Event Selection</h2>
                    <p>Select at least one event (max 5). A live total will be shown.</p>
                    <div id="eventCards" class="event-cards">
                        <?php foreach ($events as $event): ?>
                            <div class="event-card" data-event-id="<?= $event['id'] ?>" onclick="event.stopPropagation(); selectEvent(<?= (int) $event['id'] ?>)">
                                <h3><?= htmlspecialchars($event['name']) ?></h3>
                                <p><?= htmlspecialchars($event['description']) ?></p>
                                <p><strong>Date:</strong> <?= htmlspecialchars($event['date']) ?></p>
                                <p><strong>Venue:</strong> <?= htmlspecialchars($event['venue']) ?></p>
                                <p class="fee">Fee: <?= CURRENCY_SYMBOL ?> <?= number_format($event['fee'], 2) ?></p>
                            </div>
                        <?php endforeach; ?>
                    </div>
                    <div class="live-total">
                        <span>Total Fee: <strong id="totalFee">₹0</strong></span>
                    </div>
                    <?= formError('selected_events', hasValidationErrors('selected_events')) ?>
                </section>

                <!-- Payment Mode -->
                <section class="form-section-inner">
                    <h2>💳 Payment Mode</h2>
                    <div class="payment-options">
                        <?php $oldPay = oldValue('payment_mode', 'UPI'); ?>
                        <label class="payment-option">
                            <input type="radio" name="payment_mode" value="UPI" <?= $oldPay === 'UPI' ? 'checked' : '' ?>>
                            <span>UPI</span>
                        </label>
                        <label class="payment-option">
                            <input type="radio" name="payment_mode" value="Card" <?= $oldPay === 'Card' ? 'checked' : '' ?>>
                            <span>Card</span>
                        </label>
                        <label class="payment-option">
                            <input type="radio" name="payment_mode" value="Net Banking" <?= $oldPay === 'Net Banking' ? 'checked' : '' ?>>
                            <span>Net Banking</span>
                        </label>
                        <label class="payment-option">
                            <input type="radio" name="payment_mode" value="Cash at Venue" <?= $oldPay === 'Cash at Venue' ? 'checked' : '' ?>>
                            <span>Cash at Venue</span>
                        </label>
                    </div>
                    <?= formError('payment_mode', hasValidationErrors('payment_mode')) ?>
                </section>

                <!-- Terms -->
                <div class="form-group terms">
                    <input type="checkbox" id="terms" name="terms" required>
                    <label for="terms">I agree to the terms and conditions</label>
                    <?= formError('terms', hasValidationErrors('terms')) ?>
                </div>

                <button type="submit" name="submit" id="submitBtn">🚀 Register</button>
            </form>

            <div id="confirmationLink" style="display:none; margin-top:2rem; text-align: center;">
                <div class="alert alert-success">Registration Successful!</div>
                <a href="confirmation.php" class="btn-confirm" target="_blank">View Confirmation Ticket</a>
            </div>
        </section>
    </main>

    <!-- jQuery (CDN) -->
    <script src="https://code.jquery.com/jquery-3.7.1.min.js"></script>
    <script src="assets/js/form.js"></script>
</body>
</html>
<?php
// Clear form errors after displaying once
if (hasValidationErrors()) {
    clearFormState();
}
?>
