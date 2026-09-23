<?php
header('Content-Type: application/json');
include '../config/conexion.php';

$data = json_decode(file_get_contents('php://input'), true);
$id = intval($data['id'] ?? 0);
$activo = intval($data['activo'] ?? 0);

if ($id > 0) {
    $stmt = $conn->prepare("UPDATE promociones SET activo = ? WHERE id = ?");
    $stmt->bind_param("ii", $activo, $id);
    if ($stmt->execute()) {
        echo json_encode(['status' => 'success']);
        exit;
    }
}
echo json_encode(['status' => 'error', 'message' => 'No se pudo actualizar el estado']);