<?php
require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/config/database.php';

if (user_logged_in()) {
    header('Location: dashboard.php');
    exit;
}

$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $correo = trim($_POST['correo'] ?? '');
    $contrasena = $_POST['contrasena'] ?? '';

    if ($correo === '' || $contrasena === '') {
        $error = 'Completa correo y contraseña.';
    } else {
        $stmt = db()->prepare(
            'SELECT u.id_usuario, u.nombre, u.correo, u.contrasena, u.estado, r.nombre_rol, r.id_rol
             FROM usuarios u
             INNER JOIN roles r ON r.id_rol = u.id_rol
             WHERE u.correo = ? LIMIT 1'
        );
        $stmt->execute([$correo]);
        $row = $stmt->fetch();

        if (!$row || $row['estado'] !== 'activo' || !password_verify($contrasena, $row['contrasena'])) {
            $error = 'Correo o contraseña incorrectos.';
        } else {
            session_regenerate_id(true);
            $_SESSION['user_id'] = (int) $row['id_usuario'];
            $_SESSION['nombre'] = $row['nombre'];
            $_SESSION['correo'] = $row['correo'];
            $_SESSION['id_rol'] = (int) $row['id_rol'];
            $_SESSION['nombre_rol'] = $row['nombre_rol'];
            header('Location: dashboard.php');
            exit;
        }
    }
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Iniciar sesión — Vivimostodos</title>
    <link rel="stylesheet" href="assets/css/style.css">
</head>
<body class="page-login">
    <main class="card">
        <h1>Vivimostodos</h1>
        <p class="subtitle">Salón social — acceso al sistema</p>

        <?php if ($error !== ''): ?>
            <p class="msg-error" role="alert"><?= htmlspecialchars($error, ENT_QUOTES, 'UTF-8') ?></p>
        <?php endif; ?>

        <form method="post" action="login.php" autocomplete="on">
            <label for="correo">Correo</label>
            <input type="email" id="correo" name="correo" required
                   value="<?= htmlspecialchars($_POST['correo'] ?? '', ENT_QUOTES, 'UTF-8') ?>">

            <label for="contrasena">Contraseña</label>
            <input type="password" id="contrasena" name="contrasena" required>

            <button type="submit">Entrar</button>
        </form>
    </main>
</body>
</html>
