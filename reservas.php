<?php
require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/config/database.php';
require_login();

require_once __DIR__ . '/app/Models/ReservationModel.php';
require_once __DIR__ . '/app/Controllers/ReservationController.php';

extract(ReservationController::handleRequest());

function semaphore_class(string $fecha, string $estado): string {
    if (!in_array($estado, ['pendiente', 'aprobada'])) return 'sem-grey';
    $hoy   = new DateTime(); $hoy->setTime(0,0,0);
    $dt    = new DateTime($fecha);
    if ($dt < $hoy) return 'sem-grey';
    $dias  = (int) $hoy->diff($dt)->days;
    if ($dias <= 2)  return 'sem-red';
    if ($dias <= 5)  return 'sem-yellow';
    return 'sem-green';
}
function semaphore_title(string $fecha, string $estado): string {
    if (!in_array($estado, ['pendiente', 'aprobada'])) return '';
    $hoy = new DateTime(); $hoy->setTime(0,0,0);
    $dt  = new DateTime($fecha);
    if ($dt < $hoy) return 'Reserva pasada';
    $dias = (int) $hoy->diff($dt)->days;
    if ($dias === 0) return 'Hoy';
    if ($dias === 1) return 'Mañana';
    return "En $dias días";
}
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
        <p class="hint" style="margin-top:0;margin-bottom:1rem;">
            El salón está disponible <strong>de 12:00 (mediodía) a 00:00 (medianoche)</strong>.
            Solo se admite <strong>una reserva por día</strong>. Mínimo 48 h de anticipación.
        </p>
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
                $fecha_minima = (new DateTime())->add(new DateInterval('PT48H'));
                $fecha_maxima = (new DateTime())->add(new DateInterval('P90D'));
                ?>
                <input type="date" id="fecha_reserva" name="fecha_reserva" required
                       min="<?= $fecha_minima->format('Y-m-d') ?>"
                       max="<?= $fecha_maxima->format('Y-m-d') ?>">
            </div>
            <div>
                <label for="hora_inicio">Hora de inicio <span class="hint-inline">(desde 12:00)</span></label>
                <input type="time" id="hora_inicio" name="hora_inicio" required min="12:00">
            </div>
            <div>
                <label for="hora_fin">Hora de fin <span class="hint-inline">(hasta 00:00)</span></label>
                <input type="time" id="hora_fin" name="hora_fin" required>
            </div>
            <div class="span-2">
                <label for="motivo">Motivo / Evento</label>
                <input type="text" id="motivo" name="motivo" required maxlength="255"
                       placeholder="Ej: Cumpleaños, reunión familiar, evento comunitario">
            </div>
            <div class="form-actions">
                <button type="submit" class="btn-primary">Solicitar reserva</button>
            </div>
        </form>
    </section>
    <?php endif; ?>

    <section class="section-block">
        <h2><?= $es_admin_o_supervisor ? 'Todas las reservas' : 'Mis reservas' ?></h2>

        <?php if ($es_admin_o_supervisor): ?>
        <div class="sem-legend">
            <span class="sem-dot sem-green"></span> &gt;5 días &nbsp;
            <span class="sem-dot sem-yellow"></span> 3–5 días &nbsp;
            <span class="sem-dot sem-red"></span> 0–2 días &nbsp;
            <span class="sem-dot sem-grey"></span> Pasada / inactiva
        </div>
        <?php endif; ?>

        <?php if (empty($reservas)): ?>
            <p class="hint">No hay reservas registradas.</p>
        <?php else: ?>
            <div class="table-wrap">
            <table class="data-table">
                <thead>
                    <tr>
                        <?php if ($es_admin_o_supervisor): ?>
                            <th>Alerta</th>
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
                        $estado       = $r['estado'];
                        $estado_class = match($estado) {
                            'pendiente' => 'status-pending',
                            'aprobada'  => 'status-approved',
                            'rechazada' => 'status-rejected',
                            'cancelada' => 'status-cancelled',
                            default     => ''
                        };
                        $puede_accion = $es_admin_o_supervisor || ($r['id_usuario'] == $mi_id);
                        $sem_class    = semaphore_class($r['fecha_reserva'], $estado);
                        $sem_title    = semaphore_title($r['fecha_reserva'], $estado);
                        ?>
                        <tr>
                            <?php if ($es_admin_o_supervisor): ?>
                                <td class="cell-sem">
                                    <span class="sem-dot <?= $sem_class ?>" title="<?= htmlspecialchars($sem_title) ?>"></span>
                                </td>
                                <td><?= htmlspecialchars($r['nombre_usuario'], ENT_QUOTES, 'UTF-8') ?></td>
                            <?php endif; ?>
                            <td><?= htmlspecialchars(date('d/m/Y', strtotime($r['fecha_reserva'])), ENT_QUOTES, 'UTF-8') ?></td>
                            <td><?= htmlspecialchars(substr($r['hora_inicio'], 0, 5) . ' – ' . substr($r['hora_fin'], 0, 5), ENT_QUOTES, 'UTF-8') ?></td>
                            <td><?= htmlspecialchars($r['motivo'], ENT_QUOTES, 'UTF-8') ?></td>
                            <td><span class="status-badge <?= $estado_class ?>"><?= htmlspecialchars(ucfirst($estado), ENT_QUOTES, 'UTF-8') ?></span></td>
                            <td>
                                <?php if ($es_admin_o_supervisor && $estado === 'pendiente'): ?>
                                    <form method="post" action="reservas.php" class="form-inline">
                                        <input type="hidden" name="action" value="aprobar">
                                        <input type="hidden" name="id_reserva" value="<?= (int) $r['id_reserva'] ?>">
                                        <button type="submit" class="btn-small btn-success">Aprobar</button>
                                    </form>
                                    <form method="post" action="reservas.php" class="form-inline">
                                        <input type="hidden" name="action" value="rechazar">
                                        <input type="hidden" name="id_reserva" value="<?= (int) $r['id_reserva'] ?>">
                                        <button type="submit" class="btn-small btn-danger">Rechazar</button>
                                    </form>
                                <?php elseif ($puede_accion && $estado === 'pendiente'): ?>
                                    <form method="post" action="reservas.php" class="form-inline">
                                        <input type="hidden" name="action" value="cancelar">
                                        <input type="hidden" name="id_reserva" value="<?= (int) $r['id_reserva'] ?>">
                                        <button type="submit" class="btn-small btn-warning">Cancelar</button>
                                    </form>
                                <?php else: ?>
                                    <span class="hint-inline">—</span>
                                <?php endif; ?>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
            </div>
        <?php endif; ?>
    </section>
</main>

<?php require __DIR__ . '/includes/layout_end.php'; ?>
</body>
</html>
