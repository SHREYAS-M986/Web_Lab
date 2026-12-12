<?php
/**
 * Temporary diagnostic page for database connectivity
 * Requirements:
 * - Show DB_HOST and DB_PORT the code reads
 * - Whether DB_NAME, DB_USER, and DB_PASS are set (yes/no only)
 * - The IP the host resolves to
 * - The result of fsockopen to that host and port with a 10 second timeout
 * - Never print the password
 */
header('Content-Type: text/plain; charset=utf-8');

$rawHost = getenv('DB_HOST') ?: '';
$rawPort = getenv('DB_PORT') ?: '';
$rawName = getenv('DB_NAME') ?: '';
$rawUser = getenv('DB_USER') ?: '';
$rawPass = getenv('DB_PASS') ?: '';
$rawSsl  = getenv('DB_SSL') ?: '';
$rawCa   = getenv('DB_SSL_CA') ?: '';

// Resolve host/port if DB_HOST is given as a URI
$host = $rawHost;
$port = $rawPort;
$name = $rawName;
$user = $rawUser;
$pass = $rawPass;

if (strpos($rawHost, '://') !== false) {
    $parts = parse_url($rawHost);
    if (!empty($parts['host'])) $host = $parts['host'];
    if (!empty($parts['port'])) $port = (string)$parts['port'];
    if (!empty($parts['user']) && empty($user)) $user = $parts['user'];
    if (!empty($parts['pass']) && empty($pass)) $pass = $parts['pass'];
    if (!empty($parts['path']) && empty($name)) $name = ltrim($parts['path'], '/');
}

if (empty($port)) {
    $port = '3306';
}

echo "=== DB CHECK DIAGNOSTICS ===\n\n";
echo "DB_HOST read: " . ($host !== '' ? $host : '(empty)') . "\n";
echo "DB_PORT read: " . ($port !== '' ? $port : '(empty)') . "\n";
echo "DB_NAME set:  " . (!empty($name) ? 'yes' : 'no') . "\n";
echo "DB_USER set:  " . (!empty($user) ? 'yes' : 'no') . "\n";
echo "DB_PASS set:  " . (!empty($pass) ? 'yes' : 'no') . "\n";
echo "DB_PASS length: " . strlen($pass) . " chars" . ($pass !== trim($pass) ? " (WARNING: has leading/trailing whitespace)" : "") . "\n";
echo "DB_SSL:       " . ($rawSsl === 'true' ? 'true' : 'false') . "\n";
$effectiveSsl = ($rawSsl === 'true') || strpos($host, 'aivencloud.com') !== false;
echo "Effective SSL (production would apply): " . ($effectiveSsl ? 'yes' : 'no') . "\n";

// Resolve IP
$ip = $host !== '' ? gethostbyname($host) : 'unresolvable';
echo "Resolved IP:  " . $ip . ($ip === $host ? ' (WARNING: DNS lookup failed or returned unchanged hostname)' : '') . "\n\n";

// fsockopen test
echo "--- Testing TCP Socket Connection (10s timeout) ---\n";
if (!empty($host) && !empty($port)) {
    $start = microtime(true);
    $errno = 0;
    $errstr = '';
    $fp = @fsockopen($host, (int)$port, $errno, $errstr, 10);
    $duration = round((microtime(true) - $start) * 1000, 2);

    if ($fp) {
        fclose($fp);
        echo "Socket result: SUCCESS (connected in {$duration} ms)\n";
    } else {
        echo "Socket result: FAILED (errno {$errno}: {$errstr}) after {$duration} ms\n";
    }
} else {
    echo "Socket result: SKIPPED (missing host or port)\n";
}

echo "\n--- Testing PDO Connection ---\n";
$dsn = "mysql:host={$host};port={$port};dbname={$name};charset=utf8mb4";
echo "PDO DSN: mysql:host={$host};port={$port};dbname={$name};charset=utf8mb4\n";

$options = [
    PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
    PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
    PDO::ATTR_EMULATE_PREPARES => false,
    PDO::ATTR_TIMEOUT => 10,
];

$effectiveSsl = ($rawSsl === 'true') || strpos($host, 'aivencloud.com') !== false;
if ($effectiveSsl) {
    if (!empty($rawCa) && defined('PDO::MYSQL_ATTR_SSL_CA')) {
        $options[PDO::MYSQL_ATTR_SSL_CA] = $rawCa;
    }
    if (defined('PDO::MYSQL_ATTR_SSL_VERIFY_SERVER_CERT')) {
        $options[PDO::MYSQL_ATTR_SSL_VERIFY_SERVER_CERT] = false;
    }
}

try {
    $pdo = new PDO($dsn, $user, $pass, $options);
    echo "PDO result: SUCCESS! Connected to database.\n";
    $query = $pdo->query("SELECT 1 AS ok");
    $row = $query->fetch();
    echo "Test query (SELECT 1): " . ($row['ok'] == 1 ? 'OK' : 'FAIL') . "\n";
} catch (PDOException $e) {
    echo "PDO result: FAILED\n";
    // Sanitize any password out of error message
    $msg = $e->getMessage();
    if (!empty($pass)) {
        $msg = str_replace($pass, '***', $msg);
    }
    echo "Error message: " . $msg . "\n";
}

echo "\n=== END DIAGNOSTICS ===\n";
