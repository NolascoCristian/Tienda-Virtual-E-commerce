<?php
session_start();
header('Content-Type: application/json');

// Validar que el administrador esté logueado
if (!isset($_SESSION['styleshoes_admin']) || $_SESSION['styleshoes_admin'] !== true) {
    echo json_encode(['success' => false, 'message' => 'Acceso denegado. Debe iniciar sesión.']);
    exit;
}

require_once '../config/db.php';

// Leer los datos JSON de la solicitud
$input = file_get_contents('php://input');
$data = json_decode($input, true);

if (!$data) {
    echo json_encode(['success' => false, 'message' => 'Parámetros no recibidos o formato inválido.']);
    exit;
}

$pedido_id = isset($data['pedido_id']) ? intval($data['pedido_id']) : 0;
$estado = isset($data['estado']) ? trim($data['estado']) : '';

$estados_validos = ['pendiente', 'completado', 'cancelado'];

if ($pedido_id <= 0 || !in_array($estado, $estados_validos)) {
    echo json_encode(['success' => false, 'message' => 'Parámetros del pedido inválidos o estado no reconocido.']);
    exit;
}

try {
    // Si se cancela el pedido, de manera opcional podríamos devolver el stock, 
    // pero para este prototipo local con marcarlo en el historial basta.
    $sql = "UPDATE pedidos SET estado = :estado WHERE id = :id";
    $stmt = $pdo->prepare($sql);
    $stmt->execute([
        ':estado' => $estado,
        ':id' => $pedido_id
    ]);
    
    echo json_encode([
        'success' => true, 
        'message' => 'El estado del pedido #' . $pedido_id . ' se actualizó a: ' . ucfirst($estado)
    ]);
    
} catch (\PDOException $e) {
    echo json_encode([
        'success' => false, 
        'message' => 'Error al actualizar el estado del pedido: ' . $e->getMessage()
    ]);
}
?>
