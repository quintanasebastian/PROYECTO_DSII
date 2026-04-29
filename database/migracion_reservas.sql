-- =============================================================================
-- Migración: añadir sistema de reservas del salón social
-- Ejecutar UNA VEZ en phpMyAdmin → SQL, sobre la base vivimostodos.
-- =============================================================================

USE vivimostodos;

-- ---------------------------------------------------------------------------
-- Estados de reserva
-- ---------------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS estados_reserva (
  id_estado INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  nombre ENUM('pendiente', 'aprobada', 'rechazada', 'cancelada') NOT NULL UNIQUE
) ENGINE=InnoDB COMMENT='Estados posibles de una reserva';

INSERT IGNORE INTO estados_reserva (nombre) VALUES
  ('pendiente'),
  ('aprobada'),
  ('rechazada'),
  ('cancelada');

-- ---------------------------------------------------------------------------
-- Reservas del salón social
-- ---------------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS reservas (
  id_reserva INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  id_usuario INT UNSIGNED NOT NULL COMMENT 'FK a usuarios (solicitante)',
  id_estado INT UNSIGNED NOT NULL DEFAULT 1 COMMENT 'FK a estados_reserva, por defecto pendiente',
  fecha_reserva DATE NOT NULL COMMENT 'Fecha solicitada para la reserva',
  hora_inicio TIME NOT NULL COMMENT 'Hora de inicio de la reserva',
  hora_fin TIME NOT NULL COMMENT 'Hora de fin de la reserva',
  motivo VARCHAR(255) NOT NULL COMMENT 'Motivo o descripción del evento',
  observaciones TEXT NULL COMMENT 'Observaciones del administrador',
  fecha_solicitud TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  fecha_actualizacion TIMESTAMP NULL DEFAULT NULL ON UPDATE CURRENT_TIMESTAMP,
  CONSTRAINT fk_reservas_usuario FOREIGN KEY (id_usuario)
    REFERENCES usuarios (id_usuario)
    ON DELETE RESTRICT
    ON UPDATE CASCADE,
  CONSTRAINT fk_reservas_estado FOREIGN KEY (id_estado)
    REFERENCES estados_reserva (id_estado)
    ON UPDATE CASCADE
    ON DELETE RESTRICT,
  CONSTRAINT chk_hora_fin CHECK (hora_fin > hora_inicio)
) ENGINE=InnoDB COMMENT='Reservas del salon social';

-- Índices para búsquedas frecuentes
CREATE INDEX idx_reservas_fecha ON reservas (fecha_reserva);
CREATE INDEX idx_reservas_estado ON reservas (id_estado);
CREATE INDEX idx_reservas_usuario ON reservas (id_usuario);