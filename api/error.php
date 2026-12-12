<?php
/**
 * Friendly error page for database connection issues.
 */
header('Content-Type: text/html');

echo '<!DOCTYPE html>';
echo '<html lang="en">';
echo '<head>';
echo '    <meta charset="UTF-8">';
echo '    <meta name="viewport" content="width=device-width, initial-scale=1.0">';
echo '    <title>Registration Error</title>';
echo '    <style>';
echo '        body { font-family: Arial, sans-serif; margin: 40px; line-height: 1.6; }';
echo '        .container { max-width: 600px; margin: 0 auto; padding: 20px; }';
echo '        .error-code { color: #d32f2f; font-weight: bold; }';
echo '        .info { margin-top: 20px; }';
echo '    </style>';
echo '</head>';
echo '<body>';
echo '    <div class="container">';
echo '        <h1>Oops! Something went wrong</h1>';
echo '        <p class="error-code">Database connection error</p>';
echo '        <div class="info">';
echo '            <p>The application could not connect to the database. Please try again later or contact support.</p>';
echo '        </div>';
echo '    </div>';
echo '</body>';
echo '</html>';