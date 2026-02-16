<?php
// START SESSION (OLD PHP SAFE)
if (!isset($_SESSION)) {
    session_start();
}

// DATABASE CONNECTION
$conn = new mysqli("localhost", "root", "", "db_query");

if ($conn->connect_error) {
    die("Connection failed: " . $conn->connect_error);
}
?>