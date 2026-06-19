<?php
// 1. INICIAR EL SISTEMA DE SESIONES
session_start();

// Control de seguridad: Si no está logueado o no es cliente, fuera
if (!isset($_SESSION['usuario_rol']) || $_SESSION['usuario_rol'] !== 'cliente') {
    header("Location: login.php?msg=Acceso restringido a clientes.");
    exit;
}

// 2. INVOCAR TU CONEXIÓN CENTRALIZADA
include 'bd.php';

$usuario_id = $_SESSION['usuario_id'];
$mensaje_exito = "";
$error = "";

// 3. CONSULTAR LOS DATOS ACTUALES DEL CLIENTE
$stmt = $pdo->prepare("SELECT * FROM usuarios WHERE id = :id");
$stmt->execute([':id' => $usuario_id]);
$usuario = $stmt->fetch();

// ==========================================
// CONSULTAR EL HISTORIAL DE PEDIDOS DEL CLIENTE
// ==========================================
$stmtPed = $pdo->prepare("SELECT id, fecha, estado, total, direccion_envio 
                          FROM pedidos 
                          WHERE usuario_id = :usuario_id 
                          ORDER BY fecha DESC");
$stmtPed->execute([':usuario_id' => $usuario_id]);
$misPedidos = $stmtPed->fetchAll();


// 4. PROCESAR EL FORMULARIO DE EDICIÓN (MÉTODO POST)
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $nombre    = trim($_POST['nombre']);
    $apellido  = trim($_POST['apellido']);
    $movil     = trim($_POST['movil']);
    $direccion = trim($_POST['direccion_entrega']);

    if (empty($nombre)) {
        $error = "El campo Nombre es obligatorio.";
    } else {
        // Ejecutamos la actualización en la Base de Datos
        $sqlUp = "UPDATE usuarios 
                  SET nombre = :nombre, apellido = :apellido, movil = :movil, direccion_entrega = :direccion 
                  WHERE id = :id";

        $stmtUp = $pdo->prepare($sqlUp);
        $resultado = $stmtUp->execute([
            ':nombre'    => $nombre,
            ':apellido'  => $apellido,
            ':movil'     => $movil,
            ':direccion' => $direccion,
            ':id'        => $usuario_id
        ]);

        if ($resultado) {
            $mensaje_exito = "¡Perfil actualizado correctamente!";

            // Actualizamos el nombre en la sesión por si cambió
            $_SESSION['usuario_nombre'] = $nombre;

            // Recargamos la variable usuario para reflejar los cambios en el formulario
            $usuario['nombre'] = $nombre;
            $usuario['apellido'] = $apellido;
            $usuario['movil'] = $movil;
            $usuario['direccion_entrega'] = $direccion;
        } else {
            $error = "Ocurrió un error al intentar guardar los cambios.";
        }
    }
}

?>

<!DOCTYPE html>
<html lang="es">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Mi Perfil - Mi Tienda</title>
    <!-- Reutilizamos tu archivo de estilos principal para que mantenga la misma estética -->
    <link rel="stylesheet" href="./estilos/index.css">
    <!-- Si lo deseas, en el futuro puedes crear un perfil.css independiente -->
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


    <!-- CONTENEDOR PRINCIPAL DEL PERFIL -->
    <div style="max-width: 600px; margin: 40px auto; padding: 20px; background: #fff; border-radius: 8px; box-shadow: 0 4px 6px rgba(0,0,0,0.05); font-family: sans-serif;">

        <h2 style="color: #2c3e50; margin-bottom: 5px;">Mis Datos Personales</h2>
        <p style="color: #7f8c8d; font-size: 0.9rem; margin-bottom: 25px;">Mantén tu información actualizada para asegurar la correcta entrega de tus pedidos.</p>

        <!-- Mensaje de Alerta de Éxito -->
        <?php if ($mensaje_exito !== ""): ?>
            <div style="background: #d4edda; color: #155724; padding: 12px; border-radius: 6px; margin-bottom: 20px; font-size: 0.95rem;">
                <?php echo $mensaje_exito; ?>
            </div>
        <?php endif; ?>

        <!-- Mensaje de Alerta de Error -->
        <?php if ($error !== ""): ?>
            <div style="background: #f8d7da; color: #721c24; padding: 12px; border-radius: 6px; margin-bottom: 20px; font-size: 0.95rem;">
                <?php echo $error; ?>
            </div>
        <?php endif; ?>

        <!-- FORMULARIO DE EDICIÓN -->
        <form action="perfil.php" method="POST" style="display: flex; flex-direction: column; gap: 15px;">

            <!-- El correo electrónico no se puede editar (se usa como identificador único) -->
            <div>
                <label style="display: block; margin-bottom: 5px; color: #34495e; font-weight: bold; font-size: 0.9rem;">Correo Electrónico (No editable):</label>
                <input type="email" style="width: 100%; padding: 10px; border: 1px solid #bdc3c7; border-radius: 6px; background-color: #f5f6fa; color: #7f8c8d; box-sizing: border-box;"
                    value="<?php echo htmlspecialchars($usuario['email']); ?>" disabled>
            </div>

            <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 15px;">
                <div>
                    <label style="display: block; margin-bottom: 5px; color: #34495e; font-weight: bold; font-size: 0.9rem;">Nombre:</label>
                    <input type="text" name="nombre" style="width: 100%; padding: 10px; border: 1px solid #bdc3c7; border-radius: 6px; box-sizing: border-box;"
                        value="<?php echo htmlspecialchars($usuario['nombre']); ?>" required>
                </div>
                <div>
                    <label style="display: block; margin-bottom: 5px; color: #34495e; font-weight: bold; font-size: 0.9rem;">Apellido:</label>
                    <input type="text" name="apellido" style="width: 100%; padding: 10px; border: 1px solid #bdc3c7; border-radius: 6px; box-sizing: border-box;"
                        value="<?php echo htmlspecialchars($usuario['apellido'] ?? ''); ?>">
                </div>
            </div>

            <div>
                <label style="display: block; margin-bottom: 5px; color: #34495e; font-weight: bold; font-size: 0.9rem;">Teléfono Móvil:</label>
                <input type="text" name="movil" style="width: 100%; padding: 10px; border: 1px solid #bdc3c7; border-radius: 6px; box-sizing: border-box;"
                    value="<?php echo htmlspecialchars($usuario['movil'] ?? ''); ?>" placeholder="Ej: 612345678">
            </div>

            <div>
                <label style="display: block; margin-bottom: 5px; color: #34495e; font-weight: bold; font-size: 0.9rem;">Dirección de Entrega:</label>
                <textarea name="direccion_entrega" rows="3" style="width: 100%; padding: 10px; border: 1px solid #bdc3c7; border-radius: 6px; font-family: sans-serif; resize: vertical; box-sizing: border-box;"
                    placeholder="Calle, Número, Piso, Código Postal, Ciudad..."><?php echo htmlspecialchars($usuario['direccion_entrega'] ?? ''); ?></textarea>
            </div>

            <button type="submit" style="background: #2c3e50; color: white; border: none; padding: 12px; font-size: 1rem; font-weight: bold; border-radius: 6px; cursor: pointer; margin-top: 10px; transition: background 0.2s;">
                Guardar Cambios
            </button>

        </form>
    </div>

    <!-- SECCIÓN: HISTORIAL DE PEDIDOS -->
    <div style="margin-top: 40px; border-top: 2px solid #f1f2f6; padding-top: 30px;">
        <h3 style="color: #2c3e50; margin-bottom: 5px;">Mis Pedidos Pasados</h3>
        <p style="color: #7f8c8d; font-size: 0.9rem; margin-bottom: 20px;">Revisa el estado de entrega y los detalles de tus compras anteriores.</p>

        <?php if (empty($misPedidos)): ?>
            <!-- Estado: Sin compras aún -->
            <div style="text-align: center; padding: 25px; background: #f9f9f9; border-radius: 6px; border: 1px dashed #bdc3c7; color: #7f8c8d; font-size: 0.95rem;">
                Aún no has realizado ningún pedido en nuestra tienda. ¡Tu primera compra aparecerá aquí!
            </div>
        <?php else: ?>
            <!-- Estado: Tabla con registros -->
            <table style="width: 100%; border-collapse: collapse; text-align: left; font-size: 0.9rem;">
                <thead>
                    <tr style="border-bottom: 2px solid #ecf0f1; color: #7f8c8d;">
                        <th style="padding: 10px 5px;">Nº Pedido</th>
                        <th style="padding: 10px 5px;">Fecha</th>
                        <th style="padding: 10px 5px; text-align: center;">Estado</th>
                        <th style="padding: 10px 5px; text-align: right;">Total Pagado</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($misPedidos as $pedido):
                        // Asignar colores elegantes dinámicos según el estado del pedido
                        $colorFondo = '#f1f2f6';
                        $colorTexto = '#2c3e50';
                        if ($pedido['estado'] === 'pendiente') {
                            $colorFondo = '#fef9e7';
                            $colorTexto = '#d35400';
                        } elseif ($pedido['estado'] === 'procesado') {
                            $colorFondo = '#ebf5fb';
                            $colorTexto = '#2980b9';
                        } elseif ($pedido['estado'] === 'enviado') {
                            $colorFondo = '#eaf2f8';
                            $colorTexto = '#2471a3';
                        } elseif ($pedido['estado'] === 'entregado') {
                            $colorFondo = '#d4edda';
                            $colorTexto = '#155724';
                        } elseif ($pedido['estado'] === 'cancelado') {
                            $colorFondo = '#f8d7da';
                            $colorTexto = '#721c24';
                        }
                    ?>
                        <tr style="border-bottom: 1px solid #f1f2f6;">
                            <td>
                                <a href="#" class="enlace-ver-pedido" data-id="<?php echo $pedido['id']; ?>" style="color: #3498db; font-weight: bold; text-decoration: underline;">
                                    #<?php echo $pedido['id']; ?>
                                </a>
                            </td>
                            <td style="padding: 12px 5px; color: #7f8c8d;">
                                <?php echo date("d/m/Y H:i", strtotime($pedido['fecha'])); ?>
                            </td>
                            <td style="padding: 12px 5px; text-align: center;">
                                <span style="background: <?php echo $colorFondo; ?>; color: <?php echo $colorTexto; ?>; padding: 4px 10px; border-radius: 20px; font-size: 0.8rem; font-weight: bold; text-transform: uppercase; display: inline-block;">
                                    <?php echo htmlspecialchars($pedido['estado']); ?>
                                </span>
                            </td>
                            <td style="padding: 12px 5px; text-align: right; font-weight: bold; color: #2c3e50;">
                                <?php echo number_format($pedido['total'], 2, ',', '.'); ?> €
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        <?php endif; ?>
    </div>


    <!-- Estructura de la Ventana Emergente (Modal) -->
    <div id="modalPedido" style="display: none; position: fixed; z-index: 9999; left: 0; top: 0; width: 100%; height: 100%; background-color: rgba(0,0,0,0.5); align-items: center; justify-content: center;">
        <div style="background-color: #fff; padding: 25px; border-radius: 8px; width: 90%; max-width: 550px; box-shadow: 0 5px 15px rgba(0,0,0,0.2); position: relative; font-family: sans-serif;">
            <span id="cerrarModal" style="position: absolute; right: 15px; top: 10px; font-size: 1.5rem; cursor: pointer; color: #aaa;" onmouseover="this.style.color='#000'" onmouseout="this.style.color='#aaa'">&times;</span>
            <h3 style="margin-top: 0; color: #2c3e50;" id="modalTitulo">Detalles del Pedido</h3>
            <hr style="border: 0; border-top: 1px solid #eee; margin: 15px 0;">

            <!-- Aquí el JS inyectará las filas de productos dinámicamente -->
            <div id="modalContenido" style="max-height: 350px; overflow-y: auto;"></div>
        </div>
    </div>



    <script src="scripts/perfil.js"></script>

</body>

</html>