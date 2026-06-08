-- Migración para agregar PRIMARY KEY autoincrement a la tabla registro
-- Ejecutar en MySQL: mysql -u root -p nombre_base_datos < migrate_registro_add_id.sql

-- Agregar columna id como PRIMARY KEY AUTO_INCREMENT
ALTER TABLE registro ADD COLUMN id INT AUTO_INCREMENT PRIMARY KEY FIRST;

-- Agregar índice en DNI para optimizar búsquedas
CREATE INDEX idx_registro_dni ON registro(DNI);