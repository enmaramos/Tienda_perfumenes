<?php
session_start();

header("Content-Type: application/json; charset=utf-8");
error_reporting(E_ALL);
ini_set("display_errors", 0);

require_once __DIR__ . "/../config/conexion.php";

$accion = $_POST['accion'] ?? '';
$usuario_id = $_SESSION['id_usuario'] ?? $_SESSION['usuario_id'] ?? 1;

switch ($accion) {

    // =====================================================
    // 1. BUSCAR MARCAS (AJAX)
    // =====================================================
    case 'buscar':
        $buscar = trim($_POST['buscar'] ?? '');
        $estado = $_POST['estado'] ?? 'todos';

        $sql = "
            SELECT 
                m.id,
                m.nombre,
                m.descripcion,
                m.imagen_url,
                m.activo,
                m.creado_en,
                (SELECT COUNT(*) FROM productos p WHERE p.marca_id = m.id) AS total_productos
            FROM marcas m
            WHERE 1=1
        ";

        $params = [];
        $types = "";

        if ($buscar !== '') {
            $sql .= " AND (m.nombre LIKE ? OR m.descripcion LIKE ?)";
            $like = "%{$buscar}%";
            $params[] = $like;
            $params[] = $like;
            $types .= "ss";
        }

        if ($estado !== 'todos' && ($estado === '1' || $estado === '0' || $estado === 'activos' || $estado === 'inactivos')) {
            $estadoVal = ($estado === 'activos' || $estado === '1') ? 1 : 0;
            $sql .= " AND m.activo = ?";
            $params[] = $estadoVal;
            $types .= "i";
        }

        $sql .= " ORDER BY m.nombre ASC";

        $stmt = $conn->prepare($sql);
        if (!empty($params)) {
            $stmt->bind_param($types, ...$params);
        }
        $stmt->execute();
        $resultado = $stmt->get_result();

        $marcas = [];
        while ($fila = $resultado->fetch_assoc()) {
            $marcas[] = $fila;
        }
        $stmt->close();

        echo json_encode([
            "success" => true,
            "marcas" => $marcas
        ]);
        exit;

    // =====================================================
    // 2. OBTENER UNA MARCA POR ID
    // =====================================================
    case 'obtener':
        $id = intval($_POST['id'] ?? 0);
        if ($id <= 0) {
            echo json_encode(["success" => false, "mensaje" => "ID inválido."]);
            exit;
        }

        $stmt = $conn->prepare("SELECT id, nombre, descripcion, activo FROM marcas WHERE id = ? LIMIT 1");
        $stmt->bind_param("i", $id);
        $stmt->execute();
        $marca = $stmt->get_result()->fetch_assoc();
        $stmt->close();

        if ($marca) {
            echo json_encode(["success" => true, "marca" => $marca]);
        } else {
            echo json_encode(["success" => false, "mensaje" => "Marca no encontrada."]);
        }
        exit;

    // =====================================================
    // 3. GUARDAR NUEVA MARCA
    // =====================================================
    case 'guardar':
        $nombre = trim($_POST['nombre'] ?? '');
        $descripcion = trim($_POST['descripcion'] ?? '');

        if (empty($nombre)) {
            echo json_encode([
                "success" => false,
                "mensaje" => "Ingrese el nombre de la marca."
            ]);
            exit;
        }

        // Verificar duplicados
        $stmtCheck = $conn->prepare("SELECT id FROM marcas WHERE LOWER(TRIM(nombre)) = LOWER(?) LIMIT 1");
        $stmtCheck->bind_param("s", $nombre);
        $stmtCheck->execute();
        $checkRes = $stmtCheck->get_result();
        if ($checkRes && $checkRes->num_rows > 0) {
            $stmtCheck->close();
            echo json_encode([
                "success" => false,
                "mensaje" => "Ya existe una marca con el nombre '{$nombre}'."
            ]);
            exit;
        }
        $stmtCheck->close();

        $activo = 1;
        $stmt = $conn->prepare("INSERT INTO marcas (nombre, descripcion, activo) VALUES (?, ?, ?)");
        $stmt->bind_param("ssi", $nombre, $descripcion, $activo);

        if (!$stmt->execute()) {
            echo json_encode([
                "success" => false,
                "mensaje" => "Error al guardar marca: " . $stmt->error
            ]);
            exit;
        }

        $idMarca = $conn->insert_id;
        $stmt->close();

        // Auditoría
        $tabla = "marcas";
        $campo = "Ingreso de nueva marca";
        $valorAnterior = null;
        $valorNuevo = "Nombre: " . ucfirst($nombre) . " | Descripción: " . (!empty($descripcion) ? ucfirst($descripcion) : "Sin descripción");

        $stmtAuditoria = $conn->prepare("
            INSERT INTO auditoria_cambios (tabla_afectada, registro_id, campo_modificado, valor_anterior, valor_nuevo, usuario_id, fecha)
            VALUES (?, ?, ?, ?, ?, ?, NOW())
        ");
        $stmtAuditoria->bind_param("sisssi", $tabla, $idMarca, $campo, $valorAnterior, $valorNuevo, $usuario_id);
        $stmtAuditoria->execute();
        $stmtAuditoria->close();

        echo json_encode([
            "success" => true,
            "mensaje" => "Marca registrada con éxito."
        ]);
        exit;

    // =====================================================
    // 4. EDITAR MARCA
    // =====================================================
    case 'editar':
        $id = intval($_POST['id'] ?? 0);
        $nombre = trim($_POST['nombre'] ?? '');
        $descripcion = trim($_POST['descripcion'] ?? '');

        if ($id <= 0) {
            echo json_encode([
                "success" => false,
                "mensaje" => "Identificador de marca inválido."
            ]);
            exit;
        }

        if (empty($nombre)) {
            echo json_encode([
                "success" => false,
                "mensaje" => "El nombre de la marca es obligatorio."
            ]);
            exit;
        }

        $stmtActual = $conn->prepare("SELECT id, nombre, descripcion, activo FROM marcas WHERE id = ? LIMIT 1");
        $stmtActual->bind_param("i", $id);
        $stmtActual->execute();
        $marcaActual = $stmtActual->get_result()->fetch_assoc();
        $stmtActual->close();

        if (!$marcaActual) {
            echo json_encode([
                "success" => false,
                "mensaje" => "Marca no encontrada."
            ]);
            exit;
        }

        // Verificar duplicados en otras marcas
        $stmtCheck = $conn->prepare("SELECT id FROM marcas WHERE LOWER(TRIM(nombre)) = LOWER(?) AND id != ? LIMIT 1");
        $stmtCheck->bind_param("si", $nombre, $id);
        $stmtCheck->execute();
        $checkRes = $stmtCheck->get_result();
        if ($checkRes && $checkRes->num_rows > 0) {
            $stmtCheck->close();
            echo json_encode([
                "success" => false,
                "mensaje" => "Ya existe otra marca registrada con el nombre '{$nombre}'."
            ]);
            exit;
        }
        $stmtCheck->close();

        $stmt = $conn->prepare("UPDATE marcas SET nombre = ?, descripcion = ? WHERE id = ?");
        $stmt->bind_param("ssi", $nombre, $descripcion, $id);

        if (!$stmt->execute()) {
            echo json_encode([
                "success" => false,
                "mensaje" => "Error al actualizar marca: " . $stmt->error
            ]);
            exit;
        }
        $stmt->close();

        // Auditoría
        $camposModificados = [];
        $valoresAnteriores = [];
        $valoresNuevos = [];

        if (trim($marcaActual['nombre']) !== $nombre) {
            $camposModificados[] = "Nombre";
            $valoresAnteriores[] = $marcaActual['nombre'];
            $valoresNuevos[] = $nombre;
        }

        if (trim((string)$marcaActual['descripcion']) !== $descripcion) {
            $camposModificados[] = "Descripción";
            $valoresAnteriores[] = !empty($marcaActual['descripcion']) ? $marcaActual['descripcion'] : 'Sin descripción';
            $valoresNuevos[] = !empty($descripcion) ? $descripcion : 'Sin descripción';
        }

        if (!empty($camposModificados)) {
            $tabla = "marcas";
            $campoTxt = implode(" | ", $camposModificados);
            $valorAntTxt = implode(" | ", $valoresAnteriores);
            $valorNvoTxt = implode(" | ", $valoresNuevos);

            $stmtAud = $conn->prepare("
                INSERT INTO auditoria_cambios (tabla_afectada, registro_id, campo_modificado, valor_anterior, valor_nuevo, usuario_id, fecha)
                VALUES (?, ?, ?, ?, ?, ?, NOW())
            ");
            $stmtAud->bind_param("sisssi", $tabla, $id, $campoTxt, $valorAntTxt, $valorNvoTxt, $usuario_id);
            $stmtAud->execute();
            $stmtAud->close();
        }

        echo json_encode([
            "success" => true,
            "mensaje" => "Marca actualizada correctamente."
        ]);
        exit;

    // =====================================================
    // 5. CAMBIAR ESTADO DE MARCA (ACTIVO / INACTIVO)
    // =====================================================
    case 'cambiar_estado':
        $id = intval($_POST['id'] ?? 0);

        $stmt = $conn->prepare("SELECT id, nombre, activo FROM marcas WHERE id = ? LIMIT 1");
        $stmt->bind_param("i", $id);
        $stmt->execute();
        $marca = $stmt->get_result()->fetch_assoc();
        $stmt->close();

        if (!$marca) {
            echo json_encode([
                "success" => false,
                "mensaje" => "Marca no encontrada."
            ]);
            exit;
        }

        $estadoAnterior = intval($marca['activo']);
        $estadoNuevo = ($estadoAnterior === 1) ? 0 : 1;

        $stmtUpdate = $conn->prepare("UPDATE marcas SET activo = ? WHERE id = ?");
        $stmtUpdate->bind_param("ii", $estadoNuevo, $id);
        if (!$stmtUpdate->execute()) {
            echo json_encode([
                "success" => false,
                "mensaje" => "No se pudo cambiar el estado: " . $stmtUpdate->error
            ]);
            exit;
        }
        $stmtUpdate->close();

        // Auditoría
        $tabla = "marcas";
        $campoAuditoria = ($estadoNuevo === 1) ? "marca reactivada" : "marca dada de baja";
        $valAntTexto = ($estadoAnterior === 1) ? "Activo" : "Inactivo";
        $valNvoTexto = ($estadoNuevo === 1) ? "Activo" : "Inactivo";

        $stmtAud = $conn->prepare("
            INSERT INTO auditoria_cambios (tabla_afectada, registro_id, campo_modificado, valor_anterior, valor_nuevo, usuario_id, fecha)
            VALUES (?, ?, ?, ?, ?, ?, NOW())
        ");
        $stmtAud->bind_param("sisssi", $tabla, $id, $campoAuditoria, $valAntTexto, $valNvoTexto, $usuario_id);
        $stmtAud->execute();
        $stmtAud->close();

        echo json_encode([
            "success" => true,
            "titulo" => ($estadoNuevo === 1) ? "Marca Reactivada" : "Marca Desactivada",
            "mensaje" => ($estadoNuevo === 1) 
                ? "La marca '{$marca['nombre']}' fue reactivada exitosamente." 
                : "La marca '{$marca['nombre']}' fue dada de baja correctamente."
        ]);
        exit;

    default:
        echo json_encode([
            "success" => false,
            "mensaje" => "Acción no reconocida."
        ]);
        exit;
}
