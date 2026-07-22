<?php
session_start();
require_once 'config.php';

// ===== MANEJO DE PETICIONES AJAX (GET) =====
if (isset($_GET['ajax'])) {
    header('Content-Type: application/json');
    $ajax = $_GET['ajax'];
    $id   = isset($_GET['id']) ? (int)$_GET['id'] : 0;

    switch ($ajax) {
        case 'get_medicamento':
            $med = getMedicamentoById($pdo, $id);
            if ($med) {
                echo json_encode(['success' => true, 'medicamento' => $med]);
            } else {
                echo json_encode(['success' => false, 'error' => 'Medicamento no encontrado']);
            }
            break;

        case 'get_proveedor':
            $prov = getProveedorById($pdo, $id);
            if ($prov) {
                echo json_encode(['success' => true, 'proveedor' => $prov]);
            } else {
                echo json_encode(['success' => false, 'error' => 'Proveedor no encontrado']);
            }
            break;

        case 'get_doctor':
            $doc = getDoctorById($pdo, $id);
            if ($doc) {
                echo json_encode(['success' => true, 'doctor' => $doc]);
            } else {
                echo json_encode(['success' => false, 'error' => 'Doctor no encontrado']);
            }
            break;

        case 'get_categoria':
            $cat = getCategoriaById($pdo, $id);
            if ($cat) {
                echo json_encode(['success' => true, 'categoria' => $cat]);
            } else {
                echo json_encode(['success' => false, 'error' => 'Categoría no encontrada']);
            }
            break;

        // ===== NUEVOS CASOS PARA BÚSQUEDA =====
        case 'buscar_medicamentos':
            $termino = $_GET['q'] ?? '';
            if (strlen($termino) < 2) {
                echo json_encode(['success' => false, 'error' => 'Ingresa al menos 2 caracteres']);
                break;
            }
            $resultados = buscarMedicamentos($pdo, $termino);
            echo json_encode(['success' => true, 'resultados' => $resultados]);
            break;

        case 'buscar_proveedores':
            $termino = $_GET['q'] ?? '';
            if (strlen($termino) < 2) {
                echo json_encode(['success' => false, 'error' => 'Ingresa al menos 2 caracteres']);
                break;
            }
            $resultados = buscarProveedores($pdo, $termino);
            echo json_encode(['success' => true, 'resultados' => $resultados]);
            break;

        case 'buscar_doctores':
            $termino = $_GET['q'] ?? '';
            if (strlen($termino) < 2) {
                echo json_encode(['success' => false, 'error' => 'Ingresa al menos 2 caracteres']);
                break;
            }
            $resultados = buscarDoctores($pdo, $termino);
            echo json_encode(['success' => true, 'resultados' => $resultados]);
            break;

        case 'buscar_categorias':
            $termino = $_GET['q'] ?? '';
            if (strlen($termino) < 2) {
                echo json_encode(['success' => false, 'error' => 'Ingresa al menos 2 caracteres']);
                break;
            }
            $resultados = buscarCategorias($pdo, $termino);
            echo json_encode(['success' => true, 'resultados' => $resultados]);
            break;

        default:
            echo json_encode(['success' => false, 'error' => 'Solicitud no válida']);
    }
    exit;
}

// ===== FUNCIÓN AUXILIAR PARA LIMPIAR ID_PROVEEDOR =====
function sanitizarProveedor($pdo, $valor) {
    if ($valor === '' || $valor === '0' || $valor === null) {
        return null;
    }
    $stmt = $pdo->prepare("SELECT COUNT(*) FROM proveedores WHERE id_proveedor = ?");
    $stmt->execute([$valor]);
    if ($stmt->fetchColumn() > 0) {
        return (int)$valor;
    }
    return null;
}

// ===== FUNCIONES CRUD MEDICAMENTOS =====
function getMedicamentos($pdo) {
    $stmt = $pdo->query("
        SELECT m.*, c.nombre_categoria, d.nombre as nombre_doctor, p.empresa as nombre_proveedor 
        FROM medicamentos m
        LEFT JOIN categorias c ON m.id_categoria = c.id_categoria
        LEFT JOIN doctores d ON m.id_doctor = d.id_doctor
        LEFT JOIN proveedores p ON m.id_proveedor = p.id_proveedor
        ORDER BY m.nombre
    ");
    return $stmt->fetchAll();
}

function getCategorias($pdo) {
    $stmt = $pdo->query("SELECT * FROM categorias ORDER BY nombre_categoria");
    return $stmt->fetchAll();
}

function getDoctores($pdo) {
    $stmt = $pdo->query("SELECT * FROM doctores ORDER BY nombre");
    return $stmt->fetchAll();
}

function getDoctorById($pdo, $id) {
    $stmt = $pdo->prepare("SELECT * FROM doctores WHERE id_doctor = ?");
    $stmt->execute([$id]);
    return $stmt->fetch();
}

function getProveedores($pdo) {
    $stmt = $pdo->query("SELECT * FROM proveedores ORDER BY empresa");
    return $stmt->fetchAll();
}

function getProveedorById($pdo, $id) {
    $stmt = $pdo->prepare("SELECT * FROM proveedores WHERE id_proveedor = ?");
    $stmt->execute([$id]);
    return $stmt->fetch();
}

function getMedicamentoById($pdo, $id) {
    $stmt = $pdo->prepare("
        SELECT m.*, c.nombre_categoria 
        FROM medicamentos m
        LEFT JOIN categorias c ON m.id_categoria = c.id_categoria
        WHERE m.id_medicamento = ?
    ");
    $stmt->execute([$id]);
    return $stmt->fetch();
}

function getCategoriaById($pdo, $id) {
    $stmt = $pdo->prepare("SELECT * FROM categorias WHERE id_categoria = ?");
    $stmt->execute([$id]);
    return $stmt->fetch();
}

// ===== NUEVAS FUNCIONES DE BÚSQUEDA =====
function buscarMedicamentos($pdo, $termino) {
    $termino = '%' . $termino . '%';
    $stmt = $pdo->prepare("
        SELECT m.*, c.nombre_categoria, d.nombre as nombre_doctor, p.empresa as nombre_proveedor 
        FROM medicamentos m
        LEFT JOIN categorias c ON m.id_categoria = c.id_categoria
        LEFT JOIN doctores d ON m.id_doctor = d.id_doctor
        LEFT JOIN proveedores p ON m.id_proveedor = p.id_proveedor
        WHERE m.nombre LIKE ? 
           OR c.nombre_categoria LIKE ? 
           OR d.nombre LIKE ? 
           OR p.empresa LIKE ?
        ORDER BY m.nombre
    ");
    $stmt->execute([$termino, $termino, $termino, $termino]);
    return $stmt->fetchAll();
}

function buscarProveedores($pdo, $termino) {
    $termino = '%' . $termino . '%';
    $stmt = $pdo->prepare("
        SELECT * FROM proveedores 
        WHERE empresa LIKE ? OR nombreP LIKE ? OR contacto LIKE ?
        ORDER BY empresa
    ");
    $stmt->execute([$termino, $termino, $termino]);
    return $stmt->fetchAll();
}

function buscarDoctores($pdo, $termino) {
    $termino = '%' . $termino . '%';
    $stmt = $pdo->prepare("
        SELECT * FROM doctores 
        WHERE nombre LIKE ? OR apellidoP LIKE ? OR apellidoM LIKE ?
        ORDER BY nombre
    ");
    $stmt->execute([$termino, $termino, $termino]);
    return $stmt->fetchAll();
}

function buscarCategorias($pdo, $termino) {
    $termino = '%' . $termino . '%';
    $stmt = $pdo->prepare("
        SELECT * FROM categorias 
        WHERE nombre_categoria LIKE ? OR descripcion LIKE ?
        ORDER BY nombre_categoria
    ");
    $stmt->execute([$termino, $termino]);
    return $stmt->fetchAll();
}

// ===== FUNCIONES CRUD PROVEEDORES, DOCTORES, CATEGORIAS (ya existentes) =====
function agregarProveedor($pdo, $datos) {
    try {
        $stmt = $pdo->prepare("
            INSERT INTO proveedores 
            (empresa, nombreP, contacto, fecha_E) 
            VALUES (?, ?, ?, ?)
        ");
        $stmt->execute([
            $datos['empresa'],
            $datos['nombre_contacto'],
            $datos['contacto'],
            $datos['fecha_entrega']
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
            $datos['nombre_contacto'],
            $datos['contacto'],
            $datos['fecha_entrega'],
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
            return ['success' => false, 'error' => 'No se puede eliminar: el proveedor tiene ' . $count . ' medicamento(s) asociado(s)'];
        }
        $stmt = $pdo->prepare("DELETE FROM proveedores WHERE id_proveedor = ?");
        $stmt->execute([$id]);
        return ['success' => true];
    } catch (Exception $e) {
        return ['success' => false, 'error' => $e->getMessage()];
    }
}

function agregarDoctor($pdo, $datos) {
    try {
        $stmt = $pdo->prepare("
            INSERT INTO doctores 
            (nombre, apellidoP, apellidoM, fecha) 
            VALUES (?, ?, ?, ?)
        ");
        $stmt->execute([
            $datos['nombre'],
            $datos['apellidoP'],
            $datos['apellidoM'],
            $datos['fecha']
        ]);
        return ['success' => true, 'id' => $pdo->lastInsertId()];
    } catch (Exception $e) {
        return ['success' => false, 'error' => $e->getMessage()];
    }
}

function actualizarDoctor($pdo, $id, $datos) {
    try {
        $stmt = $pdo->prepare("
            UPDATE doctores 
            SET nombre = ?, apellidoP = ?, apellidoM = ?, fecha = ?
            WHERE id_doctor = ?
        ");
        $stmt->execute([
            $datos['nombre'],
            $datos['apellidoP'],
            $datos['apellidoM'],
            $datos['fecha'],
            $id
        ]);
        return ['success' => true];
    } catch (Exception $e) {
        return ['success' => false, 'error' => $e->getMessage()];
    }
}

function eliminarDoctor($pdo, $id) {
    try {
        $stmt = $pdo->prepare("SELECT COUNT(*) FROM medicamentos WHERE id_doctor = ?");
        $stmt->execute([$id]);
        $count = $stmt->fetchColumn();
        if ($count > 0) {
            return ['success' => false, 'error' => 'No se puede eliminar: el doctor tiene ' . $count . ' medicamento(s) asociado(s)'];
        }
        $stmt = $pdo->prepare("DELETE FROM doctores WHERE id_doctor = ?");
        $stmt->execute([$id]);
        return ['success' => true];
    } catch (Exception $e) {
        return ['success' => false, 'error' => $e->getMessage()];
    }
}

function agregarCategoria($pdo, $datos) {
    try {
        $stmt = $pdo->prepare("INSERT INTO categorias (nombre_categoria, descripcion, fecha_alta) VALUES (?, ?, ?)");
        $stmt->execute([$datos['nombre'], $datos['descripcion'], $datos['fecha_alta']]);
        return ['success' => true, 'id' => $pdo->lastInsertId()];
    } catch (Exception $e) {
        return ['success' => false, 'error' => $e->getMessage()];
    }
}

function actualizarCategoria($pdo, $id, $datos) {
    try {
        $stmt = $pdo->prepare("UPDATE categorias SET nombre_categoria = ?, descripcion = ?, fecha_alta = ? WHERE id_categoria = ?");
        $stmt->execute([$datos['nombre'], $datos['descripcion'], $datos['fecha_alta'], $id]);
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
            return ['success' => false, 'error' => 'No se puede eliminar: la categoría tiene ' . $count . ' medicamento(s) asociado(s)'];
        }
        $stmt = $pdo->prepare("DELETE FROM categorias WHERE id_categoria = ?");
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

// ===== PROCESAR ACCIONES =====
$mensaje = '';
$tipo_mensaje = 'success';
$medicamento_editar = null;
$proveedor_editar = null;
$doctor_editar = null;
$categoria_editar = null;
$pagina_actual = $_GET['pagina'] ?? 'inicio';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';
    
    // AGREGAR MEDICAMENTO
    if ($action === 'agregar') {
        $id_proveedor = sanitizarProveedor($pdo, $_POST['id_proveedor'] ?? null);
        $datos = [
            'nombre' => $_POST['nombre'] ?? '',
            'id_categoria' => $_POST['id_categoria'] ?? 0,
            'id_doctor' => $_POST['id_doctor'] ?? 0,
            'cantidad' => $_POST['cantidad'] ?? 0,
            'id_proveedor' => $id_proveedor,
            'fecha_ingreso' => $_POST['fecha_ingreso'] ?? date('Y-m-d'),
            'fecha_caducidad' => $_POST['fecha_caducidad'] ?? null
        ];
        if (empty($datos['nombre']) || $datos['id_categoria'] == 0) {
            $mensaje = "Por favor completa todos los campos obligatorios";
            $tipo_mensaje = 'error';
        } else {
            $resultado = agregarMedicamento($pdo, $datos);
            if ($resultado['success']) {
                $mensaje = "✅ Medicamento agregado correctamente";
                $tipo_mensaje = 'exito';
            } else {
                $mensaje = "❌ Error: " . $resultado['error'];
                $tipo_mensaje = 'error';
            }
        }
    }
    
    // ACTUALIZAR MEDICAMENTO
    elseif ($action === 'actualizar') {
        $id = $_POST['id_medicamento'] ?? 0;
        $id_proveedor = sanitizarProveedor($pdo, $_POST['id_proveedor'] ?? null);
        $datos = [
            'nombre' => $_POST['nombre'] ?? '',
            'id_categoria' => $_POST['id_categoria'] ?? 0,
            'id_doctor' => $_POST['id_doctor'] ?? 0,
            'cantidad' => $_POST['cantidad'] ?? 0,
            'id_proveedor' => $id_proveedor,
            'fecha_ingreso' => $_POST['fecha_ingreso'] ?? date('Y-m-d'),
            'fecha_caducidad' => $_POST['fecha_caducidad'] ?? null
        ];
        if (empty($datos['nombre']) || $datos['id_categoria'] == 0) {
            $mensaje = "Por favor completa todos los campos obligatorios";
            $tipo_mensaje = 'error';
        } else {
            $resultado = actualizarMedicamento($pdo, $id, $datos);
            if ($resultado['success']) {
                $mensaje = "✅ Medicamento actualizado correctamente";
                $tipo_mensaje = 'exito';
            } else {
                $mensaje = "❌ Error: " . $resultado['error'];
                $tipo_mensaje = 'error';
            }
        }
    }
    
    // ELIMINAR MEDICAMENTO
    elseif ($action === 'eliminar') {
        $id = $_POST['id_medicamento'] ?? 0;
        $resultado = eliminarMedicamento($pdo, $id);
        if ($resultado['success']) {
            $mensaje = "✅ Medicamento eliminado correctamente";
            $tipo_mensaje = 'exito';
        } else {
            $mensaje = "❌ Error: " . $resultado['error'];
            $tipo_mensaje = 'error';
        }
    }
    
    // VENDER O COMPRAR
    elseif ($action === 'vender' || $action === 'comprar') {
        $medicamento_id = $_POST['medicamento_id'] ?? 0;
        $cantidad = $_POST['cantidad'] ?? 0;
        $observacion = $_POST['observacion'] ?? '';
        if ($cantidad <= 0) {
            $mensaje = "❌ La cantidad debe ser mayor a 0";
            $tipo_mensaje = 'error';
        } else {
            $resultado = actualizarStock($pdo, $medicamento_id, $cantidad, $action, $observacion);
            if ($resultado['success']) {
                $mensaje = "✅ Stock actualizado correctamente. Nuevo stock: " . $resultado['stock_nuevo'];
                $tipo_mensaje = 'exito';
            } else {
                $mensaje = "❌ Error: " . $resultado['error'];
                $tipo_mensaje = 'error';
            }
        }
    }
    
    // ===== ACCIONES PROVEEDORES =====
    elseif ($action === 'agregar_proveedor') {
        $datos = [
            'empresa' => $_POST['empresa'] ?? '',
            'nombre_contacto' => $_POST['nombre_contacto'] ?? '',
            'contacto' => $_POST['contacto'] ?? '',
            'fecha_entrega' => $_POST['fecha_entrega'] ?? null
        ];
        if (empty($datos['empresa'])) {
            $mensaje = "Por favor ingresa el nombre de la empresa";
            $tipo_mensaje = 'error';
        } else {
            $resultado = agregarProveedor($pdo, $datos);
            if ($resultado['success']) {
                $mensaje = "✅ Proveedor agregado correctamente";
                $tipo_mensaje = 'exito';
            } else {
                $mensaje = "❌ Error: " . $resultado['error'];
                $tipo_mensaje = 'error';
            }
        }
    }
    elseif ($action === 'actualizar_proveedor') {
        $id = $_POST['id_proveedor'] ?? 0;
        $datos = [
            'empresa' => $_POST['empresa'] ?? '',
            'nombre_contacto' => $_POST['nombre_contacto'] ?? '',
            'contacto' => $_POST['contacto'] ?? '',
            'fecha_entrega' => $_POST['fecha_entrega'] ?? null
        ];
        if (empty($datos['empresa'])) {
            $mensaje = "Por favor ingresa el nombre de la empresa";
            $tipo_mensaje = 'error';
        } else {
            $resultado = actualizarProveedor($pdo, $id, $datos);
            if ($resultado['success']) {
                $mensaje = "✅ Proveedor actualizado correctamente";
                $tipo_mensaje = 'exito';
            } else {
                $mensaje = "❌ Error: " . $resultado['error'];
                $tipo_mensaje = 'error';
            }
        }
    }
    elseif ($action === 'eliminar_proveedor') {
        $id = $_POST['id_proveedor'] ?? 0;
        $resultado = eliminarProveedor($pdo, $id);
        if ($resultado['success']) {
            $mensaje = "✅ Proveedor eliminado correctamente";
            $tipo_mensaje = 'exito';
        } else {
            $mensaje = "❌ Error: " . $resultado['error'];
            $tipo_mensaje = 'error';
        }
    }
    
    // ===== ACCIONES DOCTORES =====
    elseif ($action === 'agregar_doctor') {
        $datos = [
            'nombre' => $_POST['nombre'] ?? '',
            'apellidoP' => $_POST['apellidoP'] ?? '',
            'apellidoM' => $_POST['apellidoM'] ?? '',
            'fecha' => $_POST['fecha'] ?? null
        ];
        if (empty($datos['nombre'])) {
            $mensaje = "Por favor ingresa el nombre del doctor";
            $tipo_mensaje = 'error';
        } else {
            $resultado = agregarDoctor($pdo, $datos);
            if ($resultado['success']) {
                $mensaje = "✅ Doctor agregado correctamente";
                $tipo_mensaje = 'exito';
            } else {
                $mensaje = "❌ Error: " . $resultado['error'];
                $tipo_mensaje = 'error';
            }
        }
    }
    elseif ($action === 'actualizar_doctor') {
        $id = $_POST['id_doctor'] ?? 0;
        $datos = [
            'nombre' => $_POST['nombre'] ?? '',
            'apellidoP' => $_POST['apellidoP'] ?? '',
            'apellidoM' => $_POST['apellidoM'] ?? '',
            'fecha' => $_POST['fecha'] ?? null
        ];
        if (empty($datos['nombre'])) {
            $mensaje = "Por favor ingresa el nombre del doctor";
            $tipo_mensaje = 'error';
        } else {
            $resultado = actualizarDoctor($pdo, $id, $datos);
            if ($resultado['success']) {
                $mensaje = "✅ Doctor actualizado correctamente";
                $tipo_mensaje = 'exito';
            } else {
                $mensaje = "❌ Error: " . $resultado['error'];
                $tipo_mensaje = 'error';
            }
        }
    }
    elseif ($action === 'eliminar_doctor') {
        $id = $_POST['id_doctor'] ?? 0;
        $resultado = eliminarDoctor($pdo, $id);
        if ($resultado['success']) {
            $mensaje = "✅ Doctor eliminado correctamente";
            $tipo_mensaje = 'exito';
        } else {
            $mensaje = "❌ Error: " . $resultado['error'];
            $tipo_mensaje = 'error';
        }
    }
    
    // ===== ACCIONES CATEGORIAS =====
    elseif ($action === 'agregar_categoria') {
        $datos = [
            'nombre' => $_POST['nombre_categoria'] ?? '',
            'descripcion' => $_POST['descripcion'] ?? '',
            'fecha_alta' => $_POST['fecha_alta'] ?? date('Y-m-d')
        ];
        if (empty($datos['nombre'])) {
            $mensaje = "Por favor ingresa el nombre de la categoría";
            $tipo_mensaje = 'error';
        } else {
            $resultado = agregarCategoria($pdo, $datos);
            if ($resultado['success']) {
                $mensaje = "✅ Categoría agregada correctamente";
                $tipo_mensaje = 'exito';
            } else {
                $mensaje = "❌ Error: " . $resultado['error'];
                $tipo_mensaje = 'error';
            }
        }
    }
    elseif ($action === 'actualizar_categoria') {
        $id = $_POST['id_categoria'] ?? 0;
        $datos = [
            'nombre' => $_POST['nombre_categoria'] ?? '',
            'descripcion' => $_POST['descripcion'] ?? '',
            'fecha_alta' => $_POST['fecha_alta'] ?? date('Y-m-d')
        ];
        if (empty($datos['nombre'])) {
            $mensaje = "Por favor ingresa el nombre de la categoría";
            $tipo_mensaje = 'error';
        } else {
            $resultado = actualizarCategoria($pdo, $id, $datos);
            if ($resultado['success']) {
                $mensaje = "✅ Categoría actualizada correctamente";
                $tipo_mensaje = 'exito';
            } else {
                $mensaje = "❌ Error: " . $resultado['error'];
                $tipo_mensaje = 'error';
            }
        }
    }
    elseif ($action === 'eliminar_categoria') {
        $id = $_POST['id_categoria'] ?? 0;
        $resultado = eliminarCategoria($pdo, $id);
        if ($resultado['success']) {
            $mensaje = "✅ Categoría eliminada correctamente";
            $tipo_mensaje = 'exito';
        } else {
            $mensaje = "❌ Error: " . $resultado['error'];
            $tipo_mensaje = 'error';
        }
    }
}

// Obtener datos para mostrar
$medicamentos = getMedicamentos($pdo);
$categorias = getCategorias($pdo);
$proveedores = getProveedores($pdo);
$doctores = getDoctores($pdo);

// Si se solicita editar, cargar datos
if (isset($_GET['editar'])) {
    $medicamento_editar = getMedicamentoById($pdo, $_GET['editar']);
}
if (isset($_GET['editar_proveedor'])) {
    $proveedor_editar = getProveedorById($pdo, $_GET['editar_proveedor']);
}
if (isset($_GET['editar_doctor'])) {
    $doctor_editar = getDoctorById($pdo, $_GET['editar_doctor']);
}
if (isset($_GET['editar_categoria'])) {
    $categoria_editar = getCategoriaById($pdo, $_GET['editar_categoria']);
}

// Estadísticas
$total_medicamentos = count($medicamentos);
$total_stock = array_sum(array_column($medicamentos, 'cantidad'));
$stock_bajo = count(array_filter($medicamentos, function($m) { return $m['cantidad'] <= 5; }));
$total_proveedores = count($proveedores);
$total_doctores = count($doctores);
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Consultorio Médico</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        /* ===== ESTILOS (mantén los mismos) ===== */
        * { margin: 0; padding: 0; box-sizing: border-box; }
        :root {
            --azul-profundo: #0a2a44;
            --azul-medio: #1a4b77;
            --verde-salud: #2d8f5c;
            --verde-claro: #e8f5ed;
            --blanco: #ffffff;
            --gris-100: #f7f9fc;
            --gris-200: #e9edf2;
            --gris-500: #8a9aa8;
            --gris-700: #4a5a6a;
            --gris-800: #2c3e50;
            --rojo-alerta: #c0392b;
            --naranja: #e67e22;
            --sombra: 0 4px 20px rgba(26, 75, 119, 0.12);
            --transicion: all 0.3s ease;
            --radio: 12px;
        }
        body {
            font-family: 'Segoe UI', system-ui, sans-serif;
            background: var(--gris-100);
            color: var(--gris-800);
            min-height: 100vh;
            display: flex;
            flex-direction: column;
        }
        .navbar {
            background: var(--azul-profundo);
            padding: 0 24px;
            position: sticky;
            top: 0;
            z-index: 1000;
            box-shadow: 0 2px 12px rgba(10, 42, 68, 0.3);
        }
        .navbar-contenedor {
            max-width: 1400px;
            margin: 0 auto;
            display: flex;
            justify-content: space-between;
            align-items: center;
            flex-wrap: wrap;
            gap: 12px;
            padding: 12px 0;
        }
        .navbar-logo {
            display: flex;
            align-items: center;
            gap: 10px;
            color: white;
            text-decoration: none;
            font-size: 22px;
            font-weight: 700;
        }
        .navbar-logo i { font-size: 28px; color: var(--verde-salud); }
        .navbar-logo span { color: var(--verde-salud); }
        .navbar-menu {
            display: flex;
            gap: 6px;
            flex-wrap: wrap;
            align-items: center;
        }
        .navbar-menu a {
            color: rgba(255,255,255,0.7);
            text-decoration: none;
            padding: 8px 16px;
            border-radius: 8px;
            font-weight: 500;
            font-size: 14px;
            transition: var(--transicion);
            display: flex;
            align-items: center;
            gap: 6px;
        }
        .navbar-menu a:hover { color: white; background: rgba(255,255,255,0.1); }
        .navbar-menu a.activo { color: white; background: var(--verde-salud); }
        .menu-toggle {
            display: none;
            background: none;
            border: none;
            color: white;
            font-size: 24px;
            cursor: pointer;
        }
        .contenido {
            flex: 1;
            max-width: 1400px;
            margin: 0 auto;
            padding: 24px;
            width: 100%;
        }
        .contenedor {
            background: var(--blanco);
            border-radius: var(--radio);
            box-shadow: var(--sombra);
            padding: 28px 32px 32px;
        }
        .carrusel {
            position: relative;
            border-radius: var(--radio);
            overflow: hidden;
            margin-bottom: 30px;
            box-shadow: var(--sombra);
            height: 400px;
        }
        .carrusel-slides {
            display: flex;
            width: 100%;
            height: 100%;
            transition: transform 0.6s cubic-bezier(0.25, 0.46, 0.45, 0.94);
        }
        .carrusel-slide {
            min-width: 100%;
            height: 100%;
            position: relative;
            flex-shrink: 0;
        }
        .carrusel-slide img {
            width: 100%;
            height: 100%;
            object-fit: cover;
        }
        .carrusel-overlay {
            position: absolute;
            bottom: 0;
            left: 0;
            right: 0;
            padding: 40px 50px;
            background: linear-gradient(transparent, rgba(10, 42, 68, 0.85));
            color: white;
        }
        .carrusel-overlay h2 { font-size: 32px; font-weight: 700; margin-bottom: 8px; }
        .carrusel-overlay p { font-size: 16px; opacity: 0.9; max-width: 600px; }
        .carrusel-btn {
            position: absolute;
            top: 50%;
            transform: translateY(-50%);
            background: rgba(255,255,255,0.2);
            backdrop-filter: blur(8px);
            border: none;
            color: white;
            width: 48px;
            height: 48px;
            border-radius: 50%;
            font-size: 20px;
            cursor: pointer;
            transition: var(--transicion);
            display: flex;
            align-items: center;
            justify-content: center;
        }
        .carrusel-btn:hover { background: rgba(255,255,255,0.4); }
        .carrusel-btn.anterior { left: 16px; }
        .carrusel-btn.siguiente { right: 16px; }
        .carrusel-indicadores {
            position: absolute;
            bottom: 16px;
            left: 50%;
            transform: translateX(-50%);
            display: flex;
            gap: 8px;
            z-index: 10;
        }
        .carrusel-indicador {
            width: 12px;
            height: 12px;
            border-radius: 50%;
            background: rgba(255,255,255,0.4);
            border: 2px solid rgba(255,255,255,0.2);
            cursor: pointer;
            transition: var(--transicion);
        }
        .carrusel-indicador.activo {
            background: var(--verde-salud);
            border-color: var(--verde-salud);
            transform: scale(1.2);
        }
        .bienvenida-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
            gap: 24px;
            margin: 24px 0 32px;
        }
        .bienvenida-card {
            background: var(--gris-100);
            padding: 24px;
            border-radius: var(--radio);
            text-align: center;
            transition: var(--transicion);
            border: 1px solid var(--gris-200);
        }
        .bienvenida-card:hover {
            transform: translateY(-4px);
            box-shadow: var(--sombra);
            border-color: var(--azul-medio);
        }
        .bienvenida-card h3 { color: var(--azul-profundo); margin-bottom: 6px; }
        .bienvenida-card p { color: var(--gris-500); font-size: 14px; }
        .envoltura-tabla {
            overflow-x: auto;
            margin-top: 20px;
            border-radius: 10px;
            border: 1px solid var(--gris-200);
            background: var(--blanco);
        }
        .tabla-inventario {
            width: 100%;
            border-collapse: collapse;
            font-size: 14px;
            min-width: 1000px;
        }
        .tabla-inventario thead { background: var(--azul-profundo); }
        .tabla-inventario thead th {
            padding: 13px 16px;
            text-align: left;
            color: white;
            font-weight: 600;
            font-size: 12px;
            text-transform: uppercase;
            letter-spacing: 0.4px;
            white-space: nowrap;
        }
        .tabla-inventario tbody tr {
            border-bottom: 1px solid var(--gris-200);
            transition: var(--transicion);
        }
        .tabla-inventario tbody tr:hover { background: var(--gris-100); }
        .tabla-inventario tbody td { padding: 12px 16px; vertical-align: middle; }
        .col-id { width: 45px; text-align: center; color: var(--gris-500); font-weight: 600; font-size: 12px; }
        .col-nombre { font-weight: 600; color: var(--gris-800); min-width: 160px; }
        .col-stock { text-align: center; font-weight: 700; font-size: 15px; }
        .col-acciones { text-align: center; min-width: 220px; }
        .stock-badge {
            display: inline-block;
            padding: 3px 14px;
            border-radius: 20px;
            font-weight: 700;
            font-size: 15px;
            min-width: 40px;
        }
        .stock-normal { background: var(--verde-claro); color: var(--verde-salud); }
        .stock-bajo {
            background: #fde8e5;
            color: var(--rojo-alerta);
            animation: parpadeo 1.8s ease-in-out infinite;
        }
        @keyframes parpadeo {
            0%, 100% { opacity: 1; }
            50% { opacity: 0.6; }
        }
        .boton {
            display: inline-flex;
            align-items: center;
            gap: 6px;
            padding: 9px 20px;
            border: none;
            border-radius: 8px;
            font-weight: 600;
            font-size: 14px;
            cursor: pointer;
            transition: var(--transicion);
            text-decoration: none;
        }
        .boton:hover { transform: translateY(-2px); }
        .boton:active { transform: scale(0.97); }
        .boton-primario { background: var(--azul-medio); color: white; box-shadow: 0 2px 8px rgba(26, 75, 119, 0.25); }
        .boton-primario:hover { background: var(--azul-profundo); box-shadow: 0 4px 12px rgba(26, 75, 119, 0.35); }
        .boton-exito { background: var(--verde-salud); color: white; box-shadow: 0 2px 8px rgba(45, 143, 92, 0.25); }
        .boton-exito:hover { background: #1f7a4a; box-shadow: 0 4px 12px rgba(45, 143, 92, 0.35); }
        .boton-peligro { background: var(--rojo-alerta); color: white; }
        .boton-peligro:hover { background: #a93226; }
        .boton-secundario { background: var(--gris-200); color: var(--gris-700); }
        .boton-secundario:hover { background: var(--gris-300); }
        .btn-accion {
            padding: 5px 12px;
            border: none;
            border-radius: 6px;
            font-size: 12px;
            font-weight: 600;
            cursor: pointer;
            transition: var(--transicion);
            display: inline-flex;
            align-items: center;
            gap: 4px;
        }
        .btn-accion:hover { transform: translateY(-1px); }
        .btn-vender { background: var(--rojo-alerta); color: white; }
        .btn-vender:hover { background: #a93226; }
        .btn-comprar { background: var(--azul-medio); color: white; }
        .btn-comprar:hover { background: var(--azul-profundo); }
        .btn-editar { background: var(--naranja); color: white; }
        .btn-editar:hover { background: #d35400; }
        .btn-eliminar { background: var(--gris-500); color: white; }
        .btn-eliminar:hover { background: var(--gris-700); }
        .grupo-botones { display: flex; gap: 4px; justify-content: center; flex-wrap: wrap; }
        .alerta {
            padding: 14px 20px;
            border-radius: 8px;
            margin-bottom: 20px;
            display: flex;
            align-items: center;
            gap: 12px;
            font-size: 14px;
            border-left: 4px solid transparent;
        }
        .alerta-exito { background: var(--verde-claro); color: #1a5a3a; border-left-color: var(--verde-salud); }
        .alerta-error { background: #fde8e5; color: #7a1a1a; border-left-color: var(--rojo-alerta); }
        .alerta-advertencia { background: #fef5e7; color: #6b4c1a; border-left-color: var(--naranja); }
        .modal-fondo {
            display: none;
            position: fixed;
            z-index: 2000;
            inset: 0;
            background: rgba(10, 42, 68, 0.5);
            backdrop-filter: blur(4px);
        }
        .modal-fondo.activo { display: flex; align-items: center; justify-content: center; }
        .modal-contenido {
            background: var(--blanco);
            padding: 30px 32px 32px;
            border-radius: 14px;
            max-width: 520px;
            width: 94%;
            box-shadow: 0 20px 60px rgba(10, 42, 68, 0.3);
            max-height: 92vh;
            overflow-y: auto;
            animation: aparecer 0.3s ease;
        }
        @keyframes aparecer {
            from { opacity: 0; transform: translateY(-20px) scale(0.96); }
            to { opacity: 1; transform: translateY(0) scale(1); }
        }
        .modal-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 22px;
            padding-bottom: 14px;
            border-bottom: 1px solid var(--gris-200);
        }
        .modal-header h2 { font-size: 20px; font-weight: 700; color: var(--azul-profundo); display: flex; align-items: center; gap: 10px; }
        .modal-cerrar {
            width: 34px;
            height: 34px;
            border: none;
            background: var(--gris-100);
            border-radius: 50%;
            font-size: 18px;
            cursor: pointer;
            transition: var(--transicion);
            color: var(--gris-500);
            display: flex;
            align-items: center;
            justify-content: center;
        }
        .modal-cerrar:hover { background: var(--rojo-alerta); color: white; transform: rotate(90deg); }
        .grupo-form { margin-bottom: 16px; }
        .grupo-form label { display: block; font-weight: 600; font-size: 13px; color: var(--gris-700); margin-bottom: 4px; }
        .grupo-form input, .grupo-form select, .grupo-form textarea {
            width: 100%;
            padding: 10px 14px;
            border: 1.5px solid var(--gris-200);
            border-radius: 8px;
            font-size: 14px;
            transition: var(--transicion);
            background: var(--gris-100);
            color: var(--gris-800);
        }
        .grupo-form input:focus, .grupo-form select:focus, .grupo-form textarea:focus {
            outline: none;
            border-color: var(--azul-medio);
            background: var(--blanco);
            box-shadow: 0 0 0 3px rgba(26, 75, 119, 0.08);
        }
        .fila-form { display: grid; grid-template-columns: 1fr 1fr; gap: 14px; }
        .modal-pie {
            display: flex;
            gap: 12px;
            margin-top: 22px;
            padding-top: 16px;
            border-top: 1px solid var(--gris-200);
        }
        .modal-pie .boton { flex: 1; justify-content: center; padding: 11px; }
        .informacion-stock {
            background: var(--gris-100);
            padding: 10px 14px;
            border-radius: 8px;
            border: 1px solid var(--gris-200);
            display: flex;
            justify-content: space-between;
            font-weight: 500;
            font-size: 15px;
        }
        .footer {
            background: var(--azul-profundo);
            color: rgba(255,255,255,0.8);
            padding: 40px 24px 20px;
            margin-top: auto;
        }
        .footer-contenedor {
            max-width: 1400px;
            margin: 0 auto;
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(220px, 1fr));
            gap: 32px;
        }
        .footer-columna h3 { color: white; font-size: 18px; margin-bottom: 12px; display: flex; align-items: center; gap: 8px; }
        .footer-columna h3 i { color: var(--verde-salud); }
        .footer-columna p { font-size: 14px; line-height: 1.8; }
        .footer-columna a {
            color: rgba(255,255,255,0.7);
            text-decoration: none;
            display: block;
            padding: 4px 0;
            font-size: 14px;
            transition: var(--transicion);
        }
        .footer-columna a:hover { color: white; padding-left: 6px; }
        .footer-copy {
            text-align: center;
            padding-top: 24px;
            margin-top: 24px;
            border-top: 1px solid rgba(255,255,255,0.1);
            font-size: 13px;
            color: rgba(255,255,255,0.5);
            max-width: 1400px;
            margin-left: auto;
            margin-right: auto;
        }
        .buscador {
            margin-bottom: 20px;
            display: flex;
            gap: 10px;
            align-items: center;
            flex-wrap: wrap;
        }
        .buscador-input {
            flex: 1;
            min-width: 200px;
            position: relative;
        }
        .buscador-input input {
            width: 100%;
            padding: 10px 16px;
            border: 1.5px solid var(--gris-200);
            border-radius: 8px;
            font-size: 14px;
            background: white;
            transition: var(--transicion);
        }
        .buscador-input input:focus {
            outline: none;
            border-color: var(--azul-medio);
            box-shadow: 0 0 0 3px rgba(26, 75, 119, 0.08);
        }
        @media (max-width: 768px) {
            .navbar { padding: 0 16px; }
            .menu-toggle { display: block; }
            .navbar-menu {
                display: none;
                width: 100%;
                flex-direction: column;
                padding: 12px 0;
            }
            .navbar-menu.abierto { display: flex; }
            .navbar-menu a { width: 100%; padding: 10px 16px; }
            .carrusel { height: 280px; }
            .carrusel-overlay { padding: 20px 24px; }
            .carrusel-overlay h2 { font-size: 22px; }
            .carrusel-overlay p { font-size: 14px; }
            .carrusel-btn { width: 36px; height: 36px; font-size: 14px; }
            .contenido { padding: 16px; }
            .contenedor { padding: 16px; }
            .bienvenida-grid { grid-template-columns: 1fr 1fr; gap: 12px; }
            .tabla-inventario { min-width: 700px; font-size: 12px; }
            .tabla-inventario thead th, .tabla-inventario tbody td { padding: 8px 10px; }
            .fila-form { grid-template-columns: 1fr; }
            .modal-contenido { padding: 20px; }
            .modal-pie { flex-direction: column; }
            .col-acciones { min-width: 160px; }
            .footer { padding: 30px 16px 16px; }
            .footer-contenedor { grid-template-columns: 1fr 1fr; gap: 24px; }
            .buscador { flex-direction: column; align-items: stretch; }
            .buscador-input { min-width: auto; }
        }
        @media (max-width: 480px) {
            .carrusel { height: 200px; }
            .carrusel-overlay h2 { font-size: 18px; }
            .carrusel-overlay p { font-size: 12px; display: none; }
            .bienvenida-grid { grid-template-columns: 1fr; }
            .footer-contenedor { grid-template-columns: 1fr; }
            .tabla-inventario { min-width: 600px; font-size: 11px; }
        }
    </style>
</head>
<body>
    <!-- ===== NAVEGACIÓN ===== -->
    <nav class="navbar">
        <div class="navbar-contenedor">
            <a href="?pagina=inicio" class="navbar-logo">
                <i class="fas fa-heartbeat"></i>
                Consultorio <span>Médico</span>
            </a>
            <button class="menu-toggle" onclick="toggleMenu()">
                <i class="fas fa-bars"></i>
            </button>
            <div class="navbar-menu" id="navbarMenu">
                <a href="?pagina=inicio" class="<?php echo $pagina_actual === 'inicio' ? 'activo' : ''; ?>">
                    <i class="fas fa-home"></i> Inicio
                </a>
                <a href="?pagina=stock" class="<?php echo $pagina_actual === 'stock' ? 'activo' : ''; ?>">
                    <i class="fas fa-pills"></i> Stock
                </a>
                <a href="?pagina=proveedores" class="<?php echo $pagina_actual === 'proveedores' ? 'activo' : ''; ?>">
                    <i class="fas fa-truck"></i> Proveedores
                </a>
                <a href="?pagina=doctores" class="<?php echo $pagina_actual === 'doctores' ? 'activo' : ''; ?>">
                    <i class="fas fa-user-md"></i> Doctores
                </a>
                <a href="?pagina=categorias" class="<?php echo $pagina_actual === 'categorias' ? 'activo' : ''; ?>">
                    <i class="fas fa-tags"></i> Categorías
                </a>
            </div>
        </div>
    </nav>

    <!-- ===== CONTENIDO ===== -->
    <div class="contenido">
        
        <!-- ===== PÁGINA DE INICIO ===== -->
        <?php if ($pagina_actual === 'inicio'): ?>
        <div class="carrusel" id="carrusel">
            <div class="carrusel-slides" id="carruselSlides">
                <div class="carrusel-slide">
                    <img src="/imgg/img1.jpg" alt="Bienvenido a Nuestra Clínica">
                    <div class="carrusel-overlay">
                        <h2>Salud y Bienestar</h2>
                        <p>Ofrecemos atención médica de calidad con los mejores profesionales</p>
                    </div>
                </div>
                <div class="carrusel-slide">
                    <img src="ruta/de/tu/imagen2.jpg" alt="Farmacia Especializada">
                    <div class="carrusel-overlay">
                        <h2>Farmacia Completa</h2>
                        <p>Amplio stock de medicamentos con seguimiento en tiempo real</p>
                    </div>
                </div>
                <div class="carrusel-slide">
                    <img src="ruta/de/tu/imagen3.jpg" alt="Horarios Flexibles">
                    <div class="carrusel-overlay">
                        <h2>Atención Continua</h2>
                        <p>Horarios extendidos para atenderte cuando más lo necesitas</p>
                    </div>
                </div>
            </div>
            <button class="carrusel-btn anterior" onclick="cambiarSlide(-1)">◀</button>
            <button class="carrusel-btn siguiente" onclick="cambiarSlide(1)">▶</button>
            <div class="carrusel-indicadores" id="indicadores">
                <span class="carrusel-indicador activo" onclick="irSlide(0)"></span>
                <span class="carrusel-indicador" onclick="irSlide(1)"></span>
                <span class="carrusel-indicador" onclick="irSlide(2)"></span>
            </div>
        </div>
        <div class="bienvenida-grid">
            <div class="bienvenida-card"><h3>Profesionales Calificados</h3><p>Médicos especialistas con amplia experiencia</p></div>
            <div class="bienvenida-card"><h3>Medicamentos de Calidad</h3><p>Stock actualizado con los mejores productos</p></div>
            <div class="bienvenida-card"><h3>Atención Rápida</h3><p>Servicio eficiente sin largas esperas</p></div>
            <div class="bienvenida-card"><h3>Cuidado Integral</h3><p>Tratamiento personalizado para cada paciente</p></div>
        </div>
        <?php endif; ?>
        
        <!-- ===== PÁGINA DE STOCK ===== -->
        <?php if ($pagina_actual === 'stock'): ?>
        <div class="contenedor">
            <div style="display:flex;justify-content:space-between;align-items:center;flex-wrap:wrap;gap:12px;margin-bottom:20px;">
                <div>
                    <h2 style="color:var(--azul-profundo);display:flex;align-items:center;gap:10px;">
                        <i class="fas fa-pills" style="color:var(--verde-salud);"></i> Inventario de Medicamentos
                    </h2>
                    <p style="color:var(--gris-500);font-size:14px;">Control de stock y movimientos</p>
                </div>
                <div style="display:flex;gap:10px;flex-wrap:wrap;">
                    <button class="boton boton-exito" onclick="abrirModalAgregar()"><i class="fas fa-plus"></i> Agregar</button>
                    <span style="background:var(--gris-100);padding:6px 16px;border-radius:20px;font-size:13px;border:1px solid var(--gris-200);display:flex;align-items:center;gap:6px;">
                        <i class="fas fa-box"></i> <?php echo $total_medicamentos; ?>
                    </span>
                    <span style="background:var(--gris-100);padding:6px 16px;border-radius:20px;font-size:13px;border:1px solid var(--gris-200);display:flex;align-items:center;gap:6px;">
                        <i class="fas fa-capsules"></i> <?php echo $total_stock; ?>
                    </span>
                    <?php if ($stock_bajo > 0): ?>
                        <span style="background:#fde8e5;padding:6px 16px;border-radius:20px;font-size:13px;border:1px solid #f5c6cb;color:var(--rojo-alerta);display:flex;align-items:center;gap:6px;">
                            <i class="fas fa-exclamation-triangle"></i> <?php echo $stock_bajo; ?> bajo
                        </span>
                    <?php endif; ?>
                </div>
            </div>

            <?php if ($mensaje): ?>
                <div class="alerta alerta-<?php echo $tipo_mensaje; ?>">
                    <span><?php echo $tipo_mensaje === 'exito' ? '✅' : '❌'; ?></span>
                    <?php echo htmlspecialchars($mensaje); ?>
                </div>
            <?php endif; ?>
            <?php if ($stock_bajo > 0): ?>
                <div class="alerta alerta-advertencia">
                    <span>⚠️</span> Hay <strong><?php echo $stock_bajo; ?></strong> medicamento(s) con stock bajo (≤ 5 unidades). ¡Realiza pedidos!
                </div>
            <?php endif; ?>

            <!-- ===== BUSCADOR DE STOCK ===== -->
            <div class="buscador">
                <div class="buscador-input">
                    <input type="text" id="buscadorStock" placeholder="🔍 Buscar medicamento por nombre, categoría, doctor o proveedor...">
                </div>
                <button class="boton boton-primario" onclick="buscarMedicamentos()"><i class="fas fa-search"></i> Buscar</button>
                <button class="boton boton-secundario" onclick="limpiarBusquedaStock()"><i class="fas fa-times"></i> Limpiar</button>
            </div>

            <div class="envoltura-tabla">
                <table class="tabla-inventario">
                    <thead>
                        <tr>
                            <th class="col-id">#</th>
                            <th>Medicamento</th>
                            <th>Categoría</th>
                            <th>Doctor</th>
                            <th class="col-stock">Stock</th>
                            <th>Proveedor</th>
                            <th>Fechas</th>
                            <th class="col-acciones">Acciones</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (empty($medicamentos)): ?>
                            <tr><td colspan="8" style="text-align:center;padding:50px 20px;color:var(--gris-500);">
                                <div style="font-size:48px;margin-bottom:12px;">📭</div>
                                <div style="font-size:18px;font-weight:600;color:var(--gris-700);">No hay medicamentos registrados</div>
                                <div style="font-size:14px;margin-top:4px;">Haz clic en "Agregar" para comenzar</div>
                            </td></tr>
                        <?php else: ?>
                            <?php foreach ($medicamentos as $index => $med): 
                                $es_bajo_stock = $med['cantidad'] <= 5;
                                $vencimiento_proximo = $med['fecha_caducidad'] && 
                                                      strtotime($med['fecha_caducidad']) < strtotime('+30 days') &&
                                                      strtotime($med['fecha_caducidad']) > time();
                            ?>
                                <tr>
                                    <td class="col-id"><?php echo $index + 1; ?></td>
                                    <td class="col-nombre">
                                        <?php echo htmlspecialchars($med['nombre']); ?>
                                        <?php if ($vencimiento_proximo): ?>
                                            <span style="display:inline-block;background:#fef5e7;color:#6b4c1a;padding:1px 8px;border-radius:10px;font-size:10px;font-weight:600;margin-left:4px;">Vence pronto</span>
                                        <?php endif; ?>
                                    </td>
                                    <td>
                                        <span style="display:inline-flex;background:#e3edfb;color:#1a4b77;padding:3px 12px;border-radius:12px;font-size:12px;font-weight:500;">
                                            📂 <?php echo htmlspecialchars($med['nombre_categoria'] ?? 'Sin categoría'); ?>
                                        </span>
                                    </td>
                                    <td>
                                        <?php if ($med['id_doctor']): ?>
                                            <span style="display:inline-flex;background:#e8f5ed;color:#2d8f5c;padding:3px 12px;border-radius:12px;font-size:12px;font-weight:500;">
                                                👨‍⚕️ <?php echo htmlspecialchars($med['nombre_doctor'] ?? 'N/A'); ?>
                                            </span>
                                        <?php else: ?>
                                            <span style="color:var(--gris-400);font-size:12px;">Sin doctor</span>
                                        <?php endif; ?>
                                    </td>
                                    <td class="col-stock">
                                        <span class="stock-badge <?php echo $es_bajo_stock ? 'stock-bajo' : 'stock-normal'; ?>">
                                            <?php echo $med['cantidad']; ?>
                                        </span>
                                    </td>
                                    <td>
                                        <?php if ($med['id_proveedor']): ?>
                                            <span style="display:inline-flex;background:#e8f5ed;color:#2d8f5c;padding:3px 12px;border-radius:12px;font-size:12px;font-weight:500;">
                                                🏢 <?php echo htmlspecialchars($med['nombre_proveedor'] ?? 'N/A'); ?>
                                            </span>
                                        <?php else: ?>
                                            <span style="color:var(--gris-400);font-size:12px;">Sin proveedor</span>
                                        <?php endif; ?>
                                    </td>
                                    <td style="font-size:12px;line-height:1.5;">
                                        <div style="color:var(--gris-600);">📅 <?php echo date('d/m/Y', strtotime($med['fecha_ingreso'])); ?></div>
                                        <?php if ($med['fecha_caducidad']): ?>
                                            <div style="color:<?php echo $vencimiento_proximo ? 'var(--rojo-alerta)' : 'var(--gris-500)'; ?>;font-weight:<?php echo $vencimiento_proximo ? '600' : '400'; ?>;">
                                                 <?php echo date('d/m/Y', strtotime($med['fecha_caducidad'])); ?>
                                            </div>
                                        <?php endif; ?>
                                    </td>
                                    <td class="col-acciones">
                                        <div class="grupo-botones">
                                            <button class="btn-accion btn-vender" onclick="abrirVenta(<?php echo $med['id_medicamento']; ?>, '<?php echo addslashes($med['nombre']); ?>', <?php echo $med['cantidad']; ?>)"><i class="fas fa-cart-plus"></i> Vender</button>
                                            <button class="btn-accion btn-comprar" onclick="abrirCompra(<?php echo $med['id_medicamento']; ?>, '<?php echo addslashes($med['nombre']); ?>', <?php echo $med['cantidad']; ?>)"><i class="fas fa-shopping-cart"></i> Comprar</button>
                                            <button class="btn-accion btn-editar" onclick="abrirEditar(<?php echo $med['id_medicamento']; ?>)"><i class="fas fa-edit"></i></button>
                                            <button class="btn-accion btn-eliminar" onclick="eliminarMedicamento(<?php echo $med['id_medicamento']; ?>, '<?php echo addslashes($med['nombre']); ?>')"><i class="fas fa-trash"></i></button>
                                        </div>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
            <div style="display:flex;justify-content:space-between;align-items:center;margin-top:14px;flex-wrap:wrap;gap:12px;">
                <div style="color:var(--gris-500);font-size:13px;">Mostrando <strong><?php echo count($medicamentos); ?></strong> medicamentos</div>
                <div style="display:flex;gap:16px;flex-wrap:wrap;font-size:13px;">
                    <span style="display:flex;align-items:center;gap:6px;"><span style="width:10px;height:10px;border-radius:50%;background:var(--verde-salud);display:inline-block;"></span> Stock normal</span>
                    <span style="display:flex;align-items:center;gap:6px;"><span style="width:10px;height:10px;border-radius:50%;background:var(--rojo-alerta);display:inline-block;"></span> Stock bajo</span>
                    <span style="display:flex;align-items:center;gap:6px;"><span style="width:10px;height:10px;border-radius:50%;background:var(--naranja);display:inline-block;"></span> Vence pronto</span>
                </div>
            </div>
        </div>
        <?php endif; ?>
        
        <!-- ===== PÁGINA DE PROVEEDORES ===== -->
        <?php if ($pagina_actual === 'proveedores'): ?>
        <div class="contenedor">
            <div style="display:flex;justify-content:space-between;align-items:center;flex-wrap:wrap;gap:12px;margin-bottom:20px;">
                <div>
                    <h2 style="color:var(--azul-profundo);display:flex;align-items:center;gap:10px;">
                        <i class="fas fa-truck" style="color:var(--verde-salud);"></i> Proveedores
                    </h2>
                    <p style="color:var(--gris-500);font-size:14px;">Gestión de proveedores de medicamentos</p>
                </div>
                <div style="display:flex;gap:10px;flex-wrap:wrap;">
                    <button class="boton boton-exito" onclick="abrirModalAgregarProveedor()"><i class="fas fa-plus"></i> Agregar Proveedor</button>
                    <span style="background:var(--gris-100);padding:6px 16px;border-radius:20px;font-size:13px;border:1px solid var(--gris-200);display:flex;align-items:center;gap:6px;">
                        <i class="fas fa-building"></i> <?php echo $total_proveedores; ?>
                    </span>
                </div>
            </div>

            <?php if ($mensaje): ?>
                <div class="alerta alerta-<?php echo $tipo_mensaje; ?>">
                    <span><?php echo $tipo_mensaje === 'exito' ? '✅' : '❌'; ?></span>
                    <?php echo htmlspecialchars($mensaje); ?>
                </div>
            <?php endif; ?>

            <!-- ===== BUSCADOR DE PROVEEDORES ===== -->
            <div class="buscador">
                <div class="buscador-input">
                    <input type="text" id="buscadorProveedores" placeholder="🔍 Buscar proveedor por empresa, contacto...">
                </div>
                <button class="boton boton-primario" onclick="buscarProveedores()"><i class="fas fa-search"></i> Buscar</button>
                <button class="boton boton-secundario" onclick="limpiarBusquedaProveedores()"><i class="fas fa-times"></i> Limpiar</button>
            </div>

            <div class="envoltura-tabla">
                <table class="tabla-inventario">
                    <thead>
                        <tr>
                            <th class="col-id">#</th>
                            <th>Empresa</th>
                            <th>Contacto</th>
                            <th>Teléfono</th>
                            <th>Fecha de Entrega</th>
                            <th class="col-acciones">Acciones</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (empty($proveedores)): ?>
                            <tr><td colspan="6" style="text-align:center;padding:50px 20px;color:var(--gris-500);">
                                <div style="font-size:48px;margin-bottom:12px;">🏢</div>
                                <div style="font-size:18px;font-weight:600;color:var(--gris-700);">No hay proveedores registrados</div>
                                <div style="font-size:14px;margin-top:4px;">Haz clic en "Agregar Proveedor" para comenzar</div>
                            </td></tr>
                        <?php else: ?>
                            <?php foreach ($proveedores as $index => $prov): ?>
                                <tr>
                                    <td class="col-id"><?php echo $index + 1; ?></td>
                                    <td class="col-nombre"><?php echo htmlspecialchars($prov['empresa']); ?></td>
                                    <td><?php echo htmlspecialchars($prov['nombreP'] ?? 'N/A'); ?></td>
                                    <td><?php echo htmlspecialchars($prov['contacto'] ?? 'N/A'); ?></td>
                                    <td><?php echo $prov['fecha_E'] ? date('d/m/Y', strtotime($prov['fecha_E'])) : '<span style="color:var(--gris-400);">No definida</span>'; ?></td>
                                    <td class="col-acciones">
                                        <div class="grupo-botones">
                                            <button class="btn-accion btn-editar" onclick="abrirEditarProveedor(<?php echo $prov['id_proveedor']; ?>)"><i class="fas fa-edit"></i></button>
                                            <button class="btn-accion btn-eliminar" onclick="eliminarProveedor(<?php echo $prov['id_proveedor']; ?>, '<?php echo addslashes($prov['empresa']); ?>')"><i class="fas fa-trash"></i></button>
                                        </div>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
            <div style="display:flex;justify-content:space-between;align-items:center;margin-top:14px;flex-wrap:wrap;gap:12px;">
                <div style="color:var(--gris-500);font-size:13px;">Mostrando <strong><?php echo count($proveedores); ?></strong> proveedores</div>
            </div>
        </div>
        <?php endif; ?>

        <!-- ===== PÁGINA DE DOCTORES ===== -->
        <?php if ($pagina_actual === 'doctores'): ?>
        <div class="contenedor">
            <div style="display:flex;justify-content:space-between;align-items:center;flex-wrap:wrap;gap:12px;margin-bottom:20px;">
                <div>
                    <h2 style="color:var(--azul-profundo);display:flex;align-items:center;gap:10px;">
                        <i class="fas fa-user-md" style="color:var(--verde-salud);"></i> Doctores
                    </h2>
                    <p style="color:var(--gris-500);font-size:14px;">Gestión de médicos del consultorio</p>
                </div>
                <div style="display:flex;gap:10px;flex-wrap:wrap;">
                    <button class="boton boton-exito" onclick="abrirModalAgregarDoctor()"><i class="fas fa-plus"></i> Agregar Doctor</button>
                    <span style="background:var(--gris-100);padding:6px 16px;border-radius:20px;font-size:13px;border:1px solid var(--gris-200);display:flex;align-items:center;gap:6px;">
                        <i class="fas fa-user-md"></i> <?php echo $total_doctores; ?>
                    </span>
                </div>
            </div>

            <?php if ($mensaje): ?>
                <div class="alerta alerta-<?php echo $tipo_mensaje; ?>">
                    <span><?php echo $tipo_mensaje === 'exito' ? '✅' : '❌'; ?></span>
                    <?php echo htmlspecialchars($mensaje); ?>
                </div>
            <?php endif; ?>

            <!-- ===== BUSCADOR DE DOCTORES ===== -->
            <div class="buscador">
                <div class="buscador-input">
                    <input type="text" id="buscadorDoctores" placeholder="🔍 Buscar doctor por nombre o apellido...">
                </div>
                <button class="boton boton-primario" onclick="buscarDoctores()"><i class="fas fa-search"></i> Buscar</button>
                <button class="boton boton-secundario" onclick="limpiarBusquedaDoctores()"><i class="fas fa-times"></i> Limpiar</button>
            </div>

            <div class="envoltura-tabla">
                <table class="tabla-inventario">
                    <thead>
                        <tr>
                            <th class="col-id">#</th>
                            <th>Nombre</th>
                            <th>Apellido Paterno</th>
                            <th>Apellido Materno</th>
                            <th>Fecha de Registro</th>
                            <th class="col-acciones">Acciones</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (empty($doctores)): ?>
                            <tr><td colspan="6" style="text-align:center;padding:50px 20px;color:var(--gris-500);">
                                <div style="font-size:48px;margin-bottom:12px;">👨‍⚕️</div>
                                <div style="font-size:18px;font-weight:600;color:var(--gris-700);">No hay doctores registrados</div>
                                <div style="font-size:14px;margin-top:4px;">Haz clic en "Agregar Doctor" para comenzar</div>
                            </td></tr>
                        <?php else: ?>
                            <?php foreach ($doctores as $index => $doc): ?>
                                <tr>
                                    <td class="col-id"><?php echo $index + 1; ?></td>
                                    <td class="col-nombre"><?php echo htmlspecialchars($doc['nombre']); ?></td>
                                    <td><?php echo htmlspecialchars($doc['apellidoP']); ?></td>
                                    <td><?php echo htmlspecialchars($doc['apellidoM']); ?></td>
                                    <td><?php echo $doc['fecha'] ? date('d/m/Y', strtotime($doc['fecha'])) : '<span style="color:var(--gris-400);">No definida</span>'; ?></td>
                                    <td class="col-acciones">
                                        <div class="grupo-botones">
                                            <button class="btn-accion btn-editar" onclick="abrirEditarDoctor(<?php echo $doc['id_doctor']; ?>)"><i class="fas fa-edit"></i></button>
                                            <button class="btn-accion btn-eliminar" onclick="eliminarDoctor(<?php echo $doc['id_doctor']; ?>, '<?php echo addslashes($doc['nombre'] . ' ' . $doc['apellidoP']); ?>')"><i class="fas fa-trash"></i></button>
                                        </div>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
            <div style="display:flex;justify-content:space-between;align-items:center;margin-top:14px;flex-wrap:wrap;gap:12px;">
                <div style="color:var(--gris-500);font-size:13px;">Mostrando <strong><?php echo count($doctores); ?></strong> doctores</div>
            </div>
        </div>
        <?php endif; ?>

        <!-- ===== PÁGINA DE CATEGORÍAS ===== -->
        <?php if ($pagina_actual === 'categorias'): ?>
        <div class="contenedor">
            <div style="display:flex;justify-content:space-between;align-items:center;flex-wrap:wrap;gap:12px;margin-bottom:20px;">
                <div>
                    <h2 style="color:var(--azul-profundo);display:flex;align-items:center;gap:10px;">
                        <i class="fas fa-tags" style="color:var(--verde-salud);"></i> Categorías
                    </h2>
                    <p style="color:var(--gris-500);font-size:14px;">Gestión de categorías de medicamentos</p>
                </div>
                <div style="display:flex;gap:10px;flex-wrap:wrap;">
                    <button class="boton boton-exito" onclick="abrirModalAgregarCategoria()"><i class="fas fa-plus"></i> Agregar Categoría</button>
                    <span style="background:var(--gris-100);padding:6px 16px;border-radius:20px;font-size:13px;border:1px solid var(--gris-200);display:flex;align-items:center;gap:6px;">
                        <i class="fas fa-tags"></i> <?php echo count($categorias); ?>
                    </span>
                </div>
            </div>

            <?php if ($mensaje): ?>
                <div class="alerta alerta-<?php echo $tipo_mensaje; ?>">
                    <span><?php echo $tipo_mensaje === 'exito' ? '✅' : '❌'; ?></span>
                    <?php echo htmlspecialchars($mensaje); ?>
                </div>
            <?php endif; ?>

            <!-- ===== BUSCADOR DE CATEGORÍAS ===== -->
            <div class="buscador">
                <div class="buscador-input">
                    <input type="text" id="buscadorCategorias" placeholder="🔍 Buscar categoría por nombre o descripción...">
                </div>
                <button class="boton boton-primario" onclick="buscarCategorias()"><i class="fas fa-search"></i> Buscar</button>
                <button class="boton boton-secundario" onclick="limpiarBusquedaCategorias()"><i class="fas fa-times"></i> Limpiar</button>
            </div>

            <div class="envoltura-tabla">
                <table class="tabla-inventario">
                    <thead>
                        <tr>
                            <th class="col-id">#</th>
                            <th>Nombre</th>
                            <th>Descripción</th>
                            <th>Fecha de Alta</th>
                            <th class="col-acciones">Acciones</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (empty($categorias)): ?>
                            <tr><td colspan="5" style="text-align:center;padding:50px 20px;color:var(--gris-500);">
                                <div style="font-size:48px;margin-bottom:12px;">🏷️</div>
                                <div style="font-size:18px;font-weight:600;color:var(--gris-700);">No hay categorías registradas</div>
                                <div style="font-size:14px;margin-top:4px;">Haz clic en "Agregar Categoría" para comenzar</div>
                            </td></tr>
                        <?php else: ?>
                            <?php foreach ($categorias as $index => $cat): ?>
                                <tr>
                                    <td class="col-id"><?php echo $index + 1; ?></td>
                                    <td class="col-nombre"><?php echo htmlspecialchars($cat['nombre_categoria']); ?></td>
                                    <td><?php echo htmlspecialchars($cat['descripcion'] ?? ''); ?></td>
                                    <td><?php echo $cat['fecha_alta'] ? date('d/m/Y', strtotime($cat['fecha_alta'])) : '<span style="color:var(--gris-400);">No definida</span>'; ?></td>
                                    <td class="col-acciones">
                                        <div class="grupo-botones">
                                            <button class="btn-accion btn-editar" onclick="abrirEditarCategoria(<?php echo $cat['id_categoria']; ?>)"><i class="fas fa-edit"></i></button>
                                            <button class="btn-accion btn-eliminar" onclick="eliminarCategoria(<?php echo $cat['id_categoria']; ?>, '<?php echo addslashes($cat['nombre_categoria']); ?>')"><i class="fas fa-trash"></i></button>
                                        </div>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
            <div style="display:flex;justify-content:space-between;align-items:center;margin-top:14px;flex-wrap:wrap;gap:12px;">
                <div style="color:var(--gris-500);font-size:13px;">Mostrando <strong><?php echo count($categorias); ?></strong> categorías</div>
            </div>
        </div>
        <?php endif; ?>

    </div>

    <!-- ===== FOOTER ===== -->
    <footer class="footer">
        <div class="footer-contenedor">
            <div class="footer-columna">
                <h3><i class="fas fa-heartbeat"></i> Consultorio Médico</h3>
                <p>Comprometidos con tu salud y bienestar desde hace más de 10 años.</p>
            </div>
            <div class="footer-columna">
                <h3><i class="fas fa-phone"></i> Contacto</h3>
                <p>Av. Principal #123, Centro</p>
                <p>(123) 456-7890</p>
                <p>info@consultorio.com</p>
            </div>
            <div class="footer-columna">
                <h3><i class="fas fa-clock"></i> Horarios</h3>
                <p>Lun - Vie: 8:00 - 20:00</p>
                <p>Sábado: 9:00 - 18:00</p>
                <p>Domingo: Cerrado</p>
            </div>
            <div class="footer-columna">
                <h3><i class="fas fa-link"></i> Enlaces Rápidos</h3>
                <a href="?pagina=inicio">Inicio</a>
                <a href="?pagina=stock">Stock</a>
                <a href="?pagina=proveedores">Proveedores</a>
                <a href="?pagina=doctores">Doctores</a>
                <a href="?pagina=categorias">Categorías</a>
            </div>
        </div>
        <div class="footer-copy">
            © <?php echo date('Y'); ?> Consultorio Médico. Todos los derechos reservados.
        </div>
    </footer>

    <!-- ===== MODALES ===== -->
    
    <!-- Modal Agregar/Editar Medicamento -->
    <div id="modalFormulario" class="modal-fondo">
        <div class="modal-contenido">
            <div class="modal-header">
                <h2 id="tituloModalForm"><i class="fas fa-plus"></i> Agregar Medicamento</h2>
                <button class="modal-cerrar" onclick="cerrarModalFormulario()"><i class="fas fa-times"></i></button>
            </div>
            <form method="POST" id="formMedicamento">
                <input type="hidden" name="action" id="formAction" value="agregar">
                <input type="hidden" name="id_medicamento" id="formId" value="0">
                <div class="grupo-form">
                    <label>Nombre del Medicamento <span style="color:var(--rojo-alerta);">*</span></label>
                    <input type="text" name="nombre" id="formNombre" required placeholder="">
                </div>
                <div class="fila-form">
                    <div class="grupo-form">
                        <label>Categoría <span style="color:var(--rojo-alerta);">*</span></label>
                        <select name="id_categoria" id="formCategoria" required>
                            <option value="">Seleccionar...</option>
                            <?php foreach ($categorias as $cat): ?>
                                <option value="<?php echo $cat['id_categoria']; ?>"><?php echo htmlspecialchars($cat['nombre_categoria']); ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="grupo-form">
                        <label>Cantidad <span style="color:var(--rojo-alerta);">*</span></label>
                        <input type="number" name="cantidad" id="formCantidad" required min="0" value="0">
                    </div>
                </div>
                <div class="grupo-form">
                    <label>Doctor</label>
                    <select name="id_doctor" id="formDoctor">
                        <option value="">Sin doctor</option>
                        <?php foreach ($doctores as $doc): ?>
                            <option value="<?php echo $doc['id_doctor']; ?>"><?php echo htmlspecialchars($doc['nombre'] . ' ' . $doc['apellidoP'] . ' ' . $doc['apellidoM']); ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="grupo-form">
                    <label>Proveedor</label>
                    <select name="id_proveedor" id="formProveedor">
                        <option value="">Sin proveedor</option>
                        <?php foreach ($proveedores as $prov): ?>
                            <option value="<?php echo $prov['id_proveedor']; ?>"><?php echo htmlspecialchars($prov['empresa']); ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="fila-form">
                    <div class="grupo-form">
                        <label>Fecha de Ingreso</label>
                        <input type="date" name="fecha_ingreso" id="formFechaIngreso" value="<?php echo date('Y-m-d'); ?>">
                    </div>
                    <div class="grupo-form">
                        <label>Fecha de Caducidad</label>
                        <input type="date" name="fecha_caducidad" id="formFechaCaducidad">
                    </div>
                </div>
                <div class="modal-pie">
                    <button type="button" class="boton boton-secundario" onclick="cerrarModalFormulario()">Cancelar</button>
                    <button type="submit" class="boton boton-exito" id="btnSubmitForm"><i class="fas fa-save"></i> Guardar</button>
                </div>
            </form>
        </div>
    </div>

    <!-- Modal Venta/Compra -->
    <div id="modalStock" class="modal-fondo">
        <div class="modal-contenido">
            <div class="modal-header">
                <h2 id="tituloModalStock"><i class="fas fa-cart-plus"></i> Vender Medicamento</h2>
                <button class="modal-cerrar" onclick="cerrarModalStock()"><i class="fas fa-times"></i></button>
            </div>
            <form method="POST" id="formStock">
                <input type="hidden" name="action" id="stockAction">
                <input type="hidden" name="medicamento_id" id="stockMedicamentoId">
                <div class="grupo-form">
                    <label>Medicamento:</label>
                    <div style="font-weight:600;font-size:16px;color:var(--gris-800);padding:8px 0;" id="stockNombre"></div>
                </div>
                <div class="grupo-form">
                    <label>Stock actual:</label>
                    <div class="informacion-stock">
                        <span id="stockActual" style="font-weight:700;font-size:18px;"></span>
                        <span>unidades</span>
                    </div>
                </div>
                <div class="grupo-form">
                    <label>Cantidad <span style="color:var(--rojo-alerta);">*</span></label>
                    <input type="number" name="cantidad" id="stockCantidad" required min="1" step="1" value="1">
                </div>
                <div class="grupo-form">
                    <label>Observación (opcional):</label>
                    <textarea name="observacion" id="stockObservacion" rows="2" placeholder="Nota adicional"></textarea>
                </div>
                <div class="modal-pie">
                    <button type="button" class="boton boton-secundario" onclick="cerrarModalStock()">Cancelar</button>
                    <button type="submit" class="boton boton-peligro" id="btnSubmitStock"><i class="fas fa-check"></i> Confirmar</button>
                </div>
            </form>
        </div>
    </div>

    <!-- Modal Agregar/Editar Proveedor -->
    <div id="modalProveedor" class="modal-fondo">
        <div class="modal-contenido">
            <div class="modal-header">
                <h2 id="tituloModalProveedor"><i class="fas fa-plus"></i> Agregar Proveedor</h2>
                <button class="modal-cerrar" onclick="cerrarModalProveedor()"><i class="fas fa-times"></i></button>
            </div>
            <form method="POST" id="formProveedor">
                <input type="hidden" name="action" id="formProveedorAction" value="agregar_proveedor">
                <input type="hidden" name="id_proveedor" id="formProveedorId" value="0">
                <div class="grupo-form">
                    <label>Nombre de la Empresa <span style="color:var(--rojo-alerta);">*</span></label>
                    <input type="text" name="empresa" id="formEmpresa" required placeholder="">
                </div>
                <div class="grupo-form">
                    <label>Nombre del Contacto</label>
                    <input type="text" name="nombre_contacto" id="formNombreContacto" placeholder="">
                </div>
                <div class="grupo-form">
                    <label>Teléfono de Contacto</label>
                    <input type="text" name="contacto" id="formContacto" placeholder="">
                </div>
                <div class="grupo-form">
                    <label>Fecha de Entrega</label>
                    <input type="date" name="fecha_entrega" id="formFechaEntrega">
                </div>
                <div class="modal-pie">
                    <button type="button" class="boton boton-secundario" onclick="cerrarModalProveedor()">Cancelar</button>
                    <button type="submit" class="boton boton-exito" id="btnSubmitProveedor"><i class="fas fa-save"></i> Guardar</button>
                </div>
            </form>
        </div>
    </div>

    <!-- Modal Agregar/Editar Doctor -->
    <div id="modalDoctor" class="modal-fondo">
        <div class="modal-contenido">
            <div class="modal-header">
                <h2 id="tituloModalDoctor"><i class="fas fa-plus"></i> Agregar Doctor</h2>
                <button class="modal-cerrar" onclick="cerrarModalDoctor()"><i class="fas fa-times"></i></button>
            </div>
            <form method="POST" id="formDoctor">
                <input type="hidden" name="action" id="formDoctorAction" value="agregar_doctor">
                <input type="hidden" name="id_doctor" id="formDoctorId" value="0">
                <div class="grupo-form">
                    <label>Nombre <span style="color:var(--rojo-alerta);">*</span></label>
                    <input type="text" name="nombre" id="formDoctorNombre" required placeholder="">
                </div>
                <div class="grupo-form">
                    <label>Apellido Paterno</label>
                    <input type="text" name="apellidoP" id="formDoctorApellidoP" placeholder="">
                </div>
                <div class="grupo-form">
                    <label>Apellido Materno</label>
                    <input type="text" name="apellidoM" id="formDoctorApellidoM" placeholder="">
                </div>
                <div class="grupo-form">
                    <label>Fecha de Registro</label>
                    <input type="date" name="fecha" id="formDoctorFecha" value="<?php echo date('Y-m-d'); ?>">
                </div>
                <div class="modal-pie">
                    <button type="button" class="boton boton-secundario" onclick="cerrarModalDoctor()">Cancelar</button>
                    <button type="submit" class="boton boton-exito" id="btnSubmitDoctor"><i class="fas fa-save"></i> Guardar</button>
                </div>
            </form>
        </div>
    </div>

    <!-- Modal Agregar/Editar Categoría -->
    <div id="modalCategoria" class="modal-fondo">
        <div class="modal-contenido">
            <div class="modal-header">
                <h2 id="tituloModalCategoria"><i class="fas fa-plus"></i> Agregar Categoría</h2>
                <button class="modal-cerrar" onclick="cerrarModalCategoria()"><i class="fas fa-times"></i></button>
            </div>
            <form method="POST" id="formCategoria">
                <input type="hidden" name="action" id="formCategoriaAction" value="agregar_categoria">
                <input type="hidden" name="id_categoria" id="formCategoriaId" value="0">
                <div class="grupo-form">
                    <label>Nombre de la Categoría <span style="color:var(--rojo-alerta);">*</span></label>
                    <input type="text" name="nombre_categoria" id="formCategoriaNombre" required placeholder="">
                </div>
                <div class="grupo-form">
                    <label>Descripción</label>
                    <textarea name="descripcion" id="formCategoriaDescripcion" rows="2" placeholder="Breve descripción"></textarea>
                </div>
                <div class="grupo-form">
                    <label>Fecha de Alta</label>
                    <input type="date" name="fecha_alta" id="formCategoriaFecha" value="<?php echo date('Y-m-d'); ?>">
                </div>
                <div class="modal-pie">
                    <button type="button" class="boton boton-secundario" onclick="cerrarModalCategoria()">Cancelar</button>
                    <button type="submit" class="boton boton-exito" id="btnSubmitCategoria"><i class="fas fa-save"></i> Guardar</button>
                </div>
            </form>
        </div>
    </div>

    <script>
        // ===== MENÚ =====
        function toggleMenu() {
            document.getElementById('navbarMenu').classList.toggle('abierto');
        }

        // ===== CARRUSEL =====
        let slideActual = 0;
        const totalSlides = 3;
        function cambiarSlide(direccion) {
            slideActual = (slideActual + direccion + totalSlides) % totalSlides;
            actualizarCarrusel();
        }
        function irSlide(index) {
            slideActual = index;
            actualizarCarrusel();
        }
        function actualizarCarrusel() {
            document.getElementById('carruselSlides').style.transform = `translateX(-${slideActual * 100}%)`;
            document.querySelectorAll('.carrusel-indicador').forEach((ind, i) => {
                ind.classList.toggle('activo', i === slideActual);
            });
        }
        let intervalo = setInterval(() => cambiarSlide(1), 5000);
        document.getElementById('carrusel')?.addEventListener('mouseenter', () => clearInterval(intervalo));
        document.getElementById('carrusel')?.addEventListener('mouseleave', () => {
            intervalo = setInterval(() => cambiarSlide(1), 5000);
        });

        // ===== FUNCIONES PARA MODALES =====
        
        // Medicamento
        function abrirModalAgregar() {
            document.getElementById('tituloModalForm').innerHTML = '<i class="fas fa-plus"></i> Agregar Medicamento';
            document.getElementById('formAction').value = 'agregar';
            document.getElementById('formId').value = '0';
            document.getElementById('formNombre').value = '';
            document.getElementById('formCategoria').value = '';
            document.getElementById('formCantidad').value = '0';
            document.getElementById('formDoctor').value = '';
            document.getElementById('formProveedor').value = '';
            document.getElementById('formFechaIngreso').value = '<?php echo date("Y-m-d"); ?>';
            document.getElementById('formFechaCaducidad').value = '';
            document.getElementById('btnSubmitForm').innerHTML = '<i class="fas fa-save"></i> Guardar';
            document.getElementById('btnSubmitForm').className = 'boton boton-exito';
            document.getElementById('modalFormulario').classList.add('activo');
        }

        function abrirEditar(id) {
            fetch('?ajax=get_medicamento&id=' + id)
                .then(response => response.json())
                .then(data => {
                    if (data.success) {
                        document.getElementById('tituloModalForm').innerHTML = '<i class="fas fa-edit"></i> Editar Medicamento';
                        document.getElementById('formAction').value = 'actualizar';
                        document.getElementById('formId').value = data.medicamento.id_medicamento;
                        document.getElementById('formNombre').value = data.medicamento.nombre;
                        document.getElementById('formCategoria').value = data.medicamento.id_categoria;
                        document.getElementById('formCantidad').value = data.medicamento.cantidad;
                        document.getElementById('formDoctor').value = data.medicamento.id_doctor || '';
                        document.getElementById('formProveedor').value = data.medicamento.id_proveedor || '';
                        document.getElementById('formFechaIngreso').value = data.medicamento.fecha_ingreso;
                        document.getElementById('formFechaCaducidad').value = data.medicamento.fecha_caducidad || '';
                        document.getElementById('btnSubmitForm').innerHTML = '<i class="fas fa-save"></i> Actualizar';
                        document.getElementById('btnSubmitForm').className = 'boton boton-primario';
                        document.getElementById('modalFormulario').classList.add('activo');
                    } else {
                        alert('Error: ' + data.error);
                    }
                })
                .catch(error => alert('Error de red: ' + error));
        }

        function cerrarModalFormulario() {
            document.getElementById('modalFormulario').classList.remove('activo');
        }

        // Stock
        function abrirVenta(id, nombre, stock) {
            document.getElementById('tituloModalStock').innerHTML = '<i class="fas fa-cart-plus"></i> Vender Medicamento';
            document.getElementById('stockAction').value = 'vender';
            document.getElementById('stockMedicamentoId').value = id;
            document.getElementById('stockNombre').textContent = nombre;
            document.getElementById('stockActual').textContent = stock;
            document.getElementById('stockCantidad').value = 1;
            document.getElementById('stockCantidad').max = stock;
            document.getElementById('stockCantidad').placeholder = 'Máximo: ' + stock;
            document.getElementById('stockObservacion').value = '';
            document.getElementById('btnSubmitStock').innerHTML = '<i class="fas fa-check"></i> Confirmar Venta';
            document.getElementById('btnSubmitStock').className = 'boton boton-peligro';
            document.getElementById('modalStock').classList.add('activo');
        }

        function abrirCompra(id, nombre, stock) {
            document.getElementById('tituloModalStock').innerHTML = '<i class="fas fa-shopping-cart"></i> Comprar Medicamento';
            document.getElementById('stockAction').value = 'comprar';
            document.getElementById('stockMedicamentoId').value = id;
            document.getElementById('stockNombre').textContent = nombre;
            document.getElementById('stockActual').textContent = stock;
            document.getElementById('stockCantidad').value = 1;
            document.getElementById('stockCantidad').max = 999;
            document.getElementById('stockCantidad').placeholder = 'Cantidad a comprar';
            document.getElementById('stockObservacion').value = '';
            document.getElementById('btnSubmitStock').innerHTML = '<i class="fas fa-check"></i> Confirmar Compra';
            document.getElementById('btnSubmitStock').className = 'boton boton-primario';
            document.getElementById('modalStock').classList.add('activo');
        }

        function cerrarModalStock() {
            document.getElementById('modalStock').classList.remove('activo');
        }

        // Proveedores
        function abrirModalAgregarProveedor() {
            document.getElementById('tituloModalProveedor').innerHTML = '<i class="fas fa-plus"></i> Agregar Proveedor';
            document.getElementById('formProveedorAction').value = 'agregar_proveedor';
            document.getElementById('formProveedorId').value = '0';
            document.getElementById('formEmpresa').value = '';
            document.getElementById('formNombreContacto').value = '';
            document.getElementById('formContacto').value = '';
            document.getElementById('formFechaEntrega').value = '';
            document.getElementById('btnSubmitProveedor').innerHTML = '<i class="fas fa-save"></i> Guardar';
            document.getElementById('btnSubmitProveedor').className = 'boton boton-exito';
            document.getElementById('modalProveedor').classList.add('activo');
        }

        function abrirEditarProveedor(id) {
            fetch('?ajax=get_proveedor&id=' + id)
                .then(response => response.json())
                .then(data => {
                    if (data.success) {
                        document.getElementById('tituloModalProveedor').innerHTML = '<i class="fas fa-edit"></i> Editar Proveedor';
                        document.getElementById('formProveedorAction').value = 'actualizar_proveedor';
                        document.getElementById('formProveedorId').value = data.proveedor.id_proveedor;
                        document.getElementById('formEmpresa').value = data.proveedor.empresa;
                        document.getElementById('formNombreContacto').value = data.proveedor.nombreP || '';
                        document.getElementById('formContacto').value = data.proveedor.contacto || '';
                        document.getElementById('formFechaEntrega').value = data.proveedor.fecha_E || '';
                        document.getElementById('btnSubmitProveedor').innerHTML = '<i class="fas fa-save"></i> Actualizar';
                        document.getElementById('btnSubmitProveedor').className = 'boton boton-primario';
                        document.getElementById('modalProveedor').classList.add('activo');
                    } else {
                        alert('Error: ' + data.error);
                    }
                })
                .catch(error => alert('Error de red: ' + error));
        }

        function cerrarModalProveedor() {
            document.getElementById('modalProveedor').classList.remove('activo');
        }

        function eliminarProveedor(id, nombre) {
            if (confirm('⚠️ ¿Estás seguro de eliminar el proveedor "' + nombre + '"?\nEsta acción no se puede deshacer.')) {
                var form = document.createElement('form');
                form.method = 'POST';
                form.innerHTML = `<input type="hidden" name="action" value="eliminar_proveedor"><input type="hidden" name="id_proveedor" value="${id}">`;
                document.body.appendChild(form);
                form.submit();
            }
        }

        // Doctores
        function abrirModalAgregarDoctor() {
            document.getElementById('tituloModalDoctor').innerHTML = '<i class="fas fa-plus"></i> Agregar Doctor';
            document.getElementById('formDoctorAction').value = 'agregar_doctor';
            document.getElementById('formDoctorId').value = '0';
            document.getElementById('formDoctorNombre').value = '';
            document.getElementById('formDoctorApellidoP').value = '';
            document.getElementById('formDoctorApellidoM').value = '';
            document.getElementById('formDoctorFecha').value = '<?php echo date("Y-m-d"); ?>';
            document.getElementById('btnSubmitDoctor').innerHTML = '<i class="fas fa-save"></i> Guardar';
            document.getElementById('btnSubmitDoctor').className = 'boton boton-exito';
            document.getElementById('modalDoctor').classList.add('activo');
        }

        function abrirEditarDoctor(id) {
            fetch('?ajax=get_doctor&id=' + id)
                .then(response => response.json())
                .then(data => {
                    if (data.success) {
                        document.getElementById('tituloModalDoctor').innerHTML = '<i class="fas fa-edit"></i> Editar Doctor';
                        document.getElementById('formDoctorAction').value = 'actualizar_doctor';
                        document.getElementById('formDoctorId').value = data.doctor.id_doctor;
                        document.getElementById('formDoctorNombre').value = data.doctor.nombre;
                        document.getElementById('formDoctorApellidoP').value = data.doctor.apellidoP || '';
                        document.getElementById('formDoctorApellidoM').value = data.doctor.apellidoM || '';
                        document.getElementById('formDoctorFecha').value = data.doctor.fecha || '';
                        document.getElementById('btnSubmitDoctor').innerHTML = '<i class="fas fa-save"></i> Actualizar';
                        document.getElementById('btnSubmitDoctor').className = 'boton boton-primario';
                        document.getElementById('modalDoctor').classList.add('activo');
                    } else {
                        alert('Error: ' + data.error);
                    }
                })
                .catch(error => alert('Error de red: ' + error));
        }

        function cerrarModalDoctor() {
            document.getElementById('modalDoctor').classList.remove('activo');
        }

        function eliminarDoctor(id, nombre) {
            if (confirm('⚠️ ¿Estás seguro de eliminar al doctor "' + nombre + '"?\nEsta acción no se puede deshacer.')) {
                var form = document.createElement('form');
                form.method = 'POST';
                form.innerHTML = `<input type="hidden" name="action" value="eliminar_doctor"><input type="hidden" name="id_doctor" value="${id}">`;
                document.body.appendChild(form);
                form.submit();
            }
        }

        // ===== FUNCIONES CATEGORIAS =====
        function abrirModalAgregarCategoria() {
            document.getElementById('tituloModalCategoria').innerHTML = '<i class="fas fa-plus"></i> Agregar Categoría';
            document.getElementById('formCategoriaAction').value = 'agregar_categoria';
            document.getElementById('formCategoriaId').value = '0';
            document.getElementById('formCategoriaNombre').value = '';
            document.getElementById('formCategoriaDescripcion').value = '';
            document.getElementById('formCategoriaFecha').value = '<?php echo date("Y-m-d"); ?>';
            document.getElementById('btnSubmitCategoria').innerHTML = '<i class="fas fa-save"></i> Guardar';
            document.getElementById('btnSubmitCategoria').className = 'boton boton-exito';
            document.getElementById('modalCategoria').classList.add('activo');
        }

        function abrirEditarCategoria(id) {
            fetch('?ajax=get_categoria&id=' + id)
                .then(response => response.json())
                .then(data => {
                    if (data.success) {
                        document.getElementById('tituloModalCategoria').innerHTML = '<i class="fas fa-edit"></i> Editar Categoría';
                        document.getElementById('formCategoriaAction').value = 'actualizar_categoria';
                        document.getElementById('formCategoriaId').value = data.categoria.id_categoria;
                        document.getElementById('formCategoriaNombre').value = data.categoria.nombre_categoria;
                        document.getElementById('formCategoriaDescripcion').value = data.categoria.descripcion || '';
                        document.getElementById('formCategoriaFecha').value = data.categoria.fecha_alta || '';
                        document.getElementById('btnSubmitCategoria').innerHTML = '<i class="fas fa-save"></i> Actualizar';
                        document.getElementById('btnSubmitCategoria').className = 'boton boton-primario';
                        document.getElementById('modalCategoria').classList.add('activo');
                    } else {
                        alert('Error: ' + data.error);
                    }
                })
                .catch(error => alert('Error de red: ' + error));
        }

        function cerrarModalCategoria() {
            document.getElementById('modalCategoria').classList.remove('activo');
        }

        function eliminarCategoria(id, nombre) {
            if (confirm('⚠️ ¿Estás seguro de eliminar la categoría "' + nombre + '"?\nEsta acción no se puede deshacer.')) {
                var form = document.createElement('form');
                form.method = 'POST';
                form.innerHTML = `<input type="hidden" name="action" value="eliminar_categoria"><input type="hidden" name="id_categoria" value="${id}">`;
                document.body.appendChild(form);
                form.submit();
            }
        }

        // Eliminar medicamento
        function eliminarMedicamento(id, nombre) {
            if (confirm('⚠️ ¿Estás seguro de eliminar "' + nombre + '"?\nEsta acción no se puede deshacer.')) {
                var form = document.createElement('form');
                form.method = 'POST';
                form.innerHTML = `<input type="hidden" name="action" value="eliminar"><input type="hidden" name="id_medicamento" value="${id}">`;
                document.body.appendChild(form);
                form.submit();
            }
        }

        // ===== FUNCIONES DE BÚSQUEDA =====
        function buscarMedicamentos() {
            var input = document.getElementById('buscadorStock');
            var termino = input.value.trim();
            if (termino.length < 2) {
                alert('Ingresa al menos 2 caracteres para buscar.');
                return;
            }
            fetch('?ajax=buscar_medicamentos&q=' + encodeURIComponent(termino))
                .then(response => response.json())
                .then(data => {
                    if (data.success) {
                        actualizarTablaStock(data.resultados);
                    } else {
                        alert('Error: ' + data.error);
                    }
                })
                .catch(error => alert('Error de red: ' + error));
        }

        function actualizarTablaStock(medicamentos) {
            var tbody = document.querySelector('.tabla-inventario tbody');
            if (!tbody) return;
            if (medicamentos.length === 0) {
                tbody.innerHTML = `<tr><td colspan="8" style="text-align:center;padding:50px 20px;color:var(--gris-500);">
                    <div style="font-size:48px;margin-bottom:12px;">🔍</div>
                    <div style="font-size:18px;font-weight:600;color:var(--gris-700);">No se encontraron resultados</div>
                    <div style="font-size:14px;margin-top:4px;">Prueba con otros términos</div>
                </td></tr>`;
                return;
            }
            var html = '';
            medicamentos.forEach((med, index) => {
                var es_bajo = med.cantidad <= 5;
                var vence_pronto = med.fecha_caducidad && new Date(med.fecha_caducidad) < new Date(Date.now() + 30*24*60*60*1000) && new Date(med.fecha_caducidad) > new Date();
                var nombre_doctor = med.nombre_doctor || 'N/A';
                var nombre_proveedor = med.nombre_proveedor || 'Sin proveedor';
                html += `<tr>
                    <td class="col-id">${index + 1}</td>
                    <td class="col-nombre">${esc(med.nombre)} ${vence_pronto ? '<span style="display:inline-block;background:#fef5e7;color:#6b4c1a;padding:1px 8px;border-radius:10px;font-size:10px;font-weight:600;margin-left:4px;">Vence pronto</span>' : ''}</td>
                    <td><span style="display:inline-flex;background:#e3edfb;color:#1a4b77;padding:3px 12px;border-radius:12px;font-size:12px;font-weight:500;">📂 ${esc(med.nombre_categoria || 'Sin categoría')}</span></td>
                    <td>${med.id_doctor ? `<span style="display:inline-flex;background:#e8f5ed;color:#2d8f5c;padding:3px 12px;border-radius:12px;font-size:12px;font-weight:500;">👨‍⚕️ ${esc(nombre_doctor)}</span>` : '<span style="color:var(--gris-400);font-size:12px;">Sin doctor</span>'}</td>
                    <td class="col-stock"><span class="stock-badge ${es_bajo ? 'stock-bajo' : 'stock-normal'}">${med.cantidad}</span></td>
                    <td>${med.id_proveedor ? `<span style="display:inline-flex;background:#e8f5ed;color:#2d8f5c;padding:3px 12px;border-radius:12px;font-size:12px;font-weight:500;">🏢 ${esc(nombre_proveedor)}</span>` : '<span style="color:var(--gris-400);font-size:12px;">Sin proveedor</span>'}</td>
                    <td style="font-size:12px;line-height:1.5;">
                        <div style="color:var(--gris-600);">📅 ${formatDate(med.fecha_ingreso)}</div>
                        ${med.fecha_caducidad ? `<div style="color:${vence_pronto ? 'var(--rojo-alerta)' : 'var(--gris-500)'};font-weight:${vence_pronto ? '600' : '400'};">${formatDate(med.fecha_caducidad)}</div>` : ''}
                    </td>
                    <td class="col-acciones">
                        <div class="grupo-botones">
                            <button class="btn-accion btn-vender" onclick="abrirVenta(${med.id_medicamento}, '${esc(med.nombre)}', ${med.cantidad})"><i class="fas fa-cart-plus"></i> Vender</button>
                            <button class="btn-accion btn-comprar" onclick="abrirCompra(${med.id_medicamento}, '${esc(med.nombre)}', ${med.cantidad})"><i class="fas fa-shopping-cart"></i> Comprar</button>
                            <button class="btn-accion btn-editar" onclick="abrirEditar(${med.id_medicamento})"><i class="fas fa-edit"></i></button>
                            <button class="btn-accion btn-eliminar" onclick="eliminarMedicamento(${med.id_medicamento}, '${esc(med.nombre)}')"><i class="fas fa-trash"></i></button>
                        </div>
                    </td>
                </tr>`;
            });
            tbody.innerHTML = html;
        }

        function limpiarBusquedaStock() {
            document.getElementById('buscadorStock').value = '';
            location.reload();
        }

        // ===== BÚSQUEDA DE PROVEEDORES =====
        function buscarProveedores() {
            var termino = document.getElementById('buscadorProveedores').value.trim();
            if (termino.length < 2) { alert('Ingresa al menos 2 caracteres.'); return; }
            fetch('?ajax=buscar_proveedores&q=' + encodeURIComponent(termino))
                .then(response => response.json())
                .then(data => {
                    if (data.success) actualizarTablaProveedores(data.resultados);
                    else alert('Error: ' + data.error);
                })
                .catch(error => alert('Error de red: ' + error));
        }

        function actualizarTablaProveedores(proveedores) {
            var tbody = document.querySelector('.tabla-inventario tbody');
            if (!tbody) return;
            if (proveedores.length === 0) {
                tbody.innerHTML = `<tr><td colspan="6" style="text-align:center;padding:50px 20px;color:var(--gris-500);">
                    <div style="font-size:48px;margin-bottom:12px;">🔍</div>
                    <div style="font-size:18px;font-weight:600;color:var(--gris-700);">No se encontraron proveedores</div>
                </td></tr>`;
                return;
            }
            var html = '';
            proveedores.forEach((prov, index) => {
                html += `<tr>
                    <td class="col-id">${index + 1}</td>
                    <td class="col-nombre">${esc(prov.empresa)}</td>
                    <td>${esc(prov.nombreP || 'N/A')}</td>
                    <td>${esc(prov.contacto || 'N/A')}</td>
                    <td>${prov.fecha_E ? formatDate(prov.fecha_E) : 'No definida'}</td>
                    <td class="col-acciones">
                        <div class="grupo-botones">
                            <button class="btn-accion btn-editar" onclick="abrirEditarProveedor(${prov.id_proveedor})"><i class="fas fa-edit"></i></button>
                            <button class="btn-accion btn-eliminar" onclick="eliminarProveedor(${prov.id_proveedor}, '${esc(prov.empresa)}')"><i class="fas fa-trash"></i></button>
                        </div>
                    </td>
                </tr>`;
            });
            tbody.innerHTML = html;
        }

        function limpiarBusquedaProveedores() {
            document.getElementById('buscadorProveedores').value = '';
            location.reload();
        }

        // ===== BÚSQUEDA DE DOCTORES =====
        function buscarDoctores() {
            var termino = document.getElementById('buscadorDoctores').value.trim();
            if (termino.length < 2) { alert('Ingresa al menos 2 caracteres.'); return; }
            fetch('?ajax=buscar_doctores&q=' + encodeURIComponent(termino))
                .then(response => response.json())
                .then(data => {
                    if (data.success) actualizarTablaDoctores(data.resultados);
                    else alert('Error: ' + data.error);
                })
                .catch(error => alert('Error de red: ' + error));
        }

        function actualizarTablaDoctores(doctores) {
            var tbody = document.querySelector('.tabla-inventario tbody');
            if (!tbody) return;
            if (doctores.length === 0) {
                tbody.innerHTML = `<tr><td colspan="6" style="text-align:center;padding:50px 20px;color:var(--gris-500);">
                    <div style="font-size:48px;margin-bottom:12px;">🔍</div>
                    <div style="font-size:18px;font-weight:600;color:var(--gris-700);">No se encontraron doctores</div>
                </td></tr>`;
                return;
            }
            var html = '';
            doctores.forEach((doc, index) => {
                html += `<tr>
                    <td class="col-id">${index + 1}</td>
                    <td class="col-nombre">${esc(doc.nombre)}</td>
                    <td>${esc(doc.apellidoP)}</td>
                    <td>${esc(doc.apellidoM)}</td>
                    <td>${doc.fecha ? formatDate(doc.fecha) : 'No definida'}</td>
                    <td class="col-acciones">
                        <div class="grupo-botones">
                            <button class="btn-accion btn-editar" onclick="abrirEditarDoctor(${doc.id_doctor})"><i class="fas fa-edit"></i></button>
                            <button class="btn-accion btn-eliminar" onclick="eliminarDoctor(${doc.id_doctor}, '${esc(doc.nombre + ' ' + doc.apellidoP)}')"><i class="fas fa-trash"></i></button>
                        </div>
                    </td>
                </tr>`;
            });
            tbody.innerHTML = html;
        }

        function limpiarBusquedaDoctores() {
            document.getElementById('buscadorDoctores').value = '';
            location.reload();
        }

        // ===== BÚSQUEDA DE CATEGORÍAS =====
        function buscarCategorias() {
            var termino = document.getElementById('buscadorCategorias').value.trim();
            if (termino.length < 2) { alert('Ingresa al menos 2 caracteres.'); return; }
            fetch('?ajax=buscar_categorias&q=' + encodeURIComponent(termino))
                .then(response => response.json())
                .then(data => {
                    if (data.success) actualizarTablaCategorias(data.resultados);
                    else alert('Error: ' + data.error);
                })
                .catch(error => alert('Error de red: ' + error));
        }

        function actualizarTablaCategorias(categorias) {
            var tbody = document.querySelector('.tabla-inventario tbody');
            if (!tbody) return;
            if (categorias.length === 0) {
                tbody.innerHTML = `<tr><td colspan="5" style="text-align:center;padding:50px 20px;color:var(--gris-500);">
                    <div style="font-size:48px;margin-bottom:12px;">🔍</div>
                    <div style="font-size:18px;font-weight:600;color:var(--gris-700);">No se encontraron categorías</div>
                </td></tr>`;
                return;
            }
            var html = '';
            categorias.forEach((cat, index) => {
                html += `<tr>
                    <td class="col-id">${index + 1}</td>
                    <td class="col-nombre">${esc(cat.nombre_categoria)}</td>
                    <td>${esc(cat.descripcion || '')}</td>
                    <td>${cat.fecha_alta ? formatDate(cat.fecha_alta) : 'No definida'}</td>
                    <td class="col-acciones">
                        <div class="grupo-botones">
                            <button class="btn-accion btn-editar" onclick="abrirEditarCategoria(${cat.id_categoria})"><i class="fas fa-edit"></i></button>
                            <button class="btn-accion btn-eliminar" onclick="eliminarCategoria(${cat.id_categoria}, '${esc(cat.nombre_categoria)}')"><i class="fas fa-trash"></i></button>
                        </div>
                    </td>
                </tr>`;
            });
            tbody.innerHTML = html;
        }

        function limpiarBusquedaCategorias() {
            document.getElementById('buscadorCategorias').value = '';
            location.reload();
        }

        // ===== FUNCIONES AUXILIARES =====
        function esc(text) {
            if (!text) return '';
            return String(text).replace(/&/g, '&amp;').replace(/"/g, '&quot;').replace(/</g, '&lt;').replace(/>/g, '&gt;');
        }

        function formatDate(dateStr) {
            if (!dateStr) return '';
            var d = new Date(dateStr);
            return ('0' + d.getDate()).slice(-2) + '/' + ('0' + (d.getMonth()+1)).slice(-2) + '/' + d.getFullYear();
        }

        // ===== BÚSQUEDA EN TIEMPO REAL (opcional) =====
        document.getElementById('buscadorStock')?.addEventListener('input', function() {
            clearTimeout(this._timer);
            this._timer = setTimeout(() => {
                if (this.value.trim().length >= 2) buscarMedicamentos();
            }, 500);
        });

        document.getElementById('buscadorProveedores')?.addEventListener('input', function() {
            clearTimeout(this._timer);
            this._timer = setTimeout(() => {
                if (this.value.trim().length >= 2) buscarProveedores();
            }, 500);
        });

        document.getElementById('buscadorDoctores')?.addEventListener('input', function() {
            clearTimeout(this._timer);
            this._timer = setTimeout(() => {
                if (this.value.trim().length >= 2) buscarDoctores();
            }, 500);
        });

        document.getElementById('buscadorCategorias')?.addEventListener('input', function() {
            clearTimeout(this._timer);
            this._timer = setTimeout(() => {
                if (this.value.trim().length >= 2) buscarCategorias();
            }, 500);
        });

        // ===== CERRAR MODALES CON CLICK FUERA Y ESC =====
        document.getElementById('modalFormulario')?.addEventListener('click', function(e) { if (e.target === this) cerrarModalFormulario(); });
        document.getElementById('modalStock')?.addEventListener('click', function(e) { if (e.target === this) cerrarModalStock(); });
        document.getElementById('modalProveedor')?.addEventListener('click', function(e) { if (e.target === this) cerrarModalProveedor(); });
        document.getElementById('modalDoctor')?.addEventListener('click', function(e) { if (e.target === this) cerrarModalDoctor(); });
        document.getElementById('modalCategoria')?.addEventListener('click', function(e) { if (e.target === this) cerrarModalCategoria(); });

        document.addEventListener('keydown', function(e) {
            if (e.key === 'Escape') {
                cerrarModalFormulario();
                cerrarModalStock();
                cerrarModalProveedor();
                cerrarModalDoctor();
                cerrarModalCategoria();
            }
        });

        // ===== VALIDAR STOCK =====
        document.getElementById('formStock')?.addEventListener('submit', function(e) {
            const tipo = document.getElementById('stockAction').value;
            const cantidad = parseInt(document.getElementById('stockCantidad').value);
            const stock = parseInt(document.getElementById('stockActual').textContent);
            if (tipo === 'vender' && cantidad > stock) {
                e.preventDefault();
                alert('⚠️ No hay suficiente stock. Stock disponible: ' + stock + ' unidades');
                return false;
            }
            if (cantidad <= 0 || isNaN(cantidad)) {
                e.preventDefault();
                alert('⚠️ Ingresa una cantidad válida mayor a 0');
                return false;
            }
            return true;
        });
    </script>
</body>
</html>