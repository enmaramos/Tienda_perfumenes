<?php
session_start();

if (isset($_SESSION['id_usuario'])) {
    require_once __DIR__ . '/../config/conexion.php';

    $uid       = intval($_SESSION['id_usuario']);
    $nombre    = $_SESSION['nombre_usuario'] ?? 'Usuario';
    $rolId     = intval($_SESSION['rol_id'] ?? 2);
    $rolNombre = ($rolId === 1) ? 'Administrador' : 'Vendedor';
    $ipAcceso  = $_SERVER['REMOTE_ADDR'] ?? 'Local';
    $descOut   = "Usuario: {$nombre} | Rol: {$rolNombre} | Sesión cerrada correctamente | IP: {$ipAcceso}";

    if (isset($conn) && $conn) {
        $stmtAud = $conn->prepare("INSERT INTO auditoria_cambios (tabla_afectada, registro_id, campo_modificado, valor_anterior, valor_nuevo, usuario_id, fecha) VALUES ('accesos', ?, 'Cierre de sesión', NULL, ?, ?, NOW())");
        if ($stmtAud) {
            $stmtAud->bind_param("isi", $uid, $descOut, $uid);
            $stmtAud->execute();
            $stmtAud->close();
        }
    }
}

session_unset();
session_destroy();

header("Location: ../views/admin/login.php");
exit();
?>
