<?php
// Datos de conexión
$servidor = "localhost";
$usuario = "root";
$clave = "";
$base_datos = "tienda";

// Crear conexión
$conn = new mysqli($servidor, $usuario, $clave, $base_datos);

// Verificar conexión
if ($conn->connect_error) {
    die("Conexión fallida: " . $conn->connect_error);
}

// Configurar caracteres UTF-8 (recomendado)
$conn->set_charset("utf8");
?>

