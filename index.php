<?php include 'config.php'; 
if (!isset($_SESSION['user_id'])) header('Location: login.php');
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Incidencias - Mapa</title>
    <link rel="stylesheet" href="https://unpkg.com/leaflet@1.7.1/dist/leaflet.css" />
    <link rel="stylesheet" href="https://unpkg.com/leaflet.markercluster@1.4.1/dist/MarkerCluster.css" />
    <link rel="stylesheet" href="https://unpkg.com/leaflet.markercluster@1.4.1/dist/MarkerCluster.Default.css" />
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link rel="stylesheet" href="css/styles.css">
    <link rel="icon" href="favicon.ico" type="image/x-icon">
    <script src="https://unpkg.com/leaflet@1.7.1/dist/leaflet.js"></script>
    <script src="https://unpkg.com/leaflet.markercluster@1.4.1/dist/leaflet.markercluster.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</head>
<body>
    <!-- Navbar -->
    <nav class="navbar navbar-expand-lg navbar-dark fixed-top" style="background: linear-gradient(to right, #003087, #3498db);">
        <div class="container-fluid">
            <a class="navbar-brand" href="index.php"><i class="fas fa-map-marked-alt"></i> Incidencias RD</a>
            <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#navbarNav">
                <span class="navbar-toggler-icon"></span>
            </button>
            <div class="collapse navbar-collapse" id="navbarNav">
                <ul class="navbar-nav me-auto">
                    <li class="nav-item"><a class="nav-link active" href="index.php"><i class="fas fa-map"></i> Mapa</a></li>
                    <li class="nav-item"><a class="nav-link" href="list.php"><i class="fas fa-list"></i> Lista</a></li>
                    <li class="nav-item"><a class="nav-link" href="register_incident.php"><i class="fas fa-plus"></i> Registrar</a></li>
                    <?php if ($_SESSION['role'] == 'validator'): ?>
                        <li class="nav-item"><a class="nav-link" href="super.php"><i class="fas fa-check-circle"></i> Validador</a></li>
                        <li class="nav-item"><a class="nav-link" href="admin_catalogs.php"><i class="fas fa-cog"></i> Catálogos</a></li>
                    <?php endif; ?>
                </ul>
                <span class="navbar-text">
                    <i class="fas fa-user"></i> <?php echo htmlspecialchars($_SESSION['user_id']); ?> (<?php echo htmlspecialchars($_SESSION['role']); ?>)
                    <a href="logout.php" class="btn btn-danger ms-2" data-bs-toggle="tooltip" data-bs-tooltip="Cerrar sesión"><i class="fas fa-sign-out-alt"></i> Salir</a>
                </span>
            </div>
        </div>
    </nav>

    <!-- Contenido principal -->
    <div class="container fade-in">
        <h1 class="mt-4"><i class="fas fa-map-marked-alt"></i> Mapa de Incidencias (Últimas 24 horas)</h1>
        <div class="d-flex flex-wrap gap-3 mb-4">
            <a href="register_incident.php" class="btn btn-success" data-bs-toggle="tooltip" data-bs-tooltip="Registrar nueva incidencia"><i class="fas fa-plus"></i> Registrar</a>
            <a href="list.php" class="btn btn-primary" data-bs-toggle="tooltip" data-bs-tooltip="Ver incidencias en lista"><i class="fas fa-list"></i> Lista</a>
            <?php if ($_SESSION['role'] == 'validator'): ?>
                <a href="super.php" class="btn btn-warning" data-bs-toggle="tooltip" data-bs-tooltip="Panel de validación"><i class="fas fa-check-circle"></i> Validador</a>
                <a href="admin_catalogs.php" class="btn btn-info" data-bs-toggle="tooltip" data-bs-tooltip="Gestionar catálogos"><i class="fas fa-cog"></i> Catálogos</a>
            <?php endif; ?>
        </div>
        <div id="map-container">
            <div id="map"></div>
            <div class="loader" id="map-loader"></div>
        </div>
    </div>

    <script>
        
        var tooltipTriggerList = [].slice.call(document.querySelectorAll('[data-bs-toggle="tooltip"]'));
        tooltipTriggerList.forEach(function (tooltipTriggerEl) {
            new bootstrap.Tooltip(tooltipTriggerEl);
        });

        // Inicializar mapa
        var map = L.map('map').setView([18.486058, -69.931212], 8);
        L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
            attribution: '© OpenStreetMap contributors'
        }).addTo(map);
        var markers = L.markerClusterGroup({
            iconCreateFunction: function(cluster) {
                return L.divIcon({
                    html: '<div class="marker-cluster-custom">' + cluster.getChildCount() + '</div>',
                    className: 'marker-cluster-custom',
                    iconSize: L.point(40, 40)
                });
            }
        });

        // Íconos personalizados por tipo de incidencia
        var icons = {
            'accidente': L.divIcon({
                html: '<i class="fas fa-car-crash" style="color: #e74c3c; font-size: 24px; background: rgba(255, 255, 255, 0.8); border-radius: 50%; padding: 8px;"></i>',
                iconSize: [40, 40],
                className: 'custom-icon'
            }),
            'pelea': L.divIcon({
                html: '<i class="fas fa-fist-raised" style="color: #f39c12; font-size: 24px; background: rgba(255, 255, 255, 0.8); border-radius: 50%; padding: 8px;"></i>',
                iconSize: [40, 40],
                className: 'custom-icon'
            }),
            'robo': L.divIcon({
                html: '<i class="fas fa-mask" style="color: #8e44ad; font-size: 24px; background: rgba(255, 255, 255, 0.8); border-radius: 50%; padding: 8px;"></i>',
                iconSize: [40, 40],
                className: 'custom-icon'
            }),
            'desastre': L.divIcon({
                html: '<i class="fas fa-exclamation-triangle" style="color: #2c3e50; font-size: 24px; background: rgba(255, 255, 255, 0.8); border: 2px solid #e74c3c; border-radius: 50%; padding: 8px;"></i>',
                iconSize: [40, 40],
                className: 'custom-icon'
            })
        };

        // Mostrar loader
        document.getElementById('map-loader').style.display = 'block';

        // Cargar marcadores
        <?php
        $stmt = $pdo->prepare("SELECT i.*, p.name as province, m.name as municipality, n.name as neighborhood 
            FROM incidents i 
            JOIN provinces p ON i.province_id = p.id 
            JOIN municipalities m ON i.municipality_id = m.id 
            LEFT JOIN neighborhoods n ON i.neighborhood_id = n.id 
            WHERE i.status = 'approved' AND i.date >= DATE_SUB(CURDATE(), INTERVAL 1 DAY)");
        $stmt->execute();
        $incidents = $stmt->fetchAll(PDO::FETCH_ASSOC);
        foreach ($incidents as $inc) {
            $types = json_decode($inc['types'], true);
            $types_str = implode(", ", $types);
            $icon = $types[0] ?? 'default'; // Usar el primer tipo para el ícono
            $title = htmlspecialchars($inc['title'], ENT_QUOTES, 'UTF-8');
            echo "var marker = L.marker([{$inc['lat']}, {$inc['lng']}], {icon: icons['{$icon}'] || L.Icon.Default}).bindPopup('<b>{$title}</b><br>Tipos: {$types_str}<br><a href=\"#\" data-bs-toggle=\"modal\" data-bs-target=\"#modal{$inc['id']}\" data-bs-tooltip=\"Ver detalles\">Detalles</a>');";
            echo "marker.on('add', function() { this._icon.classList.add('custom-icon'); });";
            echo "markers.addLayer(marker);";
        }
        ?>
        map.addLayer(markers);

        // Ocultar loader cuando el mapa esté listo
        map.whenReady(function() {
            document.getElementById('map-loader').style.display = 'none';
        });

        // Cambiar borde del mapa segun el zoom
        map.on('zoomend', function() {
            var zoom = map.getZoom();
            var mapContainer = document.getElementById('map');
            if (zoom > 10) {
                mapContainer.classList.add('zoom-in');
            } else {
                mapContainer.classList.remove('zoom-in');
            }
        });

        <?php foreach ($incidents as $inc): ?>
        <div class="modal fade" id="modal<?php echo $inc['id']; ?>" tabindex="-1">
            <div class="modal-dialog modal-lg">
                <div class="modal-content">
                    <div class="modal-header">
                        <h5 class="modal-title"><i class="fas fa-info-circle"></i> <?php echo htmlspecialchars($inc['title']); ?></h5>
                        <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                    </div>
                    <div class="modal-body">
                        <p><b><i class="fas fa-calendar"></i> Fecha:</b> <?php echo htmlspecialchars($inc['date']); ?></p>
                        <p><b><i class="fas fa-list"></i> Tipos:</b> <?php echo htmlspecialchars(implode(", ", json_decode($inc['types'], true))); ?></p>
                        <p><b><i class="fas fa-comment"></i> Descripción:</b> <?php echo htmlspecialchars($inc['description']); ?></p>
                        <p><b><i class="fas fa-map-marker-alt"></i> Ubicación:</b> <?php echo htmlspecialchars("{$inc['province']}, {$inc['municipality']}" . ($inc['neighborhood'] ? ", {$inc['neighborhood']}" : "")); ?></p>
                        <p><b><i class="fas fa-globe"></i> Coordenadas:</b> <?php echo htmlspecialchars("{$inc['lat']}, {$inc['lng']}"); ?></p>
                        <p><b><i class="fas fa-skull"></i> Muertos:</b> <?php echo htmlspecialchars($inc['deaths']); ?></p>
                        <p><b><i class="fas fa-ambulance"></i> Heridos:</b> <?php echo htmlspecialchars($inc['injured']); ?></p>
                        <p><b><i class="fas fa-money-bill"></i> Pérdida (RD$):</b> <?php echo number_format($inc['loss'], 2); ?></p>
                        <?php if ($inc['social_link']): ?>
                            <p><b><i class="fas fa-link"></i> Link:</b> <a href="<?php echo htmlspecialchars($inc['social_link']); ?>" target="_blank" class="text-primary">Ver en redes</a></p>
                        <?php endif; ?>
                        <?php if ($inc['photo']): ?>
                            <p><b><i class="fas fa-image"></i> Foto:</b><br><img src="uploads/<?php echo htmlspecialchars($inc['photo']); ?>" class="incident-img"></p>
                        <?php endif; ?>
                        <h6 class="mt-4"><i class="fas fa-comments"></i> Comentarios</h6>
                        <?php
                        $stmt = $pdo->prepare("SELECT c.*, u.email FROM comments c JOIN users u ON c.user_id = u.id WHERE c.incident_id = ?");
                        $stmt->execute([$inc['id']]);
                        $comments = $stmt->fetchAll(PDO::FETCH_ASSOC);
                        foreach ($comments as $comment):
                        ?>
                            <div class="comment-highlight mb-3">
                                <p><b><?php echo htmlspecialchars($comment['email']); ?>:</b> <?php echo htmlspecialchars($comment['comment']); ?> <small class="text-muted">(<?php echo htmlspecialchars($comment['created_at']); ?>)</small></p>
                            </div>
                        <?php endforeach; ?>
                        <form action="save_comment.php" method="POST" class="mt-4">
                            <input type="hidden" name="incident_id" value="<?php echo $inc['id']; ?>">
                            <div class="input-group mb-3">
                                <span class="input-group-text"><i class="fas fa-comment-dots"></i></span>
                                <textarea name="comment" class="form-control" required placeholder="Escribe un comentario"></textarea>
                            </div>
                            <button type="submit" class="btn btn-success" data-bs-toggle="tooltip" data-bs-tooltip="Enviar comentario"><i class="fas fa-paper-plane"></i> Comentar</button>
                        </form>
                        <h6 class="mt-4"><i class="fas fa-edit"></i> Sugerir Corrección</h6>
                        <form action="save_correction.php" method="POST" class="form-container">
                            <input type="hidden" name="incident_id" value="<?php echo $inc['id']; ?>">
                            <div class="mb-3">
                                <label class="form-label"><i class="fas fa-skull"></i> Muertos</label>
                                <input type="number" name="deaths" class="form-control" placeholder="Número de muertos">
                            </div>
                            <div class="mb-3">
                                <label class="form-label"><i class="fas fa-ambulance"></i> Heridos</label>
                                <input type="number" name="injured" class="form-control" placeholder="Número de heridos">
                            </div>
                            <div class="mb-3">
                                <label class="form-label"><i class="fas fa-map-marker-alt"></i> Provincia</label>
                                <select name="province_id" class="form-control">
                                    <?php
                                    $stmt = $pdo->query("SELECT * FROM provinces");
                                    foreach ($stmt->fetchAll() as $prov) {
                                        echo "<option value='{$prov['id']}'>" . htmlspecialchars($prov['name']) . "</option>";
                                    }
                                    ?>
                                </select>
                            </div>
                            <div class="mb-3">
                                <label class="form-label"><i class="fas fa-globe"></i> Coordenadas (Lat, Lng)</label>
                                <div class="input-group">
                                    <input type="text" name="lat" class="form-control" placeholder="Latitud">
                                    <input type="text" name="lng" class="form-control" placeholder="Longitud">
                                </div>
                            </div>
                            <button type="submit" class="btn btn-warning" data-bs-toggle="tooltip" data-bs-tooltip="Sugerir corrección"><i class="fas fa-edit"></i> Sugerir</button>
                        </form>
                    </div>
                </div>
            </div>
        </div>
        <?php endforeach; ?>
    </script>
</body>
</html>