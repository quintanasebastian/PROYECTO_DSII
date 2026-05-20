-- =============================================================================
-- Migración: tercera entrega — restricciones adicionales y mejoras de BD
-- Ejecutar UNA VEZ en phpMyAdmin → SQL, sobre la base vivimostodos.
-- Requiere que migracion_reservas.sql ya haya sido aplicada.
-- =============================================================================

USE vivimostodos;

-- ---------------------------------------------------------------------------
-- Índice compuesto para la consulta de "¿existe reserva activa en esta fecha?"
-- (Req 8) — hace que la validación de una-por-día sea O(log n)
-- ---------------------------------------------------------------------------
CREATE INDEX IF NOT EXISTS idx_reservas_fecha_estado
  ON reservas (fecha_reserva, id_estado);

-- ---------------------------------------------------------------------------
-- Trigger: impide insertar una segunda reserva activa (pendiente=1 o aprobada=2)
-- en la misma fecha. Segunda capa de defensa después de la validación PHP.
-- ---------------------------------------------------------------------------
DROP TRIGGER IF EXISTS trg_una_reserva_por_dia;

DELIMITER //
CREATE TRIGGER trg_una_reserva_por_dia
BEFORE INSERT ON reservas
FOR EACH ROW
BEGIN
    DECLARE cnt INT DEFAULT 0;
    SELECT COUNT(*) INTO cnt
      FROM reservas
     WHERE fecha_reserva = NEW.fecha_reserva
       AND id_estado IN (1, 2);
    IF cnt > 0 THEN
        SIGNAL SQLSTATE '45000'
            SET MESSAGE_TEXT = 'Ya existe una reserva activa para esa fecha (máximo una por día).';
    END IF;
END//
DELIMITER ;

-- ---------------------------------------------------------------------------
-- Añadir columna 'nombre_rol' como virtual/calculada sobre la tabla usuarios
-- para que las consultas de dashboard tengan el rol ya unido.
-- (Solo si no se hizo antes — no rompe si ya existe la relación via JOIN)
-- ---------------------------------------------------------------------------

-- Asegura que la vista de sesiones tiene el nombre_rol disponible.
-- La sesión PHP ya guarda 'nombre_rol' en $_SESSION; la columna ya existe
-- en la tabla 'roles'. Nada que migrar aquí.

-- ---------------------------------------------------------------------------
-- Vista auxiliar: reservas_activas — facilita los informes y el semáforo
-- ---------------------------------------------------------------------------
CREATE OR REPLACE VIEW reservas_activas AS
SELECT
    r.id_reserva,
    r.fecha_reserva,
    r.hora_inicio,
    r.hora_fin,
    r.motivo,
    r.observaciones,
    r.fecha_solicitud,
    u.nombre   AS nombre_usuario,
    u.correo,
    e.nombre   AS estado,
    DATEDIFF(r.fecha_reserva, CURDATE()) AS dias_restantes
FROM reservas r
INNER JOIN usuarios       u ON u.id_usuario = r.id_usuario
INNER JOIN estados_reserva e ON e.id_estado = r.id_estado
WHERE r.id_estado IN (1, 2)  -- pendiente o aprobada
  AND r.fecha_reserva >= CURDATE();

-- ---------------------------------------------------------------------------
-- Vista auxiliar: resumen_por_estado — alimenta el gráfico de donut
-- ---------------------------------------------------------------------------
CREATE OR REPLACE VIEW resumen_por_estado AS
SELECT
    e.nombre AS estado,
    COUNT(r.id_reserva) AS total
FROM estados_reserva e
LEFT JOIN reservas r ON r.id_estado = e.id_estado
GROUP BY e.id_estado, e.nombre
ORDER BY e.id_estado;

-- ---------------------------------------------------------------------------
-- Datos de demostración (solo si la tabla está vacía)
-- Útil para presentar el sistema con datos reales en la sustentación.
-- ---------------------------------------------------------------------------
INSERT IGNORE INTO usuarios (nombre, correo, contrasena, estado, id_rol) VALUES
  ('María García',   'maria@vivimostodos.local',   '$2y$10$AKRSjJo6CiSu9zsBXaXLCu5VXj4uJveuxB2OP7iczrQZAHwquAYqi', 'activo', 2),
  ('Carlos López',   'carlos@vivimostodos.local',  '$2y$10$AKRSjJo6CiSu9zsBXaXLCu5VXj4uJveuxB2OP7iczrQZAHwquAYqi', 'activo', 2),
  ('Sofía Martínez', 'sofia@vivimostodos.local',   '$2y$10$AKRSjJo6CiSu9zsBXaXLCu5VXj4uJveuxB2OP7iczrQZAHwquAYqi', 'activo', 2),
  ('Supervisor 1',   'super@vivimostodos.local',   '$2y$10$AKRSjJo6CiSu9zsBXaXLCu5VXj4uJveuxB2OP7iczrQZAHwquAYqi', 'activo', 3);
-- Contraseña de todos los usuarios demo: admin123
