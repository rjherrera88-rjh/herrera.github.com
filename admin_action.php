<?php
session_start();

$conn = new mysqli("localhost", "root", "", "db_query");

if ($conn->connect_error) {
    die("Connection failed: " . $conn->connect_error);
}
?>
<?php
include "db.php";

$id = $_GET['id'];
$action = $_GET['action'];

$status = ($action == "approve") ? "APPROVED" : "REJECTED";

$conn->query("UPDATE transaction SET status='$status', verified_at=NOW() WHERE id=$id");

header("Location: admin_dashboard.php");
