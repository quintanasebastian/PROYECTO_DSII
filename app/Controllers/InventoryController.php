<?php

class InventoryController
{
    public static function handleRequest()
    {
        $categorias = InventoryModel::getCategories();
        $ids_cat = InventoryModel::getCategoryIds();

        $editar_id = isset($_GET['editar']) ? (int) $_GET['editar'] : 0;
        $fila_edit = null;
        if ($editar_id > 0) {
            $fila_edit = InventoryModel::getItemById($editar_id);
            if (!$fila_edit) {
                $editar_id = 0;
            }
        }

        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            self::handlePostAction($ids_cat);
        }

        $flash_ok = $_SESSION['flash_ok'] ?? '';
        $flash_error = $_SESSION['flash_error'] ?? '';
        unset($_SESSION['flash_ok'], $_SESSION['flash_error']);

        $list = InventoryModel::getItems();

        $titulo_pagina = 'Inventario';
        $es_edicion = $fila_edit && $editar_id > 0;

        return compact('categorias', 'ids_cat', 'editar_id', 'fila_edit', 'flash_ok', 'flash_error', 'list', 'titulo_pagina', 'es_edicion');
    }

    private static function handlePostAction(array $ids_cat)
    {
        $action = $_POST['action'] ?? '';

        if ($action === 'crear_categoria') {
            self::handleCreateCategory();
        } elseif ($action === 'crear' || $action === 'editar') {
            self::handleCreateOrEditItem($ids_cat);
        } elseif ($action === 'eliminar') {
            self::handleDeleteItem();
        }

        header('Location: inventario.php');
        exit;
    }

    private static function handleCreateCategory()
    {
        $nom = trim($_POST['nombre_categoria'] ?? '');
        $desc = trim($_POST['descripcion_categoria'] ?? '');
        if ($nom === '') {
            $_SESSION['flash_error'] = 'Indica el nombre de la categoría.';
        } else {
            try {
                InventoryModel::createCategory($nom, $desc);
                $_SESSION['flash_ok'] = 'Categoría creada.';
            } catch (PDOException $e) {
                if ((int) ($e->errorInfo[1] ?? 0) === 1062) {
                    $_SESSION['flash_error'] = 'Ya existe una categoría con ese nombre.';
                } else {
                    $_SESSION['flash_error'] = 'No se pudo crear la categoría.';
                }
            }
        }
    }

    private static function handleCreateOrEditItem(array $ids_cat)
    {
        $action = $_POST['action'] ?? '';
        $id_insumo = (int) ($_POST['id_insumo'] ?? 0);
        $nombre = trim($_POST['nombre'] ?? '');
        $descripcion = trim($_POST['descripcion'] ?? '');
        $codigo = trim($_POST['codigo_interno'] ?? '');
        $codigo = $codigo === '' ? null : $codigo;
        $marca = trim($_POST['marca'] ?? '');
        $marca = $marca === '' ? null : $marca;
        $id_categoria = (int) ($_POST['id_categoria'] ?? 0);
        $cant_total = (int) ($_POST['cantidad_total'] ?? -1);
        $cant_disp = (int) ($_POST['cantidad_disponible'] ?? -1);
        $unidad = $_POST['unidad_medida'] ?? 'unidad';
        $estado = $_POST['estado'] ?? 'operativo';

        $unidades_ok = ['unidad', 'par', 'juego', 'metro', 'otro'];
        $estados_ok = ['operativo', 'en_revision', 'baja'];

        if ($nombre === '') {
            $_SESSION['flash_error'] = 'El nombre del insumo es obligatorio.';
        } elseif (!in_array($id_categoria, $ids_cat, true)) {
            $_SESSION['flash_error'] = 'Selecciona una categoría válida.';
        } elseif ($cant_total < 0 || $cant_disp < 0) {
            $_SESSION['flash_error'] = 'Las cantidades no pueden ser negativas.';
        } elseif ($cant_disp > $cant_total) {
            $_SESSION['flash_error'] = 'La cantidad disponible no puede ser mayor que la total.';
        } elseif (!in_array($unidad, $unidades_ok, true) || !in_array($estado, $estados_ok, true)) {
            $_SESSION['flash_error'] = 'Unidad o estado no válidos.';
        } else {
            try {
                $data = [
                    'id_categoria' => $id_categoria,
                    'codigo_internal' => $codigo,
                    'nombre' => $nombre,
                    'descripcion' => $descripcion,
                    'marca' => $marca,
                    'cantidad_total' => $cant_total,
                    'cantidad_disponible' => $cant_disp,
                    'unidad_medida' => $unidad,
                    'estado' => $estado,
                ];

                if ($action === 'crear') {
                    InventoryModel::createItem($data);
                    $_SESSION['flash_ok'] = 'Insumo registrado.';
                } else {
                    if ($id_insumo <= 0) {
                        $_SESSION['flash_error'] = 'Insumo no válido.';
                    } else {
                        InventoryModel::updateItem($id_insumo, $data);
                        $_SESSION['flash_ok'] = 'Insumo actualizado.';
                    }
                }
            } catch (PDOException $e) {
                if ((int) ($e->errorInfo[1] ?? 0) === 1062) {
                    $_SESSION['flash_error'] = 'Ya existe otro insumo con ese código interno.';
                } else {
                    $_SESSION['flash_error'] = 'No se pudo guardar el insumo (revisa cantidades y categoría).';
                }
            }
        }
    }

    private static function handleDeleteItem()
    {
        $id = (int) ($_POST['id_insumo'] ?? 0);
        if ($id <= 0) {
            $_SESSION['flash_error'] = 'Insumo no válido.';
        } else {
            $deleted = InventoryModel::deleteItem($id);
            $_SESSION['flash_ok'] = $deleted ? 'Insumo eliminado.' : 'No se encontró el insumo.';
        }
    }
}
