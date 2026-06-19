<?php
// 1. INICIAR EL SISTEMA DE SESIONES
session_start();

// Inicializar el carrito por si el usuario entra directo a la página sin haber agregado nada
if (!isset($_SESSION['carrito'])) {
    $_SESSION['carrito'] = [];
}

$totalCompra = 0.00;
?>

<!DOCTYPE html>
<html lang="es">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Mi Carrito de Compras</title>
    <!-- Reutilizamos tus estilos principales -->
    <link rel="stylesheet" href="./estilos/index.css">
</head>

<body>

    <!-- BARRA DE NAVEGACIÓN SUPERIOR INTEGRADA -->
    <?php
    // Contar cuántos artículos totales hay en el carrito (suma de cantidades)
    $unidadesTotalesCarrito = 0;
    if (isset($_SESSION['carrito']) && !empty($_SESSION['carrito'])) {
        foreach ($_SESSION['carrito'] as $item) {
            $unidadesTotalesCarrito += $item['cantidad'];
        }
    }
    ?>

    <nav class="navbar-superior">
        <a href="index.php" class="navbar-marca">🛒 Mi Tienda</a>

        <div class="navbar-menu" style="display: flex; align-items: center; gap: 15px;">
            <a href="index.php" class="navbar-enlace">Inicio</a>

            <!-- ACCESO AL CARRITO (Siempre visible para todos) -->
            <a href="carrito.php" class="navbar-enlace" style="position: relative; display: inline-flex; align-items: center;">
                🛒 Carrito
                <?php if ($unidadesTotalesCarrito > 0): ?>
                    <span style="background: #e74c3c; color: white; border-radius: 50%; padding: 2px 6px; font-size: 0.75rem; font-weight: bold; margin-left: 5px; min-width: 14px; text-align: center;">
                        <?php echo $unidadesTotalesCarrito; ?>
                    </span>
                <?php endif; ?>
            </a>

            <?php if (isset($_SESSION['usuario_rol'])): ?>
                <!-- SI EL USUARIO HA INICIADO SESIÓN -->

                <!-- Si es cliente, le añadimos el enlace a su Perfil -->
                <?php if ($_SESSION['usuario_rol'] === 'cliente'): ?>
                    <a href="perfil.php" class="navbar-enlace">Perfil</a>
                <?php endif; ?>

                <!-- Mostramos su nombre de forma amigable -->
                <span style="color: #2c3e50; font-weight: 600; font-size: 0.95rem;">
                    Hola, <?php echo htmlspecialchars($_SESSION['usuario_nombre']); ?>
                </span>

                <!-- Si eres tú (admin), te muestra el botón del panel -->
                <?php if ($_SESSION['usuario_rol'] === 'admin'): ?>
                    <a href="admin.php" class="btn-nav-admin">⚙️ Panel Admin</a>
                <?php endif; ?>

                <!-- Botón de Logout común para admin y clientes -->
                <a href="logout.php" class="navbar-enlace" style="color: #e74c3c;">Cerrar Sesión</a>

            <?php else: ?>
                <!-- SI ES UN VISITANTE ANÓNIMO -->
                <a href="login.php" class="navbar-enlace">Iniciar Sesión</a>
                <a href="registro.php" class="navbar-enlace" style="background: #2c3e50; color: white; padding: 6px 12px; border-radius: 6px;">Registrarse</a>
            <?php endif; ?>
        </div>
    </nav>


    <!-- CONTENEDOR PRINCIPAL DEL CARRITO -->
    <div style="max-width: 900px; margin: 40px auto; padding: 20px; font-family: sans-serif;">

        <h2 style="color: #2c3e50; margin-bottom: 20px;">🛒 Tu Carrito de Compras</h2>

        <?php if (empty($_SESSION['carrito'])): ?>
            <!-- ESTADO: CARRITO VACÍO -->
            <div style="text-align: center; padding: 40px; background: #fff; border-radius: 8px; box-shadow: 0 4px 6px rgba(0,0,0,0.05);">
                <p style="color: #7f8c8d; font-size: 1.2rem; margin-bottom: 20px;">Tu carrito está vacío actualmente.</p>
                <a href="index.php" style="display: inline-block; background: #2c3e50; color: white; text-decoration: none; padding: 12px 24px; border-radius: 6px; font-weight: bold;">
                    Volver al catálogo
                </a>
            </div>
        <?php else: ?>
            <!-- ESTADO: CARRITO CON PRODUCTOS -->
            <div style="display: grid; grid-template-columns: 2fr 1fr; gap: 20px; align-items: start;">

                <!-- LISTA DE PRODUCTOS -->
                <div style="background: #fff; padding: 20px; border-radius: 8px; box-shadow: 0 4px 6px rgba(0,0,0,0.05);">
                    <table style="width: 100%; border-collapse: collapse; text-align: left;">
                        <thead>
                            <tr style="border-bottom: 2px solid #ecf0f1; color: #7f8c8d; font-size: 0.9rem;">
                                <th style="padding-bottom: 10px;">Producto</th>
                                <th style="padding-bottom: 10px; text-align: center;">Cantidad</th>
                                <th style="padding-bottom: 10px; text-align: right;">Precio</th>
                                <th style="padding-bottom: 10px; text-align: right;">Subtotal</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($_SESSION['carrito'] as $item):
                                $subtotal = $item['precio'] * $item['cantidad'];
                                $totalCompra += $subtotal;
                            ?>
                                <tr style="border-bottom: 1px solid #f1f2f6;">
                                    <td style="padding: 15px 0;">
                                        <strong style="color: #2c3e50; display: block;"><?php echo htmlspecialchars($item['titulo']); ?></strong>
                                    </td>
                                    <td style="padding: 15px 0; text-align: center;">
                                        <div style="display: flex; align-items: center; justify-content: center; gap: 10px;">
                                            <!-- Cantidad Actual -->
                                            <span style="background: #f1f2f6; padding: 5px 12px; border-radius: 4px; font-weight: bold; color: #2c3e50;">
                                                <?php echo $item['cantidad']; ?>
                                            </span>

                                            <!-- Botón de Eliminar Ítem -->
                                            <form action="carrito_acciones.php" method="POST" style="display: inline;">
                                                <input type="hidden" name="accion" value="eliminar">
                                                <input type="hidden" name="id_producto" value="<?php echo $item['id']; ?>">
                                                <button type="submit" title="Eliminar del carrito" style="background: #fff; border: 1px solid #e74c3c; color: #e74c3c; padding: 4px 8px; border-radius: 4px; cursor: pointer; font-size: 0.85rem; font-weight: bold; display: flex; align-items: center; justify-content: center; transition: all 0.2s;" onmouseover="this.style.background='#e74c3c'; this.style.color='#fff';" onmouseout="this.style.background='#fff'; this.style.color='#e74c3c';">
                                                    🗑️
                                                </button>
                                            </form>
                                        </div>
                                    </td>

                                    <td style="padding: 15px 0; text-align: right; color: #7f8c8d;">
                                        <?php echo number_format($item['precio'], 2, ',', '.'); ?> €
                                    </td>
                                    <td style="padding: 15px 0; text-align: right; font-weight: bold; color: #2c3e50;">
                                        <?php echo number_format($subtotal, 2, ',', '.'); ?> €
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>

                    <!-- BOTÓN AUXILIAR PARA VACIAR EL CARRITO -->
                    <div style="margin-top: 20px; text-align: right;">
                        <form action="carrito_acciones.php" method="POST">
                            <input type="hidden" name="accion" value="vaciar">
                            <button type="submit" style="background: none; border: none; color: #e74c3c; cursor: pointer; text-decoration: underline; font-size: 0.9rem;">
                                Vaciar todo el carrito
                            </button>
                        </form>
                    </div>
                </div>

                <!-- RESUMEN DEL PEDIDO Y CAJA DE ACCIÓN -->
                <div style="background: #fff; padding: 20px; border-radius: 8px; box-shadow: 0 4px 6px rgba(0,0,0,0.05); display: flex; flex-direction: column; gap: 20px;">
                    <h3 style="color: #2c3e50; margin: 0; border-bottom: 1px solid #ecf0f1; padding-bottom: 10px;">Resumen</h3>

                    <div style="display: flex; justify-content: space-between; align-items: center; font-size: 1.2rem; font-weight: bold; color: #2c3e50;">
                        <span>Total:</span>
                        <span><?php echo number_format($totalCompra, 2, ',', '.'); ?> €</span>
                    </div>

                    <!-- CONTROL DE BOTÓN DE PAGO INTELIGENTE -->
                    <?php if (isset($_SESSION['usuario_rol'])): ?>
                        <!-- Caso 1: Logueado como cliente -->
                        <?php if ($_SESSION['usuario_rol'] === 'cliente'): ?>
                            <form action="procesar_pedido.php" method="POST">
                                <button type="submit" style="width: 100%; background: #2ecc71; color: white; border: none; padding: 12px; font-size: 1rem; font-weight: bold; border-radius: 6px; cursor: pointer;">
                                    Confirmar y Realizar Pedido
                                </button>
                            </form>
                            <!-- Caso 2: Logueado como admin (por si estás testeando en tu propio panel) -->
                        <?php else: ?>
                            <button style="width: 100%; background: #b2bec3; color: white; border: none; padding: 12px; font-size: 0.9rem; font-weight: bold; border-radius: 6px; cursor: not-allowed;" disabled>
                                Los administradores no compran
                            </button>
                        <?php endif; ?>
                    <?php else: ?>
                        <!-- Caso 3: Visitante anónimo -->
                        <div style="text-align: center; background: #fdfaf2; padding: 12px; border-radius: 6px; border: 1px solid #f39c12; font-size: 0.85rem; color: #d35400; margin-bottom: 5px;">
                            Debes tener una cuenta para poder comprar.
                        </div>
                        <a href="login.php" style="display: block; text-align: center; background: #3498db; color: white; text-decoration: none; padding: 12px; font-size: 1rem; font-weight: bold; border-radius: 6px;">
                            Iniciar Sesión para Pagar
                        </a>
                    <?php endif; ?>

                    <a href="index.php" style="display: block; text-align: center; color: #7f8c8d; text-decoration: none; font-size: 0.9rem;">
                        ← Seguir Comprando
                    </a>
                </div>

            </div>
        <?php endif; ?>

    </div>

</body>

</html>