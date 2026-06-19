<?php
// 1. INICIAR EL SISTEMA DE SESIONES
session_start();

// Control de seguridad: Si no es cliente identificado o el carrito está vacío, se le expulsa
if (!isset($_SESSION['usuario_rol']) || $_SESSION['usuario_rol'] !== 'cliente') {
    header("Location: login.php?msg=" . urlencode("Inicia sesión para finalizar tu compra."));
    exit;
}

if (!isset($_SESSION['carrito']) || empty($_SESSION['carrito'])) {
    header("Location: index.php");
    exit;
}

// 2. INVOCAR LA CONEXIÓN CENTRALIZADA
include 'bd.php';

$usuario_id = $_SESSION['usuario_id'];
$error_stock = "";

try {
    // 💡 INICIAMOS UNA TRANSACCIÓN SQL: 
    // Si algo falla a mitad de camino, se deshace todo para no dejar datos corruptos.
    $pdo->beginTransaction();

    // 3. OBTENER LA DIRECCIÓN DE ENTREGA ACTUAL DEL USUARIO
    $stmtUser = $pdo->prepare("SELECT direccion_entrega FROM usuarios WHERE id = :id");
    $stmtUser->execute([':id' => $usuario_id]);
    $userRow = $stmtUser->fetch();

    $direccion_envio = !empty($userRow['direccion_entrega']) ? $userRow['direccion_entrega'] : 'Dirección no especificada';

    // 4. VALIDACIÓN DE STOCK Y CÁLCULO DEL TOTAL REAL DESDE EL BACKEND
    $totalCompra = 0.00;
    $items_verificados = [];

    foreach ($_SESSION['carrito'] as $id_prod => $item) {
        // Consultamos directo en la DB el precio y stock real en este preciso instante
        $stmtProd = $pdo->prepare("SELECT id, titulo, precio, stock FROM productos WHERE id = :id FOR UPDATE");
        $stmtProd->execute([':id' => $id_prod]);
        $prodReal = $stmtProd->fetch();

        if (!$prodReal) {
            throw new Exception("El producto '" . $item['titulo'] . "' ya no está disponible.");
        }

        if ($prodReal['stock'] < $item['cantidad']) {
            throw new Exception("Lo sentimos, no hay suficiente stock para '" . $item['titulo'] . "'. Disponible: " . $prodReal['stock'] . " uds.");
        }

        // Calculamos sumatorios con los datos fiables del servidor
        $subtotal = $prodReal['precio'] * $item['cantidad'];
        $totalCompra += $subtotal;

        // Guardamos los datos validados temporalmente para la posterior inserción
        $items_verificados[] = [
            'id' => $prodReal['id'],
            'cantidad' => $item['cantidad'],
            'precio_unitario' => $prodReal['precio'],
            'nuevo_stock' => $prodReal['stock'] - $item['cantidad']
        ];
    }

    // 5. INSERTAR CABECERA DEL PEDIDO
    $sqlPedido = "INSERT INTO pedidos (usuario_id, estado, total, direccion_envio) 
                  VALUES (:usuario_id, 'pendiente', :total, :direccion_envio)";
    $stmtPed = $pdo->prepare($sqlPedido);
    $stmtPed->execute([
        ':usuario_id'      => $usuario_id,
        ':total'           => $totalCompra,
        ':direccion_envio' => $direccion_envio
    ]);

    // Capturamos el ID del pedido que se acaba de auto-incrementar en MySQL
    $id_pedido_nuevo = $pdo->lastInsertId();

    // 6. INSERTAR LÍNEAS DE DETALLE Y ACTUALIZAR EL STOCK EN PRODUCTOS
    $sqlDetalle = "INSERT INTO pedido_detalles (pedido_id, producto_id, cantidad, precio_unitario) 
                   VALUES (:pedido_id, :producto_id, :cantidad, :precio_unitario)";
    $stmtDet = $pdo->prepare($sqlDetalle);

    $sqlStock = "UPDATE productos SET stock = :nuevo_stock WHERE id = :id";
    $stmtStk = $pdo->prepare($sqlStock);

    foreach ($items_verificados as $item) {
        // Insertamos la línea en la tabla pedido_detalles
        $stmtDet->execute([
            ':pedido_id'       => $id_pedido_nuevo,
            ':producto_id'     => $item['id'],
            ':cantidad'        => $item['cantidad'],
            ':precio_unitario' => $item['precio_unitario']
        ]);

        // Restamos las unidades del almacén físico
        $stmtStk->execute([
            ':nuevo_stock' => $item['nuevo_stock'],
            ':id'          => $item['id']
        ]);
    }

    // Si todo se ha ejecutado con éxito, guardamos de forma permanente en la base de datos
    $pdo->commit();

    // 7. LIMPIAMOS EL CARRITO DE LA SESIÓN PORQUE YA SE HA COMPRADO
    $_SESSION['carrito'] = [];

    // Redirigimos a una página de éxito (pasándole el ID del pedido para mostrar en pantalla)
    header("Location: pedido_exito.php?id=" . $id_pedido_nuevo);
    exit;
} catch (Exception $e) {
    // Si algo falló en el proceso, cancelamos todas las inserciones automáticas para proteger la base de datos
    $pdo->rollBack();
    $error_stock = $e->getMessage();
}
?>

<!DOCTYPE html>
<html lang="es">

<head>
    <meta charset="UTF-8">
    <title>Error al procesar pedido</title>
    <link rel="stylesheet" href="./estilos/index.css">
</head>

<body style="font-family: sans-serif; background: #f5f6fa; padding: 40px 20px;">

    <!-- CUADRO DE AVISO SI OCURRE UN CONFLICTO DE STOCK -->
    <div style="max-width: 550px; margin: 0 auto; background: white; padding: 30px; border-radius: 8px; box-shadow: 0 4px 10px rgba(0,0,0,0.05); text-align: center;">
        <div style="font-size: 3rem; margin-bottom: 15px;">⚠️</div>
        <h2 style="color: #e74c3c; margin-bottom: 10px;">No se pudo completar la compra</h2>
        <p style="color: #7f8c8d; line-height: 1.5; margin-bottom: 25px;">
            <?php echo htmlspecialchars($error_stock); ?>
        </p>
        <a href="carrito.php" style="display: inline-block; background: #2c3e50; color: white; text-decoration: none; padding: 12px 24px; border-radius: 6px; font-weight: bold;">
            Regresar al carrito y ajustar unidades
        </a>
    </div>

</body>

</html>