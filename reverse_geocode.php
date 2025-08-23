<?php
header('Content-Type: application/json');

try {
    $lat = floatval($_GET['lat'] ?? 0);
    $lng = floatval($_GET['lon'] ?? 0);

    if (!$lat || !$lng) {
        throw new Exception('Coordenadas inválidas.');
    }

    $url = "https://nominatim.openstreetmap.org/reverse?format=json&lat=$lat&lon=$lng&zoom=18&addressdetails=1";
    $ch = curl_init();
    curl_setopt($ch, CURLOPT_URL, $url);
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
    curl_setopt($ch, CURLOPT_HTTPHEADER, [
        'User-Agent: IncidenciasRD/1.0 (contacto@example.com)'
    ]);
    $response = curl_exec($ch);
    $http_code = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    curl_close($ch);

    if ($http_code !== 200) {
        throw new Exception('Error al contactar Nominatim.');
    }

    $data = json_decode($response, true);
    if (!$data || !isset($data['address'])) {
        throw new Exception('No se encontró la ubicación.');
    }

    $province = $data['address']['state'] ?? $data['address']['county'] ?? '';
    $municipality = $data['address']['city'] ?? $data['address']['town'] ?? $data['address']['municipality'] ?? '';
    $neighborhood = $data['address']['suburb'] ?? $data['address']['neighbourhood'] ?? '';

    echo json_encode([
        'success' => true,
        'province' => $province,
        'municipality' => $municipality,
        'neighborhood' => $neighborhood
    ]);
} catch (Exception $e) {
    echo json_encode([
        'success' => false,
        'error' => $e->getMessage()
    ]);
}
exit;
?>