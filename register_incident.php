<?php
include 'config.php';
if (!isset($_SESSION['user_id'])) {
    header('Location: login.php');
    exit;
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Registrar Incidencia - Incidencias RD</title>
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css">
    <link rel="stylesheet" href="css/styles.css">
    <link rel="icon" href="favicon.ico" type="image/x-icon">
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
    <script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js"></script>
    <style>
        #map { height: 400px; margin-bottom: 20px; border-radius: 8px; box-shadow: 0 4px 8px rgba(0, 0, 0, 0.1); }
        .image-preview { max-width: 100%; max-height: 200px; margin-top: 10px; display: none; }
        .ajax-loader { display: none; position: absolute; top: 50%; left: 50%; transform: translate(-50%, -50%); border: 4px solid #f3f3f3; border-top: 4px solid #3498db; border-radius: 50%; width: 24px; height: 24px; animation: spin 1s linear infinite; }
        .location-message { position: absolute; top: 10px; left: 10px; background: rgba(255, 255, 255, 0.9); padding: 10px; border-radius: 5px; z-index: 1000; display: none; }
        @keyframes spin { 0% { transform: rotate(0deg); } 100% { transform: rotate(360deg); } }
        @media (max-width: 768px) { #map { height: 300px; } }
    </style>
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
                    <li class="nav-item"><a class="nav-link active" href="register_incident.php"><i class="fas fa-plus"></i> Registrar</a></li>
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
    <div class="container fade-in mt-5">
        <h1 class="mt-4"><i class="fas fa-plus-circle"></i> Registrar Incidencia</h1>

        <!-- Alertas -->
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

        <!-- Mapa -->
        <div id="map" class="mb-4 position-relative">
            <div id="locationMessage" class="location-message"></div>
        </div>
        <button id="getLocation" class="btn btn-primary mb-3" data-bs-toggle="tooltip" data-bs-tooltip="Usar mi ubicación actual"><i class="fas fa-crosshairs"></i> Obtener Ubicación</button>

        <!-- Formulario -->
        <div class="form-container position-relative">
            <div class="ajax-loader"></div>
            <form id="incidentForm" action="save_incident.php" method="POST" enctype="multipart/form-data">
                <div class="mb-3">
                    <label class="form-label"><i class="fas fa-heading"></i> Título</label>
                    <input type="text" name="title" class="form-control" required data-bs-toggle="tooltip" data-bs-tooltip="Título breve de la incidencia">
                </div>
                <div class="mb-3">
                    <label class="form-label"><i class="fas fa-align-left"></i> Descripción</label>
                    <textarea name="description" class="form-control" rows="4" required data-bs-toggle="tooltip" data-bs-tooltip="Describe la incidencia en detalle"></textarea>
                </div>
                <div class="row mb-3">
                    <div class="col-md-6">
                        <label class="form-label"><i class="fas fa-map-marker-alt"></i> Latitud</label>
                        <input type="number" step="any" name="latitude" id="latitude" class="form-control" required readonly>
                    </div>
                    <div class="col-md-6">
                        <label class="form-label"><i class="fas fa-map-marker-alt"></i> Longitud</label>
                        <input type="number" step="any" name="longitude" id="longitude" class="form-control" required readonly>
                    </div>
                </div>
                <div class="row mb-3">
                    <div class="col-md-6">
                        <label class="form-label"><i class="fas fa-skull"></i> Muertos</label>
                        <input type="number" name="fatalities" class="form-control" min="0" required data-bs-toggle="tooltip" data-bs-tooltip="Número de personas fallecidas">
                    </div>
                    <div class="col-md-6">
                        <label class="form-label"><i class="fas fa-user-injured"></i> Heridos</label>
                        <input type="number" name="injured" class="form-control" min="0" required data-bs-toggle="tooltip" data-bs-tooltip="Número de personas heridas">
                    </div>
                </div>
                <div class="mb-3">
                    <label class="form-label"><i class="fas fa-map"></i> Provincia</label>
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
                    <label class="form-label"><i class="fas fa-home"></i> Barrio</label>
                    <select name="neighborhood_id" id="neighborhood_id" class="form-control" required>
                        <option value="">Selecciona un barrio</option>
                    </select>
                </div>
                <div class="mb-3">
                    <label class="form-label"><i class="fas fa-list"></i> Tipo de Incidencia</label>
                    <select name="incident_type_id" class="form-control" required>
                        <option value="">Selecciona un tipo</option>
                        <?php
                        $stmt = $pdo->query("SELECT * FROM incident_types ORDER BY name");
                        while ($type = $stmt->fetch(PDO::FETCH_ASSOC)) {
                            echo "<option value='{$type['id']}'>" . htmlspecialchars($type['name']) . "</option>";
                        }
                        ?>
                    </select>
                </div>
                <div class="mb-3">
                    <label class="form-label"><i class="fas fa-image"></i> Imagen</label>
                    <input type="file" name="image" id="imageInput" class="form-control" accept="image/jpeg,image/png">
                    <img id="imagePreview" class="image-preview" alt="Vista previa de la imagen">
                </div>
                <button type="submit" class="btn btn-success" data-bs-toggle="tooltip" data-bs-tooltip="Registrar incidencia"><i class="fas fa-save"></i> Registrar</button>
                <a href="index.php" class="btn btn-secondary" data-bs-toggle="tooltip" data-bs-tooltip="Volver al inicio"><i class="fas fa-arrow-left"></i> Cancelar</a>
            </form>
        </div>

        <!-- Modal de Confirmación -->
        <div class="modal fade" id="confirmModal" tabindex="-1">
            <div class="modal-dialog">
                <div class="modal-content">
                    <div class="modal-header">
                        <h5 class="modal-title"><i class="fas fa-question-circle"></i> Confirmar Registro</h5>
                        <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                    </div>
                    <div class="modal-body">
                        <p>¿Estás seguro de registrar esta incidencia?</p>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal"><i class="fas fa-times"></i> Cancelar</button>
                        <button type="button" id="confirmSubmit" class="btn btn-success"><i class="fas fa-save"></i> Confirmar</button>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <script>
        // Inicializar tooltips
        var tooltipTriggerList = [].slice.call(document.querySelectorAll('[data-bs-toggle="tooltip"]'));
        tooltipTriggerList.forEach(function (tooltipTriggerEl) {
            new bootstrap.Tooltip(tooltipTriggerEl);
        });

        // Inicializar mapa
        var map = L.map('map').setView([18.7357, -70.1627], 8); 
        L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
            attribution: '&copy; <a href="https://www.openstreetmap.org/copyright">OpenStreetMap</a>'
        }).addTo(map);

        var marker;
        map.on('click', function(e) {
            var lat = e.latlng.lat.toFixed(6);
            var lng = e.latlng.lng.toFixed(6);
            document.getElementById('latitude').value = lat;
            document.getElementById('longitude').value = lng;
            if (marker) map.removeLayer(marker);
            marker = L.marker([lat, lng]).addTo(map);

            // Mostrar mensaje de carga
            var locationMessage = document.getElementById('locationMessage');
            locationMessage.style.display = 'block';
            locationMessage.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Buscando ubicación...';

            // Geocodificación inversa con Nominatim
            $.ajax({
                url: 'https://nominatim.openstreetmap.org/reverse',
                type: 'GET',
                data: {
                    format: 'json',
                    lat: lat,
                    lon: lng,
                    zoom: 18,
                    addressdetails: 1
                },
                headers: {
                    'User-Agent': 'IncidenciasRD/1.0 (contacto@example.com)' 
                },
                success: function(data) {
                    locationMessage.style.display = 'none';
                    if (data && data.address) {
                        var province = data.address.state || data.address.county || '';
                        var municipality = data.address.city || data.address.town || data.address.municipality || '';
                        var neighborhood = data.address.suburb || data.address.neighbourhood || '';

                        // Buscar en la base de datos
                        $.ajax({
                            url: 'find_location.php',
                            type: 'POST',
                            data: {
                                province: province,
                                municipality: municipality,
                                neighborhood: neighborhood
                            },
                            success: function(response) {
                                if (response.success) {
                                    $('#province_id').val(response.province_id || '');
                                    $('#municipality_id').html('<option value="">Selecciona un municipio</option>' + response.municipalities);
                                    $('#neighborhood_id').html('<option value="">Selecciona un barrio</option>' + response.neighborhoods);
                                    if (response.municipality_id) {
                                        $('#municipality_id').val(response.municipality_id);
                                    }
                                    if (response.neighborhood_id) {
                                        $('#neighborhood_id').val(response.neighborhood_id);
                                    }
                                    if (!response.neighborhood_id) {
                                        locationMessage.style.display = 'block';
                                        locationMessage.innerHTML = '<i class="fas fa-info-circle"></i> Selecciona manualmente el barrio más cercano.';
                                        setTimeout(() => locationMessage.style.display = 'none', 5000);
                                    }
                                } else {
                                    locationMessage.style.display = 'block';
                                    locationMessage.innerHTML = '<i class="fas fa-exclamation-circle"></i> No se encontró la ubicación. Selecciona manualmente.';
                                    setTimeout(() => locationMessage.style.display = 'none', 5000);
                                    $('#province_id').val('');
                                    $('#municipality_id').html('<option value="">Selecciona un municipio</option>');
                                    $('#neighborhood_id').html('<option value="">Selecciona un barrio</option>');
                                }
                            },
                            error: function() {
                                locationMessage.style.display = 'block';
                                locationMessage.innerHTML = '<i class="fas fa-exclamation-circle"></i> Error al buscar ubicación. Selecciona manualmente.';
                                setTimeout(() => locationMessage.style.display = 'none', 5000);
                            }
                        });
                    } else {
                        locationMessage.style.display = 'block';
                        locationMessage.innerHTML = '<i class="fas fa-exclamation-circle"></i> No se encontró la ubicación. Selecciona manualmente.';
                        setTimeout(() => locationMessage.style.display = 'none', 5000);
                    }
                },
                error: function() {
                    locationMessage.style.display = 'block';
                    locationMessage.innerHTML = '<i class="fas fa-exclamation-circle"></i> Error al buscar ubicación. Selecciona manualmente.';
                    setTimeout(() => locationMessage.style.display = 'none', 5000);
                }
            });
        });

        // Obtener ubicación actual
        document.getElementById('getLocation').addEventListener('click', function() {
            if (navigator.geolocation) {
                navigator.geolocation.getCurrentPosition(function(position) {
                    var lat = position.coords.latitude.toFixed(6);
                    var lng = position.coords.longitude.toFixed(6);
                    document.getElementById('latitude').value = lat;
                    document.getElementById('longitude').value = lng;
                    map.setView([lat, lng], 13);
                    if (marker) map.removeLayer(marker);
                    marker = L.marker([lat, lng]).addTo(map);

                    // Geocodificación inversa para la ubicación actual
                    var locationMessage = document.getElementById('locationMessage');
                    locationMessage.style.display = 'block';
                    locationMessage.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Buscando ubicación...';
                    $.ajax({
                        url: 'https://nominatim.openstreetmap.org/reverse',
                        type: 'GET',
                        data: {
                            format: 'json',
                            lat: lat,
                            lon: lng,
                            zoom: 18,
                            addressdetails: 1
                        },
                        headers: {
                            'User-Agent': 'IncidenciasRD/1.0 (contacto@example.com)' 
                        },
                        success: function(data) {
                            locationMessage.style.display = 'none';
                            if (data && data.address) {
                                var province = data.address.state || data.address.county || '';
                                var municipality = data.address.city || data.address.town || data.address.municipality || '';
                                var neighborhood = data.address.suburb || data.address.neighbourhood || '';

                                $.ajax({
                                    url: 'find_location.php',
                                    type: 'POST',
                                    data: {
                                        province: province,
                                        municipality: municipality,
                                        neighborhood: neighborhood
                                    },
                                    success: function(response) {
                                        if (response.success) {
                                            $('#province_id').val(response.province_id || '');
                                            $('#municipality_id').html('<option value="">Selecciona un municipio</option>' + response.municipalities);
                                            $('#neighborhood_id').html('<option value="">Selecciona un barrio</option>' + response.neighborhoods);
                                            if (response.municipality_id) {
                                                $('#municipality_id').val(response.municipality_id);
                                            }
                                            if (response.neighborhood_id) {
                                                $('#neighborhood_id').val(response.neighborhood_id);
                                            }
                                            if (!response.neighborhood_id) {
                                                locationMessage.style.display = 'block';
                                                locationMessage.innerHTML = '<i class="fas fa-info-circle"></i> Selecciona manualmente el barrio más cercano.';
                                                setTimeout(() => locationMessage.style.display = 'none', 5000);
                                            }
                                        } else {
                                            locationMessage.style.display = 'block';
                                            locationMessage.innerHTML = '<i class="fas fa-exclamation-circle"></i> No se encontró la ubicación. Selecciona manualmente.';
                                            setTimeout(() => locationMessage.style.display = 'none', 5000);
                                            $('#province_id').val('');
                                            $('#municipality_id').html('<option value="">Selecciona un municipio</option>');
                                            $('#neighborhood_id').html('<option value="">Selecciona un barrio</option>');
                                        }
                                    },
                                    error: function() {
                                        locationMessage.style.display = 'block';
                                        locationMessage.innerHTML = '<i class="fas fa-exclamation-circle"></i> Error al buscar ubicación. Selecciona manualmente.';
                                        setTimeout(() => locationMessage.style.display = 'none', 5000);
                                    }
                                });
                            } else {
                                locationMessage.style.display = 'block';
                                locationMessage.innerHTML = '<i class="fas fa-exclamation-circle"></i> No se encontró la ubicación. Selecciona manualmente.';
                                setTimeout(() => locationMessage.style.display = 'none', 5000);
                            }
                        },
                        error: function() {
                            locationMessage.style.display = 'block';
                            locationMessage.innerHTML = '<i class="fas fa-exclamation-circle"></i> Error al buscar ubicación. Selecciona manualmente.';
                            setTimeout(() => locationMessage.style.display = 'none', 5000);
                        }
                    });
                }, function() {
                    alert('No se pudo obtener la ubicación. Haz clic en el mapa para seleccionar una.');
                });
            } else {
                alert('La geolocalización no es compatible con este navegador.');
            }
        });

        // Carga dinámica de municipios
        $('#province_id').change(function() {
            var provinceId = $(this).val();
            $('#municipality_id').html('<option value="">Cargando...</option>');
            $('#neighborhood_id').html('<option value="">Selecciona un barrio</option>');
            if (provinceId) {
                $.ajax({
                    url: 'get_municipalities.php',
                    type: 'POST',
                    data: { province_id: provinceId },
                    success: function(data) {
                        $('#municipality_id').html('<option value="">Selecciona un municipio</option>' + data);
                    },
                    error: function() {
                        $('#municipality_id').html('<option value="">Error al cargar municipios</option>');
                    }
                });
            } else {
                $('#municipality_id').html('<option value="">Selecciona un municipio</option>');
            }
        });

        // Carga dinámica de barrios
        $('#municipality_id').change(function() {
            var municipalityId = $(this).val();
            $('#neighborhood_id').html('<option value="">Cargando...</option>');
            if (municipalityId) {
                $.ajax({
                    url: 'get_neighborhoods.php',
                    type: 'POST',
                    data: { municipality_id: municipalityId },
                    success: function(data) {
                        $('#neighborhood_id').html('<option value="">Selecciona un barrio</option>' + data);
                    },
                    error: function() {
                        $('#neighborhood_id').html('<option value="">Error al cargar barrios</option>');
                    }
                });
            } else {
                $('#neighborhood_id').html('<option value="">Selecciona un barrio</option>');
            }
        });

        // Vista previa de imagen
        $('#imageInput').change(function() {
            var file = this.files[0];
            if (file) {
                var reader = new FileReader();
                reader.onload = function(e) {
                    $('#imagePreview').attr('src', e.target.result).show();
                };
                reader.readAsDataURL(file);
            } else {
                $('#imagePreview').hide();
            }
        });

        // validacion y confirmacion del form
        $('#incidentForm').submit(function(e) {
            e.preventDefault();
            var lat = $('#latitude').val();
            var lng = $('#longitude').val();
            var fatalities = parseInt($('input[name="fatalities"]').val());
            var injured = parseInt($('input[name="injured"]').val());
            if (!lat || !lng) {
                alert('Por favor, selecciona una ubicación en el mapa.');
                return;
            }
            if (isNaN(fatalities) || fatalities < 0) {
                alert('El número de muertos debe ser un número entero no negativo.');
                return;
            }
            if (isNaN(injured) || injured < 0) {
                alert('El número de heridos debe ser un número entero no negativo.');
                return;
            }
            $('#confirmModal').modal('show');
        });

        $('#confirmSubmit').click(function() {
            $('.ajax-loader').show();
            var formData = new FormData($('#incidentForm')[0]);
            $.ajax({
                url: 'save_incident.php',
                type: 'POST',
                data: formData,
                processData: false,
                contentType: false,
                success: function(response) {
                    $('.ajax-loader').hide();
                    $('#confirmModal').modal('hide');
                    if (response.success) {
                        $('#incidentForm')[0].reset();
                        $('#imagePreview').hide();
                        map.setView([18.7357, -70.1627], 8);
                        if (marker) map.removeLayer(marker);
                        alert('Incidencia registrada correctamente con ' + formData.get('fatalities') + ' muertos y ' + formData.get('injured') + ' heridos.');
                        window.location.reload();
                    } else {
                        alert('Error: ' + response.error);
                    }
                },
                error: function() {
                    $('.ajax-loader').hide();
                    $('#confirmModal').modal('hide');
                    alert('Error al enviar el formulario.');
                }
            });
        });
    </script>
</body>
</html>