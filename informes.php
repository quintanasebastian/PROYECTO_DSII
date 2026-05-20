<?php
require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/config/database.php';
require_admin_or_supervisor();

require_once __DIR__ . '/app/Models/ReservationModel.php';

$titulo_pagina = 'Informes';

// ── Filters ────────────────────────────────────────────────────────────────
$desde  = $_GET['desde']  ?? '';
$hasta  = $_GET['hasta']  ?? '';
$estado = $_GET['estado'] ?? 'todos';
$action = $_GET['action'] ?? '';

$desde_val  = preg_match('/^\d{4}-\d{2}-\d{2}$/', $desde) ? $desde : null;
$hasta_val  = preg_match('/^\d{4}-\d{2}-\d{2}$/', $hasta) ? $hasta : null;
$estado_val = in_array($estado, ['pendiente','aprobada','rechazada','cancelada']) ? $estado : null;

// ── CSV downloads ──────────────────────────────────────────────────────────
if ($action === 'csv_reservas') {
    $reservas = ReservationModel::getAllFiltered($desde_val, $hasta_val, $estado_val);
    header('Content-Type: text/csv; charset=utf-8');
    header('Content-Disposition: attachment; filename="reservas_' . date('Y-m-d') . '.csv"');
    $out = fopen('php://output', 'w');
    fputs($out, "\xEF\xBB\xBF"); // BOM para Excel
    fputcsv($out, ['ID', 'Usuario', 'Correo', 'Fecha', 'Hora inicio', 'Hora fin', 'Motivo', 'Estado', 'Observaciones', 'Fecha solicitud']);
    foreach ($reservas as $r) {
        fputcsv($out, [
            $r['id_reserva'],
            $r['nombre_usuario'],
            $r['correo'],
            $r['fecha_reserva'],
            substr($r['hora_inicio'], 0, 5),
            substr($r['hora_fin'], 0, 5),
            $r['motivo'],
            $r['estado'],
            $r['observaciones'] ?? '',
            $r['fecha_solicitud'],
        ]);
    }
    fclose($out);
    exit;
}

if ($action === 'csv_inventario') {
    $items = ReservationModel::getInventoryForExport();
    header('Content-Type: text/csv; charset=utf-8');
    header('Content-Disposition: attachment; filename="inventario_' . date('Y-m-d') . '.csv"');
    $out = fopen('php://output', 'w');
    fputs($out, "\xEF\xBB\xBF");
    fputcsv($out, ['Código', 'Nombre', 'Categoría', 'Cant. total', 'Cant. disponible', 'Unidad', 'Estado', 'Fecha registro']);
    foreach ($items as $i) {
        fputcsv($out, [
            $i['codigo_interno'] ?? '',
            $i['nombre'],
            $i['categoria'],
            $i['cantidad_total'],
            $i['cantidad_disponible'],
            $i['unidad_medida'],
            $i['estado'],
            $i['fecha_registro'],
        ]);
    }
    fclose($out);
    exit;
}

// ── Preview data ───────────────────────────────────────────────────────────
try {
    $reservas = ReservationModel::getAllFiltered($desde_val, $hasta_val, $estado_val);
} catch (PDOException $e) {
    $reservas = [];
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Informes — Vivimostodos</title>
    <link rel="stylesheet" href="assets/css/style.css">
</head>
<body class="app-body">
<?php require __DIR__ . '/includes/topbar.php'; ?>

<main class="content content-wide">
    <h1>Informes y descargas</h1>

    <!-- ── Filters ──────────────────────────────────────────────────────── -->
    <section class="section-block">
        <h2>Filtros de reservas</h2>
        <form method="get" action="informes.php" class="form-grid">
            <div>
                <label for="desde">Desde</label>
                <input type="date" id="desde" name="desde" value="<?= htmlspecialchars($desde, ENT_QUOTES) ?>">
            </div>
            <div>
                <label for="hasta">Hasta</label>
                <input type="date" id="hasta" name="hasta" value="<?= htmlspecialchars($hasta, ENT_QUOTES) ?>">
            </div>
            <div>
                <label for="estado">Estado</label>
                <select id="estado" name="estado">
                    <option value="todos" <?= $estado === 'todos' ? 'selected' : '' ?>>Todos</option>
                    <option value="pendiente"  <?= $estado === 'pendiente'  ? 'selected' : '' ?>>Pendiente</option>
                    <option value="aprobada"   <?= $estado === 'aprobada'   ? 'selected' : '' ?>>Aprobada</option>
                    <option value="rechazada"  <?= $estado === 'rechazada'  ? 'selected' : '' ?>>Rechazada</option>
                    <option value="cancelada"  <?= $estado === 'cancelada'  ? 'selected' : '' ?>>Cancelada</option>
                </select>
            </div>
            <div class="form-actions" style="display:flex;gap:.6rem;flex-wrap:wrap;align-items:flex-end;">
                <button type="submit" class="btn-primary">Filtrar</button>
                <a href="informes.php" class="btn-small">Limpiar</a>
            </div>
        </form>
    </section>

    <!-- ── Downloads ────────────────────────────────────────────────────── -->
    <section class="section-block">
        <h2>Descargar informes</h2>
        <div class="download-cards">
            <div class="download-card">
                <div class="download-icon">&#x1F4C4;</div>
                <div>
                    <strong>Reservas (CSV)</strong>
                    <p class="hint-inline">Exporta las reservas según los filtros activos.</p>
                </div>
                <?php
                $qs = http_build_query(array_filter(['desde'=>$desde,'hasta'=>$hasta,'estado'=>$estado!='todos'?$estado:null]));
                ?>
                <a href="informes.php?action=csv_reservas<?= $qs ? '&'.$qs : '' ?>" class="btn-primary btn-download">
                    Descargar CSV
                </a>
            </div>
            <div class="download-card">
                <div class="download-icon">&#x1F4E6;</div>
                <div>
                    <strong>Inventario (CSV)</strong>
                    <p class="hint-inline">Exporta todos los insumos del inventario.</p>
                </div>
                <a href="informes.php?action=csv_inventario" class="btn-primary btn-download">
                    Descargar CSV
                </a>
            </div>
        </div>
    </section>

    <!-- ── Preview table ────────────────────────────────────────────────── -->
    <section class="section-block">
        <h2>Vista previa — Reservas <span class="hint-inline">(<?= count($reservas) ?> registro<?= count($reservas) !== 1 ? 's' : '' ?>)</span></h2>
        <?php if (empty($reservas)): ?>
            <p class="hint">No hay registros con los filtros aplicados.</p>
        <?php else: ?>
        <div class="table-wrap">
        <table class="data-table">
            <thead>
                <tr>
                    <th>#</th>
                    <th>Usuario</th>
                    <th>Fecha</th>
                    <th>Horario</th>
                    <th>Motivo</th>
                    <th>Estado</th>
                    <th>Observaciones</th>
                    <th>Solicitado</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($reservas as $r): ?>
                <?php $estado_class = match($r['estado']) {
                    'pendiente' => 'status-pending',
                    'aprobada'  => 'status-approved',
                    'rechazada' => 'status-rejected',
                    'cancelada' => 'status-cancelled',
                    default     => ''
                }; ?>
                <tr>
                    <td><?= (int) $r['id_reserva'] ?></td>
                    <td><?= htmlspecialchars($r['nombre_usuario'], ENT_QUOTES, 'UTF-8') ?></td>
                    <td><?= htmlspecialchars(date('d/m/Y', strtotime($r['fecha_reserva'])), ENT_QUOTES, 'UTF-8') ?></td>
                    <td><?= htmlspecialchars(substr($r['hora_inicio'],0,5).' – '.substr($r['hora_fin'],0,5), ENT_QUOTES, 'UTF-8') ?></td>
                    <td><?= htmlspecialchars($r['motivo'], ENT_QUOTES, 'UTF-8') ?></td>
                    <td><span class="status-badge <?= $estado_class ?>"><?= ucfirst($r['estado']) ?></span></td>
                    <td><?= htmlspecialchars($r['observaciones'] ?? '—', ENT_QUOTES, 'UTF-8') ?></td>
                    <td><?= htmlspecialchars(date('d/m/Y', strtotime($r['fecha_solicitud'])), ENT_QUOTES, 'UTF-8') ?></td>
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
