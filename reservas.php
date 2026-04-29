<?php
require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/config/database.php';
require_login();

$es_admin_o_supervisor = is_admin_or_supervisor();
$es_residente = ($_SESSION['nombre_rol'] ?? '') === 'residente';
$mi_id = $_SESSION['user_id'] ?? 0;

$flash_ok = $_SESSION['flash_ok'] ?? '';
$flash_error = $_SESSION['flash_error'] ?? '';
unset($_SESSION['flash_ok'], $_SESSION['flash_error']);

// Obtener estados para select
$estados = db()->query('SELECT id_estado, nombre FROM estados_reserva ORDER BY id_estado')->fetchAll();
$estados_map = array_column($estados, 'nombre', 'id_estado');

// Obtener usuarios para select (solo admin/supervisor)
$usuarios = [];
if ($es_admin_o_supervisor) {
    $usuarios = db()->query('SELECT id_usuario, nombre FROM usuarios WHERE estado = "activo" ORDER BY nombre')->fetchAll();
}

// Procesar acciones POST
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';

    // Crear nueva reserva (residente o admin)
    if ($action === 'crear') {
        $fecha = trim($_POST['fecha_reserva'] ?? '');
        $hora_inicio = trim($_POST['hora_inicio'] ?? '');
        $hora_fin = trim($_POST['hora_fin'] ?? '');
        $motivo = trim($_POST['motivo'] ?? '');

        // Validaciones
        $errores = [];
        if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $fecha)) {
            $errores[] = 'Fecha inválida.';
        }
        if (!preg_match('/^\d{2}:\d{2}$/', $hora_inicio)) {
            $errores[] = 'Hora de inicio inválida.';
        }
        if (!preg_match('/^\d{2}:\d{2}$/', $hora_fin)) {
            $errores[] = 'Hora de fin inválida.';
        }
        if ($hora_inicio >= $hora_fin) {
            $errores[] = 'La hora de fin debe ser posterior a la hora de inicio.';
        }
        if ($motivo === '') {
            $errores[] = 'El motivo es obligatorio.';
        }

        if (empty($errores)) {
            try {
                // El usuario puede ser el mismo o seleccionado por admin
                $id_usuario = $es_admin_o_supervisor ? (int) ($_POST['id_usuario'] ?? $mi_id) : $mi_id;
                if ($id_usuario <= 0) {
                    $id_usuario = $mi_id;
                }

                $stmt = db()->prepare('INSERT INTO reservas (id_usuario, id_estado, fecha_reserva, hora_inicio, hora_fin, motivo) VALUES (?, 1, ?, ?, ?, ?)');
                $stmt->execute([$id_usuario, $fecha, $hora_inicio, $hora_fin, $motivo]);
                $_SESSION['flash_ok'] = 'Reserva creada correctamente. Pendiente de aprobación.';
            } catch (PDOException $e) {
                $_SESSION['flash_error'] = 'No se pudo crear la reserva. Verifica que no haya conflictos de horario.';
            }
        } else {
            $_SESSION['flash_error'] = implode(' ', $errores);
        }
    }
    // Aprobar o rechazar reserva (solo admin/supervisor)
    elseif (($action === 'aprobar' || $action === 'rechazar') && $es_admin_o_supervisor) {
        $id_reserva = (int) ($_POST['id_reserva'] ?? 0);
        $observaciones = trim($_POST['observaciones'] ?? '');
        $nuevo_estado = $action === 'aprobar' ? 2 : 3; // 2=aprobada, 3=rechazada

        if ($id_reserva > 0) {
            try {
                $stmt = db()->prepare('UPDATE reservas SET id_estado = ?, observaciones = ? WHERE id_reserva = ?');
                $stmt->execute([$nuevo_estado, $observaciones === '' ? null : $observaciones, $id_reserva]);
                $_SESSION['flash_ok'] = $action === 'aprobar' ? 'Reserva aprobada.' : 'Reserva rechazada.';
            } catch (PDOException $e) {
                $_SESSION['flash_error'] = 'No se pudo actualizar la reserva.';
            }
        }
    }
    // Cancelar reserva (propietario o admin)
    elseif ($action === 'cancelar') {
        $id_reserva = (int) ($_POST['id_reserva'] ?? 0);
        if ($id_reserva > 0) {
            // Verificar que el usuario es propietario o admin
            $stmt = db()->prepare('SELECT id_usuario FROM reservas WHERE id_reserva = ?');
            $stmt->execute([$id_reserva]);
            $reserva = $stmt->fetch();

            if ($reserva && ($reserva['id_usuario'] == $mi_id || $es_admin_o_supervisor)) {
                try {
                    $upd = db()->prepare('UPDATE reservas SET id_estado = 4 WHERE id_reserva = ?'); // 4=cancelada
                    $upd->execute([$id_reserva]);
                    $_SESSION['flash_ok'] = 'Reserva cancelada.';
                } catch (PDOException $e) {
                    $_SESSION['flash_error'] = 'No se pudo cancelar la reserva.';
                }
            }
        }
    }

    header('Location: reservas.php');
    exit;
}

// Consultar reservas según rol
if ($es_admin_o_supervisor) {
    // Admin/supervisor: todas las reservas
    $reservas = db()->query(
        'SELECT r.id_reserva, r.id_usuario, r.fecha_reserva, r.hora_inicio, r.hora_fin, r.motivo, r.observaciones, r.fecha_solicitud,
                u.nombre AS nombre_usuario, u.correo, e.nombre AS estado
         FROM reservas r
         INNER JOIN usuarios u ON u.id_usuario = r.id_usuario
         INNER JOIN estados_reserva e ON e.id_estado = r.id_estado
         ORDER BY r.fecha_reserva DESC, r.hora_inicio DESC'
    )->fetchAll();
} else {
    // Residente: solo sus reservas
    $stmt = db()->prepare(
        'SELECT r.id_reserva, r.id_usuario, r.fecha_reserva, r.hora_inicio, r.hora_fin, r.motivo, r.observaciones, r.fecha_solicitud,
                u.nombre AS nombre_usuario, e.nombre AS estado
         FROM reservas r
         INNER JOIN usuarios u ON u.id_usuario = r.id_usuario
         INNER JOIN estados_reserva e ON e.id_estado = r.id_estado
         WHERE r.id_usuario = ?
         ORDER BY r.fecha_reserva DESC, r.hora_inicio DESC'
    );
    $stmt->execute([$mi_id]);
    $reservas = $stmt->fetchAll();
}

$titulo_pagina = 'Reservas';
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Reservas — Vivimostodos</title>
    <link rel="stylesheet" href="assets/css/style.css">
</head>
<body class="app-body">
<?php require __DIR__ . '/includes/topbar.php'; ?>

<main class="content content-wide">
    <h1>Reservas del salón social</h1>

    <?php if ($flash_ok !== ''): ?>
        <p class="msg-ok" role="status"><?= htmlspecialchars($flash_ok, ENT_QUOTES, 'UTF-8') ?></p>
    <?php endif; ?>
    <?php if ($flash_error !== ''): ?>
        <p class="msg-error" role="alert"><?= htmlspecialchars($flash_error, ENT_QUOTES, 'UTF-8') ?></p>
    <?php endif; ?>

    <?php if ($es_residente || $es_admin_o_supervisor): ?>
    <section class="section-block">
        <h2><?= $es_admin_o_supervisor ? 'Crear reserva para usuario' : 'Solicitar nueva reserva' ?></h2>
        <form method="post" action="reservas.php" class="form-grid">
            <input type="hidden" name="action" value="crear">
            
            <?php if ($es_admin_o_supervisor && count($usuarios) > 0): ?>
            <div>
                <label for="id_usuario">Usuario</label>
                <select id="id_usuario" name="id_usuario" required>
                    <option value="">Seleccionar...</option>
                    <?php foreach ($usuarios as $u): ?>
                        <option value="<?= (int) $u['id_usuario'] ?>"><?= htmlspecialchars($u['nombre'], ENT_QUOTES, 'UTF-8') ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <?php endif; ?>

            <div>
                <label for="fecha_reserva">Fecha</label>
                <input type="date" id="fecha_reserva" name="fecha_reserva" required min="<?= date('Y-m-d') ?>">
            </div>
            <div>
                <label for="hora_inicio">Hora de inicio</label>
                <input type="time" id="hora_inicio" name="hora_inicio" required>
            </div>
            <div>
                <label for="hora_fin">Hora de fin</label>
                <input type="time" id="hora_fin" name="hora_fin" required>
            </div>
            <div class="span-2">
                <label for="motivo">Motivo / Evento</label>
                <input type="text" id="motivo" name="motivo" required maxlength="255" placeholder="Ej: Cumpleaños, reunión familiar, evento comunitario">
            </div>
            <div class="form-actions">
                <button type="submit" class="btn-primary">Solicitar reserva</button>
            </div>
        </form>
    </section>
    <?php endif; ?>

    <section class="section-block">
        <h2><?= $es_admin_o_supervisor ? 'Todas las reservas' : 'Mis reservas' ?></h2>
        
        <?php if (empty($reservas)): ?>
            <p class="hint">No hay reservas registradas.</p>
        <?php else: ?>
            <table class="data-table">
                <thead>
                    <tr>
                        <?php if ($es_admin_o_supervisor): ?>
                            <th>Usuario</th>
                        <?php endif; ?>
                        <th>Fecha</th>
                        <th>Horario</th>
                        <th>Motivo</th>
                        <th>Estado</th>
                        <th>Acciones</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($reservas as $r): ?>
                        <?php
                        $estado = $r['estado'];
                        $estado_class = match($estado) {
                            'pendiente' => 'status-pending',
                            'aprobada' => 'status-approved',
                            'rechazada' => 'status-rejected',
                            'cancelada' => 'status-cancelled',
                            default => ''
                        };
                        $puede_accion = $es_admin_o_supervisor || ($r['id_usuario'] == $mi_id);
                        ?>
                        <tr>
                            <?php if ($es_admin_o_supervisor): ?>
                                <td><?= htmlspecialchars($r['nombre_usuario'], ENT_QUOTES, 'UTF-8') ?></td>
                            <?php endif; ?>
                            <td><?= htmlspecialchars($r['fecha_reserva'], ENT_QUOTES, 'UTF-8') ?></td>
                            <td><?= htmlspecialchars(substr($r['hora_inicio'], 0, 5) . ' - ' . substr($r['hora_fin'], 0, 5), ENT_QUOTES, 'UTF-8') ?></td>
                            <td><?= htmlspecialchars($r['motivo'], ENT_QUOTES, 'UTF-8') ?></td>
                            <td><span class="status-badge <?= $estado_class ?>"><?= htmlspecialchars(ucfirst($estado), ENT_QUOTES, 'UTF-8') ?></span></td>
                            <td>
                                <?php if ($es_admin_o_supervisor && $estado === 'pendiente'): ?>
                                    <form method="post" action="reservas.php" style="display:inline;">
                                        <input type="hidden" name="action" value="aprobar">
                                        <input type="hidden" name="id_reserva" value="<?= (int) $r['id_reserva'] ?>">
                                        <button type="submit" class="btn-small btn-success">Aprobar</button>
                                    </form>
                                    <form method="post" action="reservas.php" style="display:inline;">
                                        <input type="hidden" name="action" value="rechazar">
                                        <input type="hidden" name="id_reserva" value="<?= (int) $r['id_reserva'] ?>">
                                        <button type="submit" class="btn-small btn-danger">Rechazar</button>
                                    </form>
                                <?php elseif ($puede_accion && $estado === 'pendiente'): ?>
                                    <form method="post" action="reservas.php" style="display:inline;">
                                        <input type="hidden" name="action" value="cancelar">
                                        <input type="hidden" name="id_reserva" value="<?= (int) $r['id_reserva'] ?>">
                                        <button type="submit" class="btn-small btn-warning">Cancelar</button>
                                    </form>
                                <?php endif; ?>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        <?php endif; ?>
    </section>
</main>

<?php require __DIR__ . '/includes/layout_end.php'; ?>
</body>
</html>