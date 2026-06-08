<?php
/**
 * Funciones utilitarias compartidas para Historia Clínica
 * Previene duplicación de código entre backmedico.php y procesos.php
 * Usa funciones existentes de config.php: validateInput, executeQuery, getConnection
 */

/**
 * Valida datos de paciente para agregar/editar (usa validateInput de config.php)
 */
function validarDatosPaciente($data, &$errores) {
    $errores = [];
    
    $dni = validateInput($data['dni'] ?? '', 'int', ['min' => 1000000, 'max' => 99999999]);
    if ($dni === null) {
        $errores[] = "DNI inválido";
    }
    
    $ApeNombre = validateInput($data['ApeNombre'] ?? '', 'string', ['maxlength' => 100]);
    if (empty($ApeNombre)) {
        $errores[] = "Nombre requerido";
    }
    
    $fecNac = validateInput($data['fecNac'] ?? '', 'date');
    if ($fecNac === null) {
        $errores[] = "Fecha de nacimiento inválida o es futura";
    }
    
    $telf = trim($data['telf'] ?? '');
    $telf = preg_replace('/[^0-9+\-\s\(\)]/', '', $telf);
    if (strlen($telf) > 50) {
        $telf = substr($telf, 0, 50);
    }
    if (strlen($telf) < 6 && strlen($telf) > 0) {
        $errores[] = "Teléfono muy corto";
        $telf = null;
    }
    
    $dom = validateInput($data['dom'] ?? '', 'string', ['maxlength' => 200]);
    $ObraSocial = validateInput($data['ObraSocial'] ?? '', 'int', ['min' => 0]);
    if ($ObraSocial === null) {
        $ObraSocial = 0;
    }
    $nObra = validateInput($data['nObra'] ?? '', 'string', ['maxlength' => 50]);
    if ($nObra === null) {
        $nObra = '';
    }
    
    return [
        'dni' => $dni,
        'ApeNombre' => $ApeNombre,
        'fecNac' => $fecNac,
        'telf' => $telf,
        'dom' => $dom,
        'ObraSocial' => $ObraSocial,
        'nObra' => $nObra
    ];
}

/**
 * Construye respuesta JSON estandarizada
 */
function jsonResponse($exito, $mensaje = '', $error = '') {
    return json_encode([
        'existe' => $exito ? '1' : '0',
        'mensaje' => $mensaje,
        'error' => $error
    ]);
}

/**
 * Verifica si un DNI ya existe en la base de datos
 */
function dniExiste($conMedico, $dni) {
    $sqlCheck = "SELECT DNI FROM paciente WHERE DNI = ?";
    $resultCheck = executeQuery($conMedico, $sqlCheck, [$dni]);
    return $resultCheck && mysqli_num_rows($resultCheck) > 0;
}
?>
