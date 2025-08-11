<?php
// config.php - database connection (change credentials if needed)
$servername = "localhost";
$username   = "root";
$password   = "";         // XAMPP default: empty. Change if you set a MySQL password.
$dbname     = "product_cart";

$conn = new mysqli($servername, $username, $password, $dbname);

// Check connection
if ($conn->connect_error) {
    die("Connection failed: " . $conn->connect_error);
}
$conn->set_charset("utf8mb4");
?>
