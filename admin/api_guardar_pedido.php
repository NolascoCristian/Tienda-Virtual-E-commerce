<?php
header('Content-Type: application/json');
require_once '../config/db.php';

// Leer los datos JSON de la solicitud
$input = file_get_contents('php://input');
$data = json_decode($input, true);

if (!$data) {
    echo json_encode(['success' => false, 'message' => 'Datos de pedido no recibidos o formato inválido.']);
    exit;
}

// Extraer campos del JSON
$nombre = isset($data['nombre']) ? trim($data['nombre']) : '';
$telefono = isset($data['telefono']) ? trim($data['telefono']) : '';
$direccion = isset($data['direccion']) ? trim($data['direccion']) : '';
$departamento = isset($data['departamento']) ? trim($data['departamento']) : '';
$ciudad = isset($data['ciudad']) ? trim($data['ciudad']) : '';
$pago = isset($data['pago']) ? trim($data['pago']) : '';
$notas = isset($data['notas']) ? trim($data['notas']) : '';
$items = isset($data['items']) ? $data['items'] : [];
$usuario_id = isset($data['usuario_id']) && intval($data['usuario_id']) > 0 ? intval($data['usuario_id']) : null;

if (empty($nombre) || empty($telefono) || empty($direccion) || empty($departamento) || empty($ciudad) || empty($items)) {
    echo json_encode(['success' => false, 'message' => 'Faltan campos obligatorios para registrar el pedido.']);
    exit;
}

// Calcular total e insertar registros en una transacción
try {
    $pdo->beginTransaction();
    
    // 1. Calcular el total acumulando los precios
    $subtotal = 0;
    foreach ($items as $item) {
        $subtotal += floatval($item['precio']) * intval($item['cantidad']);
    }
    
    // Costo de envío según configuración dinámica
    $envio_limite = isset($config['envio_gratis_limite']) ? floatval($config['envio_gratis_limite']) : 200.00;
    $costo_envio_base = isset($config['costo_envio_base']) ? floatval($config['costo_envio_base']) : 15.00;
    $costo_envio = $subtotal >= $envio_limite ? 0.00 : $costo_envio_base;
    $total = $subtotal + $costo_envio;
    
    // 2. Insertar pedido principal (vinculado a usuario_id si existe)
    $sqlOrder = "INSERT INTO pedidos (cliente_nombre, cliente_telefono, cliente_direccion, cliente_departamento, cliente_ciudad, metodo_pago, notas, total, estado, usuario_id) 
                 VALUES (:nombre, :telefono, :direccion, :departamento, :ciudad, :pago, :notas, :total, 'pendiente', :usuario_id)";
    
    $stmt = $pdo->prepare($sqlOrder);
    $stmt->execute([
        ':nombre' => $nombre,
        ':telefono' => $telefono,
        ':direccion' => $direccion,
        ':departamento' => $departamento,
        ':ciudad' => $ciudad,
        ':pago' => $pago,
        ':notas' => $notas,
        ':total' => $total,
        ':usuario_id' => $usuario_id
    ]);
    
    $pedido_id = $pdo->lastInsertId();
    
    // 3. Insertar artículos del pedido y actualizar stock
    $sqlItem = "INSERT INTO pedido_items (pedido_id, producto_id, producto_nombre, talla, cantidad, precio) 
                VALUES (:pedido_id, :producto_id, :nombre, :talla, :cantidad, :precio)";
    $stmtItem = $pdo->prepare($sqlItem);
    
    // SQL para descontar el stock de la talla correspondiente
    $sqlUpdateStock = "UPDATE producto_tallas SET stock = GREATEST(0, stock - :cantidad) 
                       WHERE producto_id = :producto_id AND talla = :talla";
    $stmtUpdateStock = $pdo->prepare($sqlUpdateStock);
    
    // SQL para actualizar el stock caché total del producto
    $sqlUpdateTotalStock = "UPDATE productos SET stock = (SELECT SUM(stock) FROM producto_tallas WHERE producto_id = :producto_id_sum) 
                            WHERE id = :producto_id_update";
    $stmtUpdateTotalStock = $pdo->prepare($sqlUpdateTotalStock);

    foreach ($items as $item) {
        // Guardar artículo
        $stmtItem->execute([
            ':pedido_id' => $pedido_id,
            ':producto_id' => intval($item['id']),
            ':nombre' => $item['nombre'],
            ':talla' => $item['talla'],
            ':cantidad' => intval($item['cantidad']),
            ':precio' => floatval($item['precio'])
        ]);
        
        // Descontar inventario por talla
        $stmtUpdateStock->execute([
            ':cantidad' => intval($item['cantidad']),
            ':producto_id' => intval($item['id']),
            ':talla' => $item['talla']
        ]);
        
        // Sincronizar stock total
        $stmtUpdateTotalStock->execute([
            ':producto_id_sum' => intval($item['id']),
            ':producto_id_update' => intval($item['id'])
        ]);
    }
    
    $pdo->commit();
    
    echo json_encode([
        'success' => true, 
        'pedido_id' => $pedido_id, 
        'message' => 'Pedido registrado y stock descontado con éxito.'
    ]);
    
} catch (\PDOException $e) {
    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }
    echo json_encode([
        'success' => false, 
        'message' => 'Error al procesar la transacción en la base de datos: ' . $e->getMessage()
    ]);
}
?>
