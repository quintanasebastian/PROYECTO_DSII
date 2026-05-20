<?php

class ReservationController
{
    public static function handleRequest()
    {
        $es_admin_o_supervisor = is_admin_or_supervisor();
        $es_residente = ($_SESSION['nombre_rol'] ?? '') === 'residente';
        $mi_id = $_SESSION['user_id'] ?? 0;

        $flash_ok = $_SESSION['flash_ok'] ?? '';
        $flash_error = $_SESSION['flash_error'] ?? '';
        unset($_SESSION['flash_ok'], $_SESSION['flash_error']);

        $estados = ReservationModel::getReservationStates();

        $usuarios = [];
        if ($es_admin_o_supervisor) {
            $usuarios = ReservationModel::getActiveUsers();
        }

        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            self::handlePostAction($es_admin_o_supervisor, $mi_id);
        }

        if ($es_admin_o_supervisor) {
            $reservas = ReservationModel::getAllReservations();
        } else {
            $reservas = ReservationModel::getReservationsByUser($mi_id);
        }

        $titulo_pagina = 'Reservas';

        return compact('es_admin_o_supervisor', 'es_residente', 'mi_id', 'flash_ok', 'flash_error', 'estados', 'usuarios', 'reservas', 'titulo_pagina');
    }

    private static function handlePostAction(bool $es_admin_o_supervisor, int $mi_id)
    {
        $action = $_POST['action'] ?? '';

        if ($action === 'crear') {
            self::handleCreateReservation($es_admin_o_supervisor, $mi_id);
        } elseif ($action === 'aprobar' || $action === 'rechazar') {
            if ($es_admin_o_supervisor) {
                self::handleApproveOrReject($action);
            }
        } elseif ($action === 'cancelar') {
            self::handleCancelReservation($es_admin_o_supervisor, $mi_id);
        }

        header('Location: reservas.php');
        exit;
    }

    private static function handleCreateReservation(bool $es_admin_o_supervisor, int $mi_id)
    {
        $fecha       = trim($_POST['fecha_reserva'] ?? '');
        $hora_inicio = trim($_POST['hora_inicio'] ?? '');
        $hora_fin    = trim($_POST['hora_fin'] ?? '');
        $motivo      = trim($_POST['motivo'] ?? '');

        $errores = [];

        // ── Fecha ─────────────────────────────────────────────────────────────
        $fecha_valida = false;
        if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $fecha)) {
            $errores[] = 'Fecha inválida.';
        } else {
            $fecha_obj = DateTime::createFromFormat('Y-m-d', $fecha);
            if ($fecha_obj === false) {
                $errores[] = 'Fecha inválida.';
            } else {
                $ahora        = new DateTime();
                $fecha_minima = (clone $ahora)->add(new DateInterval('PT48H'));
                $fecha_maxima = (clone $ahora)->add(new DateInterval('P90D'));

                if ($fecha_obj < $fecha_minima) {
                    $errores[] = 'Debe reservar con al menos 48 horas de anticipación.';
                } elseif ($fecha_obj > $fecha_maxima) {
                    $errores[] = 'No puede reservar con más de 90 días de anticipación.';
                } else {
                    $fecha_valida = true;
                }
            }
        }

        // ── Horas ─────────────────────────────────────────────────────────────
        $horas_validas = true;
        if (!preg_match('/^\d{2}:\d{2}$/', $hora_inicio)) {
            $errores[]    = 'Hora de inicio inválida.';
            $horas_validas = false;
        } elseif ($hora_inicio < '12:00') {
            $errores[]    = 'El salón se presta a partir de las 12:00 (mediodía).';
            $horas_validas = false;
        }
        if (!preg_match('/^\d{2}:\d{2}$/', $hora_fin)) {
            $errores[]    = 'Hora de fin inválida.';
            $horas_validas = false;
        }
        if ($horas_validas) {
            // '00:00' = medianoche, válido como hora de cierre
            $fin_medianoche = ($hora_fin === '00:00');
            if (!$fin_medianoche && $hora_inicio >= $hora_fin) {
                $errores[] = 'La hora de fin debe ser posterior a la hora de inicio (o 00:00 para medianoche).';
            }
        }

        if ($motivo === '') {
            $errores[] = 'El motivo es obligatorio.';
        }

        // ── Req 8: una sola reserva por día ───────────────────────────────────
        if ($fecha_valida && empty($errores)) {
            if (ReservationModel::hasApprovedOrPendingOnDate($fecha)) {
                $errores[] = 'Ya existe una reserva pendiente o aprobada para esa fecha. El salón solo admite una reserva por día.';
            }
        }

        if (empty($errores)) {
            try {
                $id_usuario = $es_admin_o_supervisor ? (int) ($_POST['id_usuario'] ?? $mi_id) : $mi_id;
                if ($id_usuario <= 0) {
                    $id_usuario = $mi_id;
                }
                ReservationModel::createReservation($id_usuario, $fecha, $hora_inicio, $hora_fin, $motivo);
                $_SESSION['flash_ok'] = 'Reserva creada correctamente. Pendiente de aprobación.';
            } catch (PDOException $e) {
                $_SESSION['flash_error'] = 'No se pudo crear la reserva. Es posible que ya exista una para esa fecha.';
            }
        } else {
            $_SESSION['flash_error'] = implode(' ', $errores);
        }
    }

    private static function handleApproveOrReject(string $action)
    {
        $id_reserva    = (int) ($_POST['id_reserva'] ?? 0);
        $observaciones = trim($_POST['observaciones'] ?? '');
        $nuevo_estado  = $action === 'aprobar' ? 2 : 3;

        if ($id_reserva > 0) {
            try {
                ReservationModel::updateReservationStatus($id_reserva, $nuevo_estado, $observaciones);
                $_SESSION['flash_ok'] = $action === 'aprobar' ? 'Reserva aprobada.' : 'Reserva rechazada.';
            } catch (PDOException $e) {
                $_SESSION['flash_error'] = 'No se pudo actualizar la reserva.';
            }
        }
    }

    private static function handleCancelReservation(bool $es_admin_o_supervisor, int $mi_id)
    {
        $id_reserva = (int) ($_POST['id_reserva'] ?? 0);
        if ($id_reserva > 0) {
            $reserva = ReservationModel::getReservationById($id_reserva);
            if ($reserva && ($reserva['id_usuario'] == $mi_id || $es_admin_o_supervisor)) {
                try {
                    ReservationModel::cancelReservation($id_reserva);
                    $_SESSION['flash_ok'] = 'Reserva cancelada.';
                } catch (PDOException $e) {
                    $_SESSION['flash_error'] = 'No se pudo cancelar la reserva.';
                }
            }
        }
    }
}
