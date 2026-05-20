<?php

class ReservationModel
{
    public static function getReservationStates()
    {
        return db()->query('SELECT id_estado, nombre FROM estados_reserva ORDER BY id_estado')->fetchAll();
    }

    public static function getActiveUsers()
    {
        return db()->query('SELECT id_usuario, nombre FROM usuarios WHERE estado = "activo" ORDER BY nombre')->fetchAll();
    }

    public static function createReservation(int $id_usuario, string $fecha, string $hora_inicio, string $hora_fin, string $motivo): bool
    {
        $stmt = db()->prepare('INSERT INTO reservas (id_usuario, id_estado, fecha_reserva, hora_inicio, hora_fin, motivo) VALUES (?, 1, ?, ?, ?, ?)');
        return $stmt->execute([$id_usuario, $fecha, $hora_inicio, $hora_fin, $motivo]);
    }

    public static function getReservationsByUser(int $id_usuario)
    {
        $stmt = db()->prepare(
            'SELECT r.id_reserva, r.id_usuario, r.fecha_reserva, r.hora_inicio, r.hora_fin, r.motivo, r.observaciones, r.fecha_solicitud,
                    u.nombre AS nombre_usuario, e.nombre AS estado
             FROM reservas r
             INNER JOIN usuarios u ON u.id_usuario = r.id_usuario
             INNER JOIN estados_reserva e ON e.id_estado = r.id_estado
             WHERE r.id_usuario = ?
             ORDER BY r.fecha_reserva DESC, r.hora_inicio DESC'
        );
        $stmt->execute([$id_usuario]);
        return $stmt->fetchAll();
    }

    public static function getAllReservations()
    {
        return db()->query(
            'SELECT r.id_reserva, r.id_usuario, r.fecha_reserva, r.hora_inicio, r.hora_fin, r.motivo, r.observaciones, r.fecha_solicitud,
                    u.nombre AS nombre_usuario, u.correo, e.nombre AS estado,
                    DATEDIFF(r.fecha_reserva, CURDATE()) AS dias_restantes
             FROM reservas r
             INNER JOIN usuarios u ON u.id_usuario = r.id_usuario
             INNER JOIN estados_reserva e ON e.id_estado = r.id_estado
             ORDER BY r.fecha_reserva DESC, r.hora_inicio DESC'
        )->fetchAll();
    }

    public static function updateReservationStatus(int $id_reserva, int $id_estado, ?string $observaciones = null): bool
    {
        $stmt = db()->prepare('UPDATE reservas SET id_estado = ?, observaciones = ? WHERE id_reserva = ?');
        return $stmt->execute([$id_estado, $observaciones === '' ? null : $observaciones, $id_reserva]);
    }

    public static function getReservationById(int $id_reserva)
    {
        $stmt = db()->prepare('SELECT id_usuario FROM reservas WHERE id_reserva = ?');
        $stmt->execute([$id_reserva]);
        return $stmt->fetch();
    }

    public static function cancelReservation(int $id_reserva): bool
    {
        $stmt = db()->prepare('UPDATE reservas SET id_estado = 4 WHERE id_reserva = ?');
        return $stmt->execute([$id_reserva]);
    }

    // ── Req 8: one-per-day check ──────────────────────────────────────────────

    public static function hasApprovedOrPendingOnDate(string $fecha, int $exclude_id = 0): bool
    {
        $sql = 'SELECT COUNT(*) FROM reservas WHERE fecha_reserva = ? AND id_estado IN (1, 2)';
        $params = [$fecha];
        if ($exclude_id > 0) {
            $sql .= ' AND id_reserva != ?';
            $params[] = $exclude_id;
        }
        $stmt = db()->prepare($sql);
        $stmt->execute($params);
        return (int) $stmt->fetchColumn() > 0;
    }

    // ── Req 11: dashboard stats ────────────────────────────────────────────────

    public static function getCountByStatus(): array
    {
        return db()->query(
            'SELECT e.nombre AS estado, COUNT(r.id_reserva) AS total
             FROM estados_reserva e
             LEFT JOIN reservas r ON r.id_estado = e.id_estado
             GROUP BY e.id_estado, e.nombre
             ORDER BY e.id_estado'
        )->fetchAll();
    }

    public static function getCountByMonth(int $year): array
    {
        $stmt = db()->prepare(
            'SELECT MONTH(fecha_reserva) AS mes, COUNT(*) AS total
             FROM reservas
             WHERE YEAR(fecha_reserva) = ?
             GROUP BY MONTH(fecha_reserva)
             ORDER BY mes'
        );
        $stmt->execute([$year]);
        return $stmt->fetchAll();
    }

    public static function getAvailableYears(): array
    {
        $rows = db()->query(
            'SELECT DISTINCT YEAR(fecha_reserva) AS anio FROM reservas ORDER BY anio DESC'
        )->fetchAll(PDO::FETCH_COLUMN);
        $current = (int) date('Y');
        if (!in_array($current, $rows)) {
            array_unshift($rows, $current);
        }
        return $rows;
    }

    public static function getTotalCount(): int
    {
        return (int) db()->query('SELECT COUNT(*) FROM reservas')->fetchColumn();
    }

    // ── Req 10: upcoming reservations for semaphore ───────────────────────────

    public static function getUpcoming(int $days = 14): array
    {
        $stmt = db()->prepare(
            'SELECT r.id_reserva, r.fecha_reserva, r.hora_inicio, r.hora_fin, r.motivo,
                    u.nombre AS nombre_usuario, e.nombre AS estado,
                    DATEDIFF(r.fecha_reserva, CURDATE()) AS dias_restantes
             FROM reservas r
             INNER JOIN usuarios u ON u.id_usuario = r.id_usuario
             INNER JOIN estados_reserva e ON e.id_estado = r.id_estado
             WHERE r.fecha_reserva >= CURDATE()
               AND r.id_estado IN (1, 2)
               AND DATEDIFF(r.fecha_reserva, CURDATE()) <= ?
             ORDER BY r.fecha_reserva ASC, r.hora_inicio ASC'
        );
        $stmt->execute([$days]);
        return $stmt->fetchAll();
    }

    // ── Req 12: calendar data ─────────────────────────────────────────────────

    public static function getForCalendar(int $year, int $month): array
    {
        $stmt = db()->prepare(
            'SELECT r.id_reserva, r.fecha_reserva, r.hora_inicio, r.hora_fin, r.motivo,
                    u.nombre AS nombre_usuario, e.nombre AS estado
             FROM reservas r
             INNER JOIN usuarios u ON u.id_usuario = r.id_usuario
             INNER JOIN estados_reserva e ON e.id_estado = r.id_estado
             WHERE YEAR(r.fecha_reserva) = ? AND MONTH(r.fecha_reserva) = ?
             ORDER BY r.fecha_reserva, r.hora_inicio'
        );
        $stmt->execute([$year, $month]);
        return $stmt->fetchAll();
    }

    // ── Req 9: filtered export ────────────────────────────────────────────────

    public static function getAllFiltered(?string $desde, ?string $hasta, ?string $estado): array
    {
        $sql = 'SELECT r.id_reserva, r.fecha_reserva, r.hora_inicio, r.hora_fin, r.motivo,
                       r.observaciones, r.fecha_solicitud,
                       u.nombre AS nombre_usuario, u.correo, e.nombre AS estado
                FROM reservas r
                INNER JOIN usuarios u ON u.id_usuario = r.id_usuario
                INNER JOIN estados_reserva e ON e.id_estado = r.id_estado
                WHERE 1=1';
        $params = [];
        if ($desde) {
            $sql .= ' AND r.fecha_reserva >= ?';
            $params[] = $desde;
        }
        if ($hasta) {
            $sql .= ' AND r.fecha_reserva <= ?';
            $params[] = $hasta;
        }
        if ($estado && $estado !== 'todos') {
            $sql .= ' AND e.nombre = ?';
            $params[] = $estado;
        }
        $sql .= ' ORDER BY r.fecha_reserva DESC, r.hora_inicio DESC';
        $stmt = db()->prepare($sql);
        $stmt->execute($params);
        return $stmt->fetchAll();
    }

    public static function getInventoryForExport(): array
    {
        return db()->query(
            'SELECT i.codigo_interno, i.nombre, c.nombre AS categoria,
                    i.cantidad_total, i.cantidad_disponible, i.unidad_medida, i.estado, i.fecha_registro
             FROM inventario i
             INNER JOIN categorias_insumo c ON c.id_categoria = i.id_categoria
             ORDER BY c.nombre, i.nombre'
        )->fetchAll();
    }
}
