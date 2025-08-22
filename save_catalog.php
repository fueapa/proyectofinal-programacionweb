<?php
include 'config.php';
if (!isset($_SESSION['user_id']) || $_SESSION['role'] != 'validator') die("No autorizado");

$type = $_POST['type'];
$name = $_POST['name'];

if ($_POST['type'] == 'province') {
    if (isset($_POST['update'])) {
        $stmt = $pdo->prepare("UPDATE provinces SET name = ? WHERE id = ?");
        $stmt->execute([$name, $_POST['id']]);
    } elseif (isset($_POST['delete'])) {
        $stmt = $pdo->prepare("DELETE FROM provinces WHERE id = ?");
        $stmt->execute([$_POST['id']]);
    } else {
        $stmt = $pdo->prepare("INSERT INTO provinces (name) VALUES (?)");
        $stmt->execute([$name]);
    }
} elseif ($_POST['type'] == 'municipality') {
    $province_id = $_POST['province_id'];
    if (isset($_POST['update'])) {
        $stmt = $pdo->prepare("UPDATE municipalities SET name = ?, province_id = ? WHERE id = ?");
        $stmt->execute([$name, $province_id, $_POST['id']]);
    } elseif (isset($_POST['delete'])) {
        $stmt = $pdo->prepare("DELETE FROM municipalities WHERE id = ?");
        $stmt->execute([$_POST['id']]);
    } else {
        $stmt = $pdo->prepare("INSERT INTO municipalities (name, province_id) VALUES (?, ?)");
        $stmt->execute([$name, $province_id]);
    }
} elseif ($_POST['type'] == 'neighborhood') {
    $municipality_id = $_POST['municipality_id'];
    if (isset($_POST['update'])) {
        $stmt = $pdo->prepare("UPDATE neighborhoods SET name = ?, municipality_id = ? WHERE id = ?");
        $stmt->execute([$name, $municipality_id, $_POST['id']]);
    } elseif (isset($_POST['delete'])) {
        $stmt = $pdo->prepare("DELETE FROM neighborhoods WHERE id = ?");
        $stmt->execute([$_POST['id']]);
    } else {
        $stmt = $pdo->prepare("INSERT INTO neighborhoods (name, municipality_id) VALUES (?, ?)");
        $stmt->execute([$name, $municipality_id]);
    }
} elseif ($_POST['type'] == 'incident_type') {
    if (isset($_POST['update'])) {
        $stmt = $pdo->prepare("UPDATE incident_types SET name = ? WHERE id = ?");
        $stmt->execute([$name, $_POST['id']]);
    } elseif (isset($_POST['delete'])) {
        $stmt = $pdo->prepare("DELETE FROM incident_types WHERE id = ?");
        $stmt->execute([$_POST['id']]);
    } else {
        $stmt = $pdo->prepare("INSERT INTO incident_types (name) VALUES (?)");
        $stmt->execute([$name]);
    }
}
header('Location: admin_catalogs.php');
?>