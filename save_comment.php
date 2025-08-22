<?php
include 'config.php';
if (!isset($_SESSION['user_id'])) die("No autenticado");

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $incident_id = $_POST['incident_id'];
    $comment = $_POST['comment'];
    $user_id = $_SESSION['user_id'];

    $stmt = $pdo->prepare("INSERT INTO comments (incident_id, user_id, comment) VALUES (?, ?, ?)");
    $stmt->execute([$incident_id, $user_id, $comment]);

    header('Location: index.php');
}
?>