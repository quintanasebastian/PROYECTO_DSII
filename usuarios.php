<?php
require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/config/database.php';
require_admin();

// Cargar modelos y controladores
require_once __DIR__ . '/app/Models/UserModel.php';
require_once __DIR__ . '/app/Controllers/UserController.php';

// Ejecutar controlador y obtener datos
extract(UserController::handleRequest());
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Usuarios — Vivimostodos</title>
    <link rel="stylesheet" href="assets/css/style.css">
</head>
<body class="app-body">
<?php require __DIR__ . '/includes/topbar.php'; ?>

<main class="content content-wide">
    <h1 style="color: #e8b86d;">Gestión de usuarios</h1>
    <p class="hint">Solo el administrador puede crear, activar, desactivar o eliminar usuarios y asignar perfiles.</p>

    <?php if ($flash_ok !== ''): ?>
        <p class="msg-ok" role="status"><?= htmlspecialchars($flash_ok, ENT_QUOTES, 'UTF-8') ?></p>
    <?php endif; ?>
    <?php if ($flash_error !== ''): ?>
        <p class="msg-error" role="alert"><?= htmlspecialchars($flash_error, ENT_QUOTES, 'UTF-8') ?></p>
    <?php endif; ?>

    <section class="section-block">
        <h2>Nuevo usuario</h2>
        <form method="post" action="usuarios.php" class="form-grid">
            <input type="hidden" name="action" value="crear">
            <div>
                <label for="nombre">Nombre</label>
                <input type="text" id="nombre" name="nombre" required maxlength="120">
            </div>
            <div>
                <label for="apellido">Apellido</label>
                <input type="text" id="apellido" name="apellido" required maxlength="120">
            </div>
            <div>
                <label for="correo">Correo</label>
                <input type="email" id="correo" name="correo" required maxlength="120">
            </div>
            <div>
                <label for="contrasena">Contraseña</label>
                <input type="password" id="contrasena" name="contrasena" required minlength="6" autocomplete="new-password">
            </div>
            <div>
                <label for="id_rol">Perfil</label>
                <select id="id_rol" name="id_rol" required>
                    <?php foreach ($roles as $r): ?>
                        <option value="<?= (int) $r['id_rol'] ?>"<?= $r['nombre_rol'] === 'residente' ? ' selected' : '' ?>><?= htmlspecialchars($r['nombre_rol'], ENT_QUOTES, 'UTF-8') ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="form-actions">
                <button type="submit" class="btn-primary">Crear usuario</button>
            </div>
        </form>
    </section>

    <section class="section-block">
        <h2>Listado</h2>
        <div class="table-wrap">
            <table class="data-table">
                <thead>
                    <tr>
                        <th>Nombre</th>
                        <th>Correo</th>
                        <th>Perfil</th>
                        <th>Estado</th>
                        <th>Acciones</th>
                    </tr>
                </thead>
                <tbody>
                <?php foreach ($list as $u): ?>
                    <tr>
                        <td><?= htmlspecialchars($u['nombre'] . ' ' . $u['apellido'], ENT_QUOTES, 'UTF-8') ?></td>
                        <td><?= htmlspecialchars($u['correo'], ENT_QUOTES, 'UTF-8') ?></td>
                        <td><?= htmlspecialchars($u['nombre_rol'], ENT_QUOTES, 'UTF-8') ?></td>
                        <td>
                            <span class="badge <?= $u['estado'] === 'activo' ? 'badge-ok' : 'badge-off' ?>">
                                <?= htmlspecialchars($u['estado'], ENT_QUOTES, 'UTF-8') ?>
                            </span>
                        </td>
                        <td class="cell-actions">
                            <?php if ((int) $u['id_usuario'] !== $mi_id): ?>
                                <form method="post" action="usuarios.php" class="form-inline" onsubmit="return confirm('¿Cambiar estado de este usuario?');">
                                    <input type="hidden" name="action" value="estado">
                                    <input type="hidden" name="id_usuario" value="<?= (int) $u['id_usuario'] ?>">
                                    <button type="submit" class="btn-small"><?= $u['estado'] === 'activo' ? 'Desactivar' : 'Activar' ?></button>
                                </form>
                                <form method="post" action="usuarios.php" class="form-inline" onsubmit="return confirm('¿Eliminar este usuario de forma permanente?');">
                                    <input type="hidden" name="action" value="eliminar">
                                    <input type="hidden" name="id_usuario" value="<?= (int) $u['id_usuario'] ?>">
                                    <button type="submit" class="btn-small btn-danger">Eliminar</button>
                                </form>
                            <?php else: ?>
                                <span class="hint-inline">Tu cuenta</span>
                            <?php endif; ?>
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
