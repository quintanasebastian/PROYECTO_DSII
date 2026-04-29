<?php
require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/config/database.php';
require_admin();

$roles_stmt = db()->query('SELECT id_rol, nombre_rol FROM roles ORDER BY id_rol');
$roles = $roles_stmt->fetchAll();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';

    if ($action === 'crear') {
        $nombre = trim($_POST['nombre'] ?? '');
        $apellido = trim($_POST['apellido'] ?? '');
        $correo = trim($_POST['correo'] ?? '');
        $contrasena = $_POST['contrasena'] ?? '';
        $id_rol = (int) ($_POST['id_rol'] ?? 0);

        // PDO puede devolver id_rol como string; in_array(..., true) falla si mezclas int y string
        $ids_validos = array_map('intval', array_column($roles, 'id_rol'));
        if ($nombre === '' || $apellido === '' || $correo === '' || $contrasena === '') {
            $_SESSION['flash_error'] = 'Completa nombre, apellido, correo y contraseña.';
        } elseif (strlen($contrasena) < 6) {
            $_SESSION['flash_error'] = 'La contraseña debe tener al menos 6 caracteres.';
        } elseif (!in_array($id_rol, $ids_validos, true)) {
            $_SESSION['flash_error'] = 'Selecciona un perfil válido.';
        } else {
            $existe = db()->prepare('SELECT 1 FROM usuarios WHERE correo = ? LIMIT 1');
            $existe->execute([$correo]);
            if ($existe->fetch()) {
                $_SESSION['flash_error'] = 'Ya existe un usuario con ese correo.';
            } else {
                $hash = password_hash($contrasena, PASSWORD_DEFAULT);
                $ins = db()->prepare(
                    'INSERT INTO usuarios (nombre, apellido, correo, contrasena, estado, id_rol) VALUES (?, ?, ?, ?, ?, ?)'
                );
                $ins->execute([$nombre, $apellido, $correo, $hash, 'activo', $id_rol]);
                $_SESSION['flash_ok'] = 'Usuario creado correctamente.';
            }
        }
    } elseif ($action === 'estado') {
        $id = (int) ($_POST['id_usuario'] ?? 0);
        $mi_id = (int) ($_SESSION['user_id'] ?? 0);
        if ($id <= 0 || $id === $mi_id) {
            $_SESSION['flash_error'] = 'No puedes cambiar el estado de tu propia cuenta.';
        } else {
            $st = db()->prepare('SELECT estado FROM usuarios WHERE id_usuario = ?');
            $st->execute([$id]);
            $row = $st->fetch();
            if (!$row) {
                $_SESSION['flash_error'] = 'Usuario no encontrado.';
            } else {
                $nuevo = $row['estado'] === 'activo' ? 'inactivo' : 'activo';
                $up = db()->prepare('UPDATE usuarios SET estado = ? WHERE id_usuario = ?');
                $up->execute([$nuevo, $id]);
                $_SESSION['flash_ok'] = $nuevo === 'activo' ? 'Usuario activado.' : 'Usuario desactivado.';
            }
        }
    } elseif ($action === 'eliminar') {
        $id = (int) ($_POST['id_usuario'] ?? 0);
        $mi_id = (int) ($_SESSION['user_id'] ?? 0);
        if ($id <= 0 || $id === $mi_id) {
            $_SESSION['flash_error'] = 'No puedes eliminar tu propia cuenta.';
        } else {
            $del = db()->prepare('DELETE FROM usuarios WHERE id_usuario = ?');
            $del->execute([$id]);
            if ($del->rowCount() === 0) {
                $_SESSION['flash_error'] = 'Usuario no encontrado.';
            } else {
                $_SESSION['flash_ok'] = 'Usuario eliminado.';
            }
        }
    }

    header('Location: usuarios.php');
    exit;
}

$flash_ok = $_SESSION['flash_ok'] ?? '';
$flash_error = $_SESSION['flash_error'] ?? '';
unset($_SESSION['flash_ok'], $_SESSION['flash_error']);

$list = db()->query(
    'SELECT u.id_usuario, u.nombre, u.apellido, u.correo, u.estado, r.nombre_rol
     FROM usuarios u
     INNER JOIN roles r ON r.id_rol = u.id_rol
     ORDER BY u.nombre'
)->fetchAll();

$mi_id = (int) ($_SESSION['user_id'] ?? 0);
$titulo_pagina = 'Gestión de usuarios';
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
    <h1>Gestión de usuarios</h1>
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
