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
    // 1. BUSCAR CATEGORÍAS (AJAX)
    // =====================================================
    case 'buscar':
        $buscar = trim($_POST['buscar'] ?? '');
        $estado = $_POST['estado'] ?? 'todos';

        $sql = "
            SELECT 
                c.id,
                c.nombre,
                c.descripcion,
                c.activo,
                (SELECT COUNT(*) FROM productos p WHERE p.categoria_id = c.id) AS total_productos
            FROM categorias c
            WHERE 1=1
        ";

        $params = [];
        $types = "";

        if ($buscar !== '') {
            $sql .= " AND (c.nombre LIKE ? OR c.descripcion LIKE ?)";
            $like = "%{$buscar}%";
            $params[] = $like;
            $params[] = $like;
            $types .= "ss";
        }

        if ($estado !== 'todos' && ($estado === '1' || $estado === '0' || $estado === 'activos' || $estado === 'inactivos')) {
            $estadoVal = ($estado === 'activos' || $estado === '1') ? 1 : 0;
            $sql .= " AND c.activo = ?";
            $params[] = $estadoVal;
            $types .= "i";
        }

        $sql .= " ORDER BY c.id DESC";

        $stmt = $conn->prepare($sql);
        if (!empty($params)) {
            $stmt->bind_param($types, ...$params);
        }
        $stmt->execute();
        $resultado = $stmt->get_result();

        $categorias = [];
        while ($fila = $resultado->fetch_assoc()) {
            $categorias[] = $fila;
        }
        $stmt->close();

        echo json_encode([
            "success" => true,
            "categorias" => $categorias
        ]);
        exit;

    // =====================================================
    // 2. GUARDAR NUEVA CATEGORÍA
    // =====================================================
    case 'guardar':
        $nombre = trim($_POST['nombre'] ?? '');
        $descripcion = trim($_POST['descripcion'] ?? '');

        if (empty($nombre)) {
            echo json_encode([
                "success" => false,
                "mensaje" => "Ingrese el nombre de la categoría."
            ]);
            exit;
        }

        // Verificar si ya existe una categoría con ese nombre
        $stmtCheck = $conn->prepare("SELECT id FROM categorias WHERE LOWER(TRIM(nombre)) = LOWER(?) LIMIT 1");
        $stmtCheck->bind_param("s", $nombre);
        $stmtCheck->execute();
        $checkRes = $stmtCheck->get_result();
        if ($checkRes && $checkRes->num_rows > 0) {
            $stmtCheck->close();
            echo json_encode([
                "success" => false,
                "mensaje" => "Ya existe una categoría con el nombre '{$nombre}'."
            ]);
            exit;
        }
        $stmtCheck->close();

        $activo = 1;
        $stmt = $conn->prepare("INSERT INTO categorias (nombre, descripcion, activo) VALUES (?, ?, ?)");
        $stmt->bind_param("ssi", $nombre, $descripcion, $activo);

        if (!$stmt->execute()) {
            echo json_encode([
                "success" => false,
                "mensaje" => "Error al guardar categoría: " . $stmt->error
            ]);
            exit;
        }

        $idCategoria = $conn->insert_id;
        $stmt->close();

        // -------------------------------------------------
        // AUDITORÍA LIMPIA Y LÓGICA (IGUAL A PRODUCTOS)
        // -------------------------------------------------
        $tabla = "categorias";
        $campo = "Ingreso de nueva categoría";
        $valorAnterior = null;
        $valorNuevo = "Nombre: " . ucfirst($nombre) . " | Descripción: " . (!empty($descripcion) ? ucfirst($descripcion) : "Sin descripción");

        $stmtAuditoria = $conn->prepare("
            INSERT INTO auditoria_cambios (tabla_afectada, registro_id, campo_modificado, valor_anterior, valor_nuevo, usuario_id, fecha)
            VALUES (?, ?, ?, ?, ?, ?, NOW())
        ");
        $stmtAuditoria->bind_param("sisssi", $tabla, $idCategoria, $campo, $valorAnterior, $valorNuevo, $usuario_id);
        $stmtAuditoria->execute();
        $stmtAuditoria->close();

        echo json_encode([
            "success" => true,
            "mensaje" => "Categoría registrada con éxito."
        ]);
        exit;

    // =====================================================
    // 3. EDITAR CATEGORÍA
    // =====================================================
    case 'editar':
        $id = intval($_POST['id'] ?? 0);
        $nombre = trim($_POST['nombre'] ?? '');
        $descripcion = trim($_POST['descripcion'] ?? '');

        if ($id <= 0) {
            echo json_encode([
                "success" => false,
                "mensaje" => "Identificador de categoría inválido."
            ]);
            exit;
        }

        if (empty($nombre)) {
            echo json_encode([
                "success" => false,
                "mensaje" => "El nombre de la categoría es obligatorio."
            ]);
            exit;
        }

        // Obtener datos actuales para comparar y auditar
        $stmtActual = $conn->prepare("SELECT id, nombre, descripcion, activo FROM categorias WHERE id = ? LIMIT 1");
        $stmtActual->bind_param("i", $id);
        $stmtActual->execute();
        $categoriaActual = $stmtActual->get_result()->fetch_assoc();
        $stmtActual->close();

        if (!$categoriaActual) {
            echo json_encode([
                "success" => false,
                "mensaje" => "Categoría no encontrada."
            ]);
            exit;
        }

        // Verificar si el nuevo nombre choca con otra categoría
        $stmtCheck = $conn->prepare("SELECT id FROM categorias WHERE LOWER(TRIM(nombre)) = LOWER(?) AND id != ? LIMIT 1");
        $stmtCheck->bind_param("si", $nombre, $id);
        $stmtCheck->execute();
        $checkRes = $stmtCheck->get_result();
        if ($checkRes && $checkRes->num_rows > 0) {
            $stmtCheck->close();
            echo json_encode([
                "success" => false,
                "mensaje" => "Ya existe otra categoría registrada con el nombre '{$nombre}'."
            ]);
            exit;
        }
        $stmtCheck->close();

        // Actualizar en base de datos
        $stmt = $conn->prepare("UPDATE categorias SET nombre = ?, descripcion = ? WHERE id = ?");
        $stmt->bind_param("ssi", $nombre, $descripcion, $id);

        if (!$stmt->execute()) {
            echo json_encode([
                "success" => false,
                "mensaje" => "Error al actualizar: " . $stmt->error
            ]);
            exit;
        }
        $stmt->close();

        // -------------------------------------------------
        // AUDITORÍA LIMPIA Y COMPARADA POR CAMPOS
        // -------------------------------------------------
        $camposModificados = [];
        $valoresAnteriores = [];
        $valoresNuevos = [];

        if (trim($categoriaActual['nombre']) !== $nombre) {
            $camposModificados[] = "Nombre";
            $valoresAnteriores[] = $categoriaActual['nombre'];
            $valoresNuevos[] = $nombre;
        }

        if (trim((string)$categoriaActual['descripcion']) !== $descripcion) {
            $camposModificados[] = "Descripción";
            $valoresAnteriores[] = !empty($categoriaActual['descripcion']) ? $categoriaActual['descripcion'] : 'Sin descripción';
            $valoresNuevos[] = !empty($descripcion) ? $descripcion : 'Sin descripción';
        }

        if (!empty($camposModificados)) {
            $tabla = "categorias";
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
            "mensaje" => "Categoría actualizada correctamente."
        ]);
        exit;

    // =====================================================
    // 4. CAMBIAR ESTADO DE CATEGORÍA (BAJA / REACTIVACIÓN)
    // =====================================================
    case 'cambiar_estado':
        $id = intval($_POST['id'] ?? 0);

        $stmt = $conn->prepare("SELECT id, nombre, activo FROM categorias WHERE id = ? LIMIT 1");
        $stmt->bind_param("i", $id);
        $stmt->execute();
        $categoria = $stmt->get_result()->fetch_assoc();
        $stmt->close();

        if (!$categoria) {
            echo json_encode([
                "success" => false,
                "mensaje" => "Categoría no encontrada."
            ]);
            exit;
        }

        $estadoAnterior = intval($categoria['activo']);
        $estadoNuevo = ($estadoAnterior === 1) ? 0 : 1;

        $stmtUpdate = $conn->prepare("UPDATE categorias SET activo = ? WHERE id = ?");
        $stmtUpdate->bind_param("ii", $estadoNuevo, $id);
        if (!$stmtUpdate->execute()) {
            echo json_encode([
                "success" => false,
                "mensaje" => "No se pudo cambiar el estado: " . $stmtUpdate->error
            ]);
            exit;
        }
        $stmtUpdate->close();

        // -------------------------------------------------
        // AUDITORÍA LIMPIA Y LÓGICA (FORMATO ESTÁNDAR)
        // -------------------------------------------------
        $tabla = "categorias";
        $campoAuditoria = ($estadoNuevo === 1) ? "categoría reactivada" : "categoría dada de baja";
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
            "titulo" => ($estadoNuevo === 1) ? "Categoría Reactivada" : "Categoría Desactivada",
            "mensaje" => ($estadoNuevo === 1) 
                ? "La categoría '{$categoria['nombre']}' fue reactivada exitosamente." 
                : "La categoría '{$categoria['nombre']}' fue dada de baja correctamente."
        ]);
        exit;

    default:
        echo json_encode([
            "success" => false,
            "mensaje" => "Acción no reconocida."
        ]);
        exit;
}
