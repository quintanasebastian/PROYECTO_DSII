<?php
require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/config/database.php';
require_login();

// Cargar modelos y controladores
require_once __DIR__ . '/app/Models/ReservationModel.php';
require_once __DIR__ . '/app/Controllers/ReservationController.php';

// Ejecutar controlador y obtener datos
extract(ReservationController::handleRequest());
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
                <?php
                $fecha_minima = new DateTime();
                $fecha_minima->add(new DateInterval('PT48H'));
                $fecha_maxima = new DateTime();
                $fecha_maxima->add(new DateInterval('P90D'));
                ?>
                <input type="date" id="fecha_reserva" name="fecha_reserva" required min="<?= $fecha_minima->format('Y-m-d') ?>" max="<?= $fecha_maxima->format('Y-m-d') ?>">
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