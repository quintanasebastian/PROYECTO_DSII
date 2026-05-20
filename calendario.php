<?php
require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/config/database.php';
require_login();

require_once __DIR__ . '/app/Models/ReservationModel.php';

$titulo_pagina = 'Calendario';
$rol           = $_SESSION['nombre_rol'] ?? '';
$es_gs         = ($rol === 'administrador' || $rol === 'supervisor');
$mi_id         = (int)($_SESSION['user_id'] ?? 0);

// ── Month/year navigation ──────────────────────────────────────────────────
$hoy   = new DateTime();
$year  = (int)($_GET['year']  ?? $hoy->format('Y'));
$month = (int)($_GET['month'] ?? $hoy->format('n'));

if ($month < 1)  { $month = 12; $year--; }
if ($month > 12) { $month = 1;  $year++; }

$first_day       = new DateTime("$year-$month-01");
$days_in_month   = (int)$first_day->format('t');
$start_weekday   = (int)$first_day->format('N'); // 1=Mon … 7=Sun

// ── Previous / next month links ────────────────────────────────────────────
$prev_m = $month - 1; $prev_y = $year;
if ($prev_m < 1) { $prev_m = 12; $prev_y--; }
$next_m = $month + 1; $next_y = $year;
if ($next_m > 12) { $next_m = 1; $next_y++; }

// ── Fetch reservations ─────────────────────────────────────────────────────
$reservas_raw = [];
try {
    $all = ReservationModel::getForCalendar($year, $month);
    // For residente: only own reservations
    if (!$es_gs) {
        $all = array_filter($all, fn($r) => $r['id_usuario'] ?? null == $mi_id);
    }
    foreach ($all as $r) {
        $day = (int)date('j', strtotime($r['fecha_reserva']));
        $reservas_raw[$day][] = $r;
    }
} catch (PDOException $e) {}

$mes_nombres = ['','Enero','Febrero','Marzo','Abril','Mayo','Junio','Julio','Agosto','Septiembre','Octubre','Noviembre','Diciembre'];
$dia_nombres = ['Lun','Mar','Mié','Jue','Vie','Sáb','Dom'];

$hoy_d = (int)$hoy->format('j');
$hoy_m = (int)$hoy->format('n');
$hoy_y = (int)$hoy->format('Y');
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Calendario — Vivimostodos</title>
    <link rel="stylesheet" href="assets/css/style.css">
</head>
<body class="app-body">
<?php require __DIR__ . '/includes/topbar.php'; ?>

<main class="content content-wide">
    <h1>Calendario de reservas</h1>

    <!-- ── Navigation ───────────────────────────────────────────────────── -->
    <div class="cal-nav">
        <a href="calendario.php?year=<?= $prev_y ?>&month=<?= $prev_m ?>" class="btn-small">&larr; <?= $mes_nombres[$prev_m] ?></a>
        <h2 class="cal-month-title"><?= $mes_nombres[$month] ?> <?= $year ?></h2>
        <a href="calendario.php?year=<?= $next_y ?>&month=<?= $next_m ?>" class="btn-small"><?= $mes_nombres[$next_m] ?> &rarr;</a>
    </div>

    <!-- ── Legend ───────────────────────────────────────────────────────── -->
    <div class="cal-legend">
        <span class="cal-legend-dot cal-ev-aprobada"></span> Aprobada &nbsp;
        <span class="cal-legend-dot cal-ev-pendiente"></span> Pendiente &nbsp;
        <span class="cal-legend-dot cal-ev-rechazada"></span> Rechazada &nbsp;
        <span class="cal-legend-dot cal-ev-cancelada"></span> Cancelada
    </div>

    <!-- ── Calendar grid ────────────────────────────────────────────────── -->
    <section class="section-block" style="padding:1.25rem 1.5rem;">
        <div class="cal-week-headers">
            <?php foreach ($dia_nombres as $d): ?>
                <div class="cal-week-header"><?= $d ?></div>
            <?php endforeach; ?>
        </div>
        <div class="cal-grid">
            <!-- Empty cells before first day -->
            <?php for ($i = 1; $i < $start_weekday; $i++): ?>
                <div class="cal-day cal-day--empty"></div>
            <?php endfor; ?>

            <!-- Day cells -->
            <?php for ($d = 1; $d <= $days_in_month; $d++):
                $is_today = ($d === $hoy_d && $month === $hoy_m && $year === $hoy_y);
                $has_ev   = !empty($reservas_raw[$d]);
            ?>
            <div class="cal-day<?= $is_today ? ' cal-day--today' : '' ?><?= $has_ev ? ' cal-day--has-event' : '' ?>">
                <span class="cal-day-num<?= $is_today ? ' cal-day-num--today' : '' ?>"><?= $d ?></span>
                <?php if ($has_ev): ?>
                    <?php foreach ($reservas_raw[$d] as $r): ?>
                    <div class="cal-event cal-ev-<?= htmlspecialchars($r['estado'], ENT_QUOTES) ?>"
                         title="<?= htmlspecialchars($r['nombre_usuario'].': '.$r['motivo']."\n".substr($r['hora_inicio'],0,5).'–'.substr($r['hora_fin'],0,5), ENT_QUOTES) ?>">
                        <span class="cal-ev-time"><?= htmlspecialchars(substr($r['hora_inicio'],0,5), ENT_QUOTES) ?></span>
                        <span class="cal-ev-name"><?= htmlspecialchars($es_gs ? $r['nombre_usuario'] : $r['motivo'], ENT_QUOTES) ?></span>
                    </div>
                    <?php endforeach; ?>
                <?php endif; ?>
            </div>
            <?php endfor; ?>

            <!-- Fill remaining cells to complete last week row -->
            <?php
            $total_cells = ($start_weekday - 1) + $days_in_month;
            $remainder   = $total_cells % 7;
            if ($remainder > 0):
                for ($i = 0; $i < (7 - $remainder); $i++):
            ?>
                <div class="cal-day cal-day--empty"></div>
            <?php endfor; endif; ?>
        </div>
    </section>

    <p class="hint" style="text-align:center">
        Haz clic en <a href="reservas.php">Reservas</a> para gestionar o crear reservas.
    </p>
</main>

<?php require __DIR__ . '/includes/layout_end.php'; ?>
</body>
</html>
