-- Script para cambiar el tipo de dato de la columna Telefono
-- Ejecutar en phpMyAdmin o consola MySQL

ALTER TABLE paciente MODIFY COLUMN Telefono VARCHAR(50) DEFAULT NULL;