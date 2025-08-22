<?php
include 'config.php';
if (!isset($_SESSION['user_id']) || $_SESSION['role'] != 'validator') {
    header('Location: login.php');
    exit;
}

// Consultas para estadísticas
// Total de incidencias
$totalStmt = $pdo->query("SELECT COUNT(*) as total FROM incidents");
$total = $totalStmt->fetch(PDO::FETCH_ASSOC)['total'];

// Incidencias pendientes
$pendingStmt = $pdo->query("SELECT COUNT(*) as pending FROM incidents WHERE status = 'pending'");
$pending = $pendingStmt->fetch(PDO::FETCH_ASSOC)['pending'];

// Incidencias aprobadas (últimas 24 horas)
$approvedStmt = $pdo->query("SELECT COUNT(*) as approved FROM incidents WHERE status = 'approved' AND date >= DATE_SUB(CURDATE(), INTERVAL 1 DAY)");
$approved = $approvedStmt->fetch(PDO::FETCH_ASSOC)['approved'];

// Incidencias rechazadas (últimas 24 horas)
$rejectedStmt = $pdo->query("SELECT COUNT(*) as rejected FROM incidents WHERE status = 'rejected' AND date >= DATE_SUB(CURDATE(), INTERVAL 1 DAY)");
$rejected = $rejectedStmt->fetch(PDO::FETCH_ASSOC)['rejected'];

// Incidencias por tipo
$typesStmt = $pdo->query("SELECT types FROM incidents WHERE status = 'approved'");
$typesCount = ['accidente' => 0, 'pelea' => 0, 'robo' => 0, 'desastre' => 0];
while ($row = $typesStmt->fetch(PDO::FETCH_ASSOC)) {
    $types = json_decode($row['types'], true);
    foreach ($types as $type) {
        if (isset($typesCount[$type])) {
            $typesCount[$type]++;
        }
    }
}
$typesLabels = array_keys($typesCount);
$typesData = array_values($typesCount);

// Tendencias por día (últimos 7 días)
$trendsStmt = $pdo->query("SELECT DATE(date) as day, COUNT(*) as count FROM incidents WHERE status = 'approved' AND date >= DATE_SUB(CURDATE(), INTERVAL 7 DAY) GROUP BY DATE(date)");
$trends = $trendsStmt->fetchAll(PDO::FETCH_ASSOC);
$trendLabels = [];
$trendData = [];
foreach ($trends as $trend) {
    $trendLabels[] = date('d/m', strtotime($trend['day']));
    $trendData[] = $trend['count'];
}

// Distribución geográfica (por provincia)
$geoStmt = $pdo->query("SELECT p.name, COUNT(*) as count FROM incidents i JOIN provinces p ON i.province_id = p.id WHERE i.status = 'approved' GROUP BY p.id");
$geoData = $geoStmt->fetchAll(PDO::FETCH_ASSOC);

// Impacto
$impactStmt = $pdo->query("SELECT SUM(deaths) as deaths, SUM(injured) as injured, SUM(loss) as loss FROM incidents WHERE status = 'approved'");
$impact = $impactStmt->fetch(PDO::FETCH_ASSOC);

// Correcciones pendientes
$correctionsStmt = $pdo->query("SELECT COUNT(*) as corrections FROM corrections WHERE status = 'pending'");
$corrections = $correctionsStmt->fetch(PDO::FETCH_ASSOC)['corrections'];
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Panel de Validación - Incidencias</title>
    <link rel="stylesheet" href="https://unpkg.com/leaflet@1.7.1/dist/leaflet.css" />
    <link rel="stylesheet" href="https://unpkg.com/leaflet.markercluster@1.4.1/dist/MarkerCluster.css" />
    <link rel="stylesheet" href="https://unpkg.com/leaflet.markercluster@1.4.1/dist/MarkerCluster.Default.css" />
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link rel="stylesheet" href="css/styles.css">
    <link rel="icon" href="favicon.ico" type="image/x-icon">
    <script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.0/dist/chart.umd.min.js"></script>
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
                    <li class="nav-item"><a class="nav-link" href="index.php"><i class="fas fa-map"></i> Mapa</a></li>
                    <li class="nav-item"><a class="nav-link" href="list.php"><i class="fas fa-list"></i> Lista</a></li>
                    <li class="nav-item"><a class="nav-link" href="register_incident.php"><i class="fas fa-plus"></i> Registrar</a></li>
                    <li class="nav-item"><a class="nav-link active" href="super.php"><i class="fas fa-check-circle"></i> Validador</a></li>
                    <li class="nav-item"><a class="nav-link" href="admin_catalogs.php"><i class="fas fa-cog"></i> Catálogos</a></li>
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
        <h1 class="mt-4"><i class="fas fa-check-circle"></i> Panel de Validación</h1>

        <!-- Estadísticas -->
        <h2 class="mt-5"><i class="fas fa-chart-bar"></i> Estadísticas</h2>
        <div class="row g-4 mb-5">
            <!-- Contadores -->
            <div class="col-md-3">
                <div class="card text-center form-container">
                    <div class="card-body">
                        <h5 class="card-title"><i class="fas fa-list-alt"></i> Total Incidencias</h5>
                        <h3 class="text-primary count-up" data-target="<?php echo $total; ?>">0</h3>
                    </div>
                </div>
            </div>
            <div class="col-md-3">
                <div class="card text-center form-container">
                    <div class="card-body">
                        <h5 class="card-title"><i class="fas fa-hourglass-half"></i> Pendientes</h5>
                        <h3 class="text-warning count-up" data-target="<?php echo $pending; ?>">0</h3>
                    </div>
                </div>
            </div>
            <div class="col-md-3">
                <div class="card text-center form-container">
                    <div class="card-body">
                        <h5 class="card-title"><i class="fas fa-check"></i> Aprobadas (24h)</h5>
                        <h3 class="text-success count-up" data-target="<?php echo $approved; ?>">0</h3>
                    </div>
                </div>
            </div>
            <div class="col-md-3">
                <div class="card text-center form-container">
                    <div class="card-body">
                        <h5 class="card-title"><i class="fas fa-times"></i> Rechazadas (24h)</h5>
                        <h3 class="text-danger count-up" data-target="<?php echo $rejected; ?>">0</h3>
                    </div>
                </div>
            </div>
        </div>

        <!-- Graficos -->
        <div class="row g-4 mb-5">
            <!-- Gráfico de barras (por tipo) -->
            <div class="col-md-6">
                <div class="card form-container">
                    <div class="card-body">
                        <h5 class="card-title"><i class="fas fa-chart-bar"></i> Incidencias por Tipo</h5>
                        <canvas id="typeChart"></canvas>
                    </div>
                </div>
            </div>
            <!-- graico de lineas (tendencias) -->
            <div class="col-md-6">
                <div class="card form-container">
                    <div class="card-body">
                        <h5 class="card-title"><i class="fas fa-chart-line"></i> Tendencias (Últimos 7 Días)</h5>
                        <canvas id="trendChart"></canvas>
                    </div>
                </div>
            </div>
        </div>

        <!-- Impacto -->
        <div class="row g-4 mb-5">
            <div class="col-md-4">
                <div class="card text-center form-container">
                    <div class="card-body">
                        <h5 class="card-title"><i class="fas fa-skull"></i> Muertos</h5>
                        <h3 class="text-danger count-up" data-target="<?php echo $impact['deaths'] ?? 0; ?>">0</h3>
                    </div>
                </div>
            </div>
            <div class="col-md-4">
                <div class="card text-center form-container">
                    <div class="card-body">
                        <h5 class="card-title"><i class="fas fa-ambulance"></i> Heridos</h5>
                        <h3 class="text-warning count-up" data-target="<?php echo $impact['injured'] ?? 0; ?>">0</h3>
                    </div>
                </div>
            </div>
            <div class="col-md-4">
                <div class="card text-center form-container">
                    <div class="card-body">
                        <h5 class="card-title"><i class="fas fa-money-bill"></i> Pérdidas (RD$)</h5>
                        <h3 class="text-primary count-up" data-target="<?php echo $impact['loss'] ?? 0; ?>">0</h3>
                    </div>
                </div>
            </div>
        </div>

        <!-- Distribución Geográfica -->
        <h3 class="mt-4"><i class="fas fa-map-marker-alt"></i> Distribución por Provincia</h3>
        <div class="table-responsive form-container mb-5">
            <table class="table table-striped">
                <thead>
                    <tr>
                        <th>Provincia</th>
                        <th>Cantidad</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($geoData as $geo): ?>
                        <tr>
                            <td><?php echo htmlspecialchars($geo['name']); ?></td>
                            <td><?php echo htmlspecialchars($geo['count']); ?></td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>

        <!-- Mapa pequeño (opcional) -->
        <h3 class="mt-4"><i class="fas fa-map"></i> Mapa de Incidencias Aprobadas</h3>
        <div id="map-container">
            <div id="stats-map" style="height: 300px;"></div>
            <div class="loader" id="map-loader"></div>
        </div>

        <!-- Incidencias Pendientes (sección existente) -->
        <h2 class="mt-5"><i class="fas fa-hourglass-half"></i> Incidencias Pendientes</h2>
        <div class="table-responsive form-container">
            <table class="table table-striped">
                <thead>
                    <tr>
                        <th>Título</th>
                        <th>Fecha</th>
                        <th>Tipos</th>
                        <th>Ubicación</th>
                        <th>Acciones</th>
                    </tr>
                </thead>
                <tbody>
                    <?php
                    $stmt = $pdo->query("SELECT i.*, p.name as province, m.name as municipality, n.name as neighborhood 
                        FROM incidents i 
                        JOIN provinces p ON i.province_id = p.id 
                        JOIN municipalities m ON i.municipality_id = m.id 
                        LEFT JOIN neighborhoods n ON i.neighborhood_id = n.id 
                        WHERE i.status = 'pending'");
                    while ($inc = $stmt->fetch(PDO::FETCH_ASSOC)):
                        $types = json_decode($inc['types'], true);
                        $types_str = implode(", ", $types);
                    ?>
                        <tr>
                            <td><?php echo htmlspecialchars($inc['title']); ?></td>
                            <td><?php echo htmlspecialchars($inc['date']); ?></td>
                            <td><?php echo htmlspecialchars($types_str); ?></td>
                            <td><?php echo htmlspecialchars("{$inc['province']}, {$inc['municipality']}" . ($inc['neighborhood'] ? ", {$inc['neighborhood']}" : "")); ?></td>
                            <td>
                                <a href="#" class="btn btn-primary btn-sm" data-bs-toggle="modal" data-bs-target="#modal<?php echo $inc['id']; ?>"><i class="fas fa-eye"></i> Ver</a>
                                <form action="validate_incident.php" method="POST" style="display:inline;">
                                    <input type="hidden" name="incident_id" value="<?php echo $inc['id']; ?>">
                                    <button type="submit" name="action" value="approve" class="btn btn-success btn-sm" data-bs-toggle="tooltip" data-bs-tooltip="Aprobar"><i class="fas fa-check"></i></button>
                                    <button type="submit" name="action" value="reject" class="btn btn-danger btn-sm" data-bs-toggle="tooltip" data-bs-tooltip="Rechazar"><i class="fas fa-times"></i></button>
                                </form>
                            </td>
                        </tr>
                    <?php endwhile; ?>
                </tbody>
            </table>
        </div>

        <!-- Formulario de Fusión (sección existente) -->
        <h2 class="mt-5"><i class="fas fa-compress-alt"></i> Fusionar Incidencias</h2>
        <form action="merge_incidents.php" method="POST" class="form-container">
            <div class="mb-3">
                <label class="form-label"><i class="fas fa-list"></i> Incidencia Principal</label>
                <select name="main_incident" class="form-control" required>
                    <?php
                    $stmt = $pdo->query("SELECT id, title FROM incidents WHERE status = 'approved'");
                    while ($inc = $stmt->fetch(PDO::FETCH_ASSOC)) {
                        echo "<option value='{$inc['id']}'>" . htmlspecialchars($inc['title']) . "</option>";
                    }
                    ?>
                </select>
            </div>
            <div class="mb-3">
                <label class="form-label"><i class="fas fa-list"></i> Incidencias a Fusionar</label>
                <select name="incidents_to_merge[]" class="form-control" multiple required>
                    <?php
                    $stmt = $pdo->query("SELECT id, title FROM incidents WHERE status = 'approved'");
                    while ($inc = $stmt->fetch(PDO::FETCH_ASSOC)) {
                        echo "<option value='{$inc['id']}'>" . htmlspecialchars($inc['title']) . "</option>";
                    }
                    ?>
                </select>
            </div>
            <button type="submit" class="btn btn-warning" data-bs-toggle="tooltip" data-bs-tooltip="Fusionar incidencias"><i class="fas fa-compress-alt"></i> Fusionar</button>
        </form>

        <!-- Modales para Detalles -->
        <?php
        $stmt = $pdo->query("SELECT i.*, p.name as province, m.name as municipality, n.name as neighborhood 
            FROM incidents i 
            JOIN provinces p ON i.province_id = p.id 
            JOIN municipalities m ON i.municipality_id = m.id 
            LEFT JOIN neighborhoods n ON i.neighborhood_id = n.id 
            WHERE i.status = 'pending'");
        while ($inc = $stmt->fetch(PDO::FETCH_ASSOC)):
            $types = json_decode($inc['types'], true);
            $types_str = implode(", ", $types);
        ?>
            <div class="modal fade" id="modal<?php echo $inc['id']; ?>" tabindex="-1">
                <div class="modal-dialog modal-lg">
                    <div class="modal-content">
                        <div class="modal-header">
                            <h5 class="modal-title"><i class="fas fa-info-circle"></i> <?php echo htmlspecialchars($inc['title']); ?></h5>
                            <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                        </div>
                        <div class="modal-body">
                            <p><b><i class="fas fa-calendar"></i> Fecha:</b> <?php echo htmlspecialchars($inc['date']); ?></p>
                            <p><b><i class="fas fa-list"></i> Tipos:</b> <?php echo htmlspecialchars($types_str); ?></p>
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
                                <p><b><i class="fas fa-image"></i> Foto:</b><br><img src="Uploads/<?php echo htmlspecialchars($inc['photo']); ?>" class="incident-img"></p>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>
            </div>
        <?php endwhile; ?>
    </div>

    <script>
        // Inicializar tooltips
        var tooltipTriggerList = [].slice.call(document.querySelectorAll('[data-bs-toggle="tooltip"]'));
        tooltipTriggerList.forEach(function (tooltipTriggerEl) {
            new bootstrap.Tooltip(tooltipTriggerEl);
        });

        // Animación de contadores
        document.querySelectorAll('.count-up').forEach(function(el) {
            var target = parseInt(el.getAttribute('data-target'));
            var current = 0;
            var increment = Math.ceil(target / 50);
            var interval = setInterval(function() {
                current += increment;
                if (current >= target) {
                    current = target;
                    clearInterval(interval);
                }
                el.textContent = current;
            }, 20);
        });

        // Grafico de barras (por tipo)
        var typeChart = new Chart(document.getElementById('typeChart'), {
            type: 'bar',
            data: {
                labels: <?php echo json_encode($typesLabels); ?>,
                datasets: [{
                    label: 'Incidencias por Tipo',
                    data: <?php echo json_encode($typesData); ?>,
                    backgroundColor: ['#e74c3c', '#f39c12', '#8e44ad', '#2c3e50'],
                    borderColor: ['#c0392b', '#e67e22', '#9b59b6', '#34495e'],
                    borderWidth: 1
                }]
            },
            options: {
                scales: { y: { beginAtZero: true } },
                animation: { duration: 1200, easing: 'easeInOutQuad' },
                plugins: {
                    tooltip: {
                        backgroundColor: 'rgba(0, 48, 135, 0.8)',
                        borderColor: '#3498db',
                        borderWidth: 1,
                        bodyFont: { family: 'Poppins' }
                    }
                }
            }
        });

        // Grafico de líneas (tendencias)
        var trendChart = new Chart(document.getElementById('trendChart'), {
            type: 'line',
            data: {
                labels: <?php echo json_encode($trendLabels); ?>,
                datasets: [{
                    label: 'Incidencias por Día',
                    data: <?php echo json_encode($trendData); ?>,
                    borderColor: '#3498db',
                    backgroundColor: 'rgba(52, 152, 219, 0.2)',
                    fill: true,
                    tension: 0.4
                }]
            },
            options: {
                scales: { y: { beginAtZero: true } },
                animation: { duration: 1200, easing: 'easeInOutQuad' },
                plugins: {
                    tooltip: {
                        backgroundColor: 'rgba(0, 48, 135, 0.8)',
                        borderColor: '#3498db',
                        borderWidth: 1,
                        bodyFont: { family: 'Poppins' }
                    }
                }
            }
        });

        // Mapa pequeño
        var statsMap = L.map('stats-map').setView([18.486058, -69.931212], 8);
        L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
            attribution: '© OpenStreetMap contributors'
        }).addTo(statsMap);
        var statsMarkers = L.markerClusterGroup({
            iconCreateFunction: function(cluster) {
                return L.divIcon({
                    html: '<div class="marker-cluster-custom">' + cluster.getChildCount() + '</div>',
                    className: 'marker-cluster-custom',
                    iconSize: L.point(40, 40)
                });
            }
        });

        var icons = {
            'accidente': L.divIcon({
                html: '<i class="fas fa-car-crash" style="color: #e74c3c; font-size: 20px; background: rgba(255, 255, 255, 0.8); border-radius: 50%; padding: 6px;"></i>',
                iconSize: [30, 30],
                className: 'custom-icon'
            }),
            'pelea': L.divIcon({
                html: '<i class="fas fa-fist-raised" style="color: #f39c12; font-size: 20px; background: rgba(255, 255, 255, 0.8); border-radius: 50%; padding: 6px;"></i>',
                iconSize: [30, 30],
                className: 'custom-icon'
            }),
            'robo': L.divIcon({
                html: '<i class="fas fa-mask" style="color: #8e44ad; font-size: 20px; background: rgba(255, 255, 255, 0.8); border-radius: 50%; padding: 6px;"></i>',
                iconSize: [30, 30],
                className: 'custom-icon'
            }),
            'desastre': L.divIcon({
                html: '<i class="fas fa-exclamation-triangle" style="color: #2c3e50; font-size: 20px; background: rgba(255, 255, 255, 0.8); border: 2px solid #e74c3c; border-radius: 50%; padding: 6px;"></i>',
                iconSize: [30, 30],
                className: 'custom-icon'
            })
        };

        // Mostrar loader
        document.getElementById('map-loader').style.display = 'block';

        // Cargar marcadores
        <?php
        $stmt = $pdo->query("SELECT i.*, p.name as province, m.name as municipality, n.name as neighborhood 
            FROM incidents i 
            JOIN provinces p ON i.province_id = p.id 
            JOIN municipalities m ON i.municipality_id = m.id 
            LEFT JOIN neighborhoods n ON i.neighborhood_id = n.id 
            WHERE i.status = 'approved'");
        while ($inc = $stmt->fetch(PDO::FETCH_ASSOC)) {
            $types = json_decode($inc['types'], true);
            $types_str = implode(", ", $types);
            $icon = $types[0] ?? 'default';
            $title = htmlspecialchars($inc['title'], ENT_QUOTES, 'UTF-8');
            echo "var marker = L.marker([{$inc['lat']}, {$inc['lng']}], {icon: icons['{$icon}'] || L.Icon.Default}).bindPopup('<b>{$title}</b><br>Tipos: {$types_str}');";
            echo "marker.on('add', function() { this._icon.classList.add('custom-icon'); });";
            echo "statsMarkers.addLayer(marker);";
        }
        ?>
        statsMap.addLayer(statsMarkers);

        // Ocultar loader
        statsMap.whenReady(function() {
            document.getElementById('map-loader').style.display = 'none';
        });
    </script>
</body>
</html>