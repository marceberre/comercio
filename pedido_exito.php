php<?php
    // 1. INICIAR EL SISTEMA DE SESIONES
    session_start();

    // Control de seguridad: Si no está logueado como cliente, lo echamos
    if (!isset($_SESSION['usuario_rol']) || $_SESSION['usuario_rol'] !== 'cliente') {
        header("Location: login.php");
        exit;
    }

    // Invocamos la conexión para poder consultar los datos del pedido
    include 'bd.php';

    // Capturar el ID del pedido desde la URL
    $id_pedido = isset($_GET['id']) ? intval($_GET['id']) : 0;

    if ($id_pedido === 0) {
        header("Location: index.php");
        exit;
    }

    // CONSULTAR LA DIRECCIÓN DE ESTE PEDIDO CONCRETO
    $stmtPed = $pdo->prepare("SELECT direccion_envio FROM pedidos WHERE id = :id AND usuario_id = :usuario_id");
    $stmtPed->execute([
        ':id' => $id_pedido,
        ':usuario_id' => $_SESSION['usuario_id']
    ]);
    $pedidoExito = $stmtPed->fetch();

    // Si el pedido no existe o no pertenece a este usuario, por seguridad lo mandamos al inicio
    if (!$pedidoExito) {
        header("Location: index.php");
        exit;
    }

    $direccion_mostrada = $pedidoExito['direccion_envio'];
    ?>

<!DOCTYPE html>
<html lang="es">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>¡Compra Completada con Éxito!</title>
    <!-- Reutilizamos tus estilos principales -->
    <link rel="stylesheet" href="./estilos/index.css">
</head>

<body>

    <!-- BARRA DE NAVEGACIÓN SUPERIOR INTEGRADA -->
    <nav class="navbar-superior">
        <a href="index.php" class="navbar-marca">🛒 Mi Tienda</a>
        <div class="navbar-menu">
            <a href="index.php" class="navbar-enlace">Inicio</a>
            <a href="perfil.php" class="navbar-enlace">Perfil</a>
            <span style="color: #2c3e50; font-weight: 600; font-size: 0.95rem;">
                Hola, <?php echo htmlspecialchars($_SESSION['usuario_nombre']); ?>
            </span>
            <a href="logout.php" class="navbar-enlace" style="color: #e74c3c;">Cerrar Sesión</a>
        </div>
    </nav>

    <!-- CUADRO DE ÉXITO ESTILIZADO -->
    <div style="max-width: 600px; margin: 60px auto; padding: 40px 20px; background: #fff; border-radius: 8px; box-shadow: 0 4px 10px rgba(0,0,0,0.05); text-align: center; font-family: sans-serif;">

        <!-- Icono animado o visual -->
        <div style="font-size: 4rem; color: #2ecc71; margin-bottom: 20px;">🎉</div>

        <h2 style="color: #2c3e50; margin-bottom: 10px;">¡Gracias por tu compra!</h2>
        <p style="color: #7f8c8d; font-size: 1.1rem; margin-bottom: 5px;">Tu pedido se ha registrado correctamente en nuestro sistema.</p>

        <!-- Número de Orden Destacado -->
        <div style="background: #f1f2f6; display: inline-block; padding: 10px 20px; border-radius: 6px; margin: 20px 0; font-size: 1.1rem; color: #2c3e50;">
            Número de Pedido: <strong style="color: #2ecc71;">#<?php echo $id_pedido; ?></strong>
        </div>

        <!-- Cuadro de Dirección de Envío Integrado -->
        <div style="background: #fdfaf2; border: 1px solid #f39c12; max-width: 450px; margin: 10px auto 25px auto; padding: 15px; border-radius: 6px; text-align: left; box-sizing: border-box;">
            <strong style="color: #d35400; display: block; margin-bottom: 5px; font-size: 0.9rem; text-transform: uppercase; letter-spacing: 0.5px;">
                📍 Dirección de entrega asignada:
            </strong>
            <p style="margin: 0; color: #2c3e50; font-size: 0.95rem; line-height: 1.4;">
                <?php echo htmlspecialchars($direccion_mostrada); ?>
            </p>
        </div>

        <p style="color: #95a5a6; font-size: 0.9rem; line-height: 1.5; max-width: 450px; margin: 0 auto 30px auto;">
            Estamos procesando los detalles. Puedes hacer el seguimiento de este envío y revisar tus datos de entrega en cualquier momento desde tu panel de usuario.
        </p>

        <!-- Botones de Acción directos -->
        <div style="display: flex; gap: 15px; justify-content: center;">
            <a href="perfil.php" style="background: #2c3e50; color: white; text-decoration: none; padding: 12px 20px; border-radius: 6px; font-weight: bold; font-size: 0.95rem; transition: background 0.2s;">
                📋 Ver mis pedidos
            </a>
            <a href="index.php" style="background: #f1f2f6; color: #2c3e50; text-decoration: none; padding: 12px 20px; border-radius: 6px; font-weight: bold; font-size: 0.95rem; transition: background 0.2s;">
                🛍️ Seguir comprando
            </a>
        </div>
    </div>

</body>

</html>