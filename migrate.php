<?php
/**
 * Script de migración - ejecutar migraciones del sistema
 */

require_once 'config.php';

$con = getConnection();

if (!$con) {
    die("Error: No se pudo conectar a la base de datos\n");
}

$migrations = [
    1 => 'Migración: Agregar PRIMARY KEY autoincrement a tabla registro',
    2 => 'Migración: Asegurar que Telefono sea VARCHAR(50)',
];

/**
 * Migración 1: Agregar PRIMARY KEY autoincrement a tabla registro
 */
function migrate_registro_pk($con) {
    // Verificar si la columna 'id' ya existe
    $result = mysqli_query($con, "SHOW COLUMNS FROM registro LIKE 'id'");
    
    if (mysqli_num_rows($result) > 0) {
        echo "✓ La columna 'id' ya existe en la tabla registro\n";
        return true;
    }
    
    echo "1. Agregando columna 'id' como PRIMARY KEY AUTO_INCREMENT...\n";
    
    // Agregar columna id
    $sql = "ALTER TABLE registro ADD COLUMN id INT AUTO_INCREMENT PRIMARY KEY FIRST";
    if (mysqli_query($con, $sql)) {
        echo "   ✓ Columna 'id' agregada exitosamente\n";
    } else {
        echo "   ✗ Error: " . mysqli_error($con) . "\n";
        return false;
    }
    
    // Agregar índice en DNI para optimizar búsquedas
    $result = mysqli_query($con, "SHOW INDEX FROM registro WHERE Key_name = 'idx_registro_dni'");
    if (mysqli_num_rows($result) == 0) {
        echo "2. Agregando índice en columna DNI...\n";
        $sql = "CREATE INDEX idx_registro_dni ON registro(DNI)";
        if (mysqli_query($con, $sql)) {
            echo "   ✓ Índice idx_registro_dni creado\n";
        } else {
            echo "   ✗ Error: " . mysqli_error($con) . "\n";
        }
    } else {
        echo "2. ✓ El índice idx_registro_dni ya existe\n";
    }
    
    echo "\n✅ Migración completada: Ahora la tabla registro tiene un identificador único (id)\n";
    return true;
}

/**
 * Migración 2: Asegurar que Telefono sea VARCHAR(50)
 */
function migrate_telefono_varchar($con) {
    $result = mysqli_query($con, "DESCRIBE paciente");
    $isVarchar = false;
    while ($row = mysqli_fetch_assoc($result)) {
        if ($row['Field'] === 'Telefono' && strpos($row['Type'], 'varchar') !== false) {
            $isVarchar = true;
            break;
        }
    }
    
    if ($isVarchar) {
        echo "✓ El campo Telefono ya es VARCHAR\n";
        return true;
    }
    
    echo "Modificando campo Telefono a VARCHAR(50)...\n";
    $sql = "ALTER TABLE paciente MODIFY COLUMN Telefono VARCHAR(50) DEFAULT NULL";
    
    if (mysqli_query($con, $sql)) {
        echo "   ✓ Campo Telefono modificado exitosamente\n";
        return true;
    } else {
        echo "   ✗ Error: " . mysqli_error($con) . "\n";
        return false;
    }
}

// Ejecutar todas las migraciones
echo "=== Sistema de Migraciones ===\n\n";

echo "Ejecutando: " . $migrations[1] . "\n";
migrate_registro_pk($con);

echo "\n";
echo "Ejecutando: " . $migrations[2] . "\n";
migrate_telefono_varchar($con);

echo "\n=== Fin de migraciones ===\n";

mysqli_close($con);