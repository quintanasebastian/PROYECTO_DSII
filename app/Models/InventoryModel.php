<?php

class InventoryModel
{
    public static function getCategories()
    {
        return db()->query('SELECT id_categoria, nombre FROM categorias_insumo ORDER BY nombre')->fetchAll();
    }

    public static function getCategoryIds()
    {
        $categories = self::getCategories();
        return array_map('intval', array_column($categories, 'id_categoria'));
    }

    public static function getItemById(int $id)
    {
        $stmt = db()->prepare('SELECT * FROM inventario WHERE id_insumo = ? LIMIT 1');
        $stmt->execute([$id]);
        return $stmt->fetch();
    }

    public static function getItems()
    {
        return db()->query(
            'SELECT i.id_insumo, i.codigo_interno, i.nombre, i.marca, i.cantidad_total, i.cantidad_disponible, i.unidad_medida, i.estado,
                    c.nombre AS nombre_categoria
             FROM inventario i
             INNER JOIN categorias_insumo c ON c.id_categoria = i.id_categoria
             ORDER BY c.nombre, i.nombre'
        )->fetchAll();
    }

    public static function createCategory(string $nombre, ?string $descripcion = null): bool
    {
        try {
            $stmt = db()->prepare('INSERT INTO categorias_insumo (nombre, descripcion) VALUES (?, ?)');
            $stmt->execute([$nombre, $descripcion === '' ? null : $descripcion]);
            return true;
        } catch (PDOException $e) {
            throw $e;
        }
    }

    public static function createItem(array $data): bool
    {
        $sql = 'INSERT INTO inventario (id_categoria, codigo_interno, nombre, descripcion, marca, cantidad_total, cantidad_disponible, unidad_medida, estado)
                VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)';
        $stmt = db()->prepare($sql);
        return $stmt->execute([
            $data['id_categoria'],
            $data['codigo_internal'] ?? null,
            $data['nombre'],
            $data['descripcion'] === '' ? null : $data['descripcion'],
            $data['marca'] ?? null,
            $data['cantidad_total'],
            $data['cantidad_disponible'],
            $data['unidad_medida'],
            $data['estado'],
        ]);
    }

    public static function updateItem(int $id, array $data): bool
    {
        $sql = 'UPDATE inventario SET id_categoria = ?, codigo_interno = ?, nombre = ?, descripcion = ?, marca = ?, cantidad_total = ?, cantidad_disponible = ?, unidad_medida = ?, estado = ?
                WHERE id_insumo = ?';
        $stmt = db()->prepare($sql);
        return $stmt->execute([
            $data['id_categoria'],
            $data['codigo_internal'] ?? null,
            $data['nombre'],
            $data['descripcion'] === '' ? null : $data['descripcion'],
            $data['marca'] ?? null,
            $data['cantidad_total'],
            $data['cantidad_disponible'],
            $data['unidad_medida'],
            $data['estado'],
            $id,
        ]);
    }

    public static function deleteItem(int $id): int
    {
        $stmt = db()->prepare('DELETE FROM inventario WHERE id_insumo = ?');
        $stmt->execute([$id]);
        return $stmt->rowCount();
    }
}
