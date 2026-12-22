<?php

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

error_reporting(E_ALL);
@ini_set('display_errors', 0);
header('Content-Type: application/json; charset=utf-8');

include("../config/conexion.php");

if ($_SERVER["REQUEST_METHOD"] !== "POST") {

    echo json_encode([
        "success" => false,
        "mensaje" => "Método no permitido"
    ]);

    exit;
}

$accion = $_POST["accion"] ?? "";
$puedeGestionarDemo = esPropietarioTecnico($conn);

if ($accion === "guardar") {

    $nombre   = trim($_POST["nombre"] ?? "");
    $email    = trim($_POST["email"] ?? "");
    $password = $_POST["password"] ?? "";
    $rol_id   = intval($_POST["rol_id"] ?? 0);

    if (!$puedeGestionarDemo && $rol_id === DEMO_ROLE_ID) {
        http_response_code(403);
        echo json_encode([
            "success" => false,
            "mensaje" => "No tienes permisos para asignar este rol."
        ]);
        exit;
    }

    if (
        empty($nombre) ||
        empty($email) ||
        empty($password) ||
        empty($rol_id)
    ) {

        echo json_encode([
            "success" => false,
            "mensaje" => "Todos los campos son obligatorios"
        ]);

        exit;
    }

    // Verificar si el correo ya existe
    $sqlVerificar = "SELECT id FROM usuarios WHERE email = ?";

    $stmtVerificar = $conn->prepare($sqlVerificar);

    $stmtVerificar->bind_param("s", $email);

    $stmtVerificar->execute();

    $resultado = $stmtVerificar->get_result();

    if ($resultado->num_rows > 0) {

        echo json_encode([
            "success" => false,
            "mensaje" => "El correo ya está registrado"
        ]);

        exit;
    }

    /*
    ==========================
    SUBIR FOTO
    ==========================
    */

    $foto_url = null;

    if (
        isset($_FILES["foto"]) &&
        $_FILES["foto"]["error"] === 0
    ) {

        $directorio = "../uploads/usuarios/";

        if (!is_dir($directorio)) {

            mkdir($directorio, 0777, true);
        }

        $extension = pathinfo(
            $_FILES["foto"]["name"],
            PATHINFO_EXTENSION
        );

        $nombreArchivo =
            uniqid("usuario_") . "." . $extension;

        $rutaDestino =
            $directorio . $nombreArchivo;

        if (
            move_uploaded_file(
                $_FILES["foto"]["tmp_name"],
                $rutaDestino
            )
        ) {

            $foto_url =
                "uploads/usuarios/" . $nombreArchivo;
        }
    }

    /*
    ==========================
    GUARDAR USUARIO
    ==========================
    */

    $passwordHash =
        password_hash(
            $password,
            PASSWORD_DEFAULT
        );

    $sql = "
        INSERT INTO usuarios
        (
            nombre,
            email,
            password_hash,
            rol_id,
            foto_url,
            activo
        )
        VALUES
        (?, ?, ?, ?, ?, 1)
    ";

    $stmt = $conn->prepare($sql);

    $stmt->bind_param(
        "sssis",
        $nombre,
        $email,
        $passwordHash,
        $rol_id,
        $foto_url
    );

    if ($stmt->execute()) {

        $usuarioSesion = $_SESSION["id_usuario"] ?? $_SESSION["usuario_id"] ?? 1;

        $idUsuarioNuevo =
            $conn->insert_id;

        /*
        ==========================
        AUDITORÍA
        ==========================
        */

        try {
            $sqlAuditoria = "
                INSERT INTO auditoria_cambios
                (
                    tabla_afectada,
                    registro_id,
                    campo_modificado,
                    valor_anterior,
                    valor_nuevo,
                    usuario_id,
                    fecha
                )
                VALUES
                (?, ?, ?, ?, ?, ?, NOW())
            ";

            $stmtAuditoria = $conn->prepare($sqlAuditoria);
            if ($stmtAuditoria) {
                $tabla = "usuarios";
                $campo = "Ingreso de nuevo usuario";
                $valorAnterior = null;
                $nombreFoto = $foto_url ? basename($foto_url) : "Sin foto";
                $valorNuevo =
                    "Usuario: {$nombre} ({$email}) | "
                    . "Rol ID: {$rol_id} | "
                    . "Foto: {$nombreFoto}";

                $stmtAuditoria->bind_param(
                    "sisssi",
                    $tabla,
                    $idUsuarioNuevo,
                    $campo,
                    $valorAnterior,
                    $valorNuevo,
                    $usuarioSesion
                );
                $stmtAuditoria->execute();
                $stmtAuditoria->close();
            }
        } catch (\Throwable $e) {
            error_log("Error auditoría (guardar usuario): " . $e->getMessage());
        }

        echo json_encode([
            "success" => true,
            "ok" => true,
            "titulo" => "¡Usuario Registrado!",
            "mensaje" => "Usuario registrado correctamente"
        ]);
    } else {

        echo json_encode([
            "success" => false,
            "mensaje" => "Error al guardar el usuario"
        ]);
    }

    exit;
}







/*
===================================================================================================
EDITAR USUARIO
===================================================================================================
*/

if ($accion === "editar") {

    $id       = intval($_POST["id"] ?? 0);
    $nombre   = trim($_POST["nombre"] ?? "");
    $email    = trim($_POST["email"] ?? "");
    $password = $_POST["password"] ?? "";
    $rol_id   = intval($_POST["rol_id"] ?? 0);

    if (!$puedeGestionarDemo && ($id === DEMO_USER_ID || $rol_id === DEMO_ROLE_ID)) {
        http_response_code(403);
        echo json_encode([
            "success" => false,
            "mensaje" => "No tienes permisos para modificar este usuario."
        ]);
        exit;
    }

    if (
        empty($id) ||
        empty($nombre) ||
        empty($email) ||
        empty($rol_id)
    ) {

        echo json_encode([
            "success" => false,
            "mensaje" => "Todos los campos obligatorios deben completarse."
        ]);

        exit;
    }

    /*
    =====================================
    OBTENER DATOS ACTUALES
    =====================================
    */

    $sqlActual = "
        SELECT *
        FROM usuarios
        WHERE id = ?
    ";

    $stmtActual = $conn->prepare($sqlActual);

    $stmtActual->bind_param(
        "i",
        $id
    );

    $stmtActual->execute();

    $usuarioActual =
        $stmtActual
        ->get_result()
        ->fetch_assoc();

    if (!$usuarioActual) {

        echo json_encode([
            "success" => false,
            "mensaje" => "Usuario no encontrado."
        ]);

        exit;
    }

    /*
    =====================================
    VALIDAR EMAIL
    =====================================
    */

    $sqlEmail = "
        SELECT id
        FROM usuarios
        WHERE email = ?
        AND id <> ?
    ";

    $stmtEmail =
        $conn->prepare($sqlEmail);

    $stmtEmail->bind_param(
        "si",
        $email,
        $id
    );

    $stmtEmail->execute();

    if (
        $stmtEmail
        ->get_result()
        ->num_rows > 0
    ) {

        echo json_encode([
            "success" => false,
            "mensaje" => "El correo ya pertenece a otro usuario."
        ]);

        exit;
    }

    /*
    =====================================
    FOTO
    =====================================
    */

    $foto_url =
        $usuarioActual["foto_url"];

    if (
        isset($_FILES["foto"]) &&
        $_FILES["foto"]["error"] === 0
    ) {

        $directorio =
            "../uploads/usuarios/";

        if (!is_dir($directorio)) {

            mkdir(
                $directorio,
                0777,
                true
            );
        }

        $extension =
            pathinfo(
                $_FILES["foto"]["name"],
                PATHINFO_EXTENSION
            );

        $nombreArchivo =
            uniqid("usuario_")
            . "."
            . $extension;

        $rutaDestino =
            $directorio
            . $nombreArchivo;

        if (
            move_uploaded_file(
                $_FILES["foto"]["tmp_name"],
                $rutaDestino
            )
        ) {

            /*
            ELIMINAR FOTO ANTERIOR
            */

            if (
                !empty($usuarioActual["foto_url"])
            ) {

                $rutaAnterior =
                    "../"
                    . $usuarioActual["foto_url"];

                if (
                    file_exists($rutaAnterior)
                ) {

                    unlink(
                        $rutaAnterior
                    );
                }
            }

            $foto_url =
                "uploads/usuarios/"
                . $nombreArchivo;
        }
    }

    /*
    =====================================
    CONTRASEÑA
    =====================================
    */

    if (!empty($password)) {

        $passwordHash =
            password_hash(
                $password,
                PASSWORD_DEFAULT
            );
    } else {

        $passwordHash =
            $usuarioActual["password_hash"];
    }

    /*
    =====================================
    ACTUALIZAR
    =====================================
    */

    $sql = "
        UPDATE usuarios
        SET
            nombre = ?,
            email = ?,
            password_hash = ?,
            rol_id = ?,
            foto_url = ?
        WHERE id = ?
    ";

    $stmt =
        $conn->prepare($sql);

    $stmt->bind_param(
        "sssisi",
        $nombre,
        $email,
        $passwordHash,
        $rol_id,
        $foto_url,
        $id
    );

    if ($stmt->execute()) {

        $usuarioSesion = $_SESSION["id_usuario"] ?? $_SESSION["usuario_id"] ?? 1;

        // Sincronizar sesión si el usuario editó su propia cuenta
        if ($id === intval($usuarioSesion)) {
            $_SESSION["nombre_usuario"] = $nombre;
            $_SESSION["email"] = $email;
            $_SESSION["rol_id"] = $rol_id;
        }

        /*
        =====================================
        AUDITORÍA
        =====================================
        */

        $valorAnteriorArray = [];
        $valorNuevoArray    = [];

        /*
=====================================
NOMBRE
=====================================
*/
        if ($usuarioActual["nombre"] != $nombre) {

            $valorAnteriorArray[] =
                "Nombre: " . $usuarioActual["nombre"];

            $valorNuevoArray[] =
                "Nombre: " . $nombre;
        }

        /*
=====================================
EMAIL
=====================================
*/
        if ($usuarioActual["email"] != $email) {

            $valorAnteriorArray[] =
                "Email: " . $usuarioActual["email"];

            $valorNuevoArray[] =
                "Email: " . $email;
        }

        /*
=====================================
ROL
=====================================
*/
        if ($usuarioActual["rol_id"] != $rol_id) {

            $valorAnteriorArray[] =
                "Rol: " . $usuarioActual["rol_id"];

            $valorNuevoArray[] =
                "Rol: " . $rol_id;
        }

        /*
=====================================
CONTRASEÑA
=====================================
*/
        if (!empty($password)) {

            $valorAnteriorArray[] =
                "Contraseña: Anterior";

            $valorNuevoArray[] =
                "Contraseña: Actualizada";
        }

        /*
=====================================
FOTO
=====================================
*/
        if ($usuarioActual["foto_url"] != $foto_url) {

            $fotoAnterior =
                !empty($usuarioActual["foto_url"])
                ? basename($usuarioActual["foto_url"])
                : "Sin foto";

            $fotoNueva =
                !empty($foto_url)
                ? basename($foto_url)
                : "Sin foto";

            $valorAnteriorArray[] =
                "Foto: " . $fotoAnterior;

            $valorNuevoArray[] =
                "Foto: " . $fotoNueva;
        }

        if (
            !empty($valorAnteriorArray) ||
            !empty($valorNuevoArray)
        ) {
            try {
                $sqlAuditoria = "
                    INSERT INTO auditoria_cambios
                    (
                        tabla_afectada,
                        registro_id,
                        campo_modificado,
                        valor_anterior,
                        valor_nuevo,
                        usuario_id,
                        fecha
                    )
                    VALUES
                    (?, ?, ?, ?, ?, ?, NOW())
                ";

                $stmtAuditoria = $conn->prepare($sqlAuditoria);
                if ($stmtAuditoria) {
                    $tabla = "usuarios";
                    $campo = "Edición de usuario";
                    $valorAnterior = implode(" | ", $valorAnteriorArray);
                    $valorNuevo = implode(" | ", $valorNuevoArray);

                    $stmtAuditoria->bind_param(
                        "sisssi",
                        $tabla,
                        $id,
                        $campo,
                        $valorAnterior,
                        $valorNuevo,
                        $usuarioSesion
                    );

                    if (!$stmtAuditoria->execute()) {
                        error_log("Error auditoría (editar usuario): " . $stmtAuditoria->error);
                    }
                    $stmtAuditoria->close();
                }
            } catch (\Throwable $e) {
                error_log("Error auditoría (editar usuario): " . $e->getMessage());
            }
        }

        echo json_encode([
            "success" => true,
            "ok" => true,
            "titulo" => "¡Usuario Actualizado!",
            "mensaje" => "Usuario actualizado correctamente."
        ]);
    } else {

        echo json_encode([
            "success" => false,
            "mensaje" => "No se pudo actualizar el usuario."
        ]);
    }

    exit;
}

/*
=================================================
CAMBIAR ESTADO USUARIO
=================================================
*/

if ($accion === "cambiar_estado") {

    $id = intval($_POST["id"] ?? 0);
    $activo = intval($_POST["activo"] ?? 0);

    if (!$puedeGestionarDemo && $id === DEMO_USER_ID) {
        http_response_code(403);
        echo json_encode([
            "success" => false,
            "mensaje" => "No tienes permisos para modificar este usuario."
        ]);
        exit;
    }

    if (empty($id)) {
        echo json_encode(["success" => false, "mensaje" => "Usuario inválido."]);
        exit;
    }
    $usuarioSesion = $_SESSION["id_usuario"] ?? $_SESSION["usuario_id"] ?? 1;
    if ($id == $usuarioSesion && $activo == 0) {
        echo json_encode(["success" => false, "mensaje" => "No puedes dar de baja tu propia cuenta de usuario en sesión."]);
        exit;
    }
    if (false) {

        echo json_encode([
            "success" => false,
            "mensaje" => "Usuario inválido."
        ]);

        exit;
    }

    /*
    =====================================
    OBTENER DATOS ACTUALES
    =====================================
    */

    $sqlActual = "
        SELECT nombre, activo
        FROM usuarios
        WHERE id = ?
    ";

    $stmtActual = $conn->prepare($sqlActual);

    $stmtActual->bind_param("i", $id);

    $stmtActual->execute();

    $usuarioActual = $stmtActual
        ->get_result()
        ->fetch_assoc();

    if (!$usuarioActual) {

        echo json_encode([
            "success" => false,
            "mensaje" => "Usuario no encontrado."
        ]);

        exit;
    }

    /*
    =====================================
    ACTUALIZAR ESTADO
    =====================================
    */

    $sql = "
        UPDATE usuarios
        SET activo = ?
        WHERE id = ?
    ";

    $stmt = $conn->prepare($sql);

    $stmt->bind_param(
        "ii",
        $activo,
        $id
    );

    if ($stmt->execute()) {

        $usuarioSesion = $_SESSION["id_usuario"] ?? $_SESSION["usuario_id"] ?? 1;

        /*
        =====================================
        AUDITORÍA
        =====================================
        */

        $usuarioSesion =
            $_SESSION["id_usuario"] ?? $_SESSION["usuario_id"] ?? 1;

        $tabla = "usuarios";

        $campo = ($activo == 1) ? "usuario reactivado" : "usuario dado de baja";

        $valorAnterior =
            $usuarioActual["activo"] == 1
            ? "Activo"
            : "Inactivo";

        $valorNuevo =
            $activo == 1
            ? "Activo"
            : "Inactivo";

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
            VALUES (?, ?, ?, ?, ?, ?)
        ";

        $stmtAuditoria =
            $conn->prepare($sqlAuditoria);

        $stmtAuditoria->bind_param(
            "sisssi",
            $tabla,
            $id,
            $campo,
            $valorAnterior,
            $valorNuevo,
            $usuarioSesion
        );

        $stmtAuditoria->execute();

        echo json_encode([
            "success" => true,
            "ok" => true,
            "titulo" => ($activo == 1) ? "Usuario reactivado" : "Usuario dado de baja",
            "mensaje" => $activo == 1
                ? "Usuario reactivado correctamente."
                : "Usuario desactivado correctamente."
        ]);
    } else {

        echo json_encode([
            "success" => false,
            "mensaje" => "No se pudo actualizar el estado."
        ]);
    }

    exit;
}



/*
=================================================
BUSCAR USUARIOS
=================================================
*/

if ($accion === "buscar") {

    $buscar = trim($_POST["buscar"] ?? "");
    $filtroDemoSql = $puedeGestionarDemo
        ? ""
        : (" AND id <> " . DEMO_USER_ID . " AND COALESCE(rol_id, 0) <> " . DEMO_ROLE_ID);

    $sql = "
        SELECT *
        FROM usuarios
        WHERE (nombre LIKE ? OR email LIKE ?)
        {$filtroDemoSql}
        ORDER BY id DESC
    ";

    $stmt = $conn->prepare($sql);

    $like = "%{$buscar}%";

    $stmt->bind_param(
        "ss",
        $like,
        $like
    );

    $stmt->execute();

    $resultado = $stmt->get_result();

    $usuarios = [];

    while ($fila = $resultado->fetch_assoc()) {

        $usuarios[] = $fila;
    }

    echo json_encode([
        "success" => true,
        "usuarios" => $usuarios
    ]);

    exit;
}




echo json_encode([
    "success" => false,
    "mensaje" => "Acción no válida"
]);
