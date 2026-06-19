<?php
session_start();
include 'bd.php';

// Control de seguridad: solo usuarios logueados pueden consultar
if (!isset($_SESSION['usuario_rol'])) {
    echo json_encode(['error' => 'No autorizado']);
    exit;
}

$id_pedido = isset($_GET['id']) ? intval($_GET['id']) : 0;

if ($id_pedido <= 0) {
    echo json_encode(['error' => 'ID de pedido no válido']);
    exit;
}

// Si es cliente, verificamos por seguridad que el pedido le pertenezca a él
if ($_SESSION['usuario_rol'] === 'cliente') {
    $stmtCheck = $pdo->prepare("SELECT usuario_id FROM pedidos WHERE id = :id");
    $stmtCheck->execute([':id' => $id_pedido]);
    $pedido = $stmtCheck->fetch();

    if (!$pedido || $pedido['usuario_id'] != $_SESSION['usuario_id']) {
        echo json_encode(['error' => 'No tienes permiso para ver este pedido']);
        exit;
    }
}

// Consulta avanzada para extraer las líneas del pedido junto con el nombre del producto
$sql = "SELECT d.cantidad, d.precio_unitario, p.titulo, p.imagen 
        FROM pedido_detalles d 
        INNER JOIN productos p ON d.producto_id = p.id 
        WHERE d.pedido_id = :pedido_id";

$stmt = $pdo->prepare($sql);
$stmt->execute([':pedido_id' => $id_pedido]);
$detalles = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Enviamos la respuesta estructurada de vuelta a la tecnología AJAX
header('Content-Type: application/json');
echo json_encode($detalles);
exit;
