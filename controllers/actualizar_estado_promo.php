<?php
error_reporting(E_ALL);
@ini_set('display_errors', 0);
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
header('Content-Type: application/json; charset=utf-8');
include '../config/conexion.php';

$usuario_id = $_SESSION['id_usuario'] ?? $_SESSION['usuario_id'] ?? null;

// Validación de permisos de rol
$rol_id = intval($_SESSION['rol_id'] ?? 2);
$rol_nombre = strtolower(trim($_SESSION['rol_usuario'] ?? ''));
$es_admin = ($rol_id === 1 || $rol_nombre === 'administrador');

if (!$es_admin) {
    echo json_encode(['status' => 'error', 'message' => 'Acceso denegado: solo los administradores pueden modificar el estado de las promociones.']);
    exit;
}
$data = json_decode(file_get_contents('php://input'), true);
$id = intval($data['id'] ?? 0);
$activo = intval($data['activo'] ?? 0);

if ($id > 0) {
    // Obtener información de la promoción
    $res = $conn->query("
        SELECT pr.nombre, p.nombre AS prod_nombre, vp.nombre_variante 
        FROM promociones pr 
        LEFT JOIN producto_promocion pp ON pr.id = pp.promocion_id 
        LEFT JOIN productos p ON pp.producto_id = p.id 
        LEFT JOIN variantes_producto vp ON pp.variante_id = vp.id 
        WHERE pr.id = $id
    ");
    $promoInfo = $res ? $res->fetch_assoc() : null;

    $stmt = $conn->prepare("UPDATE promociones SET activo = ? WHERE id = ?");
    $stmt->bind_param("ii", $activo, $id);
    if ($stmt->execute()) {
        $estadoAnt = $activo ? 'PAUSADA' : 'ACTIVA';
        $estadoNuevo = $activo ? 'ACTIVA' : 'PAUSADA';
        $campoSuceso = $activo ? 'Promoción Activada' : 'Promoción Pausada';

        $nombreCompleto = $promoInfo ? $promoInfo['nombre'] : "Promo #$id";
        if ($promoInfo && !empty($promoInfo['prod_nombre'])) {
            $nombreCompleto .= " (" . $promoInfo['prod_nombre'] . (!empty($promoInfo['nombre_variante']) ? " - " . $promoInfo['nombre_variante'] : "") . ")";
        }

        $stmtAud = $conn->prepare("INSERT INTO auditoria_cambios (tabla_afectada, registro_id, campo_modificado, valor_anterior, valor_nuevo, usuario_id, fecha) VALUES ('promociones', ?, ?, ?, ?, ?, NOW())");
        $stmtAud->bind_param("isssi", $id, $campoSuceso, $estadoAnt, $estadoNuevo, $usuario_id);
        $stmtAud->execute();

        echo json_encode(['status' => 'success']);
        exit;
    }
}
echo json_encode(['status' => 'error', 'message' => 'No se pudo actualizar el estado']);
