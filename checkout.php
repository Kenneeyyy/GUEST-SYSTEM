<?php
session_start();

if (!isset($_SESSION['admin_logged_in'])) {
    header("Location: login.php");
    exit;
}

$id = $_GET['id'] ?? "";
$_SESSION['checkout_message'] = "Guest has been successfully checked-out.";

header("Location: current_guests.php");
exit;
?>
