<?php
session_start();
include("../includes/db.php");
if (!isset($_SESSION['user_id']) || $_SESSION['role'] != 'officer') {
    header("Location: ../login.php"); exit();
}

$id = (int)$_GET['id'];
$stmt = $conn->prepare("UPDATE claims SET status='approved' WHERE claim_id=?");
$stmt->bind_param("i", $id);
$stmt->execute();
$stmt->close();

if ($conn->affected_rows > 0) {
    mysqli_query($conn, "INSERT INTO audit_log (user_id, action, timestamp) VALUES ({$_SESSION['user_id']}, 'CLAIM_APPROVED_ID_$id', NOW())");
}

header("Location: dashboard.php");
?>