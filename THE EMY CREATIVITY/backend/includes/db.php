<?php
// Database configuration for InfinityFree
$db_host = "theemycreativityhub.infinityfree.com";  // Get from InfinityFree panel
$db_user = "if0_41025948";      // Your username
$db_pass = "lyte3478";  // From InfinityFree panel
$db_name = "if0_41025948_emy_creativity_hub"; // Your database name

// Create connection
$conn = mysqli_connect($db_host, $db_user, $db_pass, $db_name);

// Check connection
if (!$conn) {
    die("Connection failed: " . mysqli_connect_error());
}