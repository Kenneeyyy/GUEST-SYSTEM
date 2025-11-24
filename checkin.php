<?php
include('db_connection.php');
if (isset($_GET['id'])) {
    $id = $_GET['id'];

    $query = "UPDATE reservations SET status = 'Checked-in' WHERE id = :id";
    $stmt = $pdo->prepare($query);
    $stmt->bindParam(':id', $id, PDO::PARAM_INT);
    $stmt->execute();

    header("Location: current.php");
    exit();
} else {
    echo "Invalid request.";
}
?>
