<?php

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

function require_login(): void
{
    if (empty($_SESSION['user_id'])) {
        header('Location: login.php');
        exit;
    }
}

function user_logged_in(): bool
{
    return !empty($_SESSION['user_id']);
}

function is_admin(): bool
{
    return user_logged_in() && (($_SESSION['nombre_rol'] ?? '') === 'administrador');
}

/**
 * Solo el rol administrador puede acceder (RF-01).
 */
function require_admin(): void
{
    require_login();
    if (!is_admin()) {
        $_SESSION['flash_error'] = 'Solo el administrador puede acceder a esta sección.';
        header('Location: dashboard.php');
        exit;
    }
}

function is_admin_or_supervisor(): bool
{
    $r = $_SESSION['nombre_rol'] ?? '';
    return user_logged_in() && ($r === 'administrador' || $r === 'supervisor');
}

/** RF inventario: administrador o supervisor (HU-003). */
function require_admin_or_supervisor(): void
{
    require_login();
    if (!is_admin_or_supervisor()) {
        $_SESSION['flash_error'] = 'Solo el administrador o el supervisor pueden gestionar el inventario.';
        header('Location: dashboard.php');
        exit;
    }
}
