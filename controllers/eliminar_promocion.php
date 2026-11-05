<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
header('Content-Type: application/json');
include '../config/conexion.php';

$usuario_id = $_SESSION['id_usuario'] ?? $_SESSION['usuario_id'] ?? null;

// Validación de permisos de rol
$rol_id = intval($_SESSION['rol_id'] ?? 2);
$rol_nombre = strtolower(trim($_SESSION['rol_usuario'] ?? ''));
$es_admin = ($rol_id === 1 || $rol_nombre === 'administrador');

if (!$es_admin) {
    echo json_encode(['status' => 'error', 'message' => 'Acceso denegado: solo los administradores pueden eliminar promociones.']);
    exit;
}
$data = json_decode(file_get_contents('php://input'), true);
$id = intval($data['id'] ?? 0);

if ($id > 0) {
    // Obtener detalles antes de eliminar
    $res = $conn->query("
        SELECT pr.nombre, pr.tipo_promocion, pr.valor_descuento, p.nombre AS prod_nombre, vp.nombre_variante 
        FROM promociones pr 
        LEFT JOIN producto_promocion pp ON pr.id = pp.promocion_id 
        LEFT JOIN productos p ON pp.producto_id = p.id 
        LEFT JOIN variantes_producto vp ON pp.variante_id = vp.id 
        WHERE pr.id = $id
    ");
    $promoInfo = $res ? $res->fetch_assoc() : null;

    $desc_texto = $promoInfo ? (($promoInfo['tipo_promocion'] === 'PORCENTAJE') ? (intval($promoInfo['valor_descuento']) . "%") : ("$" . number_format($promoInfo['valor_descuento'], 2))) : '';
    $prod_texto = $promoInfo ? ($promoInfo['prod_nombre'] . (!empty($promoInfo['nombre_variante']) ? " ({$promoInfo['nombre_variante']})" : "")) : "ID #$id";
    $valor_ant = $promoInfo ? "Oferta: {$promoInfo['nombre']} | Perfume: {$prod_texto} | Descuento: {$desc_texto}" : "Promo #$id";

    // Al eliminar en promociones, la clave foránea borra la fila en producto_promocion automáticamente
    $stmt = $conn->prepare("DELETE FROM promociones WHERE id = ?");
    $stmt->bind_param("i", $id);
    if ($stmt->execute()) {
        $stmtAud = $conn->prepare("INSERT INTO auditoria_cambios (tabla_afectada, registro_id, campo_modificado, valor_anterior, valor_nuevo, usuario_id, fecha) VALUES ('promociones', ?, 'Eliminación de Promoción', ?, 'ELIMINADO', ?, NOW())");
        $stmtAud->bind_param("issi", $id, $valor_ant, $usuario_id);
        $stmtAud->execute();

        echo json_encode(['status' => 'success']);
        exit;
    }
}
echo json_encode(['status' => 'error', 'message' => 'No se pudo eliminar']);
