<?php
$host = "localhost"; 
$user = "root"; // Default MySQL user in XAMPP
$password = ""; // Default is empty in XAMPP
$database = "barangayArchivingDB"; 

$conn = new mysqli($host, $user, $password, $database);

// Check connection
if ($conn->connect_error) {
    die("Connection failed: " . $conn->connect_error);
}
?>
