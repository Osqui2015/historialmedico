<?php
/**
 * Migración para agregar PRIMARY KEY autoincrement a la tabla registro
 * Esto permite identificar unívocamente cada registro médico
 */

require_once __DIR__ . '/conMedico.php';

if (!$conMedico) {
    die("Error de conexión a la base de datos\n");
}

echo "=== Migración: Agregar PRIMARY KEY a tabla registro ===\n\n";

// Verificar si la columna 'id' ya existe
$result = mysqli_query($conMedico, "SHOW COLUMNS FROM registro LIKE 'id'");

if (mysqli_num_rows($result) > 0) {
    echo "✓ La columna 'id' ya existe en la tabla registro\n";
} else {
    echo "1. Agregando columna 'id' como PRIMARY KEY AUTO_INCREMENT...\n";
    
    // Agregar columna id
    $sql1 = "ALTER TABLE registro ADD COLUMN id INT AUTO_INCREMENT PRIMARY KEY FIRST";
    if (mysqli_query($conMedico, $sql1)) {
        echo "   ✓ Columna 'id' agregada exitosamente\n";
    } else {
        echo "   ✗ Error: " . mysqli_error($conMedico) . "\n";
    }
}

// Verificar si hay índices existentes
$result = mysqli_query($conMedico, "SHOW INDEX FROM registro WHERE Key_name = 'idx_registro_dni'");
if (mysqli_num_rows($result) == 0) {
    echo "\n2. Agregando índice en columna DNI para optimizar búsquedas...\n";
    $sql2 = "CREATE INDEX idx_registro_dni ON registro(DNI)";
    if (mysqli_query($conMedico, $sql2)) {
        echo "   ✓ Índice idx_registro_dni creado\n";
    } else {
        echo "   ✗ Error: " . mysqli_error($conMedico) . "\n";
    }
} else {
    echo "2. ✓ El índice idx_registro_dni ya existe\n";
}

echo "\n=== Migración completada ===\n";
echo "Ahora la tabla registro tiene un identificador único (id) para cada registro médico.\n";

mysqli_close($conMedico);
?>