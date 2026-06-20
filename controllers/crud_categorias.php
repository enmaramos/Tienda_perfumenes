<?php

session_start();

header("Content-Type: application/json");

error_reporting(E_ALL);
ini_set("display_errors", 0);

include("../config/conexion.php");

$accion = $_POST['accion'] ?? '';

switch ($accion) {

    // =====================================================
    // BUSCAR CATEGORIAS
    // =====================================================
    case 'buscar':

        $buscar = trim($_POST['buscar'] ?? '');

        $sql = "
            SELECT *
            FROM categorias
            WHERE nombre LIKE ?
            ORDER BY id DESC
        ";

        $stmt = $conn->prepare($sql);

        $like = "%{$buscar}%";

        $stmt->bind_param(
            "s",
            $like
        );

        $stmt->execute();

        $resultado = $stmt->get_result();

        $categorias = [];

        while ($fila = $resultado->fetch_assoc()) {

            $categorias[] = $fila;
        }

        echo json_encode([
            "success" => true,
            "categorias" => $categorias
        ]);

        exit;

        // =====================================================
        // GUARDAR CATEGORIA
        // =====================================================
    case 'guardar':

        $usuario_id =
            $_SESSION['id_usuario'] ?? null;

        $nombre =
            trim($_POST['nombre'] ?? '');

        $descripcion =
            trim($_POST['descripcion'] ?? '');

        if (empty($nombre)) {

            echo json_encode([
                "success" => false,
                "mensaje" => "Ingrese el nombre de la categoría"
            ]);

            exit;
        }

        $activo = 1;

        $stmt = $conn->prepare(
            "INSERT INTO categorias
            (
                nombre,
                descripcion,
                activo
            )
            VALUES
            (?, ?, ?)"
        );

        $stmt->bind_param(
            "ssi",
            $nombre,
            $descripcion,
            $activo
        );

        if (!$stmt->execute()) {

            echo json_encode([
                "success" => false,
                "mensaje" => $stmt->error
            ]);

            exit;
        }

        $idCategoria =
            $conn->insert_id;

        $stmt->close();

        // =====================================================
        // AUDITORIA
        // =====================================================

        $tabla = "categorias";

        $campo =
            "Ingreso de nueva categoria";

        $valorAnterior = "";

        $valorNuevo =
            "Nombre: {$nombre} | Descripción: {$descripcion}";

        $stmtAuditoria =
            $conn->prepare(
                "INSERT INTO auditoria_cambios
                (
                    tabla_afectada,
                    registro_id,
                    campo_modificado,
                    valor_anterior,
                    valor_nuevo,
                    usuario_id
                )
                VALUES
                (?, ?, ?, ?, ?, ?)"
            );

        $stmtAuditoria->bind_param(
            "sisssi",
            $tabla,
            $idCategoria,
            $campo,
            $valorAnterior,
            $valorNuevo,
            $usuario_id
        );

        $stmtAuditoria->execute();

        $stmtAuditoria->close();

        echo json_encode([
            "success" => true,
            "mensaje" => "Categoría guardada correctamente"
        ]);

        exit;

    default:

        echo json_encode([
            "success" => false,
            "mensaje" => "Acción no válida"
        ]);

        exit;


    case 'editar':

        $id = (int)($_POST['id'] ?? 0);

        $nombre =
            trim($_POST['nombre'] ?? '');

        $descripcion =
            trim($_POST['descripcion'] ?? '');

        $usuario_id =
            $_SESSION['id_usuario'] ?? null;

        if ($id <= 0) {

            echo json_encode([
                "success" => false,
                "mensaje" => "Categoría inválida"
            ]);

            exit;
        }

        if (empty($nombre)) {

            echo json_encode([
                "success" => false,
                "mensaje" => "Ingrese el nombre de la categoría"
            ]);

            exit;
        }

        // Obtener datos actuales
        $stmtActual =
            $conn->prepare(
                "SELECT *
             FROM categorias
             WHERE id = ?"
            );

        $stmtActual->bind_param(
            "i",
            $id
        );

        $stmtActual->execute();

        $categoriaActual =
            $stmtActual
            ->get_result()
            ->fetch_assoc();

        $stmtActual->close();

        if (!$categoriaActual) {

            echo json_encode([
                "success" => false,
                "mensaje" => "Categoría no encontrada"
            ]);

            exit;
        }

        // =====================================================
        // ACTUALIZAR CATEGORIA
        // =====================================================
        $stmt =
            $conn->prepare(
                "UPDATE categorias
             SET nombre = ?,
                 descripcion = ?
             WHERE id = ?"
            );

        $stmt->bind_param(
            "ssi",
            $nombre,
            $descripcion,
            $id
        );

        if (!$stmt->execute()) {

            echo json_encode([
                "success" => false,
                "mensaje" => $stmt->error
            ]);

            exit;
        }

        $stmt->close();

        // ============================
        // AUDITORÍA
        // ============================

        $camposModificados = [];
        $valoresAnteriores = [];
        $valoresNuevos = [];

        if ($categoriaActual["nombre"] != $nombre) {

            $camposModificados[] = "Nombre";

            $valoresAnteriores[] =
                $categoriaActual["nombre"];

            $valoresNuevos[] =
                $nombre;
        }

        if ($categoriaActual["descripcion"] != $descripcion) {

            $camposModificados[] =
                "Descripcion";

            $valoresAnteriores[] =
                $categoriaActual["descripcion"];

            $valoresNuevos[] =
                $descripcion;
        }

        if (!empty($camposModificados)) {

            $tabla = "categorias";

            $campoModificado =
                implode(
                    " | ",
                    $camposModificados
                );

            $valorAnterior =
                implode(
                    " | ",
                    $valoresAnteriores
                );

            $valorNuevo =
                implode(
                    " | ",
                    $valoresNuevos
                );

            $stmtAuditoria =
                $conn->prepare(
                    "INSERT INTO auditoria_cambios
                (
                    tabla_afectada,
                    registro_id,
                    campo_modificado,
                    valor_anterior,
                    valor_nuevo,
                    usuario_id
                )
                VALUES
                (?, ?, ?, ?, ?, ?)"
                );

            $stmtAuditoria->bind_param(
                "sisssi",
                $tabla,
                $id,
                $campoModificado,
                $valorAnterior,
                $valorNuevo,
                $usuario_id
            );

            $stmtAuditoria->execute();

            $stmtAuditoria->close();
        }

        echo json_encode([
            "success" => true,
            "mensaje" => "Categoría actualizada correctamente"
        ]);

        exit;


        break;


    // =====================================================
    // CAMBIAR ESTADO DE CATEGORIA
    // =====================================================
    case 'cambiar_estado':

        $id = (int)($_POST["id"] ?? 0);

        $usuario_id =
            $_SESSION['id_usuario'] ?? null;

        $stmt =
            $conn->prepare(
                "SELECT activo
             FROM categorias
             WHERE id = ?"
            );

        $stmt->bind_param(
            "i",
            $id
        );

        $stmt->execute();

        $categoria =
            $stmt->get_result()->fetch_assoc();

        $stmt->close();

        if (!$categoria) {

            echo json_encode([
                "success" => false,
                "mensaje" => "Categoría no encontrada"
            ]);

            exit;
        }

        $estadoAnterior =
            (int)$categoria["activo"];

        $estadoNuevo =
            $estadoAnterior == 1 ? 0 : 1;

        $stmt =
            $conn->prepare(
                "UPDATE categorias
             SET activo = ?
             WHERE id = ?"
            );

        $stmt->bind_param(
            "ii",
            $estadoNuevo,
            $id
        );

        $stmt->execute();

        $stmt->close();

        // ===================================
        // AUDITORÍA
        // ===================================

        $tabla = "categorias";

        $campo = "Estado";

        $valorAnterior =
            $estadoAnterior == 1
            ? "Activo"
            : "Inactivo";

        $valorNuevo =
            $estadoNuevo == 1
            ? "Activo"
            : "Inactivo";

        $stmtAuditoria =
            $conn->prepare(
                "INSERT INTO auditoria_cambios
            (
                tabla_afectada,
                registro_id,
                campo_modificado,
                valor_anterior,
                valor_nuevo,
                usuario_id
            )
            VALUES
            (?, ?, ?, ?, ?, ?)"
            );

        $stmtAuditoria->bind_param(
            "sisssi",
            $tabla,
            $id,
            $campo,
            $valorAnterior,
            $valorNuevo,
            $usuario_id
        );

        $stmtAuditoria->execute();

        $stmtAuditoria->close();

        echo json_encode([

            "success" => true,

            "titulo" =>
            $estadoNuevo == 1
                ? "Categoría reactivada"
                : "Categoría desactivada",

            "mensaje" =>
            $estadoNuevo == 1
                ? "La categoría fue reactivada correctamente"
                : "La categoría fue desactivada correctamente"

        ]);

        exit;

        break;
}
