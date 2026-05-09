<?php
require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/config/database.php';
require_admin_or_supervisor();

// Cargar modelos y controladores
require_once __DIR__ . '/app/Models/InventoryModel.php';
require_once __DIR__ . '/app/Controllers/InventoryController.php';

// Ejecutar controlador y obtener datos
extract(InventoryController::handleRequest());
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Inventario — Vivimostodos</title>
    <link rel="stylesheet" href="assets/css/style.css">
</head>
<body class="app-body">
<?php require __DIR__ . '/includes/topbar.php'; ?>

<main class="content content-wide">
    <h1>Inventario del salón social</h1>

    <?php if ($flash_ok !== ''): ?>
        <p class="msg-ok" role="status"><?= htmlspecialchars($flash_ok, ENT_QUOTES, 'UTF-8') ?></p>
    <?php endif; ?>
    <?php if ($flash_error !== ''): ?>
        <p class="msg-error" role="alert"><?= htmlspecialchars($flash_error, ENT_QUOTES, 'UTF-8') ?></p>
    <?php endif; ?>

    <section class="section-block">
        <h2>Nueva categoría</h2>
        <form method="post" action="inventario.php" class="form-grid form-grid-tight">
            <input type="hidden" name="action" value="crear_categoria">
            <div>
                <label for="nombre_categoria">Nombre</label>
                <input type="text" id="nombre_categoria" name="nombre_categoria" maxlength="80" required>
            </div>
            <div class="span-2">
                <label for="descripcion_categoria">Descripción (opcional)</label>
                <input type="text" id="descripcion_categoria" name="descripcion_categoria" maxlength="255">
            </div>
            <div class="form-actions">
                <button type="submit" class="btn-primary">Añadir categoría</button>
            </div>
        </form>
    </section>

    <section class="section-block">
        <h2><?= $es_edicion ? 'Editar insumo' : 'Registrar insumo' ?></h2>
        <form method="post" action="inventario.php" class="form-grid">
            <input type="hidden" name="action" value="<?= $es_edicion ? 'editar' : 'crear' ?>">
            <?php if ($es_edicion): ?>
                <input type="hidden" name="id_insumo" value="<?= (int) $fila_edit['id_insumo'] ?>">
            <?php endif; ?>
            <div class="span-2">
                <label for="nombre">Nombre del insumo</label>
                <input type="text" id="nombre" name="nombre" required maxlength="150"
                       value="<?= $es_edicion ? htmlspecialchars($fila_edit['nombre'], ENT_QUOTES, 'UTF-8') : '' ?>">
            </div>
            <div class="span-2">
                <label for="descripcion">Descripción</label>
                <input type="text" id="descripcion" name="descripcion" maxlength="500"
                       value="<?= $es_edicion ? htmlspecialchars((string) $fila_edit['descripcion'], ENT_QUOTES, 'UTF-8') : '' ?>">
            </div>
            <div>
                <label for="id_categoria">Categoría (relación)</label>
                <select id="id_categoria" name="id_categoria" required>
                    <?php foreach ($categorias as $c): ?>
                        <?php $sel = $es_edicion && (int) $fila_edit['id_categoria'] === (int) $c['id_categoria'] ? ' selected' : ''; ?>
                        <option value="<?= (int) $c['id_categoria'] ?>"<?= $sel ?>><?= htmlspecialchars($c['nombre'], ENT_QUOTES, 'UTF-8') ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div>
                <label for="codigo_interno">Código interno (opcional, único)</label>
                <input type="text" id="codigo_interno" name="codigo_interno" maxlength="40"
                       value="<?= $es_edicion && $fila_edit['codigo_interno'] !== null ? htmlspecialchars($fila_edit['codigo_interno'], ENT_QUOTES, 'UTF-8') : '' ?>">
            </div>
            <div>
                <label for="marca">Marcaza<</label>
                <input type="text" id="marca" name="marca" maxlength="120"
                       value="<?= $es_edicion && $fila_edit['marca'] !== null ? htmlspecialchars($fila_edit['marca'], ENT_QUOTES, 'UTF-8') : '' ?>">
            </div>
            <div>
                <label for="cantidad_total">Cantidad total</label>
                <input type="number" id="cantidad_total" name="cantidad_total" min="0" required
                       value="<?= $es_edicion ? (int) $fila_edit['cantidad_total'] : '0' ?>">
            </div>
            <div>
                <label for="cantidad_disponible">Cantidad disponible</label>
                <input type="number" id="cantidad_disponible" name="cantidad_disponible" min="0" required
                       value="<?= $es_edicion ? (int) $fila_edit['cantidad_disponible'] : '0' ?>">
            </div>
            <div>
                <label for="unidad_medida">Unidad</label>
                <?php
                $um = $es_edicion ? $fila_edit['unidad_medida'] : 'unidad';
                $es = static function (string $v) use ($um): string {
                    return $um === $v ? ' selected' : '';
                };
                ?>
                <select id="unidad_medida" name="unidad_medida">
                    <option value="unidad"<?= $es('unidad') ?>>Unidad</option>
                    <option value="par"<?= $es('par') ?>>Par</option>
                    <option value="juego"<?= $es('juego') ?>>Juego</option>
                    <option value="metro"<?= $es('metro') ?>>Metro</option>
                    <option value="otro"<?= $es('otro') ?>>Otro</option>
                </select>
            </div>
            <div>
                <label for="estado">Estado del ítem</label>
                <?php $estado_sel = $es_edicion ? $fila_edit['estado'] : 'operativo'; ?>
                <select id="estado" name="estado">
                    <option value="operativo"<?= $estado_sel === 'operativo' ? ' selected' : '' ?>>Operativo</option>
                    <option value="en_revision"<?= $estado_sel === 'en_revision' ? ' selected' : '' ?>>En revisión</option>
                    <option value="baja"<?= $estado_sel === 'baja' ? ' selected' : '' ?>>Baja</option>
                </select>
            </div>
            <div class="form-actions">
                <button type="submit" class="btn-primary"><?= $es_edicion ? 'Guardar cambios' : 'Registrar insumo' ?></button>
                <?php if ($es_edicion): ?>
                    <a href="inventario.php" class="btn-link">Cancelar edición</a>
                <?php endif; ?>
            </div>
        </form>
    </section>

    <section class="section-block">
        <h2>Listado de insumos</h2>
        <div class="table-wrap">
            <table class="data-table">
                <thead>
                    <tr>
                        <th>Categoría</th>
                        <th>Nombre</th>
                        <th>Marca</th>
                        <th>Código</th>
                        <th>Total</th>
                        <th>Disponible</th>
                        <th>Unidad</th>
                        <th>Estado</th>
                        <th>Acciones</th>
                    </tr>
                </thead>
                <tbody>
                <?php if (count($list) === 0): ?>
                    <tr><td colspan="9" class="hint-inline">No hay insumos registrados.</td></tr>
                <?php endif; ?>
                <?php foreach ($list as $row): ?>
                    <tr>
                        <td><?= htmlspecialchars($row['nombre_categoria'], ENT_QUOTES, 'UTF-8') ?></td>
                        <td><?= htmlspecialchars($row['nombre'], ENT_QUOTES, 'UTF-8') ?></td>
                        <td><?= $row['marca'] !== null && $row['marca'] !== '' ? htmlspecialchars($row['marca'], ENT_QUOTES, 'UTF-8') : '—' ?></td>
                        <td><?= $row['codigo_interno'] !== null && $row['codigo_interno'] !== '' ? htmlspecialchars($row['codigo_interno'], ENT_QUOTES, 'UTF-8') : '—' ?></td>
                        <td><?= (int) $row['cantidad_total'] ?></td>
                        <td><?= (int) $row['cantidad_disponible'] ?></td>
                        <td><?= htmlspecialchars($row['unidad_medida'], ENT_QUOTES, 'UTF-8') ?></td>
                        <td><?= htmlspecialchars($row['estado'], ENT_QUOTES, 'UTF-8') ?></td>
                        <td class="cell-actions">
                            <a class="btn-small" href="inventario.php?editar=<?= (int) $row['id_insumo'] ?>">Editar</a>
                            <form method="post" action="inventario.php" class="form-inline" onsubmit="return confirm('¿Eliminar este insumo?');">
                                <input type="hidden" name="action" value="eliminar">
                                <input type="hidden" name="id_insumo" value="<?= (int) $row['id_insumo'] ?>">
                                <button type="submit" class="btn-small btn-danger">Eliminar</button>
                            </form>
                        </td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </section>
</main>
<?php require __DIR__ . '/includes/layout_end.php'; ?>
</body>
</html>
