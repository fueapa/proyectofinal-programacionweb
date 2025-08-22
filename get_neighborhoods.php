<?php
include 'config.php';

if (!isset($_SESSION['user_id'])) {
    exit;
}

$municipality_id = $_POST['municipality_id'] ?? '';
if ($municipality_id) {
    $stmt = $pdo->prepare("SELECT * FROM neighborhoods WHERE municipality_id = ? ORDER BY name");
    $stmt->execute([$municipality_id]);
    $neighborhoods = $stmt->fetchAll(PDO::FETCH_ASSOC);
    foreach ($neighborhoods as $neigh) {
        echo "<option value='{$neigh['id']}'>" . htmlspecialchars($neigh['name']) . "</option>";
    }
}
?>