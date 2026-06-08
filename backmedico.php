<?php
/**
 * Backend para procesar peticiones AJAX
 * Usa prepared statements para prevenir SQL injection
 */

require_once "conMedico.php";
require_once "funciones_utiles.php";

// Verificar conexión
if (!$conMedico) {
    echo json_encode(['existe' => '0', 'error' => 'Error de conexión']);
    exit;
}

// ============================================
// AGREGAR PACIENTE
// ============================================
if (isset($_POST['AddPaciente'])) {
    
    $validacion = validarDatosPaciente($_POST, $errores);
    
    if (!empty($errores)) {
        echo jsonResponse(false, '', implode(', ', $errores));
        exit;
    }
    
    // Verificar si el DNI ya existe
    if (dniExiste($conMedico, $validacion['dni'])) {
        echo jsonResponse(false, '', 'El DNI ya está registrado');
        exit;
    }
    
    $sql = "INSERT INTO paciente (DNI, NombreApellido, FechaNac, Telefono, Domicilio, ObraSocial, NumObraSocial) 
            VALUES (?, ?, ?, ?, ?, ?, ?)";
    
    $resultado = executeQuery($conMedico, $sql, [
        $validacion['dni'], 
        $validacion['ApeNombre'], 
        $validacion['fecNac'], 
        $validacion['telf'], 
        $validacion['dom'], 
        $validacion['ObraSocial'], 
        $validacion['nObra']
    ]);
    
    if ($resultado) {
        echo jsonResponse(true, 'Paciente guardado correctamente');
    } else {
        echo jsonResponse(false, '', 'Error al guardar paciente');
    }
    
    exit;
}

// ============================================
// MOSTRAR HISTORIAL MÉDICO (CON PAGINACIÓN)
// ============================================
if (isset($_POST['fbuscar'])) {
    
    $DNI = validateInput($_POST['DNI'] ?? '', 'int');
    $pagina = isset($_POST['pagina']) ? max(1, intval($_POST['pagina'])) : 1;
    $porPagina = 10;
    $offset = ($pagina - 1) * $porPagina;
    
    if ($DNI === null) {
        echo '<div class="alert alert-danger">DNI inválido</div>';
        exit;
    }
    
    // Contar total de registros
    $sqlCount = "SELECT COUNT(*) as total FROM registro WHERE dni = ?";
    $resultCount = executeQuery($conMedico, $sqlCount, [$DNI]);
    $totalRegistros = mysqli_fetch_assoc($resultCount)['total'];
    $totalPaginas = ceil($totalRegistros / $porPagina);
    
    // Obtener registros con paginación (usando id para ordenamiento único)
    $sql = "SELECT id, DNI, Fecha, Registro FROM registro WHERE dni = ? ORDER BY id DESC LIMIT ? OFFSET ?";
    $turnTabla = executeQuery($conMedico, $sql, [$DNI, $porPagina, $offset]);
    
    if (!$turnTabla) {
        echo '<div class="alert alert-danger">Error al cargar historial</div>';
        exit;
    }
    
    $salida = '<div class="table-responsive">
        <table class="table table-sm table-striped table-hover" id="tablaHistorial">
            <thead class="table-dark">
                <tr>
                    <th>Fecha</th>
                    <th>Registro</th>
                    <th class="text-center">Acciones</th>
                </tr>
            </thead>
            <tbody>';
    
    while ($fila = mysqli_fetch_assoc($turnTabla)) {
        // Usar id como identificador único
        $identificador = intval($fila['id']);
        $registro = htmlspecialchars($fila['Registro']);
        $fecha = htmlspecialchars($fila['Fecha']);
        
        $salida .= "<tr data-id='{$identificador}'>
            <td><strong>{$fecha}</strong></td>
            <td><div class='p-2 bg-light rounded'>{$registro}</div></td>
            <td class='text-center'>
                <button type='button' class='btn btn-danger btn-sm' onclick='confirmarEliminarRegistro({$identificador}, {$DNI})' title='Eliminar' aria-label='Eliminar registro'>
                    <i class='fas fa-trash' aria-hidden='true'></i>
                </button>
            </td>
        </tr>";
    }
    
    $salida .= '</tbody>
        </table>
    </div>';
    
    // Paginación
    if ($totalPaginas > 1) {
        $salida .= '<nav aria-label="Paginación del historial">
            <ul class="pagination justify-content-center pagination-sm">';
        
        if ($pagina > 1) {
            $salida .= '<li class="page-item">
                <a class="page-link" href="javascript:void(0)" onclick="cargarHistorial(' . $DNI . ', ' . ($pagina - 1) . ')">« Anterior</a>
            </li>';
        }
        
        $inicio = max(1, $pagina - 2);
        $fin = min($totalPaginas, $pagina + 2);
        
        if ($inicio > 1) {
            $salida .= '<li class="page-item"><a class="page-link" href="javascript:void(0)" onclick="cargarHistorial(' . $DNI . ', 1)">1</a></li>';
            if ($inicio > 2) $salida .= '<li class="page-item disabled"><span class="page-link">...</span></li>';
        }
        
        for ($i = $inicio; $i <= $fin; $i++) {
            $active = ($i == $pagina) ? 'active' : '';
            $salida .= '<li class="page-item ' . $active . '">
                <a class="page-link" href="javascript:void(0)" onclick="cargarHistorial(' . $DNI . ', ' . $i . ')">' . $i . '</a>
            </li>';
        }
        
        if ($fin < $totalPaginas) {
            if ($fin < $totalPaginas - 1) $salida .= '<li class="page-item disabled"><span class="page-link">...</span></li>';
            $salida .= '<li class="page-item"><a class="page-link" href="javascript:void(0)" onclick="cargarHistorial(' . $DNI . ', ' . $totalPaginas . ')">' . $totalPaginas . '</a></li>';
        }
        
        if ($pagina < $totalPaginas) {
            $salida .= '<li class="page-item">
                <a class="page-link" href="javascript:void(0)" onclick="cargarHistorial(' . $DNI . ', ' . ($pagina + 1) . ')">Siguiente »</a>
            </li>';
        }
        
        $salida .= '</ul>
            <div class="text-center text-muted small">
                Mostrando ' . (($offset + 1)) . ' - ' . min($offset + $porPagina, $totalRegistros) . ' de ' . $totalRegistros . ' registros
            </div>
        </nav>';
    } else {
        $salida .= '<div class="text-center text-muted small mb-3">
            Mostrando ' . $totalRegistros . ' registros
        </div>';
    }
    
    echo $salida;
    exit;
}

// ============================================
// AGREGAR REGISTRO MÉDICO
// ============================================
if (isset($_POST['AddRegistro'])) {
    
    $dni = validateInput($_POST['dni'] ?? '', 'int');
    $RegistroText = validateInput($_POST['RegistroText'] ?? '', 'string', ['maxlength' => 10000]);
    
    if ($dni === null) {
        echo json_encode(['existe' => '0', 'error' => 'DNI inválido']);
        exit;
    }
    
    if (empty($RegistroText)) {
        echo json_encode(['existe' => '0', 'error' => 'Registro requerido']);
        exit;
    }
    
    // Verificar que el paciente existe
    $sqlCheck = "SELECT DNI FROM paciente WHERE DNI = ?";
    $resultCheck = executeQuery($conMedico, $sqlCheck, [$dni]);
    
    if (!$resultCheck || mysqli_num_rows($resultCheck) === 0) {
        echo json_encode(['existe' => '0', 'error' => 'Paciente no encontrado']);
        exit;
    }
    
    $DateAndTime = date('d-m-Y');
    $sql = "INSERT INTO registro (DNI, Fecha, Registro) VALUES (?, ?, ?)";
    
    $resultado = executeQuery($conMedico, $sql, [$dni, $DateAndTime, $RegistroText]);
    
    if ($resultado) {
        echo json_encode(['existe' => '1', 'mensaje' => 'Registro guardado correctamente']);
    } else {
        echo json_encode(['existe' => '0', 'error' => 'Error al guardar registro']);
    }
    
    exit;
}

// ============================================
// EDITAR PACIENTE
// ============================================
if (isset($_POST['EditPaciente'])) {
    
    $validacion = validarDatosPaciente($_POST, $errores);
    
    if (!empty($errores)) {
        echo jsonResponse(false, '', implode(', ', $errores));
        exit;
    }
    
    $sql = "UPDATE paciente SET 
            NombreApellido = ?, 
            FechaNac = ?, 
            Telefono = ?, 
            Domicilio = ?, 
            ObraSocial = ?, 
            NumObraSocial = ?
            WHERE DNI = ?";
    
    $resultado = executeQuery($conMedico, $sql, [
        $validacion['ApeNombre'], 
        $validacion['fecNac'], 
        $validacion['telf'], 
        $validacion['dom'], 
        $validacion['ObraSocial'], 
        $validacion['nObra'],
        $validacion['dni']
    ]);
    
    if ($resultado) {
        echo jsonResponse(true, 'Paciente actualizado correctamente');
    } else {
        echo jsonResponse(false, '', 'Error al actualizar paciente');
    }
    
    exit;
}

// ============================================
// ELIMINAR PACIENTE
// ============================================
if (isset($_POST['DeletePaciente'])) {
    
    $dni = validateInput($_POST['dni'] ?? '', 'int');
    
    if ($dni === null) {
        echo json_encode(['existe' => '0', 'error' => 'DNI inválido']);
        exit;
    }
    
    // Eliminar primero los registros asociados
    $sqlDeleteReg = "DELETE FROM registro WHERE DNI = ?";
    executeQuery($conMedico, $sqlDeleteReg, [$dni]);
    
    // Eliminar paciente
    $sql = "DELETE FROM paciente WHERE DNI = ?";
    $resultado = executeQuery($conMedico, $sql, [$dni]);
    
    if ($resultado) {
        echo json_encode(['existe' => '1', 'mensaje' => 'Paciente eliminado correctamente']);
    } else {
        echo json_encode(['existe' => '0', 'error' => 'Error al eliminar paciente']);
    }
    
    exit;
}

// ============================================
// ELIMINAR REGISTRO MÉDICO (por ID único)
// ============================================
if (isset($_POST['DeleteRegistro'])) {
    
    $id = filter_input(INPUT_POST, 'id', FILTER_VALIDATE_INT);
    
    if ($id === false || $id === null || $id <= 0) {
        echo json_encode(['existe' => '0', 'error' => 'ID de registro inválido']);
        exit;
    }
    
    $sql = "DELETE FROM registro WHERE id = ?";
    $resultado = executeQuery($conMedico, $sql, [$id]);
    
    if ($resultado) {
        echo json_encode(['existe' => '1', 'mensaje' => 'Registro eliminado']);
    } else {
        echo json_encode(['existe' => '0', 'error' => 'Error al eliminar registro']);
    }
    
    exit;
}

// ============================================
// EXPORTAR/BACKUP DE DATOS
// ============================================
if (isset($_POST['exportar'])) {
    $formato = $_POST['formato'] ?? 'json';
    
    // Obtener todos los pacientes
    $sqlPacientes = "SELECT * FROM paciente ORDER BY NombreApellido";
    $resultPacientes = executeQuery($conMedico, $sqlPacientes, []);
    
    $pacientes = [];
    while ($row = mysqli_fetch_assoc($resultPacientes)) {
        $dni = $row['DNI'];
        
        // Obtener historial de cada paciente
        $sqlHistorial = "SELECT id, Fecha, Registro FROM registro WHERE DNI = ? ORDER BY id DESC";
        $resultHistorial = executeQuery($conMedico, $sqlHistorial, [$dni]);
        
        $historial = [];
        while ($h = mysqli_fetch_assoc($resultHistorial)) {
            $historial[] = $h;
        }
        
        $row['historial'] = $historial;
        $pacientes[] = $row;
    }
    
    // Obtener obras sociales
    $sqlObras = "SELECT * FROM obrasocial ORDER BY Nombre";
    $resultObras = executeQuery($conMedico, $sqlObras, []);
    $obrasSociales = [];
    while ($row = mysqli_fetch_assoc($resultObras)) {
        $obrasSociales[] = $row;
    }
    
    $data = [
        'fecha_exportacion' => date('Y-m-d H:i:s'),
        'version' => '1.0',
        'obras_sociales' => $obrasSociales,
        'pacientes' => $pacientes
    ];
    
    header('Content-Type: application/json; charset=utf-8');
    header('Content-Disposition: attachment; filename=historia_clinica_backup_' . date('Y-m-d_H-i-s') . '.json');
    
    echo json_encode($data, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE);
    exit;
}

// ============================================
// EXPORTAR HISTORIAL INDIVIDUAL (PDF simple)
// ============================================
if (isset($_POST['exportarHistorial'])) {
    
    $DNI = validateInput($_POST['DNI'] ?? '', 'int');
    
    if ($DNI === null) {
        echo json_encode(['existe' => '0', 'error' => 'DNI inválido']);
        exit;
    }
    
    // Obtener datos del paciente
    $sqlPaciente = "SELECT p.*, o.Nombre as ObraSocialNom, o.Plan 
                    FROM paciente AS p
                    LEFT JOIN obrasocial AS o ON p.ObraSocial = o.Id
                    WHERE p.DNI = ?";
    $resultPaciente = executeQuery($conMedico, $sqlPaciente, [$DNI]);
    
    if (!$resultPaciente || mysqli_num_rows($resultPaciente) === 0) {
        echo json_encode(['existe' => '0', 'error' => 'Paciente no encontrado']);
        exit;
    }
    
    $paciente = mysqli_fetch_assoc($resultPaciente);
    
    // Obtener historial
    $sqlHistorial = "SELECT Fecha, Registro FROM registro WHERE DNI = ? ORDER BY id DESC";
    $resultHistorial = executeQuery($conMedico, $sqlHistorial, [$DNI]);
    
    $historial = [];
    while ($row = mysqli_fetch_assoc($resultHistorial)) {
        $historial[] = $row;
    }
    
    echo json_encode([
        'existe' => '1',
        'paciente' => $paciente,
        'historial' => $historial
    ]);
    exit;
}

// Si no se reconoció ninguna acción
echo json_encode(['existe' => '0', 'error' => 'Acción no reconocida']);
?>