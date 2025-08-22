<?php
include 'config.php';
if (!isset($_SESSION['user_id']) || $_SESSION['role'] != 'validator') {
    die("No autorizado");
}

if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['validate'])) {
    $incident_id = $_POST['incident_id'];
    $status = $_POST['status'];
    
    // Validar que el status sea permitido
    if (!in_array($status, ['approved', 'pending'])) {
        die("Estado inválido");
    }
    
    try {
        $stmt = $pdo->prepare("UPDATE incidents SET status = ? WHERE id = ?");
        $stmt->execute([$status, $incident_id]);
        header('Location: super.php');
        exit;
    } catch (PDOException $e) {
        die("Error al validar incidencia: " . $e->getMessage());
    }
} else {
    die("Solicitud inválida");
}
?>