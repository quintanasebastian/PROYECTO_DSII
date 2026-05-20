<?php
require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/config/database.php';
require_login();

require_once __DIR__ . '/app/Models/ReservationModel.php';

$rol   = $_SESSION['nombre_rol'] ?? '';
$es_gs = ($rol === 'administrador' || $rol === 'supervisor');

$flash_error = $_SESSION['flash_error'] ?? '';
unset($_SESSION['flash_error']);

$titulo_pagina = 'Panel';

// ── Data for admin/supervisor ──────────────────────────────────────────────
$stats_status   = [];
$monthly_counts = array_fill(0, 12, 0);
$upcoming       = [];
$available_years = [(int) date('Y')];
$year_filter    = (int) ($_GET['year'] ?? date('Y'));
$total_reservas = 0;

if ($es_gs) {
    try {
        $stats_status    = ReservationModel::getCountByStatus();
        $monthly_raw     = ReservationModel::getCountByMonth($year_filter);
        $available_years = ReservationModel::getAvailableYears();
        $upcoming        = ReservationModel::getUpcoming(14);
        $total_reservas  = ReservationModel::getTotalCount();

        foreach ($monthly_raw as $row) {
            $monthly_counts[(int)$row['mes'] - 1] = (int)$row['total'];
        }
    } catch (PDOException $e) {
        // DB not ready yet
    }
}

// ── My reservations (residente) ────────────────────────────────────────────
$mis_reservas = [];
if ($rol === 'residente') {
    try {
        $mis_reservas = ReservationModel::getReservationsByUser((int)($_SESSION['user_id'] ?? 0));
    } catch (PDOException $e) {}
}

// ── Semaphore helper ───────────────────────────────────────────────────────
function sem_class_dash(int $dias): string {
    if ($dias < 0)  return 'sem-grey';
    if ($dias <= 2) return 'sem-red';
    if ($dias <= 5) return 'sem-yellow';
    return 'sem-green';
}
function sem_label_dash(int $dias): string {
    if ($dias < 0)  return 'Pasada';
    if ($dias === 0) return 'Hoy';
    if ($dias === 1) return 'Mañana';
    return "En $dias días";
}

// ── Chart.js data ──────────────────────────────────────────────────────────
$chart_status_labels = json_encode(array_column($stats_status, 'estado'));
$chart_status_data   = json_encode(array_map('intval', array_column($stats_status, 'total')));
$chart_monthly_data  = json_encode(array_values($monthly_counts));

// Summary counters from stats_status
$cnt = ['pendiente' => 0, 'aprobada' => 0, 'rechazada' => 0, 'cancelada' => 0];
foreach ($stats_status as $s) {
    $cnt[$s['estado']] = (int) $s['total'];
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Panel — Vivimostodos</title>
    <link rel="stylesheet" href="assets/css/style.css">
</head>
<body class="app-body">
<?php require __DIR__ . '/includes/topbar.php'; ?>

<main class="content content-wide">
    <?php if ($flash_error !== ''): ?>
        <p class="msg-error" role="alert"><?= htmlspecialchars($flash_error, ENT_QUOTES, 'UTF-8') ?></p>
    <?php endif; ?>

    <?php if ($es_gs): ?>

    <!-- ── Stat cards ───────────────────────────────────────────────────── -->
    <div class="stats-grid">
        <div class="stat-card stat-card--total">
            <span class="stat-value"><?= $total_reservas ?></span>
            <span class="stat-label">Total reservas</span>
        </div>
        <div class="stat-card stat-card--pending">
            <span class="stat-value"><?= $cnt['pendiente'] ?></span>
            <span class="stat-label">Pendientes</span>
        </div>
        <div class="stat-card stat-card--approved">
            <span class="stat-value"><?= $cnt['aprobada'] ?></span>
            <span class="stat-label">Aprobadas</span>
        </div>
        <div class="stat-card stat-card--rejected">
            <span class="stat-value"><?= $cnt['rechazada'] + $cnt['cancelada'] ?></span>
            <span class="stat-label">Rechazadas / Canceladas</span>
        </div>
    </div>

    <!-- ── Semaphore: upcoming ──────────────────────────────────────────── -->
    <section class="section-block">
        <h2>Próximas reservas <span class="hint-inline">(próximos 14 días)</span></h2>
        <?php if (empty($upcoming)): ?>
            <p class="hint">No hay reservas pendientes o aprobadas en los próximos 14 días.</p>
        <?php else: ?>
        <div class="sem-legend" style="margin-bottom:.85rem">
            <span class="sem-dot sem-green"></span> &gt;5 días &nbsp;
            <span class="sem-dot sem-yellow"></span> 3–5 días &nbsp;
            <span class="sem-dot sem-red"></span> 0–2 días
        </div>
        <div class="upcoming-list">
            <?php foreach ($upcoming as $u): ?>
            <?php $dias = (int) $u['dias_restantes']; ?>
            <div class="upcoming-card upcoming-card--<?= sem_class_dash($dias) ?>">
                <span class="sem-dot <?= sem_class_dash($dias) ?>"></span>
                <div class="upcoming-info">
                    <strong><?= htmlspecialchars($u['nombre_usuario'], ENT_QUOTES, 'UTF-8') ?></strong>
                    <span><?= htmlspecialchars(date('d/m/Y', strtotime($u['fecha_reserva'])), ENT_QUOTES, 'UTF-8') ?>
                          · <?= htmlspecialchars(substr($u['hora_inicio'],0,5).' – '.substr($u['hora_fin'],0,5), ENT_QUOTES, 'UTF-8') ?></span>
                    <span class="hint-inline"><?= htmlspecialchars($u['motivo'], ENT_QUOTES, 'UTF-8') ?></span>
                </div>
                <div class="upcoming-right">
                    <span class="status-badge <?= $u['estado'] === 'aprobada' ? 'status-approved' : 'status-pending' ?>"><?= ucfirst($u['estado']) ?></span>
                    <span class="upcoming-days <?= sem_class_dash($dias) ?>"><?= sem_label_dash($dias) ?></span>
                </div>
            </div>
            <?php endforeach; ?>
        </div>
        <?php endif; ?>
    </section>

    <!-- ── Charts ───────────────────────────────────────────────────────── -->
    <section class="section-block">
        <div class="charts-header">
            <h2>Estadísticas de reservas</h2>
            <form method="get" action="dashboard.php" class="year-filter">
                <label for="year-sel">Año:</label>
                <select id="year-sel" name="year" onchange="this.form.submit()">
                    <?php foreach ($available_years as $y): ?>
                        <option value="<?= (int)$y ?>" <?= (int)$y === $year_filter ? 'selected' : '' ?>><?= (int)$y ?></option>
                    <?php endforeach; ?>
                </select>
            </form>
        </div>
        <div class="charts-grid">
            <div class="chart-wrap">
                <h3 class="chart-title">Reservas por mes (<?= $year_filter ?>)</h3>
                <canvas id="chartMonthly" height="220"></canvas>
            </div>
            <div class="chart-wrap chart-wrap--donut">
                <h3 class="chart-title">Distribución por estado</h3>
                <canvas id="chartStatus" height="220"></canvas>
            </div>
        </div>
    </section>

    <?php else: ?>

    <!-- ── Residente view ───────────────────────────────────────────────── -->
    <h1>Bienvenido</h1>
    <p>Has iniciado sesión como <strong><?= htmlspecialchars($_SESSION['nombre'] ?? '', ENT_QUOTES, 'UTF-8') ?></strong>.</p>

    <section class="section-block">
        <h2>Mis próximas reservas</h2>
        <?php
        $proximas = array_filter($mis_reservas, fn($r) => $r['fecha_reserva'] >= date('Y-m-d') && in_array($r['estado'], ['pendiente','aprobada']));
        ?>
        <?php if (empty($proximas)): ?>
            <p class="hint">No tienes reservas próximas activas. <a href="reservas.php">Solicitar una reserva</a>.</p>
        <?php else: ?>
        <div class="table-wrap">
        <table class="data-table">
            <thead><tr><th>Fecha</th><th>Horario</th><th>Motivo</th><th>Estado</th></tr></thead>
            <tbody>
            <?php foreach ($proximas as $r): ?>
                <?php $estado_class = match($r['estado']) {
                    'pendiente' => 'status-pending',
                    'aprobada'  => 'status-approved',
                    default     => ''
                }; ?>
                <tr>
                    <td><?= htmlspecialchars(date('d/m/Y', strtotime($r['fecha_reserva'])), ENT_QUOTES, 'UTF-8') ?></td>
                    <td><?= htmlspecialchars(substr($r['hora_inicio'],0,5).' – '.substr($r['hora_fin'],0,5), ENT_QUOTES, 'UTF-8') ?></td>
                    <td><?= htmlspecialchars($r['motivo'], ENT_QUOTES, 'UTF-8') ?></td>
                    <td><span class="status-badge <?= $estado_class ?>"><?= ucfirst($r['estado']) ?></span></td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
        </div>
        <?php endif; ?>
    </section>

    <?php endif; ?>
</main>

<?php if ($es_gs): ?>
<script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.4/dist/chart.umd.min.js"></script>
<script>
(function () {
    const meses = ['Ene','Feb','Mar','Abr','May','Jun','Jul','Ago','Sep','Oct','Nov','Dic'];
    const statusColors = {
        pendiente: '#e8b86d',
        aprobada:  '#34d399',
        rechazada: '#f87171',
        cancelada: '#94a3b8'
    };

    const statusLabels = <?= $chart_status_labels ?>;
    const statusData   = <?= $chart_status_data ?>;
    const monthlyData  = <?= $chart_monthly_data ?>;

    // Bar chart – monthly
    new Chart(document.getElementById('chartMonthly'), {
        type: 'bar',
        data: {
            labels: meses,
            datasets: [{
                label: 'Reservas',
                data: monthlyData,
                backgroundColor: 'rgba(30,90,102,0.75)',
                borderColor: '#123038',
                borderWidth: 1,
                borderRadius: 6,
            }]
        },
        options: {
            responsive: true,
            plugins: { legend: { display: false } },
            scales: {
                y: { beginAtZero: true, ticks: { stepSize: 1 } }
            }
        }
    });

    // Donut chart – status
    new Chart(document.getElementById('chartStatus'), {
        type: 'doughnut',
        data: {
            labels: statusLabels,
            datasets: [{
                data: statusData,
                backgroundColor: statusLabels.map(l => statusColors[l] ?? '#cbd5e1'),
                borderWidth: 2,
                borderColor: '#fff'
            }]
        },
        options: {
            responsive: true,
            cutout: '62%',
            plugins: {
                legend: {
                    position: 'bottom',
                    labels: { padding: 16, font: { size: 13 } }
                }
            }
        }
    });
})();
</script>
<?php endif; ?>

<?php require __DIR__ . '/includes/layout_end.php'; ?>
</body>
</html>
