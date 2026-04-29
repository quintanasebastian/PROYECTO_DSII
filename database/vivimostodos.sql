-- =============================================================================
-- Base de datos: vivimostodos — esquema completo (usuarios, roles, inventario)
-- Importar desde phpMyAdmin o: mysql -u root < vivimostodos.sql
-- Motor: InnoDB, UTF-8. Las FK relacionan insumos con categorías (salón social).
-- =============================================================================

SET NAMES utf8mb4;
SET FOREIGN_KEY_CHECKS = 0;

CREATE DATABASE IF NOT EXISTS vivimostodos
  CHARACTER SET utf8mb4
  COLLATE utf8mb4_unicode_ci;

USE vivimostodos;

-- Orden de borrado: primero tablas dependientes
DROP TABLE IF EXISTS inventario;
DROP TABLE IF EXISTS categorias_insumo;
DROP TABLE IF EXISTS usuarios;
DROP TABLE IF EXISTS roles;

-- ---------------------------------------------------------------------------
-- Roles de aplicación (RF usuarios)
-- ---------------------------------------------------------------------------
CREATE TABLE roles (
  id_rol INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  nombre_rol VARCHAR(50) NOT NULL UNIQUE
) ENGINE=InnoDB;

INSERT INTO roles (nombre_rol) VALUES
  ('administrador'),
  ('residente'),
  ('supervisor');

-- ---------------------------------------------------------------------------
-- Usuarios del sistema
-- ---------------------------------------------------------------------------
CREATE TABLE usuarios (
  id_usuario INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  nombre VARCHAR(120) NOT NULL,
  correo VARCHAR(120) NOT NULL UNIQUE,
  contrasena VARCHAR(255) NOT NULL,
  estado ENUM('activo', 'inactivo') NOT NULL DEFAULT 'activo',
  id_rol INT UNSIGNED NOT NULL,
  CONSTRAINT fk_usuarios_rol FOREIGN KEY (id_rol) REFERENCES roles (id_rol)
) ENGINE=InnoDB;

-- Contraseña por defecto: admin123
INSERT INTO usuarios (nombre, correo, contrasena, estado, id_rol) VALUES
  (
    'Administrador',
    'admin@vivimostodos.local',
    '$2y$10$AKRSjJo6CiSu9zsBXaXLCu5VXj4uJveuxB2OP7iczrQZAHwquAYqi',
    'activo',
    1
  );

-- ---------------------------------------------------------------------------
-- Categorías de insumos (tabla maestra)
-- Agrupa insumos por tipo (mobiliario, cocina, etc.) para relacionarlos
-- de forma normalizada. Un insumo pertenece a exactamente UNA categoría.
-- ---------------------------------------------------------------------------
CREATE TABLE categorias_insumo (
  id_categoria INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  nombre VARCHAR(80) NOT NULL,
  descripcion VARCHAR(255) NULL DEFAULT NULL,
  CONSTRAINT uq_categoria_nombre UNIQUE (nombre)
) ENGINE=InnoDB COMMENT='Clasificacion insumos, 1:N con inventario';

INSERT INTO categorias_insumo (nombre, descripcion) VALUES
  ('Mobiliario', 'Sillas, mesas, tableros y elementos de montaje'),
  ('Cocina y servicio', 'Utensilios, vajilla, neveras, dispensadores'),
  ('Sonido y multimedia', 'Equipos de audio, micrófonos, proyectores'),
  ('Decoración y otros', 'Manteles, letreros, material diverso');

-- ---------------------------------------------------------------------------
-- Inventario del salón social (insumos)
-- Relación: cada fila referencia categorias_insumo.id_categoria (FK).
-- cantidad_disponible <= cantidad_total: regla en aplicacion PHP (sin CHECK en BD).
-- ---------------------------------------------------------------------------
CREATE TABLE inventario (
  id_insumo INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  id_categoria INT UNSIGNED NOT NULL COMMENT 'FK a categorias_insumo',
  codigo_interno VARCHAR(40) NULL DEFAULT NULL COMMENT 'Codigo interno opcional unico',
  nombre VARCHAR(150) NOT NULL,
  descripcion TEXT NULL,
  cantidad_total INT UNSIGNED NOT NULL DEFAULT 0 COMMENT 'Unidades totales',
  cantidad_disponible INT UNSIGNED NOT NULL DEFAULT 0 COMMENT 'Unidades disponibles',
  unidad_medida ENUM('unidad', 'par', 'juego', 'metro', 'otro') NOT NULL DEFAULT 'unidad',
  estado ENUM('operativo', 'en_revision', 'baja') NOT NULL DEFAULT 'operativo' COMMENT 'Estado del item',
  fecha_registro TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  fecha_actualizacion TIMESTAMP NULL DEFAULT NULL ON UPDATE CURRENT_TIMESTAMP,
  CONSTRAINT fk_inventario_categoria FOREIGN KEY (id_categoria)
    REFERENCES categorias_insumo (id_categoria)
    ON UPDATE CASCADE
    ON DELETE RESTRICT,
  CONSTRAINT uq_inventario_codigo UNIQUE (codigo_interno)
) ENGINE=InnoDB COMMENT='Insumos del salon por categoria';

SET FOREIGN_KEY_CHECKS = 1;
