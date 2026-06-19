<?php
session_start();

include 'bd.php'; // Incluimos la conexión a la Base de Datos


// 2. Obtener lista de categorías únicas reales que existen en la DB para los botones

$stmtCat = $pdo->query("SELECT * FROM categorias ORDER BY nombre ASC");
$listaCategorias = $stmtCat->fetchAll();


// 3. Capturar variables de filtro desde la URL

$buscar = isset($_GET['buscar']) ? trim($_GET['buscar']) : '';
$catFiltrada = isset($_GET['categoria_id']) ? trim($_GET['categoria_id']) : ''; // <-- Debe decir categoria_id



// 4. Construcción Dinámica de la Consulta SQL
// --- REEMPLAZAR EN LA PARTE SUPERIOR DE INDEX.PHP ---

// 1. Configurar cuántos artículos verá el cliente por página (ej: 6 para un grid simétrico de 3 columnas)
$productosPorPagina = 8;

// 2. Capturar la página actual desde la URL
$paginaActual = isset($_GET['pagina']) ? intval($_GET['pagina']) : 1;
if ($paginaActual < 1) {
    $paginaActual = 1;
}

// 3. Montar la consulta base condicional para contar cuántos productos cumplen los filtros actuales
$sqlCount = "SELECT COUNT(*) FROM productos WHERE 1=1";
$paramsCount = [];

if ($buscar !== '') {
    $sqlCount .= " AND titulo LIKE :buscar";
    $paramsCount[':buscar'] = '%' . $buscar . '%';
}
if ($catFiltrada !== '') {
    $sqlCount .= " AND categoria_id = :categoria_id";
    $paramsCount[':categoria_id'] = $catFiltrada;
}

// Ejecutamos el conteo filtrado
$stmtCount = $pdo->prepare($sqlCount);
$stmtCount->execute($paramsCount);
$totalProductosFiltrados = $stmtCount->fetchColumn();

// Calcular el total de páginas necesarias basándonos solo en los resultados filtrados
$totalPaginas = ceil($totalProductosFiltrados / $productosPorPagina);

// Si el usuario excede las páginas reales, lo redirigimos a la última disponible
if ($paginaActual > $totalPaginas && $totalPaginas > 0) {
    $paginaActual = $totalPaginas;
}

// 4. Calcular el desplazamiento de filas para MySQL
$offset = ($paginaActual - 1) * $productosPorPagina;


// 5. Consulta Dinámica Final para extraer los productos de la página actual (INNER JOIN)
$sql = "SELECT p.*, c.nombre AS nombre_categoria 
        FROM productos p 
        INNER JOIN categorias c ON p.categoria_id = c.id 
        WHERE 1=1";
$params = [];

if ($buscar !== '') {
    $sql .= " AND p.titulo LIKE :buscar";
    $params[':buscar'] = '%' . $buscar . '%';
}
if ($catFiltrada !== '') {
    $sql .= " AND p.categoria_id = :categoria_id";
    $params[':categoria_id'] = $catFiltrada;
}

$sql .= " ORDER BY p.id DESC LIMIT :limite OFFSET :offset";

// Preparamos y enlazamos de manera segura los parámetros enteros
$stmt = $pdo->prepare($sql);

foreach ($params as $key => $val) {
    $stmt->bindValue($key, $val);
}
$stmt->bindValue(':limite', $productosPorPagina, PDO::PARAM_INT);
$stmt->bindValue(':offset', $offset, PDO::PARAM_INT);
$stmt->execute();

$productos = $stmt->fetchAll();

?>

<!DOCTYPE html>
<html lang="es">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Catálogo Avanzado</title>
    <link rel="stylesheet" href="./estilos/index.css">
</head>

<body>


    <!-- Colocar justo al inicio de <body> en index.php -->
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





    <h1>Nuestro Catálogo</h1>

    <div class="seccion-filtros">
        <!-- Formulario Unificado usando el Método GET -->
        <form action="index.php" method="GET" class="formulario-filtros">

            <!-- Cuadro de texto para buscar -->
            <div class="grupo-input-buscar">
                <input type="text" name="buscar" class="input-busqueda" placeholder="Buscar por título..." value="<?php echo htmlspecialchars($buscar); ?>">

                <!-- La X interna limpia el input manteniendo la categoría seleccionada en el combo -->
                <?php if ($buscar !== ''): ?>
                    <a href="index.php?categoria_id=<?php echo urlencode($catFiltrada); ?>" class="btn-X-interna" title="Limpiar búsqueda">✕</a>
                <?php endif; ?>
            </div>

            <!-- NUEVO COMBO DESPLEGABLE DE CATEGORÍAS -->
            <select name="categoria_id" class="select-categoria">
                <!-- Opción estática para "Todas" las categorías -->
                <option value="" <?php echo $catFiltrada === '' ? 'selected' : ''; ?>>Todas las categorías</option>

                <?php foreach ($listaCategorias as $cat): ?>
                    <option value="<?php echo $cat['id']; ?>" <?php echo $catFiltrada == $cat['id'] ? 'selected' : ''; ?>>
                        <?php echo htmlspecialchars($cat['nombre']); ?>
                    </option>
                <?php endforeach; ?>
            </select>

            <!-- Un solo botón para mandar ambos filtros juntos -->
            <button type="submit" class="btn-buscar">Filtrar</button>

            <!-- Botón de limpieza global (solo aparece si hay algún filtro activo) -->
            <?php if ($buscar !== '' || $catFiltrada !== ''): ?>
                <a href="index.php" class="btn-limpiar-todo">Limpiar Todo</a>
            <?php endif; ?>
        </form>
    </div>


    <!-- Muestra de Tarjetas -->
    <!-- Muestra de Tarjetas Compactas -->
    <div class="grid-productos" style="display: grid; grid-template-columns: repeat(auto-fill, minmax(200px, 1fr)); gap: 15px; padding: 15px;">
        <?php if (count($productos) > 0): ?>
            <?php foreach ($productos as $producto): ?>

                <div class="tarjeta-producto" style="position: relative; display: flex; flex-direction: column; justify-content: space-between; background: #fff; border-radius: 8px; box-shadow: 0 2px 5px rgba(0,0,0,0.05); overflow: hidden;">

                    <!-- Enlace envolvente solo para la parte visual superior e informativa -->
                    <a href="detalle.php?id=<?php echo $producto['id']; ?>" class="enlace-tarjeta" style="text-decoration: none; color: inherit; display: block;">

                        <span class="badge-categoria" style="font-size: 0.75rem; padding: 3px 8px;">
                            <?php echo htmlspecialchars($producto['nombre_categoria']); ?>
                        </span>

                        <!-- Contenedor de imagen súper compacto y recortado proporcionalmente -->
                        <!-- Contenedor con la altura ideal y ajuste sin recortes -->
                        <div class="contenedor-imagen" style="height: 160px !important; overflow: hidden; display: flex; align-items: center; justify-content: center; background: #fff; width: 100%; padding: 10px; box-sizing: border-box;">
                            <img src="uploads/<?php echo htmlspecialchars($producto['imagen']); ?>" alt="<?php echo htmlspecialchars($producto['titulo']); ?>" style="max-width: 100%; max-height: 100%; object-fit: contain;">
                        </div>

                        <!-- Bajamos el padding interno de 15px a 10px -->
                        <div class="contenido-tarjeta" style="padding: 10px;">
                            <!-- Reducimos el tamaño de fuente del título -->
                            <h2 class="titulo-producto" style="font-size: 0.95rem; margin: 0 0 5px 0; font-weight: bold; line-height: 1.2; color: #2c3e50; white-space: nowrap; overflow: hidden; text-overflow: ellipsis;">
                                <?php echo htmlspecialchars($producto['titulo']); ?>
                            </h2>

                            <!-- Recorte más estricto (60 letras) para que la tarjeta sea más chata -->
                            <p class="descripcion-producto" style="font-size: 0.8rem; color: #7f8c8d; margin: 0 0 10px 0; line-height: 1.3; min-height: 32px;">
                                <?php
                                $textoOriginal = htmlspecialchars($producto['descripcion']);
                                if (strlen($textoOriginal) > 60) {
                                    echo nl2br(substr($textoOriginal, 0, 60)) . '...';
                                } else {
                                    echo nl2br($textoOriginal);
                                }
                                ?>
                            </p>

                            <!-- Área financiera más pequeña y junta -->
                            <div class="info-financiera" style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 5px;">
                                <span class="precio-producto" style="font-weight: bold; font-size: 1.05rem; color: #2c3e50;"><?php echo number_format($producto['precio'], 2, ',', '.'); ?> €</span>
                                <?php if ($producto['stock'] > 0): ?>
                                    <span class="stock-etiqueta con-stock" style="font-size: 0.75rem;">Stock: <?php echo $producto['stock']; ?></span>
                                <?php else: ?>
                                    <span class="stock-etiqueta sin-stock" style="color: #e74c3c; font-size: 0.75rem;">Agotado</span>
                                <?php endif; ?>
                            </div>
                        </div>
                    </a>

                    <!-- BOTÓN DE ACCIÓN DEL CARRITO COMPACTADO -->
                    <div style="padding: 0 10px 10px 10px;">
                        <?php if ($producto['stock'] > 0): ?>
                            <form action="carrito_acciones.php" method="POST" style="margin: 0;">
                                <input type="hidden" name="accion" value="agregar">
                                <input type="hidden" name="id_producto" value="<?php echo $producto['id']; ?>">
                                <button type="submit" class="btn-agregar-carrito" style="width: 100%; background: #2ecc71; color: white; border: none; padding: 8px; border-radius: 50px; font-size: 0.85rem; font-weight: bold; cursor: pointer; transition: background 0.2s;">
                                    🛒 Comprar
                                </button>
                            </form>
                        <?php else: ?>
                            <button class="btn-agregar-carrito" style="width: 100%; background: #b2bec3; color: white; border: none; padding: 8px; border-radius: 50px; font-size: 0.85rem; font-weight: bold; cursor: not-allowed;" disabled>
                                Agotado
                            </button>
                        <?php endif; ?>
                    </div>

                </div>

            <?php endforeach; ?>
        <?php else: ?>
            <p class="sin-productos">No se encontraron productos con los filtros aplicados.</p>
        <?php endif; ?>
    </div>


    <!-- NUEVA BARRA DE PAGINACIÓN PARA CLIENTES -->
    <?php if ($totalPaginas > 1): ?>
        <div class="paginacion-publica">

            <!-- Botón Anterior -->
            <?php if ($paginaActual > 1): ?>
                <?php
                $queryArgs = $_GET;
                $queryArgs['pagina'] = $paginaActual - 1;
                ?>
                <a href="index.php?<?php echo http_build_query($queryArgs); ?>" class="btn-pag-pub">« Anterior</a>
            <?php endif; ?>

            <!-- Números de páginas intermedias -->
            <?php for ($i = 1; $i <= $totalPaginas; $i++): ?>
                <?php
                $queryArgs = $_GET;
                $queryArgs['pagina'] = $i;
                ?>
                <a href="index.php?<?php echo http_build_query($queryArgs); ?>" class="btn-pag-pub <?php echo $i === $paginaActual ? 'activa' : ''; ?>">
                    <?php echo $i; ?>
                </a>
            <?php endfor; ?>

            <!-- Botón Siguiente -->
            <?php if ($paginaActual < $totalPaginas): ?>
                <?php
                $queryArgs = $_GET;
                $queryArgs['pagina'] = $paginaActual + 1;
                ?>
                <a href="index.php?<?php echo http_build_query($queryArgs); ?>" class="btn-pag-pub">Siguiente »</a>
            <?php endif; ?>

        </div>
    <?php endif; ?>


    <script src="./scripts/index.js"></script>

</body>

</html>