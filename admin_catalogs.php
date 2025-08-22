<?php
include 'config.php';
if (!isset($_SESSION['user_id']) || $_SESSION['role'] != 'validator') {
    header('Location: login.php');
    exit;
}

// Obtener conteo de registros para contadores
$provCountStmt = $pdo->query("SELECT COUNT(*) as count FROM provinces");
$provCount = $provCountStmt->fetch(PDO::FETCH_ASSOC)['count'];

$munCountStmt = $pdo->query("SELECT COUNT(*) as count FROM municipalities");
$munCount = $munCountStmt->fetch(PDO::FETCH_ASSOC)['count'];

$neighCountStmt = $pdo->query("SELECT COUNT(*) as count FROM neighborhoods");
$neighCount = $neighCountStmt->fetch(PDO::FETCH_ASSOC)['count'];

$typeCountStmt = $pdo->query("SELECT COUNT(*) as count FROM incident_types");
$typeCount = $typeCountStmt->fetch(PDO::FETCH_ASSOC)['count'];
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Gestión de Catálogos - Incidencias</title>
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link rel="stylesheet" href="css/styles.css">
    <link rel="icon" href="favicon.ico" type="image/x-icon">
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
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
                    <li class="nav-item"><a class="nav-link" href="super.php"><i class="fas fa-check-circle"></i> Validador</a></li>
                    <li class="nav-item"><a class="nav-link active" href="admin_catalogs.php"><i class="fas fa-cog"></i> Catálogos</a></li>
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
        <h1 class="mt-4"><i class="fas fa-cog"></i> Gestión de Catálogos</h1>
         
        <?php if (isset($_SESSION['success']) && $_SESSION['success']): ?>
    <div class="alert alert-success alert-dismissible fade show" role="alert">
        <i class="fas fa-check-circle"></i> <?php echo htmlspecialchars($_SESSION['success']); ?>
        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
    </div>
    <?php unset($_SESSION['success']); ?>
<?php endif; ?>
<?php if (isset($_SESSION['error']) && $_SESSION['error']): ?>
    <div class="alert alert-danger alert-dismissible fade show" role="alert">
        <i class="fas fa-exclamation-circle"></i> <?php echo htmlspecialchars($_SESSION['error']); ?>
        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
    </div>
    <?php unset($_SESSION['error']); ?>
<?php endif; ?>

        <!-- Contadores -->
        <div class="row g-4 mb-5">
            <div class="col-md-3">
                <div class="card text-center form-container">
                    <div class="card-body">
                        <h5 class="card-title"><i class="fas fa-map-marker-alt"></i> Provincias</h5>
                        <h3 class="text-primary count-up" data-target="<?php echo $provCount; ?>">0</h3>
                    </div>
                </div>
            </div>
            <div class="col-md-3">
                <div class="card text-center form-container">
                    <div class="card-body">
                        <h5 class="card-title"><i class="fas fa-city"></i> Municipios</h5>
                        <h3 class="text-primary count-up" data-target="<?php echo $munCount; ?>">0</h3>
                    </div>
                </div>
            </div>
            <div class="col-md-3">
                <div class="card text-center form-container">
                    <div class="card-body">
                        <h5 class="card-title"><i class="fas fa-home"></i> Barrios</h5>
                        <h3 class="text-primary count-up" data-target="<?php echo $neighCount; ?>">0</h3>
                    </div>
                </div>
            </div>
            <div class="col-md-3">
                <div class="card text-center form-container">
                    <div class="card-body">
                        <h5 class="card-title"><i class="fas fa-list"></i> Tipos</h5>
                        <h3 class="text-primary count-up" data-target="<?php echo $typeCount; ?>">0</h3>
                    </div>
                </div>
            </div>
        </div>

        <!-- Provincias -->
        <h2 class="mt-5"><i class="fas fa-map-marker-alt"></i> Provincias</h2>
        <button class="btn btn-success mb-3" data-bs-toggle="modal" data-bs-target="#addProvinceModal" data-bs-tooltip="Añadir provincia"><i class="fas fa-plus"></i> Añadir</button>
        <div class="table-responsive form-container mb-5">
            <table class="table table-striped">
                <thead>
                    <tr>
                        <th>ID</th>
                        <th>Nombre</th>
                        <th>Acciones</th>
                    </tr>
                </thead>
                <tbody>
                    <?php
                    $stmt = $pdo->query("SELECT * FROM provinces ORDER BY name");
                    while ($prov = $stmt->fetch(PDO::FETCH_ASSOC)):
                    ?>
                        <tr>
                            <td><?php echo htmlspecialchars($prov['id']); ?></td>
                            <td><?php echo htmlspecialchars($prov['name']); ?></td>
                            <td>
                                <button class="btn btn-warning btn-sm" data-bs-toggle="modal" data-bs-target="#editProvinceModal<?php echo $prov['id']; ?>" data-bs-tooltip="Editar"><i class="fas fa-edit"></i></button>
                                <button class="btn btn-danger btn-sm" data-bs-toggle="modal" data-bs-target="#deleteProvinceModal<?php echo $prov['id']; ?>" data-bs-tooltip="Eliminar"><i class="fas fa-trash"></i></button>
                            </td>
                        </tr>
                    <?php endwhile; ?>
                </tbody>
            </table>
        </div>

        <!-- Municipios -->
        <h2 class="mt-5"><i class="fas fa-city"></i> Municipios</h2>
        <button class="btn btn-success mb-3" data-bs-toggle="modal" data-bs-target="#addMunicipalityModal" data-bs-tooltip="Añadir municipio"><i class="fas fa-plus"></i> Añadir</button>
        <div class="table-responsive form-container mb-5">
            <table class="table table-striped">
                <thead>
                    <tr>
                        <th>ID</th>
                        <th>Nombre</th>
                        <th>Provincia</th>
                        <th>Acciones</th>
                    </tr>
                </thead>
                <tbody>
                    <?php
                    $stmt = $pdo->query("SELECT m.*, p.name as province_name FROM municipalities m JOIN provinces p ON m.province_id = p.id ORDER BY m.name");
                    while ($mun = $stmt->fetch(PDO::FETCH_ASSOC)):
                    ?>
                        <tr>
                            <td><?php echo htmlspecialchars($mun['id']); ?></td>
                            <td><?php echo htmlspecialchars($mun['name']); ?></td>
                            <td><?php echo htmlspecialchars($mun['province_name']); ?></td>
                            <td>
                                <button class="btn btn-warning btn-sm" data-bs-toggle="modal" data-bs-target="#editMunicipalityModal<?php echo $mun['id']; ?>" data-bs-tooltip="Editar"><i class="fas fa-edit"></i></button>
                                <button class="btn btn-danger btn-sm" data-bs-toggle="modal" data-bs-target="#deleteMunicipalityModal<?php echo $mun['id']; ?>" data-bs-tooltip="Eliminar"><i class="fas fa-trash"></i></button>
                            </td>
                        </tr>
                    <?php endwhile; ?>
                </tbody>
            </table>
        </div>

        <!-- Barrios -->
        <h2 class="mt-5"><i class="fas fa-home"></i> Barrios</h2>
        <button class="btn btn-success mb-3" data-bs-toggle="modal" data-bs-target="#addNeighborhoodModal" data-bs-tooltip="Añadir barrio"><i class="fas fa-plus"></i> Añadir</button>
        <div class="table-responsive form-container mb-5">
            <table class="table table-striped">
                <thead>
                    <tr>
                        <th>ID</th>
                        <th>Nombre</th>
                        <th>Municipio</th>
                        <th>Provincia</th>
                        <th>Acciones</th>
                    </tr>
                </thead>
                <tbody>
                    <?php
                    $stmt = $pdo->query("SELECT n.*, m.name as municipality_name, p.name as province_name 
                        FROM neighborhoods n 
                        JOIN municipalities m ON n.municipality_id = m.id 
                        JOIN provinces p ON m.province_id = p.id 
                        ORDER BY n.name");
                    while ($neigh = $stmt->fetch(PDO::FETCH_ASSOC)):
                    ?>
                        <tr>
                            <td><?php echo htmlspecialchars($neigh['id']); ?></td>
                            <td><?php echo htmlspecialchars($neigh['name']); ?></td>
                            <td><?php echo htmlspecialchars($neigh['municipality_name']); ?></td>
                            <td><?php echo htmlspecialchars($neigh['province_name']); ?></td>
                            <td>
                                <button class="btn btn-warning btn-sm" data-bs-toggle="modal" data-bs-target="#editNeighborhoodModal<?php echo $neigh['id']; ?>" data-bs-tooltip="Editar"><i class="fas fa-edit"></i></button>
                                <button class="btn btn-danger btn-sm" data-bs-toggle="modal" data-bs-target="#deleteNeighborhoodModal<?php echo $neigh['id']; ?>" data-bs-tooltip="Eliminar"><i class="fas fa-trash"></i></button>
                            </td>
                        </tr>
                    <?php endwhile; ?>
                </tbody>
            </table>
        </div>

        <!-- Tipos de Incidencias -->
        <h2 class="mt-5"><i class="fas fa-list"></i> Tipos de Incidencias</h2>
        <button class="btn btn-success mb-3" data-bs-toggle="modal" data-bs-target="#addTypeModal" data-bs-tooltip="Añadir tipo"><i class="fas fa-plus"></i> Añadir</button>
        <div class="table-responsive form-container mb-5">
            <table class="table table-striped">
                <thead>
                    <tr>
                        <th>ID</th>
                        <th>Nombre</th>
                        <th>Acciones</th>
                    </tr>
                </thead>
                <tbody>
                    <?php
                    $stmt = $pdo->query("SELECT * FROM incident_types ORDER BY name");
                    while ($type = $stmt->fetch(PDO::FETCH_ASSOC)):
                    ?>
                        <tr>
                            <td><?php echo htmlspecialchars($type['id']); ?></td>
                            <td><?php echo htmlspecialchars($type['name']); ?></td>
                            <td>
                                <button class="btn btn-warning btn-sm" data-bs-toggle="modal" data-bs-target="#editTypeModal<?php echo $type['id']; ?>" data-bs-tooltip="Editar"><i class="fas fa-edit"></i></button>
                                <button class="btn btn-danger btn-sm" data-bs-toggle="modal" data-bs-target="#deleteTypeModal<?php echo $type['id']; ?>" data-bs-tooltip="Eliminar"><i class="fas fa-trash"></i></button>
                            </td>
                        </tr>
                    <?php endwhile; ?>
                </tbody>
            </table>
        </div>

        <!-- Modales para Provincias -->
        <!-- Añadir Provincia -->
        <div class="modal fade" id="addProvinceModal" tabindex="-1">
            <div class="modal-dialog">
                <div class="modal-content">
                    <div class="modal-header">
                        <h5 class="modal-title"><i class="fas fa-plus"></i> Añadir Provincia</h5>
                        <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                    </div>
                    <div class="modal-body">
                        <form action="manage_catalogs.php" method="POST">
                            <input type="hidden" name="action" value="add_province">
                            <div class="mb-3">
                                <label class="form-label"><i class="fas fa-map-marker-alt"></i> Nombre</label>
                                <input type="text" name="name" class="form-control" required>
                            </div>
                            <button type="submit" class="btn btn-success" data-bs-toggle="tooltip" data-bs-tooltip="Guardar"><i class="fas fa-save"></i> Guardar</button>
                        </form>
                    </div>
                </div>
            </div>
        </div>
        <!-- Editar/Eliminar Provincias -->
        <?php
        $stmt = $pdo->query("SELECT * FROM provinces");
        while ($prov = $stmt->fetch(PDO::FETCH_ASSOC)):
        ?>
            <!-- Editar -->
            <div class="modal fade" id="editProvinceModal<?php echo $prov['id']; ?>" tabindex="-1">
                <div class="modal-dialog">
                    <div class="modal-content">
                        <div class="modal-header">
                            <h5 class="modal-title"><i class="fas fa-edit"></i> Editar Provincia</h5>
                            <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                        </div>
                        <div class="modal-body">
                            <form action="manage_catalogs.php" method="POST">
                                <input type="hidden" name="action" value="edit_province">
                                <input type="hidden" name="id" value="<?php echo $prov['id']; ?>">
                                <div class="mb-3">
                                    <label class="form-label"><i class="fas fa-map-marker-alt"></i> Nombre</label>
                                    <input type="text" name="name" class="form-control" value="<?php echo htmlspecialchars($prov['name']); ?>" required>
                                </div>
                                <button type="submit" class="btn btn-success" data-bs-toggle="tooltip" data-bs-tooltip="Guardar cambios"><i class="fas fa-save"></i> Guardar</button>
                            </form>
                        </div>
                    </div>
                </div>
            </div>
            <!-- Eliminar -->
            <div class="modal fade" id="deleteProvinceModal<?php echo $prov['id']; ?>" tabindex="-1">
                <div class="modal-dialog">
                    <div class="modal-content">
                        <div class="modal-header">
                            <h5 class="modal-title"><i class="fas fa-trash"></i> Eliminar Provincia</h5>
                            <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                        </div>
                        <div class="modal-body">
                            <p>¿Estás seguro de eliminar la provincia <strong><?php echo htmlspecialchars($prov['name']); ?></strong>? Esto puede afectar municipios asociados.</p>
                            <form action="manage_catalogs.php" method="POST">
                                <input type="hidden" name="action" value="delete_province">
                                <input type="hidden" name="id" value="<?php echo $prov['id']; ?>">
                                <button type="submit" class="btn btn-danger" data-bs-toggle="tooltip" data-bs-tooltip="Confirmar eliminación"><i class="fas fa-trash"></i> Eliminar</button>
                                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal"><i class="fas fa-times"></i> Cancelar</button>
                            </form>
                        </div>
                    </div>
                </div>
            </div>
        <?php endwhile; ?>

        <!-- Modales para Municipios -->
        <!-- Añadir Municipio -->
        <div class="modal fade" id="addMunicipalityModal" tabindex="-1">
            <div class="modal-dialog">
                <div class="modal-content">
                    <div class="modal-header">
                        <h5 class="modal-title"><i class="fas fa-plus"></i> Añadir Municipio</h5>
                        <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                    </div>
                    <div class="modal-body">
                        <form action="manage_catalogs.php" method="POST">
                            <input type="hidden" name="action" value="add_municipality">
                            <div class="mb-3">
                                <label class="form-label"><i class="fas fa-map-marker-alt"></i> Provincia</label>
                                <select name="province_id" class="form-control" required>
                                    <?php
                                    $stmt = $pdo->query("SELECT * FROM provinces ORDER BY name");
                                    while ($prov = $stmt->fetch(PDO::FETCH_ASSOC)) {
                                        echo "<option value='{$prov['id']}'>" . htmlspecialchars($prov['name']) . "</option>";
                                    }
                                    ?>
                                </select>
                            </div>
                            <div class="mb-3">
                                <label class="form-label"><i class="fas fa-city"></i> Nombre</label>
                                <input type="text" name="name" class="form-control" required>
                            </div>
                            <button type="submit" class="btn btn-success" data-bs-toggle="tooltip" data-bs-tooltip="Guardar"><i class="fas fa-save"></i> Guardar</button>
                        </form>
                    </div>
                </div>
            </div>
        </div>
        <!-- Editar/Eliminar Municipios -->
        <?php
        $stmt = $pdo->query("SELECT m.*, p.name as province_name FROM municipalities m JOIN provinces p ON m.province_id = p.id");
        while ($mun = $stmt->fetch(PDO::FETCH_ASSOC)):
        ?>
            <!-- Editar -->
            <div class="modal fade" id="editMunicipalityModal<?php echo $mun['id']; ?>" tabindex="-1">
                <div class="modal-dialog">
                    <div class="modal-content">
                        <div class="modal-header">
                            <h5 class="modal-title"><i class="fas fa-edit"></i> Editar Municipio</h5>
                            <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                        </div>
                        <div class="modal-body">
                            <form action="manage_catalogs.php" method="POST">
                                <input type="hidden" name="action" value="edit_municipality">
                                <input type="hidden" name="id" value="<?php echo $mun['id']; ?>">
                                <div class="mb-3">
                                    <label class="form-label"><i class="fas fa-map-marker-alt"></i> Provincia</label>
                                    <select name="province_id" class="form-control" required>
                                        <?php
                                        $provStmt = $pdo->query("SELECT * FROM provinces ORDER BY name");
                                        while ($prov = $provStmt->fetch(PDO::FETCH_ASSOC)) {
                                            $selected = $prov['id'] == $mun['province_id'] ? 'selected' : '';
                                            echo "<option value='{$prov['id']}' {$selected}>" . htmlspecialchars($prov['name']) . "</option>";
                                        }
                                        ?>
                                    </select>
                                </div>
                                <div class="mb-3">
                                    <label class="form-label"><i class="fas fa-city"></i> Nombre</label>
                                    <input type="text" name="name" class="form-control" value="<?php echo htmlspecialchars($mun['name']); ?>" required>
                                </div>
                                <button type="submit" class="btn btn-success" data-bs-toggle="tooltip" data-bs-tooltip="Guardar cambios"><i class="fas fa-save"></i> Guardar</button>
                            </form>
                        </div>
                    </div>
                </div>
            </div>
            <!-- Eliminar -->
            <div class="modal fade" id="deleteMunicipalityModal<?php echo $mun['id']; ?>" tabindex="-1">
                <div class="modal-dialog">
                    <div class="modal-content">
                        <div class="modal-header">
                            <h5 class="modal-title"><i class="fas fa-trash"></i> Eliminar Municipio</h5>
                            <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                        </div>
                        <div class="modal-body">
                            <p>¿Estás seguro de eliminar el municipio <strong><?php echo htmlspecialchars($mun['name']); ?></strong>? Esto puede afectar barrios asociados.</p>
                            <form action="manage_catalogs.php" method="POST">
                                <input type="hidden" name="action" value="delete_municipality">
                                <input type="hidden" name="id" value="<?php echo $mun['id']; ?>">
                                <button type="submit" class="btn btn-danger" data-bs-toggle="tooltip" data-bs-tooltip="Confirmar eliminación"><i class="fas fa-trash"></i> Eliminar</button>
                                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal"><i class="fas fa-times"></i> Cancelar</button>
                            </form>
                        </div>
                    </div>
                </div>
            </div>
        <?php endwhile; ?>

        <!-- Modales para Barrios -->
        <!-- Añadir Barrio -->
        <div class="modal fade" id="addNeighborhoodModal" tabindex="-1">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title"><i class="fas fa-plus"></i> Añadir Barrio</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <form action="manage_catalogs.php" method="POST">
                    <input type="hidden" name="action" value="add_neighborhood">
                    <div class="mb-3">
                        <label class="form-label"><i class="fas fa-map-marker-alt"></i> Provincia</label>
                        <select name="province_id" id="province_id" class="form-control" required>
                            <option value="">Selecciona una provincia</option>
                            <?php
                            $stmt = $pdo->query("SELECT * FROM provinces ORDER BY name");
                            while ($prov = $stmt->fetch(PDO::FETCH_ASSOC)) {
                                echo "<option value='{$prov['id']}'>" . htmlspecialchars($prov['name']) . "</option>";
                            }
                            ?>
                        </select>
                    </div>
                    <div class="mb-3">
                        <label class="form-label"><i class="fas fa-city"></i> Municipio</label>
                        <select name="municipality_id" id="municipality_id" class="form-control" required>
                            <option value="">Selecciona un municipio</option>
                        </select>
                    </div>
                    <div class="mb-3">
                        <label class="form-label"><i class="fas fa-home"></i> Nombre</label>
                        <input type="text" name="name" class="form-control" required>
                    </div>
                    <button type="submit" class="btn btn-success" data-bs-toggle="tooltip" data-bs-tooltip="Guardar"><i class="fas fa-save"></i> Guardar</button>
                </form>
            </div>
        </div>
    </div>
</div>
        <!-- Editar/Eliminar Barrios -->
        <?php
        $stmt = $pdo->query("SELECT n.*, m.id as municipality_id, m.name as municipality_name, p.id as province_id, p.name as province_name 
            FROM neighborhoods n 
            JOIN municipalities m ON n.municipality_id = m.id 
            JOIN provinces p ON m.province_id = p.id");
        while ($neigh = $stmt->fetch(PDO::FETCH_ASSOC)):
        ?>
            <!-- Editar -->
            <div class="modal fade" id="editNeighborhoodModal<?php echo $neigh['id']; ?>" tabindex="-1">
                <div class="modal-dialog">
                    <div class="modal-content">
                        <div class="modal-header">
                            <h5 class="modal-title"><i class="fas fa-edit"></i> Editar Barrio</h5>
                            <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                        </div>
                        <div class="modal-body">
                            <form action="manage_catalogs.php" method="POST">
                                <input type="hidden" name="action" value="edit_neighborhood">
                                <input type="hidden" name="id" value="<?php echo $neigh['id']; ?>">
                                <div class="mb-3">
                                    <label class="form-label"><i class="fas fa-map-marker-alt"></i> Provincia</label>
                                    <select name="province_id" class="province_id form-control" required>
                                        <option value="">Selecciona una provincia</option>
                                        <?php
                                        $provStmt = $pdo->query("SELECT * FROM provinces ORDER BY name");
                                        while ($prov = $provStmt->fetch(PDO::FETCH_ASSOC)) {
                                            $selected = $prov['id'] == $neigh['province_id'] ? 'selected' : '';
                                            echo "<option value='{$prov['id']}' {$selected}>" . htmlspecialchars($prov['name']) . "</option>";
                                        }
                                        ?>
                                    </select>
                                </div>
                                <div class="mb-3">
                                    <label class="form-label"><i class="fas fa-city"></i> Municipio</label>
                                    <select name="municipality_id" class="municipality_id form-control" required>
                                        <option value="<?php echo $neigh['municipality_id']; ?>"><?php echo htmlspecialchars($neigh['municipality_name']); ?></option>
                                    </select>
                                </div>
                                <div class="mb-3">
                                    <label class="form-label"><i class="fas fa-home"></i> Nombre</label>
                                    <input type="text" name="name" class="form-control" value="<?php echo htmlspecialchars($neigh['name']); ?>" required>
                                </div>
                                <button type="submit" class="btn btn-success" data-bs-toggle="tooltip" data-bs-tooltip="Guardar cambios"><i class="fas fa-save"></i> Guardar</button>
                            </form>
                        </div>
                    </div>
                </div>
            </div>
            <!-- Eliminar -->
            <div class="modal fade" id="deleteNeighborhoodModal<?php echo $neigh['id']; ?>" tabindex="-1">
                <div class="modal-dialog">
                    <div class="modal-content">
                        <div class="modal-header">
                            <h5 class="modal-title"><i class="fas fa-trash"></i> Eliminar Barrio</h5>
                            <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                        </div>
                        <div class="modal-body">
                            <p>¿Estás seguro de eliminar el barrio <strong><?php echo htmlspecialchars($neigh['name']); ?></strong>?</p>
                            <form action="manage_catalogs.php" method="POST">
                                <input type="hidden" name="action" value="delete_neighborhood">
                                <input type="hidden" name="id" value="<?php echo $neigh['id']; ?>">
                                <button type="submit" class="btn btn-danger" data-bs-toggle="tooltip" data-bs-tooltip="Confirmar eliminación"><i class="fas fa-trash"></i> Eliminar</button>
                                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal"><i class="fas fa-times"></i> Cancelar</button>
                            </form>
                        </div>
                    </div>
                </div>
            </div>
        <?php endwhile; ?>

        <!-- Modales para Tipos de Incidencias -->
        <!-- Añadir Tipo -->
        <div class="modal fade" id="addTypeModal" tabindex="-1">
            <div class="modal-dialog">
                <div class="modal-content">
                    <div class="modal-header">
                        <h5 class="modal-title"><i class="fas fa-plus"></i> Añadir Tipo de Incidencia</h5>
                        <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                    </div>
                    <div class="modal-body">
                        <form action="manage_catalogs.php" method="POST">
                            <input type="hidden" name="action" value="add_type">
                            <div class="mb-3">
                                <label class="form-label"><i class="fas fa-list"></i> Nombre</label>
                                <input type="text" name="name" class="form-control" required>
                            </div>
                            <button type="submit" class="btn btn-success" data-bs-toggle="tooltip" data-bs-tooltip="Guardar"><i class="fas fa-save"></i> Guardar</button>
                        </form>
                    </div>
                </div>
            </div>
        </div>
        <!-- Editar/Eliminar Tipos -->
        <?php
        $stmt = $pdo->query("SELECT * FROM incident_types");
        while ($type = $stmt->fetch(PDO::FETCH_ASSOC)):
        ?>
            <!-- Editar -->
            <div class="modal fade" id="editTypeModal<?php echo $type['id']; ?>" tabindex="-1">
                <div class="modal-dialog">
                    <div class="modal-content">
                        <div class="modal-header">
                            <h5 class="modal-title"><i class="fas fa-edit"></i> Editar Tipo de Incidencia</h5>
                            <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                        </div>
                        <div class="modal-body">
                            <form action="manage_catalogs.php" method="POST">
                                <input type="hidden" name="action" value="edit_type">
                                <input type="hidden" name="id" value="<?php echo $type['id']; ?>">
                                <div class="mb-3">
                                    <label class="form-label"><i class="fas fa-list"></i> Nombre</label>
                                    <input type="text" name="name" class="form-control" value="<?php echo htmlspecialchars($type['name']); ?>" required>
                                </div>
                                <button type="submit" class="btn btn-success" data-bs-toggle="tooltip" data-bs-tooltip="Guardar cambios"><i class="fas fa-save"></i> Guardar</button>
                            </form>
                        </div>
                    </div>
                </div>
            </div>
            <!-- Eliminar -->
            <div class="modal fade" id="deleteTypeModal<?php echo $type['id']; ?>" tabindex="-1">
                <div class="modal-dialog">
                    <div class="modal-content">
                        <div class="modal-header">
                            <h5 class="modal-title"><i class="fas fa-trash"></i> Eliminar Tipo de Incidencia</h5>
                            <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                        </div>
                        <div class="modal-body">
                            <p>¿Estás seguro de eliminar el tipo <strong><?php echo htmlspecialchars($type['name']); ?></strong>? Esto puede afectar incidencias existentes.</p>
                            <form action="manage_catalogs.php" method="POST">
                                <input type="hidden" name="action" value="delete_type">
                                <input type="hidden" name="id" value="<?php echo $type['id']; ?>">
                                <button type="submit" class="btn btn-danger" data-bs-toggle="tooltip" data-bs-tooltip="Confirmar eliminación"><i class="fas fa-trash"></i> Eliminar</button>
                                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal"><i class="fas fa-times"></i> Cancelar</button>
                            </form>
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

        // Cargar municipios dinámicamente
        $(document).ready(function() {
            $('.province_id').change(function() {
                var provinceId = $(this).val();
                var $municipalitySelect = $(this).closest('.modal-body').find('.municipality_id');
                $municipalitySelect.html('<option value="">Cargando...</option>');
                $.ajax({
                    url: 'get_municipalities.php',
                    type: 'POST',
                    data: { province_id: provinceId },
                    success: function(data) {
                        $municipalitySelect.html('<option value="">Selecciona un municipio</option>' + data);
                    },
                    error: function() {
                        $municipalitySelect.html('<option value="">Error al cargar municipios</option>');
                    }
                });
            });
        });
    </script>
</body>
</html>