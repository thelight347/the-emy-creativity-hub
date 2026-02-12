<?php
// includes/config.php
define('DB_HOST', 'localhost');
define('DB_NAME', 'emy_creativity_hub');
define('DB_USER', 'root'); // Change this
define('DB_PASS', ''); // Change this
define('BASE_URL', 'http://localhost/emy-creativity-hub-backend');

// Enable error reporting for development
error_reporting(E_ALL);
ini_set('display_errors', 1);

session_start();
?>