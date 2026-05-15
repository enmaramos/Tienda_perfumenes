<?php
session_start();

// EVITAR CACHE
header("Cache-Control: private, no-cache, no-store, must-revalidate");
header("Expires: Sat, 01 Jan 2000 00:00:00 GMT");
header("Pragma: no-cache");

// VALIDAR SESIÓN
if (!isset($_SESSION['id_usuario'])) {

    header("Location: login.php");
    exit();
}
?>