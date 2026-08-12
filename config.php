<?php
/**
 * Configuración de la base de datos
 * Cargar desde variables de entorno o valores por defecto
 */

// Cargar variables de entorno si existe el archivo
$envFile = __DIR__ . '/.env';
if (file_exists($envFile)) {
    $lines = file($envFile, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES);
    foreach ($lines as $line) {
        $line = trim($line);
        if (empty($line) || strpos($line, '#') === 0) continue;
        if (strpos($line, '=') !== false) {
            list($name, $value) = explode('=', $line, 2);
            $_ENV[trim($name)] = trim($value);
            putenv(trim($name) . '=' . trim($value));
        }
    }
}

// Configuración de la base de datos
// Soporta formato Laravel/Laragon
define('DB_HOST', $_ENV['DB_HOST'] ?? getenv('DB_HOST') ?: 'localhost');
define('DB_PORT', $_ENV['DB_PORT'] ?? getenv('DB_PORT') ?: '3306');
define('DB_NAME', $_ENV['DB_DATABASE'] ?? getenv('DB_DATABASE') ?: 'u221495434_hmedico');
define('DB_USER', $_ENV['DB_USERNAME'] ?? getenv('DB_USERNAME') ?: 'u221495434_hadmin');
define('DB_PASS', $_ENV['DB_PASSWORD'] ?? getenv('DB_PASSWORD') ?: 'Hmedico2026');

/**
 * Obtener conexión a la base de datos
 * @return mysqli|null
 */
function getConnection() {
    $con = @mysqli_connect(DB_HOST, DB_USER, DB_PASS, DB_NAME, DB_PORT);
    
    if (!$con) {
        error_log("Error en la conexión: " . mysqli_connect_error());
        return null;
    }
    
    // Establecer charset UTF-8
    mysqli_set_charset($con, "utf8");
    
    return $con;
}

/**
 * Ejecutar consulta preparada (previene SQL injection)
 * @param mysqli $con Conexión a la BD
 * @param string $sql SQL con placeholders ?
 * @param array $params Array de parámetros tipados (i=int, s=string, d=double, b=blob)
 * @return mysqli_result|bool Returns result set for SELECT, true/false for INSERT/UPDATE/DELETE
 */
function executeQuery($con, $sql, $params = []) {
    $types = '';
    $values = [];
    
    foreach ($params as $param) {
        if (is_int($param)) {
            $types .= 'i';
        } elseif (is_double($param)) {
            $types .= 'd';
        } elseif (is_string($param)) {
            $types .= 's';
        } else {
            $types .= 's';
        }
        $values[] = $param;
    }
    
    $stmt = mysqli_prepare($con, $sql);
    
    if (!$stmt) {
        error_log("Error en prepare: " . mysqli_error($con));
        return false;
    }
    
    if (!empty($values)) {
        mysqli_stmt_bind_param($stmt, $types, ...$values);
    }
    
    mysqli_stmt_execute($stmt);
    
    // Para SELECT, obtener result set
    // Para INSERT/UPDATE/DELETE, verificar affected rows
    if (stripos(trim($sql), 'SELECT') === 0) {
        return mysqli_stmt_get_result($stmt);
    } else {
        // Para INSERT/UPDATE/DELETE, verificar si fue exitoso
        return mysqli_stmt_affected_rows($stmt) !== false;
    }
}

/**
 * Validar y sanitizar entrada
 * @param mixed $value Valor a validar
 * @param string $type Tipo esperado (int, string, date, email)
 * @param array $options Opciones adicionales (min, max, maxlength)
 * @return mixed Valor validado o null si falla
 */
function validateInput($value, $type = 'string', $options = []) {
    $value = trim($value);
    
    switch ($type) {
        case 'int':
            $value = filter_var($value, FILTER_VALIDATE_INT);
            if ($value === false) return null;
            if (isset($options['min']) && $value < $options['min']) return null;
            if (isset($options['max']) && $value > $options['max']) return null;
            break;
            
        case 'string':
            $value = strip_tags($value);
            $value = htmlspecialchars($value, ENT_QUOTES, 'UTF-8');
            if (isset($options['maxlength']) && strlen($value) > $options['maxlength']) {
                $value = substr($value, 0, $options['maxlength']);
            }
            break;
            
        case 'date':
            if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $value)) return null;
            $date = date_create($value);
            if (!$date) return null;
            $value = date_format($date, 'Y-m-d');
            // Validar que no sea fecha futura
            if (isset($options['allowFuture']) && $options['allowFuture']) {
                // Permitir fechas futuras si se indica explícitamente
            } else {
                $today = date_create('today');
                if ($date > $today) return null;
            }
            break;
            
        case 'phone':
            // Permite solo números, +, -, espacios y paréntesis
            $value = preg_replace('/[^0-9+\-\s\(\)]/', '', $value);
            if (isset($options['minlength']) && strlen($value) < $options['minlength']) return null;
            // Limitar longitud máxima
            $maxLen = $options['maxlength'] ?? 50;
            if (strlen($value) > $maxLen) {
                $value = substr($value, 0, $maxLen);
            }
            break;
    }
    
    return $value;
}