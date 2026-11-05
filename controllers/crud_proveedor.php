<?php

session_start();

header("Content-Type: application/json");

error_reporting(E_ALL);
ini_set("display_errors", 0);

include("../config/conexion.php");

$accion = $_POST["accion"] ?? "guardar";


$accion = $_POST["accion"] ?? "guardar";


// ======================================================================
// BUSCAR PROVEEDOR
// ======================================================================

if ($accion === "buscar") {

    $buscar =
        trim($_POST["buscar"] ?? "");

    $sql = "
        SELECT *
        FROM proveedores
        WHERE nombre LIKE ?
        ORDER BY id DESC
    ";

    $stmt =
        $conn->prepare($sql);

    $like =
        "%{$buscar}%";

    $stmt->bind_param(
        "s",
        $like
    );

    $stmt->execute();

    $resultado =
        $stmt->get_result();

    $proveedores = [];

    while (
        $fila =
        $resultado->fetch_assoc()
    ) {

        $proveedores[] =
            $fila;
    }

    echo json_encode([
        "success" => true,
        "proveedores" => $proveedores
    ]);

    exit;
}


// ======================================================================
// GUARDAR PROVEEDOR
// ======================================================================
if ($accion === "guardar") {

    $usuario_id = $_SESSION['id_usuario'] ?? $_SESSION['usuario_id'] ?? 1;

    $nombre = trim($_POST["nombre_empresa"] ?? "");
    $contacto = trim($_POST["contacto_nombre"] ?? "");
    $telefono = trim($_POST["telefono"] ?? "");
    $email = trim($_POST["email"] ?? "");
    $direccion = trim($_POST["direccion"] ?? "");
    $notas = trim($_POST["notas"] ?? "");

    if (empty($nombre)) {

        echo json_encode([
            "ok" => false,
            "mensaje" => "Ingrese el nombre de la empresa"
        ]);

        exit;
    }

    $activo = 1;

    // ======================================================
    // SUBIR IMAGEN
    // ======================================================

    $imagen_url = null;

    if (
        isset($_FILES["imagen"]) &&
        $_FILES["imagen"]["error"] === 0
    ) {

        $carpeta =
            $_SERVER["DOCUMENT_ROOT"] .
            "/Tienda_perfumenes/uploads/proveedores/";

        if (!file_exists($carpeta)) {
            mkdir($carpeta, 0777, true);
        }

        $extension = strtolower(
            pathinfo(
                $_FILES["imagen"]["name"],
                PATHINFO_EXTENSION
            )
        );

        $nombreArchivo =
            uniqid("prov_") .
            "." .
            $extension;

        $rutaCompleta =
            $carpeta .
            $nombreArchivo;

        if (
            move_uploaded_file(
                $_FILES["imagen"]["tmp_name"],
                $rutaCompleta
            )
        ) {

            $imagen_url =
                "uploads/proveedores/" .
                $nombreArchivo;
        }
    }

    // ======================================================
    // INSERTAR
    // ======================================================

    $sql = "
        INSERT INTO proveedores
        (
            nombre,
            contacto_nombre,
            telefono,
            email,
            direccion,
            notas,
            imagen_url,
            activo
        )
        VALUES
        (
            ?, ?, ?, ?, ?, ?, ?, ?
        )
    ";

    $stmt = $conn->prepare($sql);

    $stmt->bind_param(
        "sssssssi",
        $nombre,
        $contacto,
        $telefono,
        $email,
        $direccion,
        $notas,
        $imagen_url,
        $activo
    );

    if (!$stmt->execute()) {

        echo json_encode([
            "ok" => false,
            "mensaje" => $stmt->error
        ]);

        exit;
    }

    $idProveedor = $conn->insert_id;

    $stmt->close();

    // ======================================================
    // AUDITORÍA
    // ======================================================

    $sqlAuditoria = "
    INSERT INTO auditoria_cambios
    (
        tabla_afectada,
        registro_id,
        campo_modificado,
        valor_anterior,
        valor_nuevo,
        usuario_id
    )
    VALUES
    (
        ?, ?, ?, ?, ?, ?
    )
";

    $stmtAuditoria = $conn->prepare($sqlAuditoria);

    $tabla = "proveedores";

    $campo = "Ingreso de nuevo proveedor";

    $valorAnterior = null;

    /*
|------------------------------------------------------
| OBTENER NOMBRE DE LA IMAGEN
|------------------------------------------------------
*/

    $nombreImagen = !empty($imagen_url)
        ? basename($imagen_url)
        : "Sin imagen";

    /*
|------------------------------------------------------
| TEXTO QUE SE GUARDARÁ EN AUDITORÍA
|------------------------------------------------------
*/

    $valorNuevo =
        "Empresa: " . ucfirst($nombre)

        . " | Contacto: " . ucfirst($contacto)

        . " | Teléfono: " . $telefono

        . " | Email: " . strtolower($email)

        . " | Dirección: " . ucfirst($direccion)

        . " | Notas: " . ucfirst($notas)

        . " | Imagen: " . $nombreImagen;

    $stmtAuditoria->bind_param(
        "sisssi",
        $tabla,
        $idProveedor,
        $campo,
        $valorAnterior,
        $valorNuevo,
        $usuario_id
    );

    $stmtAuditoria->execute();

    $stmtAuditoria->close();

    echo json_encode([
        "success" => true,
        "ok" => true,
        "mensaje" => "Proveedor guardado correctamente"
    ]);

    $conn->close();

    exit;
}


// ======================================================================
// ACTUALIZAR PROVEEDOR 
// ======================================================================

if ($accion === "editar") {

    $id = (int)($_POST["id"] ?? 0);

    if ($id <= 0) {

        echo json_encode([
            "ok" => false,
            "mensaje" => "Proveedor inválido"
        ]);

        exit;
    }

    $usuario_id =
        $_SESSION['id_usuario'] ?? $_SESSION['usuario_id'] ?? 1;

    $nombre =
        trim($_POST["nombre_empresa"] ?? "");

    $contacto =
        trim($_POST["contacto_nombre"] ?? "");

    $telefono =
        trim($_POST["telefono"] ?? "");

    $email =
        trim($_POST["email"] ?? "");

    $direccion =
        trim($_POST["direccion"] ?? "");

    $notas =
        trim($_POST["notas"] ?? "");


    $stmtActual =
        $conn->prepare(
            "SELECT * FROM proveedores WHERE id = ?"
        );

    $stmtActual->bind_param(
        "i",
        $id
    );

    $stmtActual->execute();

    $proveedorActual =
        $stmtActual
        ->get_result()
        ->fetch_assoc();

    if (!$proveedorActual) {

        echo json_encode([
            "ok" => false,
            "mensaje" => "Proveedor no encontrado"
        ]);

        exit;
    }

    $stmtActual->close();


    $imagen_url =
        $proveedorActual["imagen_url"];


    if (
        isset($_FILES["imagen"]) &&
        $_FILES["imagen"]["error"] === 0
    ) {

        $carpeta =
            $_SERVER["DOCUMENT_ROOT"] .
            "/Tienda_perfumenes/uploads/proveedores/";

        if (!file_exists($carpeta)) {

            mkdir($carpeta, 0777, true);
        }

        $extension =
            strtolower(
                pathinfo(
                    $_FILES["imagen"]["name"],
                    PATHINFO_EXTENSION
                )
            );

        $nombreArchivo =
            uniqid("prov_") .
            "." .
            $extension;

        $rutaCompleta =
            $carpeta .
            $nombreArchivo;

        if (
            move_uploaded_file(
                $_FILES["imagen"]["tmp_name"],
                $rutaCompleta
            )
        ) {

            $imagen_url =
                "uploads/proveedores/" .
                $nombreArchivo;
        }
    }


    $stmt =
        $conn->prepare(
            "UPDATE proveedores
             SET nombre=?,
                 contacto_nombre=?,
                 telefono=?,
                 email=?,
                 direccion=?,
                 notas=?,
                 imagen_url=?
             WHERE id=?"
        );

    $stmt->bind_param(
        "sssssssi",
        $nombre,
        $contacto,
        $telefono,
        $email,
        $direccion,
        $notas,
        $imagen_url,
        $id
    );

    if (!$stmt->execute()) {

        echo json_encode([
            "ok" => false,
            "mensaje" => $stmt->error
        ]);

        exit;
    }

    $stmt->close();


    $campos = [

        "nombre" => $nombre,
        "contacto_nombre" => $contacto,
        "telefono" => $telefono,
        "email" => $email,
        "direccion" => $direccion,
        "notas" => $notas,
        "imagen_url" => $imagen_url

    ];


    $camposModificados = [];
    $valoresAnteriores = [];
    $valoresNuevos = [];

    foreach ($campos as $campo => $valorNuevo) {

        $valorAnterior = $proveedorActual[$campo] ?? "";

        if ($valorAnterior != $valorNuevo) {

            switch ($campo) {

                case "nombre":
                    $nombreCampo = "Nombre";
                    break;

                case "contacto_nombre":
                    $nombreCampo = "Contacto";
                    break;

                case "telefono":
                    $nombreCampo = "Teléfono";
                    break;

                case "email":
                    $nombreCampo = "Email";
                    break;

                case "direccion":
                    $nombreCampo = "Dirección";
                    break;

                case "notas":
                    $nombreCampo = "Notas";
                    break;

                case "imagen_url":
                    $nombreCampo = "Imagen";

                    $valorAnterior = !empty($valorAnterior)
                        ? basename($valorAnterior)
                        : "Sin imagen";

                    $valorNuevo = !empty($valorNuevo)
                        ? basename($valorNuevo)
                        : "Sin imagen";

                    break;

                default:
                    $nombreCampo = ucfirst($campo);
            }

            $camposModificados[] = $nombreCampo;

            $valoresAnteriores[] =
                ucfirst($valorAnterior);

            $valoresNuevos[] =
                ucfirst($valorNuevo);
        }
    }

    if (!empty($camposModificados)) {

        $tabla = "proveedores";

        $campoModificado =
            implode(" | ", $camposModificados);

        $valorAnterior =
            implode(" | ", $valoresAnteriores);

        $valorNuevo =
            implode(" | ", $valoresNuevos);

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
        "ok" => true,
        "mensaje" => "Proveedor actualizado correctamente"
    ]);

    $conn->close();

    exit;
}


// ==============================================
// FUNCIÓN (DEBE IR ARRIBA) DAR DE BAJA PROVEEDOR
// ==============================================
function estadoTexto($valor)
{
    return ((int)$valor === 1) ? "Activo" : "Inactivo";
}




// ======================================================================
// DAR DE BAJA PROVEEDOR
// ======================================================================

if ($accion === "dar_baja") {

    $id = (int)($_POST["id"] ?? 0);

    if ($id <= 0) {

        echo json_encode([
            "ok" => false,
            "mensaje" => "Proveedor inválido"
        ]);
        exit;
    }

    $usuario_id = $_SESSION['id_usuario'] ?? $_SESSION['usuario_id'] ?? 1;

    // Obtener datos actuales
    $stmt = $conn->prepare(
        "SELECT nombre, activo
         FROM proveedores
         WHERE id = ?"
    );

    $stmt->bind_param("i", $id);
    $stmt->execute();

    $proveedor = $stmt->get_result()->fetch_assoc();
    $stmt->close();

    if (!$proveedor) {

        echo json_encode([
            "ok" => false,
            "mensaje" => "Proveedor no encontrado"
        ]);
        exit;
    }

    // ==========================
    // ESTADOS LEGIBLES (CON FUNCIÓN)
    // ==========================
    $estadoAnterior = estadoTexto($proveedor["activo"]);
    $estadoNuevo = estadoTexto(0); // porque lo estás desactivando

    // ==========================
    // ACTUALIZAR ESTADO
    // ==========================
    $stmt = $conn->prepare(
        "UPDATE proveedores
         SET activo = 0
         WHERE id = ?"
    );

    $stmt->bind_param("i", $id);
    $stmt->execute();
    $stmt->close();

    // ==========================
    // AUDITORÍA
    // ==========================
    $tabla = "proveedores";
    $campo = ($estadoNuevo == 1) ? "proveedor reactivado" : "proveedor dado de baja";

    $stmtAuditoria = $conn->prepare(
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
        $estadoAnterior,
        $estadoNuevo,
        $usuario_id
    );

    $stmtAuditoria->execute();
    $stmtAuditoria->close();

    // ==========================
    // RESPUESTA
    // ==========================
    echo json_encode([
        "success" => true,
        "ok" => true,
        "mensaje" => "Proveedor dado de baja correctamente"
    ]);

    exit;
}


// ======================================================================
// CAMBIAR ESTADO A ACTIVO AL PROVEEDOR
// ======================================================================

if ($accion === "cambiar_estado") {

    $id = (int)($_POST["id"] ?? 0);

    $usuario_id =
        $_SESSION['id_usuario'] ?? $_SESSION['usuario_id'] ?? 1;

    $stmt =
        $conn->prepare(
            "SELECT activo
             FROM proveedores
             WHERE id = ?"
        );

    $stmt->bind_param("i", $id);

    $stmt->execute();

    $proveedor =
        $stmt->get_result()->fetch_assoc();

    $stmt->close();

    if (!$proveedor) {

        echo json_encode([
            "ok" => false,
            "mensaje" => "Proveedor no encontrado"
        ]);

        exit;
    }

    $estadoAnterior =
        (int)$proveedor["activo"];

    $estadoNuevo =
        $estadoAnterior == 1 ? 0 : 1;

    $stmt =
        $conn->prepare(
            "UPDATE proveedores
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


    // AUDITORÍA

    // AUDITORÍA

    $tabla = "proveedores";
    $campo = ($estadoNuevo == 1) ? "proveedor reactivado" : "proveedor dado de baja";

    $stmtAuditoria = $conn->prepare(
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

    $valorAnterior = estadoTexto($estadoAnterior);
    $valorNuevo = estadoTexto($estadoNuevo);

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
        "ok" => true,

        "titulo" =>
        $estadoNuevo == 1
            ? "Proveedor reactivado"
            : "Proveedor dado de baja",

        "mensaje" =>
        $estadoNuevo == 1
            ? "El proveedor fue reactivado correctamente"
            : "El proveedor fue dado de baja correctamente"
    ]);

    exit;
}
