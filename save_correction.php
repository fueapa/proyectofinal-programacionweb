<?php
include 'config.php';
if (!isset($_SESSION['user_id'])) die("No autenticado");

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $incident_id = $_POST['incident_id'];
    $user_id = $_SESSION['user_id'];
    $deaths = $_POST['deaths'] ?: null;
    $injured = $_POST['injured'] ?: null;
    $province_id = $_POST['province_id'] ?: null;
    $municipality_id = $_POST['municipality_id'] ?: null;
    $loss = $_POST['loss'] ?: null;
    $lat = $_POST['lat'] ?: null;
    $lng = $_POST['lng'] ?: null;

    $stmt = $pdo->prepare("INSERT INTO corrections (incident_id, user_id, deaths, injured, province_id, municipality_id, loss, lat, lng) 
        VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)");
    $stmt->execute([$incident_id, $user_id, $deaths, $injured, $province_id, $municipality_id, $loss, $lat, $lng]);

    header('Location: index.php');
}
?>