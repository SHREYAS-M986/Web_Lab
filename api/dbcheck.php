<?php
/**
 * Diagnostic page to check database connection configuration.
 * Shows environment variables and connection status without printing the password.
 */
header('Content-Type: text/plain');

$host = getenv('DB_HOST');
$port = getenv('DB_PORT');
$name = getenv('DB_NAME');
$user = getenv('DB_USER');
$pass = getenv('DB_PASS');
$ssl = getenv('DB_SSL') === 'true';
$ssl_ca = getenv('DB_SSL_CA');

echo "=== Database Configuration Diagnostics ===\n\n";

// Show DB_HOST value (may be URI)
echo "DB_HOST: " . ($host ?? 'Not set') . "\n";

// Show DB_PORT value (may be empty)
echo "DB_PORT: " . ($port ?? 'Not set') . "\n";

// Show DB_NAME value (may be empty)
echo "DB_NAME: " . ($name ?? 'Not set') . "\n";

// Show DB_USER value (may be empty)
echo "DB_USER: " . ($user ?? 'Not set') . "\n";

// Show DB_PASS value (may be empty)
echo "DB_PASS: " . ($pass ?? 'Not set') . "\n";

// Show DB_SSL value
echo "DB_SSL: " . ($ssl ? 'true' : 'false') . "\n";

// Show DB_SSL_CA value
echo "DB_SSL_CA: " . ($ssl_ca ?? 'Not set') . "\n\n";

// Test host resolution and port connectivity
if ($host && $port) {
    echo "Attempting fsockopen to " . $host . ":" . $port . " with 10-second timeout...\n";
    $result = fsockopen($host, (int)$port, $errno, $errstr, 10);
    if ($result) {
        fclose($result);
        echo "✓ Connection successful!\n";
    } else {
        echo "✗ Connection failed: $errstr (errno $errno)\n";
    }
} else {
    echo "⚠️  Host or port not configured - cannot test connectivity.\n";
}

echo "\n=== End of Diagnostics ===\n";