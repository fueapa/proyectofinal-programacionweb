<?php
include 'config.php';
if (!isset($_SESSION['user_id']) || $_SESSION['role'] != 'validator') {
    header('Location: login.php');
    exit;
}

$action = $_POST['action'] ?? '';
$success = '';
$error = '';

try {
    if ($action == 'add_province') {
        $name = trim($_POST['name']);
        if (empty($name)) {
            throw new Exception('El nombre es obligatorio.');
        }
        $stmt = $pdo->prepare("INSERT INTO provinces (name) VALUES (?)");
        $stmt->execute([$name]);
        $success = 'Provincia añadida correctamente.';
    } elseif ($action == 'edit_province') {
        $id = $_POST['id'];
        $name = trim($_POST['name']);
        if (empty($name)) {
            throw new Exception('El nombre es obligatorio.');
        }
        $stmt = $pdo->prepare("UPDATE provinces SET name = ? WHERE id = ?");
        $stmt->execute([$name, $id]);
        $success = 'Provincia actualizada correctamente.';
    } elseif ($action == 'delete_province') {
        $id = $_POST['id'];
        $stmt = $pdo->prepare("DELETE FROM provinces WHERE id = ?");
        $stmt->execute([$id]);
        $success = 'Provincia eliminada correctamente.';
    } elseif ($action == 'add_municipality') {
        $name = trim($_POST['name']);
        $province_id = $_POST['province_id'];
        if (empty($name) || empty($province_id)) {
            throw new Exception('Todos los campos son obligatorios.');
        }
        $stmt = $pdo->prepare("INSERT INTO municipalities (name, province_id) VALUES (?, ?)");
        $stmt->execute([$name, $province_id]);
        $success = 'Municipio añadido correctamente.';
    } elseif ($action == 'edit_municipality') {
        $id = $_POST['id'];
        $name = trim($_POST['name']);
        $province_id = $_POST['province_id'];
        if (empty($name) || empty($province_id)) {
            throw new Exception('Todos los campos son obligatorios.');
        }
        $stmt = $pdo->prepare("UPDATE municipalities SET name = ?, province_id = ? WHERE id = ?");
        $stmt->execute([$name, $province_id, $id]);
        $success = 'Municipio actualizado correctamente.';
    } elseif ($action == 'delete_municipality') {
        $id = $_POST['id'];
        $stmt = $pdo->prepare("DELETE FROM municipalities WHERE id = ?");
        $stmt->execute([$id]);
        $success = 'Municipio eliminado correctamente.';
    } elseif ($action == 'add_neighborhood') {
        $name = trim($_POST['name']);
        $municipality_id = $_POST['municipality_id'];
        if (empty($name) || empty($municipality_id)) {
            throw new Exception('Todos los campos son obligatorios.');
        }
        $stmt = $pdo->prepare("INSERT INTO neighborhoods (name, municipality_id) VALUES (?, ?)");
        $stmt->execute([$name, $municipality_id]);
        $success = 'Barrio añadido correctamente.';
    } elseif ($action == 'edit_neighborhood') {
        $id = $_POST['id'];
        $name = trim($_POST['name']);
        $municipality_id = $_POST['municipality_id'];
        if (empty($name) || empty($municipality_id)) {
            throw new Exception('Todos los campos son obligatorios.');
        }
        $stmt = $pdo->prepare("UPDATE neighborhoods SET name = ?, municipality_id = ? WHERE id = ?");
        $stmt->execute([$name, $municipality_id, $id]);
        $success = 'Barrio actualizado correctamente.';
    } elseif ($action == 'delete_neighborhood') {
        $id = $_POST['id'];
        $stmt = $pdo->prepare("DELETE FROM neighborhoods WHERE id = ?");
        $stmt->execute([$id]);
        $success = 'Barrio eliminado correctamente.';
    } elseif ($action == 'add_type') {
        $name = trim($_POST['name']);
        if (empty($name)) {
            throw new Exception('El nombre es obligatorio.');
        }
        $stmt = $pdo->prepare("INSERT INTO incident_types (name) VALUES (?)");
        $stmt->execute([$name]);
        $success = 'Tipo de incidencia añadido correctamente.';
    } elseif ($action == 'edit_type') {
        $id = $_POST['id'];
        $name = trim($_POST['name']);
        if (empty($name)) {
            throw new Exception('El nombre es obligatorio.');
        }
        $stmt = $pdo->prepare("UPDATE incident_types SET name = ? WHERE id = ?");
        $stmt->execute([$name, $id]);
        $success = 'Tipo de incidencia actualizado correctamente.';
    } elseif ($action == 'delete_type') {
        $id = $_POST['id'];
        $stmt = $pdo->prepare("DELETE FROM incident_types WHERE id = ?");
        $stmt->execute([$id]);
        $success = 'Tipo de incidencia eliminado correctamente.';
    }
} catch (Exception $e) {
    $error = 'Error: ' . $e->getMessage();
}

// Redirigir con mensaje
$_SESSION['success'] = $success;
$_SESSION['error'] = $error;
header('Location: admin_catalogs.php');
exit;
?>