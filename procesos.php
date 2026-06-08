<?php
/**
 * Backend alternativo para procesos
 * USA las funciones utilitarias compartidas para evitar duplicación de código
 * Usa prepared statements para prevenir SQL injection
 */

require_once __DIR__ . '/conMedico.php';
require_once "funciones_utiles.php";

// Verificar conexión
if (!$conMedico) {
    echo json_encode(['existe' => '0', 'error' => 'Error de conexión']);
    exit;
}

// ============================================
// AGREGAR PACIENTE (usa función compartida)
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
// AGREGAR REGISTRO MÉDICO
// ============================================
if (isset($_POST['AddRegistro'])) {
    
    $dni = validateInput($_POST['dni'] ?? '', 'int');
    $RegistroText = validateInput($_POST['RegistroText'] ?? '', 'string', ['maxlength' => 10000]);
    
    if ($dni === null) {
        echo jsonResponse(false, '', 'DNI inválido');
        exit;
    }
    
    if (empty($RegistroText)) {
        echo jsonResponse(false, '', 'Registro requerido');
        exit;
    }
    
    $DateAndTime = date('d-m-Y');
    $sql = "INSERT INTO registro (DNI, Fecha, Registro) VALUES (?, ?, ?)";
    
    $resultado = executeQuery($conMedico, $sql, [$dni, $DateAndTime, $RegistroText]);
    
    if ($resultado) {
        echo jsonResponse(true, 'Registro guardado correctamente');
    } else {
        echo jsonResponse(false, '', 'Error al guardar registro');
    }
    
    exit;
}

// Si no se reconoció ninguna acción
echo json_encode(['existe' => '0', 'error' => 'Acción no reconocida']);
?>
