<?php
include 'config.php';
if (!isset($_SESSION['user_id'])) {
    header('Location: login.php');
    exit;
}

header('Content-Type: application/json');

try {
    $title = trim($_POST['title'] ?? '');
    $description = trim($_POST['description'] ?? '');
    $latitude = floatval($_POST['latitude'] ?? 0);
    $longitude = floatval($_POST['longitude'] ?? 0);
    $fatalities = intval($_POST['fatalities'] ?? 0);
    $injured = intval($_POST['injured'] ?? 0);
    $neighborhood_id = intval($_POST['neighborhood_id'] ?? 0);
    $incident_type_id = intval($_POST['incident_type_id'] ?? 0);
    $user_id = $_SESSION['user_id'];

    // Validaciones
    if (empty($title) || empty($description) || !$latitude || !$longitude || !$neighborhood_id || !$incident_type_id) {
        throw new Exception('Todos los campos son obligatorios.');
    }
    if ($fatalities < 0) {
        throw new Exception('El número de muertos no puede ser negativo.');
    }
    if ($injured < 0) {
        throw new Exception('El número de heridos no puede ser negativo.');
    }

    // Validar neighborhood_id
    $stmt = $pdo->prepare("SELECT COUNT(*) as count FROM neighborhoods WHERE id = ?");
    $stmt->execute([$neighborhood_id]);
    if ($stmt->fetch(PDO::FETCH_ASSOC)['count'] == 0) {
        throw new Exception('El barrio seleccionado no es válido.');
    }

    // Validar incident_type_id
    $stmt = $pdo->prepare("SELECT COUNT(*) as count FROM incident_types WHERE id = ?");
    $stmt->execute([$incident_type_id]);
    if ($stmt->fetch(PDO::FETCH_ASSOC)['count'] == 0) {
        throw new Exception('El tipo de incidencia seleccionado no es válido.');
    }

    // Procesar imagen
    $image_path = null;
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
        $image_path = 'uploads/' . $image_name;
        if (!move_uploaded_file($_FILES['image']['tmp_name'], $image_path)) {
            throw new Exception('Error al subir la imagen.');
        }
    }

    // Insertar incidencia
    $stmt = $pdo->prepare("INSERT INTO incidents (title, description, latitude, longitude, fatalities, injured, neighborhood_id, incident_type_id, user_id, image_path, created_at) 
        VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, NOW())");
    $stmt->execute([$title, $description, $latitude, $longitude, $fatalities, $injured, $neighborhood_id, $incident_type_id, $user_id, $image_path]);

    $_SESSION['success'] = "Incidencia registrada correctamente con $fatalities muertos y $injured heridos.";
    echo json_encode(['success' => true]);
} catch (Exception $e) {
    $_SESSION['error'] = $e->getMessage();
    echo json_encode(['success' => false, 'error' => $e->getMessage()]);
}
exit;
?>