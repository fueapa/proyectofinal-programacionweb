<?php
include 'config.php';
header('Content-Type: application/json');

try {
    $province = trim($_POST['province'] ?? '');
    $municipality = trim($_POST['municipality'] ?? '');
    $neighborhood = trim($_POST['neighborhood'] ?? '');

    $response = ['success' => false];

    // Buscar provincia
    if ($province) {
        $stmt = $pdo->prepare("SELECT id FROM provinces WHERE name LIKE ?");
        $stmt->execute(["%$province%"]);
        $prov = $stmt->fetch(PDO::FETCH_ASSOC);
        if ($prov) {
            $response['success'] = true;
            $response['province_id'] = $prov['id'];

            // Obtener municipios
            $stmt = $pdo->prepare("SELECT id, name FROM municipalities WHERE province_id = ? ORDER BY name");
            $stmt->execute([$prov['id']]);
            $municipalities = $stmt->fetchAll(PDO::FETCH_ASSOC);
            $response['municipalities'] = '';
            foreach ($municipalities as $mun) {
                $response['municipalities'] .= "<option value='{$mun['id']}'>" . htmlspecialchars($mun['name']) . "</option>";
            }

            // Buscar municipio
            if ($municipality) {
                $stmt = $pdo->prepare("SELECT id FROM municipalities WHERE province_id = ? AND name LIKE ?");
                $stmt->execute([$prov['id'], "%$municipality%"]);
                $mun = $stmt->fetch(PDO::FETCH_ASSOC);
                if ($mun) {
                    $response['municipality_id'] = $mun['id'];

                    // Obtener barrios
                    $stmt = $pdo->prepare("SELECT id, name FROM neighborhoods WHERE municipality_id = ? ORDER BY name");
                    $stmt->execute([$mun['id']]);
                    $neighborhoods = $stmt->fetchAll(PDO::FETCH_ASSOC);
                    $response['neighborhoods'] = '';
                    foreach ($neighborhoods as $neigh) {
                        $response['neighborhoods'] .= "<option value='{$neigh['id']}'>" . htmlspecialchars($neigh['name']) . "</option>";
                    }

                    // Buscar barrio
                    if ($neighborhood) {
                        $stmt = $pdo->prepare("SELECT id FROM neighborhoods WHERE municipality_id = ? AND name LIKE ?");
                        $stmt->execute([$mun['id'], "%$neighborhood%"]);
                        $neigh = $stmt->fetch(PDO::FETCH_ASSOC);
                        if ($neigh) {
                            $response['neighborhood_id'] = $neigh['id'];
                        }
                    }
                }
            }
        }
    }

    echo json_encode($response);
} catch (Exception $e) {
    echo json_encode(['success' => false, 'error' => $e->getMessage()]);
}
exit;
?>