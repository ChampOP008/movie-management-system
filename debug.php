<?php
// Turn on all error reporting
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);

// Start session if not already started
if (session_status() == PHP_SESSION_NONE) {
    session_start();
}

// Debug session data
echo "<h1>Session Debug</h1>";
echo "<pre>";
print_r($_SESSION);
echo "</pre>";

// Debug server variables
echo "<h1>Server Variables</h1>";
echo "<pre>";
print_r($_SERVER);
echo "</pre>";

// Debug included files
echo "<h1>Included Files</h1>";
echo "<pre>";
print_r(get_included_files());
echo "</pre>";
?> 