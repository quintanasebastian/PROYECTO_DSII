<?php
/** @var string $titulo_pagina opcional */
$titulo_pagina = $titulo_pagina ?? '';
$nombre  = $_SESSION['nombre']     ?? '';
$rol     = $_SESSION['nombre_rol'] ?? '';
$current = basename($_SERVER['SCRIPT_NAME'] ?? '');
$nav_active = static function (string $file) use ($current): string {
    return $current === $file ? 'sidebar-link is-active' : 'sidebar-link';
};
$inicial = $nombre !== '' ? strtoupper(substr($nombre, 0, 1)) : '?';
?>
<div class="app-shell">
    <aside class="sidebar" aria-label="Menú principal">
        <div class="sidebar-head">
            <a href="dashboard.php" class="sidebar-logo">Vivimostodos</a>
            <span class="sidebar-tagline">Salón social</span>
        </div>
        <nav class="sidebar-nav">
            <a href="dashboard.php"  class="<?= $nav_active('dashboard.php') ?>">Panel</a>

            <?php if ($rol === 'administrador'): ?>
                <a href="usuarios.php"   class="<?= $nav_active('usuarios.php') ?>">Usuarios</a>
            <?php endif; ?>

            <?php if ($rol === 'administrador' || $rol === 'supervisor'): ?>
                <a href="inventario.php" class="<?= $nav_active('inventario.php') ?>">Inventario</a>
                <a href="reservas.php"   class="<?= $nav_active('reservas.php') ?>">Reservas</a>
                <a href="calendario.php" class="<?= $nav_active('calendario.php') ?>">Calendario</a>
                <a href="informes.php"   class="<?= $nav_active('informes.php') ?>">Informes</a>
            <?php endif; ?>

            <?php if ($rol === 'residente'): ?>
                <a href="reservas.php"   class="<?= $nav_active('reservas.php') ?>">Mis reservas</a>
                <a href="calendario.php" class="<?= $nav_active('calendario.php') ?>">Calendario</a>
            <?php endif; ?>
        </nav>
        <div class="sidebar-foot">
            <div class="sidebar-user">
                <span class="sidebar-user-avatar" aria-hidden="true"><?= htmlspecialchars($inicial, ENT_QUOTES, 'UTF-8') ?></span>
                <div class="sidebar-user-text">
                    <span class="sidebar-user-name"><?= htmlspecialchars($nombre, ENT_QUOTES, 'UTF-8') ?></span>
                    <span class="sidebar-user-role"><?= htmlspecialchars($rol, ENT_QUOTES, 'UTF-8') ?></span>
                </div>
            </div>
            <a href="logout.php" class="sidebar-logout">Cerrar sesión</a>
        </div>
    </aside>
    <div class="main-area">
