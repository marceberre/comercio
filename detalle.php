<?php

session_start();

include 'bd.php'; // Incluimos la conexión a la Base de Datos

// 2. Validar que el ID exista en la URL y sea un número entero
if (!isset($_GET['id']) || !is_numeric($_GET['id'])) {
    die("Error: Producto no válido o no especificado.");
}

$id = intval($_GET['id']);

// 3. Buscar el producto específico de forma segura con una consulta preparada
// ... código anterior de validación de ID ...

$id = intval($_GET['id']);

// Consulta corregida con INNER JOIN para traer el nombre de la categoría
$stmt = $pdo->prepare("SELECT p.*, c.nombre AS nombre_categoria 
                       FROM productos p 
                       INNER JOIN categorias c ON p.categoria_id = c.id 
                       WHERE p.id = :id");
$stmt->execute([':id' => $id]);
$producto = $stmt->fetch();

if (!$producto) {
    die("Error: El producto solicitado no existe.");
}
?>

<!DOCTYPE html>
<html lang="es">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo htmlspecialchars($producto['titulo']); ?></title>
    <link rel="stylesheet" href="./estilos/detalle.css">
</head>

<body>

    <!-- Colocar justo al inicio de <body> en index.php -->
    <nav class="navbar-superior">
        <a href="index.php" class="navbar-marca">🛒 Mi Tienda</a>

        <div class="navbar-menu">
            <a href="index.php" class="navbar-enlace">Inicio</a>

            <?php if (isset($_SESSION['usuario_rol'])): ?>
                <!-- SI EL USUARIO HA INICIADO SESIÓN -->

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



    <div style="max-width: 1000px; margin: 0 auto; padding-bottom: 10px;">
        <!-- El "onclick" simula el botón "Atrás" del propio navegador -->
        <a href="javascript:void(0);" onclick="history.back();" class="volver-btn">← Volver al catálogo</a>
    </div>

    <div class="contenedor-detalle">

        <!-- Vista exclusiva y grande de la Imagen -->
        <div class="columna-imagen">
            <img src="uploads/<?php echo htmlspecialchars($producto['imagen']); ?>" alt="<?php echo htmlspecialchars($producto['titulo']); ?>">
        </div>

        <!-- Detalles del producto -->
        <div class="columna-info">
            <h1><?php echo htmlspecialchars($producto['titulo']); ?></h1>

            <!-- Coloca esto en la columna-info de detalle.php -->
            <span style="font-size: 0.85rem; background: #2c3e50; color: white; padding: 3px 10px; border-radius: 20px; font-weight: bold; display: inline-block; margin-bottom: 15px; text-transform: uppercase;">
                Categoría: <?php echo htmlspecialchars($producto['nombre_categoria']); ?>
            </span>


            <div class="precio"><?php echo number_format($producto['precio'], 2, ',', '.'); ?> €</div>

            <div class="descripcion-titulo">Descripción del producto</div>
            <div class="descripcion">
                <?php echo nl2br(htmlspecialchars($producto['descripcion'])); ?>
            </div>

            <div class="stock-info">
                <?php if ($producto['stock'] > 0): ?>
                    <span class="badge disponible">Unidades disponibles: <?php echo $producto['stock']; ?></span>
                <?php else: ?>
                    <span class="badge agotado">Este producto se encuentra temporalmente agotado</span>
                <?php endif; ?>
            </div>
        </div>

    </div>

</body>

</html>