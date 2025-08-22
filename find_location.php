<?php
include 'config.php';
if (!isset($_SESSION['user_id'])) {
    exit;
}

header('Content-Type: application/json');

try {
    $province_name = trim($_POST['province'] ?? '');
    $municipality_name = trim($_POST['municipality'] ?? '');
    $neighborhood_name = trim($_POST['neighborhood'] ?? '');

    $response = ['success' => false, 'province_id' => '', 'municipality_id' => '', 'neighborhood_id' => '', 'municipalities' => '', 'neighborhoods' => ''];

    // Buscar provincia (en provinces o location_aliases)
    if ($province_name) {
        $stmt = $pdo->prepare("
            SELECT id FROM provinces WHERE LOWER(name) LIKE LOWER(?)
            UNION
            SELECT entity_id AS id FROM location_aliases WHERE entity_type = 'province' AND LOWER(alias_name) LIKE LOWER(?)
        ");
        $stmt->execute(["%$province_name%", "%$province_name%"]);
        $province = $stmt->fetch(PDO::FETCH_ASSOC);
        if ($province) {
            $response['province_id'] = $province['id'];
            $response['success'] = true;

            // Cargar municipios de la provincia
            $stmt = $pdo->prepare("SELECT * FROM municipalities WHERE province_id = ? ORDER BY name");
            $stmt->execute([$province['id']]);
            $municipalities = $stmt->fetchAll(PDO::FETCH_ASSOC);
            $municipalities_html = '';
            foreach ($municipalities as $mun) {
                $municipalities_html .= "<option value='{$mun['id']}'>" . htmlspecialchars($mun['name']) . "</option>";
            }
            $response['municipalities'] = $municipalities_html;

            // Buscar municipio (en municipalities o location_aliases)
            if ($municipality_name) {
                $stmt = $pdo->prepare("
                    SELECT id FROM municipalities WHERE province_id = ? AND LOWER(name) LIKE LOWER(?)
                    UNION
                    SELECT entity_id AS id FROM location_aliases WHERE entity_type = 'municipality' AND LOWER(alias_name) LIKE LOWER(?) AND entity_id IN (SELECT id FROM municipalities WHERE province_id = ?)
                ");
                $stmt->execute([$province['id'], "%$municipality_name%", "%$municipality_name%", $province['id']]);
                $municipality = $stmt->fetch(PDO::FETCH_ASSOC);
                if ($municipality) {
                    $response['municipality_id'] = $municipality['id'];

                    // Cargar barrios del municipio
                    $stmt = $pdo->prepare("SELECT * FROM neighborhoods WHERE municipality_id = ? ORDER BY name");
                    $stmt->execute([$municipality['id']]);
                    $neighborhoods = $stmt->fetchAll(PDO::FETCH_ASSOC);
                    $neighborhoods_html = '';
                    foreach ($neighborhoods as $neigh) {
                        $neighborhoods_html .= "<option value='{$neigh['id']}'>" . htmlspecialchars($neigh['name']) . "</option>";
                    }
                    $response['neighborhoods'] = $neighborhoods_html;

                    // Buscar barrio (en neighborhoods o location_aliases)
                    if ($neighborhood_name) {
                        $stmt = $pdo->prepare("
                            SELECT id FROM neighborhoods WHERE municipality_id = ? AND LOWER(name) LIKE LOWER(?)
                            UNION
                            SELECT entity_id AS id FROM location_aliases WHERE entity_type = 'neighborhood' AND LOWER(alias_name) LIKE LOWER(?) AND entity_id IN (SELECT id FROM neighborhoods WHERE municipality_id = ?)
                        ");
                        $stmt->execute([$municipality['id'], "%$neighborhood_name%", "%$neighborhood_name%", $municipality['id']]);
                        $neighborhood = $stmt->fetch(PDO::FETCH_ASSOC);
                        if ($neighborhood) {
                            $response['neighborhood_id'] = $neighborhood['id'];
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