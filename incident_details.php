<?php
include 'config.php';
if (!isset($_SESSION['user_id'])) header('Location: login.php');
$incident_id = $_GET['id'];
$stmt = $pdo->prepare("SELECT i.*, p.name as province, m.name as municipality, n.name as neighborhood 
    FROM incidents i 
    JOIN provinces p ON i.province_id = p.id 
    JOIN municipalities m ON i.municipality_id = m.id 
    LEFT JOIN neighborhoods n ON i.neighborhood_id = n.id 
    WHERE i.id = ?");
$stmt->execute([$incident_id]);
$inc = $stmt->fetch(PDO::FETCH_ASSOC);
if (!$inc) die("Incidencia no encontrada");
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <title>Detalles de Incidencia</title>
    <link rel="stylesheet" href="https://unpkg.com/leaflet@1.7.1/dist/leaflet.css" />
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css">
    <link rel="stylesheet" href="css/styles.css">
    <script src="https://unpkg.com/leaflet@1.7.1/dist/leaflet.js"></script>
</head>
<body>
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
                <?php if (isset($_SESSION['role']) && $_SESSION['role'] == 'validator'): ?>
                    <li class="nav-item"><a class="nav-link" href="super.php"><i class="fas fa-check-circle"></i> Validador</a></li>
                    <li class="nav-item"><a class="nav-link" href="admin_catalogs.php"><i class="fas fa-cog"></i> Catálogos</a></li>
                <?php endif; ?>
            </ul>
            <?php if (isset($_SESSION['user_id'])): ?>
            <span class="navbar-text">
                <i class="fas fa-user"></i> <?php echo htmlspecialchars($_SESSION['user_id']); ?> (<?php echo htmlspecialchars($_SESSION['role']); ?>)
                <a href="logout.php" class="btn btn-danger ms-2" data-bs-toggle="tooltip" data-bs-tooltip="Cerrar sesión"><i class="fas fa-sign-out-alt"></i> Salir</a>
            </span>
            <?php endif; ?>
        </div>
    </div>
</nav>
    <h1>Detalles de Incidencia: <?php echo $inc['title']; ?></h1>
    <div class="form-container">
        <p><b>Fecha:</b> <?php echo $inc['date']; ?></p>
        <p><b>Tipos:</b> <?php echo implode(", ", json_decode($inc['types'], true)); ?></p>
        <p><b>Descripción:</b> <?php echo $inc['description']; ?></p>
        <p><b>Ubicación:</b> <?php echo "{$inc['province']}, {$inc['municipality']}" . ($inc['neighborhood'] ? ", {$inc['neighborhood']}" : ""); ?></p>
        <p><b>Coordenadas:</b> <?php echo "{$inc['lat']}, {$inc['lng']}"; ?></p>
        <p><b>Muertos:</b> <?php echo $inc['deaths']; ?></p>
        <p><b>Heridos:</b> <?php echo $inc['injured']; ?></p>
        <p><b>Pérdida (RD$):</b> <?php echo $inc['loss']; ?></p>
        <?php if ($inc['social_link']): ?>
            <p><b>Link:</b> <a href="<?php echo $inc['social_link']; ?>" target="_blank">Ver en redes</a></p>
        <?php endif; ?>
        <?php if ($inc['photo']): ?>
            <p><b>Foto:</b><br><img src="uploads/<?php echo $inc['photo']; ?>" width="100%"></p>
        <?php endif; ?>
        <div id="map" style="height: 300px;"></div>
        <h6>Comentarios</h6>
        <?php
        $stmt = $pdo->prepare("SELECT c.*, u.email FROM comments c JOIN users u ON c.user_id = u.id WHERE c.incident_id = ?");
        $stmt->execute([$incident_id]);
        $comments = $stmt->fetchAll(PDO::FETCH_ASSOC);
        foreach ($comments as $comment):
        ?>
            <p><b><?php echo $comment['email']; ?>:</b> <?php echo $comment['comment']; ?> <small>(<?php echo $comment['created_at']; ?>)</small></p>
        <?php endforeach; ?>
        <form action="save_comment.php" method="POST">
            <input type="hidden" name="incident_id" value="<?php echo $incident_id; ?>">
            <textarea name="comment" class="form-control" required></textarea>
            <button type="submit" class="btn btn-primary mt-2">Comentar</button>
        </form>
        <a href="list.php" class="btn btn-secondary mt-3">Volver</a>
    </div>
    <script>
        var map = L.map('map').setView([<?php echo $inc['lat']; ?>, <?php echo $inc['lng']; ?>], 15);
        L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png').addTo(map);
        L.marker([<?php echo $inc['lat']; ?>, <?php echo $inc['lng']; ?>]).addTo(map);
    </script>
</body>
</html>