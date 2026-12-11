<?php
$dbname = "portfolio_db";

// Automatically detect Mac (Darwin) vs. Windows
if (PHP_OS_FAMILY === 'Darwin') {
    // Mac MAMP defaults
    $servername = "127.0.0.1";
    $username   = "root";
    $password   = "root";
    $port       = 8889;
} else {
    // Windows XAMPP defaults
    $servername = "localhost";
    $username   = "root";
    $password   = "";
    $port       = 3306;
}
//test
// Create connection
$conn = new mysqli($servername, $username, $password, $dbname, $port);

// Check connection
if ($conn->connect_error) {
    die("Connection failed: " . $conn->connect_error);
}
?>
