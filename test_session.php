<?php
include 'config.php';
$_SESSION['test'] = 'Prueba de sesión';
echo 'Sesión iniciada. Valor: ' . $_SESSION['test'];
var_dump($_SESSION);
?>