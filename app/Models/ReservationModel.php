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
                    u.nombre AS nombre_usuario, u.correo, e.nombre AS estado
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
}
