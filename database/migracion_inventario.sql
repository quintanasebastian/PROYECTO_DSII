-- =============================================================================
-- Migración: añadir inventario a una base vivimostodos YA EXISTENTE
-- Ejecutar UNA VEZ en phpMyAdmin → SQL, sobre la base vivimostodos.
-- Regla cantidad_disponible <= cantidad_total: validada en PHP (sin CHECK en BD).
-- =============================================================================

USE vivimostodos;

CREATE TABLE IF NOT EXISTS categorias_insumo (
  id_categoria INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  nombre VARCHAR(80) NOT NULL,
  descripcion VARCHAR(255) NULL DEFAULT NULL,
  CONSTRAINT uq_categoria_nombre UNIQUE (nombre)
) ENGINE=InnoDB COMMENT='Clasificacion insumos salon, 1:N con inventario';

INSERT IGNORE INTO categorias_insumo (nombre, descripcion) VALUES
  ('Mobiliario', 'Sillas, mesas, tableros y elementos de montaje'),
  ('Cocina y servicio', 'Utensilios, vajilla, neveras, dispensadores'),
  ('Sonido y multimedia', 'Equipos de audio, micrófonos, proyectores'),
  ('Decoración y otros', 'Manteles, letreros, material diverso');

CREATE TABLE IF NOT EXISTS inventario (
  id_insumo INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  id_categoria INT UNSIGNED NOT NULL COMMENT 'FK a categorias_insumo',
  codigo_interno VARCHAR(40) NULL DEFAULT NULL,
  nombre VARCHAR(150) NOT NULL,
  descripcion TEXT NULL,
  cantidad_total INT UNSIGNED NOT NULL DEFAULT 0,
  cantidad_disponible INT UNSIGNED NOT NULL DEFAULT 0,
  unidad_medida ENUM('unidad', 'par', 'juego', 'metro', 'otro') NOT NULL DEFAULT 'unidad',
  estado ENUM('operativo', 'en_revision', 'baja') NOT NULL DEFAULT 'operativo',
  fecha_registro TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  fecha_actualizacion TIMESTAMP NULL DEFAULT NULL ON UPDATE CURRENT_TIMESTAMP,
  CONSTRAINT fk_inventario_categoria FOREIGN KEY (id_categoria)
    REFERENCES categorias_insumo (id_categoria)
    ON UPDATE CASCADE
    ON DELETE RESTRICT,
  CONSTRAINT uq_inventario_codigo UNIQUE (codigo_interno)
) ENGINE=InnoDB COMMENT='Insumos del salon por categoria';
