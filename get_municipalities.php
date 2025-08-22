<?php
include 'config.php';

if (!isset($_SESSION['user_id']) || $_SESSION['role'] != 'validator') {
    exit;
    
}


$province_id = $_POST['province_id'] ?? '';
if ($province_id) {
    $stmt = $pdo->prepare("SELECT * FROM municipalities WHERE province_id = ? ORDER BY name");
    $stmt->execute([$province_id]);
    $municipalities = $stmt->fetchAll(PDO::FETCH_ASSOC);
    foreach ($municipalities as $mun) {
        echo "<option value='{$mun['id']}'>" . htmlspecialchars($mun['name']) . "</option>";
    }
}
?>