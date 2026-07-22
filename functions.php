<?php
// functions.php
require_once 'config.php';

// ===== FUNCIONES PARA MEDICAMENTOS =====

function getMedicamentos($pdo) {
    $stmt = $pdo->query("
        SELECT m.*, c.nombre_categoria, p.empresa as nombre_proveedor
        FROM medicamentos m
        LEFT JOIN categorias c ON m.id_categoria = c.id_categoria
        LEFT JOIN proveedores p ON m.id_proveedor = p.id_proveedor
        ORDER BY m.nombre
    ");
    return $stmt->fetchAll();
}

function getMedicamentoById($pdo, $id) {
    $stmt = $pdo->prepare("
        SELECT m.*, c.nombre_categoria, p.empresa as nombre_proveedor
        FROM medicamentos m
        LEFT JOIN categorias c ON m.id_categoria = c.id_categoria
        LEFT JOIN proveedores p ON m.id_proveedor = p.id_proveedor
        WHERE m.id_medicamento = ?
    ");
    $stmt->execute([$id]);
    return $stmt->fetch();
}

function agregarMedicamento($pdo, $datos) {
    try {
        $stmt = $pdo->prepare("
            INSERT INTO medicamentos 
            (nombre, id_categoria, cantidad, id_proveedor, fecha_ingreso, fecha_caducidad) 
            VALUES (?, ?, ?, ?, ?, ?)
        ");
        $stmt->execute([
            $datos['nombre'],
            $datos['id_categoria'],
            $datos['cantidad'],
            $datos['id_proveedor'] ?? null,
            $datos['fecha_ingreso'],
            $datos['fecha_caducidad'] ?? null
        ]);
        return ['success' => true, 'id' => $pdo->lastInsertId()];
    } catch (Exception $e) {
        return ['success' => false, 'error' => $e->getMessage()];
    }
}

function actualizarMedicamento($pdo, $id, $datos) {
    try {
        $stmt = $pdo->prepare("
            UPDATE medicamentos 
            SET nombre = ?, id_categoria = ?, cantidad = ?, id_proveedor = ?, 
                fecha_ingreso = ?, fecha_caducidad = ?
            WHERE id_medicamento = ?
        ");
        $stmt->execute([
            $datos['nombre'],
            $datos['id_categoria'],
            $datos['cantidad'],
            $datos['id_proveedor'] ?? null,
            $datos['fecha_ingreso'],
            $datos['fecha_caducidad'] ?? null,
            $id
        ]);
        return ['success' => true];
    } catch (Exception $e) {
        return ['success' => false, 'error' => $e->getMessage()];
    }
}

function eliminarMedicamento($pdo, $id) {
    try {
        $stmt = $pdo->prepare("SELECT id_medicamento FROM medicamentos WHERE id_medicamento = ?");
        $stmt->execute([$id]);
        if (!$stmt->fetch()) {
            return ['success' => false, 'error' => 'Medicamento no encontrado'];
        }
        
        $stmt = $pdo->prepare("DELETE FROM medicamentos WHERE id_medicamento = ?");
        $stmt->execute([$id]);
        return ['success' => true];
    } catch (Exception $e) {
        return ['success' => false, 'error' => $e->getMessage()];
    }
}

function actualizarStock($pdo, $medicamento_id, $cantidad, $tipo, $observacion = '') {
    try {
        $pdo->beginTransaction();
        
        $stmt = $pdo->prepare("SELECT cantidad FROM medicamentos WHERE id_medicamento = ? FOR UPDATE");
        $stmt->execute([$medicamento_id]);
        $medicamento = $stmt->fetch();
        
        if (!$medicamento) {
            throw new Exception("Medicamento no encontrado");
        }
        
        $stock_anterior = $medicamento['cantidad'];
        
        if ($tipo === 'vender') {
            if ($stock_anterior < $cantidad) {
                throw new Exception("Stock insuficiente. Stock actual: " . $stock_anterior);
            }
            $stock_nuevo = $stock_anterior - $cantidad;
        } elseif ($tipo === 'comprar') {
            $stock_nuevo = $stock_anterior + $cantidad;
        } else {
            throw new Exception("Tipo de movimiento no válido");
        }
        
        $stmt = $pdo->prepare("UPDATE medicamentos SET cantidad = ? WHERE id_medicamento = ?");
        $stmt->execute([$stock_nuevo, $medicamento_id]);
        
        $stmt = $pdo->prepare("
            INSERT INTO movimientos_stock 
            (id_medicamento, tipo_movimiento, cantidad, stock_anterior, stock_nuevo, observacion) 
            VALUES (?, ?, ?, ?, ?, ?)
        ");
        $stmt->execute([$medicamento_id, $tipo, $cantidad, $stock_anterior, $stock_nuevo, $observacion]);
        
        $pdo->commit();
        return ['success' => true, 'stock_nuevo' => $stock_nuevo];
        
    } catch (Exception $e) {
        $pdo->rollBack();
        return ['success' => false, 'error' => $e->getMessage()];
    }
}

// ===== FUNCIONES PARA CATEGORÍAS =====

function getCategorias($pdo) {
    $stmt = $pdo->query("SELECT * FROM categorias ORDER BY nombre_categoria");
    return $stmt->fetchAll();
}

function getCategoriaById($pdo, $id) {
    $stmt = $pdo->prepare("SELECT * FROM categorias WHERE id_categoria = ?");
    $stmt->execute([$id]);
    return $stmt->fetch();
}

function agregarCategoria($pdo, $datos) {
    try {
        $stmt = $pdo->prepare("
            INSERT INTO categorias 
            (nombre_categoria, descripcion, fecha_alta) 
            VALUES (?, ?, ?)
        ");
        $stmt->execute([
            $datos['nombre_categoria'],
            $datos['descripcion'] ?? null,
            $datos['fecha_alta'] ?? date('Y-m-d')
        ]);
        return ['success' => true, 'id' => $pdo->lastInsertId()];
    } catch (Exception $e) {
        return ['success' => false, 'error' => $e->getMessage()];
    }
}

function actualizarCategoria($pdo, $id, $datos) {
    try {
        $stmt = $pdo->prepare("
            UPDATE categorias 
            SET nombre_categoria = ?, descripcion = ?, fecha_alta = ?
            WHERE id_categoria = ?
        ");
        $stmt->execute([
            $datos['nombre_categoria'],
            $datos['descripcion'] ?? null,
            $datos['fecha_alta'] ?? date('Y-m-d'),
            $id
        ]);
        return ['success' => true];
    } catch (Exception $e) {
        return ['success' => false, 'error' => $e->getMessage()];
    }
}

function eliminarCategoria($pdo, $id) {
    try {
        $stmt = $pdo->prepare("SELECT COUNT(*) FROM medicamentos WHERE id_categoria = ?");
        $stmt->execute([$id]);
        $count = $stmt->fetchColumn();
        
        if ($count > 0) {
            return ['success' => false, 'error' => "No se puede eliminar la categoría porque tiene $count medicamento(s) asociado(s)"];
        }
        
        $stmt = $pdo->prepare("DELETE FROM categorias WHERE id_categoria = ?");
        $stmt->execute([$id]);
        return ['success' => true];
    } catch (Exception $e) {
        return ['success' => false, 'error' => $e->getMessage()];
    }
}

// ===== FUNCIONES PARA PROVEEDORES =====

function getProveedores($pdo) {
    $stmt = $pdo->query("SELECT * FROM proveedores ORDER BY empresa");
    return $stmt->fetchAll();
}

function getProveedorById($pdo, $id) {
    $stmt = $pdo->prepare("SELECT * FROM proveedores WHERE id_proveedor = ?");
    $stmt->execute([$id]);
    return $stmt->fetch();
}

function agregarProveedor($pdo, $datos) {
    try {
        $stmt = $pdo->prepare("
            INSERT INTO proveedores 
            (empresa, nombreP, contacto, fecha_E) 
            VALUES (?, ?, ?, ?)
        ");
        $stmt->execute([
            $datos['empresa'],
            $datos['nombreP'] ?? null,
            $datos['contacto'] ?? null,
            $datos['fecha_E'] ?? date('Y-m-d')
        ]);
        return ['success' => true, 'id' => $pdo->lastInsertId()];
    } catch (Exception $e) {
        return ['success' => false, 'error' => $e->getMessage()];
    }
}

function actualizarProveedor($pdo, $id, $datos) {
    try {
        $stmt = $pdo->prepare("
            UPDATE proveedores 
            SET empresa = ?, nombreP = ?, contacto = ?, fecha_E = ?
            WHERE id_proveedor = ?
        ");
        $stmt->execute([
            $datos['empresa'],
            $datos['nombreP'] ?? null,
            $datos['contacto'] ?? null,
            $datos['fecha_E'] ?? date('Y-m-d'),
            $id
        ]);
        return ['success' => true];
    } catch (Exception $e) {
        return ['success' => false, 'error' => $e->getMessage()];
    }
}

function eliminarProveedor($pdo, $id) {
    try {
        $stmt = $pdo->prepare("SELECT COUNT(*) FROM medicamentos WHERE id_proveedor = ?");
        $stmt->execute([$id]);
        $count = $stmt->fetchColumn();
        
        if ($count > 0) {
            return ['success' => false, 'error' => "No se puede eliminar el proveedor porque tiene $count medicamento(s) asociado(s)"];
        }
        
        $stmt = $pdo->prepare("DELETE FROM proveedores WHERE id_proveedor = ?");
        $stmt->execute([$id]);
        return ['success' => true];
    } catch (Exception $e) {
        return ['success' => false, 'error' => $e->getMessage()];
    }
}
?>