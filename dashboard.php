<?php
require_once __DIR__ . '/includes/auth.php';
require_login();

$rol = $_SESSION['nombre_rol'] ?? '';
$flash_error = $_SESSION['flash_error'] ?? '';
unset($_SESSION['flash_error']);

$titulo_pagina = 'Panel';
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

    <main class="content">
        <?php if ($flash_error !== ''): ?>
            <p class="msg-error" role="alert"><?= htmlspecialchars($flash_error, ENT_QUOTES, 'UTF-8') ?></p>
        <?php endif; ?>
        <h1>Bienvenido</h1>
        <p>Has iniciado sesión correctamente. Tu rol es: <strong><?= htmlspecialchars($rol, ENT_QUOTES, 'UTF-8') ?></strong>.</p>
        <p class="hint">Usa el menú lateral para ir a Panel, Usuarios o Inventario según tus permisos. Próximamente: reservas del salón.</p>
    </main>
<?php require __DIR__ . '/includes/layout_end.php'; ?>
</body>
</html>
