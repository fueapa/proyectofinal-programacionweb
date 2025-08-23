<?php
session_start();
include 'config.php';

if (!isset($_SESSION['user_id']) || !in_array($_SESSION['role'], ['reporter', 'validator'])) {
    header('Location: login.php');
    exit;
}

header('Content-Type: application/json');

try {
    $title = trim($_POST['title'] ?? '');
    $description = trim($_POST['description'] ?? '');
    $lat = floatval($_POST['lat'] ?? 0);
    $lng = floatval($_POST['lng'] ?? 0);
    $deaths = intval($_POST['deaths'] ?? 0);
    $injured = intval($_POST['injured'] ?? 0);
    $loss = floatval($_POST['loss'] ?? 0);
    $province_id = intval($_POST['province_id'] ?? 0);
    $municipality_id = intval($_POST['municipality_id'] ?? 0);
    $neighborhood_id = intval($_POST['neighborhood_id'] ?? 0);
    $incident_type = trim($_POST['incident_type'] ?? '');
    $social_link = trim($_POST['social_link'] ?? '');
    $user_id = intval($_SESSION['user_id']);
    $status = $_SESSION['role'] === 'validator' ? 'approved' : 'pending';
    $date = date('Y-m-d'); // Usar la fecha actual

    // Validaciones
    if (empty($title) || empty($description) || !$lat || !$lng || !$province_id || !$municipality_id || empty($incident_type)) {
        throw new Exception('Todos los campos obligatorios deben completarse.');
    }
    if ($deaths < 0) {
        throw new Exception('El número de muertos no puede ser negativo.');
    }
    if ($injured < 0) {
        throw new Exception('El número de heridos no puede ser negativo.');
    }
    if ($loss < 0) {
        throw new Exception('La pérdida estimada no puede ser negativa.');
    }

    // Validar province_id
    $stmt = $pdo->prepare("SELECT COUNT(*) as count FROM provinces WHERE id = ?");
    $stmt->execute([$province_id]);
    if ($stmt->fetch(PDO::FETCH_ASSOC)['count'] == 0) {
        throw new Exception('La provincia seleccionada no es válida.');
    }

    // Validar municipality_id
    $stmt = $pdo->prepare("SELECT COUNT(*) as count FROM municipalities WHERE id = ? AND province_id = ?");
    $stmt->execute([$municipality_id, $province_id]);
    if ($stmt->fetch(PDO::FETCH_ASSOC)['count'] == 0) {
        throw new Exception('El municipio seleccionado no es válido.');
    }

    // Validar neighborhood_id (si se proporciona)
    if ($neighborhood_id) {
        $stmt = $pdo->prepare("SELECT COUNT(*) as count FROM neighborhoods WHERE id = ? AND municipality_id = ?");
        $stmt->execute([$neighborhood_id, $municipality_id]);
        if ($stmt->fetch(PDO::FETCH_ASSOC)['count'] == 0) {
            throw new Exception('El barrio seleccionado no es válido.');
        }
    }

    // Validar incident_type
    $stmt = $pdo->prepare("SELECT id FROM incident_types WHERE name = ?");
    $stmt->execute([$incident_type]);
    $type = $stmt->fetch(PDO::FETCH_ASSOC);
    if (!$type) {
        throw new Exception('El tipo de incidencia seleccionado no es válido.');
    }
    $types_json = json_encode([$type['id']]); // Guardar como JSON

    // Procesar imagen
    $photo = null;
    if (isset($_FILES['image']) && $_FILES['image']['error'] == UPLOAD_ERR_OK) {
        $allowed_types = ['image/jpeg', 'image/png'];
        $max_size = 5 * 1024 * 1024; // 5MB
        if (!in_array($_FILES['image']['type'], $allowed_types)) {
            throw new Exception('Solo se permiten imágenes JPG o PNG.');
        }
        if ($_FILES['image']['size'] > $max_size) {
            throw new Exception('La imagen no puede exceder 5MB.');
        }
        $image_name = uniqid() . '_' . basename($_FILES['image']['name']);
        $photo = 'uploads/' . $image_name;
        if (!move_uploaded_file($_FILES['image']['tmp_name'], $photo)) {
            throw new Exception('Error al subir la imagen.');
        }
    }

    // Insertar incidencia
    $stmt = $pdo->prepare("INSERT INTO incidents (date, title, types, description, province_id, municipality_id, neighborhood_id, lat, lng, deaths, injured, loss, social_link, photo, status, user_id) 
        VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)");
    $stmt->execute([$date, $title, $types_json, $description, $province_id, $municipality_id, $neighborhood_id ?: null, $lat, $lng, $deaths, $injured, $loss, $social_link, $photo, $status, $user_id]);

    $_SESSION['success'] = "Incidencia registrada correctamente con $deaths muertos, $injured heridos y $" . number_format($loss, 2, '.', ',') . " DOP en pérdidas.";
    echo json_encode(['success' => true]);
} catch (Exception $e) {
    $_SESSION['error'] = $e->getMessage();
    echo json_encode(['success' => false, 'error' => $e->getMessage()]);
}
exit;
?>