<?php include 'config.php'; 
if (!isset($_SESSION['user_id'])) header('Location: login.php');
$filters = [];
$where = ["i.status = 'approved'"];
$params = [];

if (!empty($_GET['province_id'])) {
    $where[] = "i.province_id = ?";
    $params[] = $_GET['province_id'];
}
if (!empty($_GET['type'])) {
    $where[] = "JSON_CONTAINS(i.types, ?)";
    $params[] = json_encode($_GET['type']);
}
if (!empty($_GET['date_start']) && !empty($_GET['date_end'])) {
    $where[] = "i.date BETWEEN ? AND ?";
    $params[] = $_GET['date_start'];
    $params[] = $_GET['date_end'];
}
if (!empty($_GET['title'])) {
    $where[] = "i.title LIKE ?";
    $params[] = "%{$_GET['title']}%";
}

$where_clause = $where ? "WHERE " . implode(" AND ", $where) : "";
$stmt = $pdo->prepare("SELECT i.*, p.name as province, m.name as municipality, n.name as neighborhood 
    FROM incidents i 
    JOIN provinces p ON i.province_id = p.id 
    JOIN municipalities m ON i.municipality_id = m.id 
    LEFT JOIN neighborhoods n ON i.neighborhood_id = n.id 
    $where_clause");
$stmt->execute($params);
$incidents = $stmt->fetchAll(PDO::FETCH_ASSOC);
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <title>Lista de Incidencias</title>
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css">
    <link rel="stylesheet" href="css/styles.css">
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
    <h1>Lista de Incidencias</h1>
    <form method="GET" class="form-container">
        <div class="mb-3">
            <label>Provincia</label>
            <select name="province_id" class="form-control">
                <option value="">Todas</option>
                <?php
                $stmt = $pdo->query("SELECT * FROM provinces");
                foreach ($stmt->fetchAll() as $prov) {
                    echo "<option value='{$prov['id']}' " . ($_GET['province_id'] == $prov['id'] ? 'selected' : '') . ">{$prov['name']}</option>";
                }
                ?>
            </select>
        </div>
        <div class="mb-3">
            <label>Tipo</label>
            <select name="type" class="form-control">
                <option value="">Todos</option>
                <?php
                $stmt = $pdo->query("SELECT * FROM incident_types");
                foreach ($stmt->fetchAll() as $type) {
                    echo "<option value='{$type['name']}' " . ($_GET['type'] == $type['name'] ? 'selected' : '') . ">{$type['name']}</option>";
                }
                ?>
            </select>
        </div>
        <div class="mb-3">
            <label>Rango de Fechas</label>
            <input type="date" name="date_start" class="form-control" value="<?php echo $_GET['date_start'] ?? ''; ?>">
            <input type="date" name="date_end" class="form-control" value="<?php echo $_GET['date_end'] ?? ''; ?>">
        </div>
        <div class="mb-3">
            <label>Título</label>
            <input type="text" name="title" class="form-control" value="<?php echo $_GET['title'] ?? ''; ?>">
        </div>
        <button type="submit" class="btn btn-primary">Filtrar</button>
    </form>
    <table class="table table-bordered mt-3">
        <thead>
            <tr>
                <th>Fecha</th>
                <th>Título</th>
                <th>Tipos</th>
                <th>Ubicación</th>
                <th>Acciones</th>
            </tr>
        </thead>
        <tbody>
            <?php foreach ($incidents as $inc): ?>
                <tr>
                    <td><?php echo $inc['date']; ?></td>
                    <td><?php echo $inc['title']; ?></td>
                    <td><?php echo implode(", ", json_decode($inc['types'], true)); ?></td>
                    <td><?php echo "{$inc['province']}, {$inc['municipality']}" . ($inc['neighborhood'] ? ", {$inc['neighborhood']}" : ""); ?></td>
                    <td><a href="incident_details.php?id=<?php echo $inc['id']; ?>" class="btn btn-info">Detalles</a></td>
                </tr>
            <?php endforeach; ?>
        </tbody>
    </table>
    <a href="index.php" class="btn btn-secondary">Volver al Mapa</a>
</body>
</html>