<?php

class UserModel
{
    public static function getRoles()
    {
        return db()->query('SELECT id_rol, nombre_rol FROM roles ORDER BY id_rol')->fetchAll();
    }

    public static function getUsers()
    {
        return db()->query(
            'SELECT u.id_usuario, u.nombre, u.apellido, u.correo, u.estado, r.nombre_rol
             FROM usuarios u
             INNER JOIN roles r ON r.id_rol = u.id_rol
             ORDER BY u.nombre'
        )->fetchAll();
    }

    public static function getUserByEmail(string $email)
    {
        $stmt = db()->prepare(
            'SELECT u.id_usuario, u.nombre, u.correo, u.contrasena, u.estado, r.nombre_rol, r.id_rol
             FROM usuarios u
             INNER JOIN roles r ON r.id_rol = u.id_rol
             WHERE u.correo = ? LIMIT 1'
        );
        $stmt->execute([$email]);
        return $stmt->fetch();
    }

    public static function createUser(array $data): bool
    {
        $hash = password_hash($data['contrasena'], PASSWORD_DEFAULT);
        $stmt = db()->prepare(
            'INSERT INTO usuarios (nombre, apellido, correo, contrasena, estado, id_rol) VALUES (?, ?, ?, ?, ?, ?)'
        );
        return $stmt->execute([
            $data['nombre'],
            $data['apellido'],
            $data['correo'],
            $hash,
            'activo',
            $data['id_rol'],
        ]);
    }

    public static function getUserById(int $id)
    {
        $stmt = db()->prepare('SELECT * FROM usuarios WHERE id_usuario = ?');
        $stmt->execute([$id]);
        return $stmt->fetch();
    }

    public static function updateUserStatus(int $id, string $estado): bool
    {
        $stmt = db()->prepare('UPDATE usuarios SET estado = ? WHERE id_usuario = ?');
        return $stmt->execute([$estado, $id]);
    }

    public static function deleteUser(int $id): int
    {
        $stmt = db()->prepare('DELETE FROM usuarios WHERE id_usuario = ?');
        $stmt->execute([$id]);
        return $stmt->rowCount();
    }

    public static function deleteUserWithReservations(int $id): void
    {
        $pdo = db();
        $pdo->beginTransaction();
        try {
            $pdo->prepare('DELETE FROM reservas WHERE id_usuario = ?')->execute([$id]);
            $pdo->prepare('DELETE FROM usuarios WHERE id_usuario = ?')->execute([$id]);
            $pdo->commit();
        } catch (PDOException $e) {
            $pdo->rollBack();
            throw $e;
        }
    }

    public static function getUserStatus(int $id): ?string
    {
        $stmt = db()->prepare('SELECT estado FROM usuarios WHERE id_usuario = ?');
        $stmt->execute([$id]);
        $row = $stmt->fetch();
        return $row ? $row['estado'] : null;
    }
}
