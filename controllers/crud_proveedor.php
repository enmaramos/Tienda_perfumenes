<?php

header("Content-Type: application/json");

// NO mostrar errores en pantalla
error_reporting(E_ALL);
ini_set("display_errors", 0);

include("../config/conexion.php");

// Recibir datos
$nombre = $_POST["nombre_empresa"] ?? "";
$contacto = $_POST["contacto_nombre"] ?? "";
$telefono = $_POST["telefono"] ?? "";
$email = $_POST["email"] ?? "";
$direccion = $_POST["direccion"] ?? "";
$notas = $_POST["notas"] ?? "";

$activo = 1;

if (empty($nombre)) {

    echo json_encode([
        "ok" => false,
        "mensaje" => "Ingrese el nombre de la empresa"
    ]);

    exit;
}


// -------------------
// SUBIR IMAGEN
// -------------------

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

    $extension =
        pathinfo(
            $_FILES["imagen"]["name"],
            PATHINFO_EXTENSION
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

        // Ruta que se guarda en BD
        $imagen_url =
            "uploads/proveedores/" .
            $nombreArchivo;
    }
}



// -------------------
// INSERTAR
// -------------------

$sql =
    "INSERT INTO proveedores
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
?,
?,
?,
?,
?,
?,
?,
?
)";

$stmt =
    $conn->prepare($sql);


// validar prepare
if (!$stmt) {

    echo json_encode([
        "ok" => false,
        "mensaje" =>
        "Error SQL: "
            . $conn->error
    ]);

    exit;
}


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

        "mensaje" =>
        $stmt->error

    ]);

    exit;
}


echo json_encode([

    "ok" => true,

    "mensaje" =>
    "Proveedor guardado correctamente"

]);


$stmt->close();

$conn->close();
