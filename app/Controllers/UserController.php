<?php

class UserController
{
    public static function handleRequest()
    {
        $roles = UserModel::getRoles();

        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            self::handlePostAction($roles);
        }

        $flash_ok = $_SESSION['flash_ok'] ?? '';
        $flash_error = $_SESSION['flash_error'] ?? '';
        unset($_SESSION['flash_ok'], $_SESSION['flash_error']);

        $list = UserModel::getUsers();
        $mi_id = (int) ($_SESSION['user_id'] ?? 0);
        $titulo_pagina = 'Gestión de usuarios';

        return compact('roles', 'flash_ok', 'flash_error', 'list', 'mi_id', 'titulo_pagina');
    }

    private static function handlePostAction(array $roles)
    {
        $action = $_POST['action'] ?? '';

        if ($action === 'crear') {
            self::handleCreateUser($roles);
        } elseif ($action === 'estado') {
            self::handleStatusChange();
        } elseif ($action === 'eliminar') {
            self::handleDeleteUser();
        }

        header('Location: usuarios.php');
        exit;
    }

    private static function handleCreateUser(array $roles)
    {
        $nombre = trim($_POST['nombre'] ?? '');
        $apellido = trim($_POST['apellido'] ?? '');
        $correo = trim($_POST['correo'] ?? '');
        $contrasena = $_POST['contrasena'] ?? '';
        $id_rol = (int) ($_POST['id_rol'] ?? 0);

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
                try {
                    UserModel::createUser([
                        'nombre' => $nombre,
                        'apellido' => $apellido,
                        'correo' => $correo,
                        'contrasena' => $contrasena,
                        'id_rol' => $id_rol,
                    ]);
                    $_SESSION['flash_ok'] = 'Usuario creado correctamente.';
                } catch (PDOException $e) {
                    $_SESSION['flash_error'] = 'Error al crear el usuario.';
                }
            }
        }
    }

    private static function handleStatusChange()
    {
        $id = (int) ($_POST['id_usuario'] ?? 0);
        $mi_id = (int) ($_SESSION['user_id'] ?? 0);
        
        if ($id <= 0 || $id === $mi_id) {
            $_SESSION['flash_error'] = 'No puedes cambiar el estado de tu propia cuenta.';
        } else {
            $estado = UserModel::getUserStatus($id);
            if (!$estado) {
                $_SESSION['flash_error'] = 'Usuario no encontrado.';
            } else {
                $nuevo = $estado === 'activo' ? 'inactivo' : 'activo';
                UserModel::updateUserStatus($id, $nuevo);
                $_SESSION['flash_ok'] = $nuevo === 'activo' ? 'Usuario activado.' : 'Usuario desactivado.';
            }
        }
    }

    private static function handleDeleteUser()
    {
        $id    = (int) ($_POST['id_usuario'] ?? 0);
        $mi_id = (int) ($_SESSION['user_id'] ?? 0);

        if ($id <= 0 || $id === $mi_id) {
            $_SESSION['flash_error'] = 'No puedes eliminar tu propia cuenta.';
            return;
        }

        try {
            UserModel::deleteUserWithReservations($id);
            $_SESSION['flash_ok'] = 'Usuario y sus reservas eliminados correctamente.';
        } catch (PDOException $e) {
            $_SESSION['flash_error'] = 'No se pudo eliminar el usuario.';
        }
    }
}
