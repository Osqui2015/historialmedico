<?php
/**
 * Archivo de conexión a la base de datos
 * Incluye config.php que carga las credenciales desde variables de entorno
 */

require_once __DIR__ . '/config.php';

// Crear conexión usando la función centralizada
$conMedico = getConnection();

if (!$conMedico) {
    die("Error en la conexión a la base de datos. Por favor contacte al administrador.");
}
?>