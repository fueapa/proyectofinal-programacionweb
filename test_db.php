<?php
include 'config.php';
echo "Conexión exitosa. Sesión: ";
var_dump($_SESSION);
$stmt = $pdo->query("SELECT 1");
var_dump($stmt->fetch());
?>