<?php
session_start();
require_once "config.php";

// Obtener conexión
$conMedico = getConnection();

if (!$conMedico) {
    die("Error en la conexión a la base de datos.");
}

// Variables para paginación
$page = isset($_GET['page']) ? max(1, intval($_GET['page'])) : 1;
$perPage = 15;
$offset = ($page - 1) * $perPage;

// Búsqueda
$search = isset($_GET['search']) ? trim($_GET['search']) : '';

// Contar total de pacientes
$countSql = "SELECT COUNT(*) as total FROM paciente";
if ($search) {
    $countSql .= " WHERE DNI LIKE ? OR NombreApellido LIKE ?";
    $countResult = executeQuery($conMedico, $countSql, ["%$search%", "%$search%"]);
} else {
    $countResult = executeQuery($conMedico, $countSql, []);
}
$totalPatients = mysqli_fetch_assoc($countResult)['total'];
$totalPages = ceil($totalPatients / $perPage);

// Obtener pacientes con paginación
$sqlPacientes = "SELECT pa.DNI, pa.NombreApellido, pa.FechaNac, pa.Telefono, pa.Domicilio, ob.Nombre as ObraSocialNom, ob.Plan 
                 FROM paciente AS pa
                 LEFT JOIN obrasocial AS ob ON pa.ObraSocial = ob.Id";
                 
if ($search) {
    $sqlPacientes .= " WHERE pa.DNI LIKE ? OR pa.NombreApellido LIKE ?";
    $sqlPacientes .= " ORDER BY pa.NombreApellido LIMIT ? OFFSET ?";
    $infoPaciente = executeQuery($conMedico, $sqlPacientes, ["%$search%", "%$search%", $perPage, $offset]);
} else {
    $sqlPacientes .= " ORDER BY pa.NombreApellido LIMIT ? OFFSET ?";
    $infoPaciente = executeQuery($conMedico, $sqlPacientes, [$perPage, $offset]);
}

// Obtener todas las obras sociales para el select
$menObraSocial = mysqli_query($conMedico, "SELECT * FROM obrasocial ORDER BY Nombre");
?>

<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <link rel="icon" type="image/svg+xml" href="favicon.svg">
    <title>Historia Clínicas</title>
    <?php include_once "dependencias.php" ?>
</head>
<body>
    <?php include_once "menu.php" ?>
    
    <main class="container mt-5 pt-4">
        <!-- Título y búsqueda -->
        <div class="row mb-4">
            <div class="col-12">
                <h1 class="text-center mb-4">
                    <i class="fas fa-clipboard-list me-2 text-primary"></i>Registro de Pacientes
                </h1>
                
                <!-- Barra de búsqueda -->
                <div class="row justify-content-center mb-4">
                    <div class="col-md-8">
                        <form method="GET" class="d-flex gap-2">
                            <input type="text" class="form-control" name="search" 
                                   placeholder="Buscar por DNI o Nombre..." 
                                   value="<?php echo htmlspecialchars($search) ?>"
                                   id="searchInput">
                            <button type="submit" class="btn btn-primary">
                                <i class="fas fa-search"></i>
                            </button>
                            <?php if ($search): ?>
                                <a href="index.php" class="btn btn-secondary">Limpiar</a>
                            <?php endif; ?>
                        </form>
                    </div>
                </div>
            </div>
        </div>

        <!-- Botones de acción -->
        <div class="row mb-3">
            <div class="col-12 text-end">
                <button type="button" class="btn btn-success" data-bs-toggle="modal" data-bs-target="#modalPaciente" onclick="btnAgregar()">
                    <i class="fas fa-user-plus me-1"></i> Agregar Paciente
                </button>
                <span class="ms-3 text-muted">
                    Mostrando <?php echo min($offset + 1, $totalPatients) ?> - <?php echo min($offset + $perPage, $totalPatients) ?> de <?php echo $totalPatients ?> pacientes
                </span>
            </div>
        </div>

        <!-- Tabla de pacientes -->
        <div class="card shadow-sm">
            <div class="card-body">
                <div class="table-responsive">
                    <table class="table table-hover table-striped" id="tablaPacientes">
                        <thead class="table-dark">
                            <tr>
                                <th>DNI</th>
                                <th>Nombre y Apellido</th>
                                <th>Fecha Nac.</th>
                                <th>Teléfono</th>
                                <th>Domicilio</th>
                                <th>Obra Social</th>
                                <th>Plan</th>
                                <th class="text-center">Acciones</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if ($infoPaciente && mysqli_num_rows($infoPaciente) > 0): ?>
                                <?php while($row = mysqli_fetch_assoc($infoPaciente)): ?>
                                    <tr id="row-<?php echo $row['DNI'] ?>">
                                        <td><strong><?php echo htmlspecialchars($row['DNI']) ?></strong></td>
                                        <td><?php echo htmlspecialchars($row['NombreApellido']) ?></td>
                                        <td><?php echo htmlspecialchars($row['FechaNac']) ?></td>
                                        <td><?php echo htmlspecialchars($row['Telefono']) ?></td>
                                        <td><?php echo htmlspecialchars($row['Domicilio']) ?></td>
                                        <td><?php echo htmlspecialchars($row['ObraSocialNom'] ?? 'Sin obra social') ?></td>
                                        <td><?php echo htmlspecialchars($row['Plan'] ?? '-') ?></td>
                                        <td class="text-center">
                                            <div class="btn-group btn-group-sm" role="group">
                                                <button type="button" class="btn btn-primary" 
                                                        data-bs-toggle="modal" data-bs-target="#modalHistorial"
                                                        onclick="verinfo('<?php echo $row['DNI'] ?>','<?php echo htmlspecialchars(addslashes($row['NombreApellido'])) ?>')"
                                                        title="Ver Historial">
                                                    <i class="fas fa-history" aria-hidden="true"></i>
                                                    <span class="visually-hidden">Ver Historial</span>
                                                </button>
                                                <button type="button" class="btn btn-warning" 
                                                        onclick="btnEditar('<?php echo $row['DNI'] ?>')"
                                                        title="Editar">
                                                    <i class="fas fa-edit" aria-hidden="true"></i>
                                                    <span class="visually-hidden">Editar</span>
                                                </button>
                                                <button type="button" class="btn btn-danger" 
                                                        onclick="confirmarEliminarPaciente('<?php echo $row['DNI'] ?>')"
                                                        title="Eliminar">
                                                    <i class="fas fa-trash" aria-hidden="true"></i>
                                                    <span class="visually-hidden">Eliminar</span>
                                                </button>
                                            </div>
                                        </td>
                                    </tr>
                                <?php endwhile; ?>
                            <?php else: ?>
                                <tr>
                                    <td colspan="8" class="text-center py-4">
                                        <div class="text-muted">
                                            <h4><i class="fas fa-folder-open me-2"></i>No se encontraron pacientes</h4>
                                            <?php if ($search): ?>
                                                <p>No hay resultados para "<?php echo htmlspecialchars($search) ?>"</p>
                                                <a href="index.php" class="btn btn-outline-primary">Ver todos los pacientes</a>
                                            <?php else: ?>
                                                <p>Haga clic en "Agregar Paciente" para comenzar</p>
                                            <?php endif; ?>
                                        </div>
                                    </td>
                                </tr>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>

                <!-- Paginación -->
                <?php if ($totalPages > 1): ?>
                    <nav aria-label="Paginación de pacientes">
                        <ul class="pagination justify-content-center mt-4">
                            <?php if ($page > 1): ?>
                                <li class="page-item">
                                    <a class="page-link" href="?page=<?php echo $page - 1 ?><?php echo $search ? '&search=' . urlencode($search) : '' ?>">« Anterior</a>
                                </li>
                            <?php endif; ?>

                            <?php
                            $start = max(1, $page - 2);
                            $end = min($totalPages, $page + 2);
                            
                            if ($start > 1): ?>
                                <li class="page-item">
                                    <a class="page-link" href="?page=1<?php echo $search ? '&search=' . urlencode($search) : '' ?>">1</a>
                                </li>
                                <?php if ($start > 2): ?>
                                    <li class="page-item disabled"><span class="page-link">...</span></li>
                                <?php endif; ?>
                            <?php endif; ?>

                            <?php for ($i = $start; $i <= $end; $i++): ?>
                                <li class="page-item <?php echo $i == $page ? 'active' : '' ?>">
                                    <a class="page-link" href="?page=<?php echo $i ?><?php echo $search ? '&search=' . urlencode($search) : '' ?>">
                                        <?php echo $i ?>
                                    </a>
                                </li>
                            <?php endfor; ?>

                            <?php if ($end < $totalPages): ?>
                                <?php if ($end < $totalPages - 1): ?>
                                    <li class="page-item disabled"><span class="page-link">...</span></li>
                                <?php endif; ?>
                                <li class="page-item">
                                    <a class="page-link" href="?page=<?php echo $totalPages ?><?php echo $search ? '&search=' . urlencode($search) : '' ?>"><?php echo $totalPages ?></a>
                                </li>
                            <?php endif; ?>

                            <?php if ($page < $totalPages): ?>
                                <li class="page-item">
                                    <a class="page-link" href="?page=<?php echo $page + 1 ?><?php echo $search ? '&search=' . urlencode($search) : '' ?>">Siguiente »</a>
                                </li>
                            <?php endif; ?>
                        </ul>
                    </nav>
                <?php endif; ?>
            </div>
        </div>
    </main>

    <!-- Toast Container -->
    <div class="position-fixed bottom-0 end-0 p-3" style="z-index: 9999;">
        <div id="toast-container" class="toast" role="alert" aria-live="assertive" aria-atomic="true" style="display:none;">
            <div class="toast-header">
                <strong class="me-auto" id="toast-title">Notificación</strong>
                <button type="button" class="btn-close" data-bs-dismiss="toast"></button>
            </div>
            <div class="toast-body" id="toast-message"></div>
        </div>
    </div>

    <!-- Modal Confirmación Eliminar -->
    <div class="modal fade" id="modalConfirmarEliminar" tabindex="-1">
        <div class="modal-dialog modal-dialog-centered">
            <div class="modal-content">
                <div class="modal-header bg-danger text-white">
                    <h5 class="modal-title" id="modalConfirmarEliminarLabel">
                        <i class="fas fa-exclamation-triangle me-2"></i>Confirmar Eliminación
                    </h5>
                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Cerrar"></button>
                </div>
                <div class="modal-body text-center">
                    <p id="mensajeConfirmarEliminar" class="mb-0"></p>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">
                        <i class="fas fa-times me-1"></i>Cancelar
                    </button>
                    <button type="button" class="btn btn-danger" id="btnConfirmarEliminar">
                        <i class="fas fa-trash me-1"></i>Eliminar
                    </button>
                </div>
            </div>
        </div>
    </div>

    <!-- Modal Paciente -->
    <div class="modal fade" id="modalPaciente" tabindex="-1" aria-labelledby="modalPacienteLabel">
        <div class="modal-dialog modal-dialog-scrollable modal-lg">
            <div class="modal-content">
                <div class="modal-header bg-primary text-white">
                    <h5 class="modal-title" id="modalPacienteLabel">Agregar Paciente</h5>
                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body">
                    <form id="formPaciente">
                        <div class="row mb-3">
                            <div class="col-md-6">
                                <label for="ApeNombre" class="form-label">Apellido y Nombres *</label>
                                <input type="text" class="form-control" name="ApeNombre" id="ApeNombre" maxlength="100" required>
                            </div>
                            <div class="col-md-6">
                                <label for="dni" class="form-label">DNI *</label>
                                <input type="number" class="form-control" name="dni" id="dni" min="1000000" max="99999999" required>
                            </div>
                        </div>
                        <div class="row mb-3">
                            <div class="col-md-6">
                                <label for="fecNac" class="form-label">Fecha de Nacimiento *</label>
                                <input type="date" class="form-control" name="fecNac" id="fecNac" required onchange="actualizarEdad()">
                            </div>
                            <div class="col-md-3">
                                <label for="edadDisplay" class="form-label">Edad</label>
                                <input type="text" class="form-control" id="edadDisplay" readonly placeholder="--">
                            </div>
                            <div class="col-md-3">
                                <label for="telf" class="form-label">Teléfono</label>
                                <input type="text" class="form-control" name="telf" id="telf" maxlength="50" inputmode="tel">
                            </div>
                        </div>
                        <div class="row mb-3">
                            <div class="col-12">
                                <label for="dom" class="form-label">Domicilio</label>
                                <input type="text" class="form-control" name="dom" id="dom" maxlength="200">
                            </div>
                        </div>
                        <div class="row mb-3">
                            <div class="col-md-6">
                                <label for="ObraSocial" class="form-label">Obra Social</label>
                                <select class="form-select" name="ObraSocial" id="ObraSocial">
                                    <option value="0">Sin obra social</option>
                                    <?php 
                                    mysqli_data_seek($menObraSocial, 0);
                                    while($row = mysqli_fetch_array($menObraSocial)): ?>
                                        <option value="<?php echo $row['Id'] ?>"><?php echo htmlspecialchars($row['Nombre']) ?> - <?php echo htmlspecialchars($row['Plan']) ?></option>
                                    <?php endwhile; ?>
                                </select>
                            </div>
                            <div class="col-md-6">
                                <label for="nObra" class="form-label">Número de Obra Social</label>
                                <input type="text" class="form-control" name="nObra" id="nObra" maxlength="50">
                            </div>
                        </div>
                    </form>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancelar</button>
                    <button type="button" class="btn btn-success" id="btnGuardar" onclick="GuardarPaciente()">
                        <i class="fas fa-save me-1"></i> Guardar
                    </button>
                    <button type="button" class="btn btn-warning" id="btnActualizar" onclick="EditarPaciente()" style="display:none">
                        <i class="fas fa-edit me-1"></i> Actualizar
                    </button>
                </div>
            </div>
        </div>
    </div>

    <!-- Modal Historial Médico -->
    <div class="modal fade" id="modalHistorial" tabindex="-1" aria-labelledby="modalHistorialLabel">
        <div class="modal-dialog modal-dialog-scrollable modal-lg modalHistorialResponsive">
            <div class="modal-content">
                <div class="modal-header bg-info text-white">
                    <h5 class="modal-title" id="modalHistorialLabel">
                        <i class="fas fa-file-medical me-2"></i>Historia Clínica - 
                    </h5>
                    <div class="d-flex align-items-center ms-auto">
                        <input type="text" size="30" class="form-control d-inline me-2" id="Pacientes" readonly>
                        <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Cerrar"></button>
                    </div>
                </div>
                <div class="modal-body">
                    <!-- Agregar nuevo registro -->
                    <div class="card mb-4 border-primary">
                        <div class="card-header bg-primary text-white">
                            <strong><i class="fas fa-plus-circle me-2"></i>Nuevo Registro</strong>
                        </div>
                        <div class="card-body">
                            <textarea class="form-control" id="RegistroText" rows="4" maxlength="10000" 
                                      placeholder="Ingrese el nuevo registro médico..."></textarea>
                            <div class="text-end mt-2">
                                <button type="button" class="btn btn-success" onclick="GuardarRegistro()">
                                    <i class="fas fa-save me-1"></i> Guardar Registro
                                </button>
                            </div>
                        </div>
                    </div>
                    
                    <input type="hidden" id="DNIP">
                    
                    <!-- Historial de registros -->
                    <h5 class="mb-3"><i class="fas fa-scroll me-2"></i>Historial Médico</h5>
                    <div id="Historial"></div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cerrar</button>
                </div>
            </div>
        </div>
    </div>

    <script src="funciones.js"></script>
    
    <script>
        // Variable global para el callback de eliminación pendiente
        let eliminarCallback = null;

        // Inicializar Select2 y otros componentes
        $(document).ready(function() {
            // Auto-focus en búsqueda
            <?php if (!$search): ?>
            document.getElementById('searchInput').focus();
            <?php endif; ?>

            // Inicializar Select2 en el select de Obra Social
            $('#ObraSocial').select2({
                theme: 'bootstrap-5',
                placeholder: 'Seleccione obra social (opcional)',
                allowClear: true,
                width: '100%'
            });

            // Búsqueda manual - solo al presionar el botón
            // El formulario ya funciona con el botón submit por defecto

            // Configurar modal de confirmación de eliminación
            const modalConfirmar = document.getElementById('modalConfirmarEliminar');
            const btnConfirmar = document.getElementById('btnConfirmarEliminar');
            
            btnConfirmar.addEventListener('click', function() {
                if (typeof eliminarCallback === 'function') {
                    eliminarCallback();
                }
                bootstrap.Modal.getInstance(modalConfirmar).hide();
                eliminarCallback = null;
            });
        });

        // Calcular edad automáticamente desde fecha de nacimiento
        function calcularEdad() {
            const fecNac = document.getElementById('fecNac').value;
            if (!fecNac) return null;
            
            const fechaNac = new Date(fecNac);
            const hoy = new Date();
            
            let edad = hoy.getFullYear() - fechaNac.getFullYear();
            const mesDiff = hoy.getMonth() - fechaNac.getMonth();
            
            if (mesDiff < 0 || (mesDiff === 0 && hoy.getDate() < fechaNac.getDate())) {
                edad--;
            }
            
            return edad;
        }

        // Actualizar el campo de edad cuando cambia la fecha de nacimiento
        function actualizarEdad() {
            const edad = calcularEdad();
            const edadDisplay = document.getElementById('edadDisplay');
            if (edad !== null) {
                edadDisplay.value = edad + ' años';
            } else {
                edadDisplay.value = '';
            }
        }
    </script>
</body>
</html>