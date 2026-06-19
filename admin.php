<?php

session_start();

// 2. CANDADO DE SEGURIDAD: CONTROL DE ACCESO INTEGRADO
// Comprobamos si NO existe la variable de rol, o si el rol NO es estrictamente 'admin'
if (!isset($_SESSION['usuario_rol']) || $_SESSION['usuario_rol'] !== 'admin') {

    // Si se cumple la condición, preparamos un mensaje de aviso
    $mensaje_bloqueo = "Acceso denegado. Se requieren permisos de administrador.";

    // Expulsamos al intruso redirigiéndolo a la página de login con el mensaje de error
    header("Location: login.php?msg=" . urlencode($mensaje_bloqueo));
    exit; // Detiene por completo la ejecución del código restante por seguridad
}
// Conexión a la Base de Datos

include 'bd.php'; // Incluimos la conexión a la Base de Datos

// Inicializar la variable de mensajes para las notificaciones del dashboard
$mensaje = "";

// Capturar mensajes de éxito provenientes de las redirecciones URL
if (isset($_GET['msg'])) {
    $mensaje = $_GET['msg'];
}

// Definir en qué pestaña/vista nos encontramos (por defecto carga 'productos')
$vista = isset($_GET['vista']) ? $_GET['vista'] : 'productos';


// 2. CONTROLADOR DE ACCIONES (MÉTODO POST) - ALTAS Y ACTUALIZACIONES
if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    // ACCIÓN A: CREAR NUEVA CATEGORÍA
    if (isset($_POST['accion']) && $_POST['accion'] === 'nueva_categoria') {
        $nombreCat = trim($_POST['nombre_categoria']);
        if ($nombreCat !== '') {
            $stmt = $pdo->prepare("INSERT INTO categorias (nombre) VALUES (:nombre)");
            $stmt->execute([':nombre' => $nombreCat]);
            $mensaje = "Categoría creada con éxito.";
        }
    }

    // ACCIÓN B: ACTUALIZAR/EDITAR CATEGORÍA EXISTENTE
    if (isset($_POST['accion']) && $_POST['accion'] === 'editar_categoria_confirmada') {
        $idCat = intval($_POST['id_categoria']);
        $nombreCat = trim($_POST['nombre_categoria']);

        if ($nombreCat !== '') {
            $stmtUp = $pdo->prepare("UPDATE categorias SET nombre = :nombre WHERE id = :id");
            $stmtUp->execute([':nombre' => $nombreCat, ':id' => $idCat]);
            $mensaje = "Categoría actualizada con éxito.";
            header("Location: admin.php?vista=categorias&msg=" . urlencode($mensaje));
            exit;
        }
    }

    // ACCIÓN C: EDITAR PRODUCTO CONFIRMADO
    if (isset($_POST['accion']) && $_POST['accion'] === 'editar_producto_confirmado') {
        $idProd       = intval($_POST['id_producto']);
        $titulo       = trim($_POST['titulo']);
        $descripcion  = trim($_POST['descripcion']);
        $categoria_id = intval($_POST['categoria_id']);
        $precio       = floatval($_POST['precio']);
        $stock        = intval($_POST['stock']);

        $imagenFinal = $_POST['imagen_actual'];
        $archivo     = $_FILES['imagen'];

        if ($archivo['error'] === UPLOAD_ERR_OK) {
            $ext = strtolower(pathinfo($archivo['name'], PATHINFO_EXTENSION));
            if ($ext === 'jpg' || $ext === 'jpeg' || $ext === 'webp') {
                $carpetaDestino = 'uploads/';
                $nuevoNombreImagen = uniqid() . '.' . $ext;

                if (move_uploaded_file($archivo['tmp_name'], $carpetaDestino . $nuevoNombreImagen)) {
                    // Borramos la imagen antigua para liberar almacenamiento físico en el servidor
                    $rutaFotoVieja = $carpetaDestino . $_POST['imagen_actual'];
                    if (file_exists($rutaFotoVieja)) {
                        unlink($rutaFotoVieja);
                    }
                    $imagenFinal = $nuevoNombreImagen;
                }
            }
        }

        $sqlUp = "UPDATE productos SET titulo = :titulo, descripcion = :descripcion, categoria_id = :categoria_id, precio = :precio, stock = :stock, imagen = :imagen WHERE id = :id";
        $stmtUp = $pdo->prepare($sqlUp);
        $stmtUp->execute([
            ':titulo'       => $titulo,
            ':descripcion'  => $descripcion,
            ':categoria_id' => $categoria_id,
            ':precio'       => $precio,
            ':stock'        => $stock,
            ':imagen'       => $imagenFinal,
            ':id'           => $idProd
        ]);

        $mensaje = "Producto actualizado con éxito.";
        header("Location: admin.php?vista=productos&msg=" . urlencode($mensaje));
        exit;
    }

    // ACCIÓN D: CREAR NUEVO PRODUCTO
    // ACCIÓN D: CREAR NUEVO PRODUCTO (REEMPLAZA ESTE BLOQUE)
    if (isset($_POST['accion']) && $_POST['accion'] === 'nuevo_producto') {
        $titulo       = trim($_POST['titulo']);
        $descripcion  = trim($_POST['descripcion']);
        $categoria_id = intval($_POST['categoria_id']);
        $precio       = floatval($_POST['precio']);
        $stock        = intval($_POST['stock']);

        $archivo = $_FILES['imagen'];
        if ($archivo['error'] === UPLOAD_ERR_OK) {
            $ext = strtolower(pathinfo($archivo['name'], PATHINFO_EXTENSION));
            if ($ext === 'jpg' || $ext === 'jpeg') {
                $carpetaDestino = 'uploads/';
                $nuevoNombreImagen = uniqid() . '.' . $ext;

                if (move_uploaded_file($archivo['tmp_name'], $carpetaDestino . $nuevoNombreImagen)) {
                    $sql = "INSERT INTO productos (titulo, descripcion, categoria_id, precio, stock, imagen) 
                            VALUES (:titulo, :descripcion, :categoria_id, :precio, :stock, :imagen)";
                    $stmt = $pdo->prepare($sql);
                    $stmt->execute([
                        ':titulo'       => $titulo,
                        ':descripcion'  => $descripcion,
                        ':categoria_id' => $categoria_id,
                        ':precio'       => $precio,
                        ':stock'        => $stock,
                        ':imagen'       => $nuevoNombreImagen
                    ]);

                    $mensaje = "Producto guardado con éxito.";

                    // --- ESTAS DOS LÍNEAS SOLUCIONAN EL ERROR DE RAÍZ ---
                    header("Location: admin.php?vista=productos&msg=" . urlencode($mensaje));
                    exit;
                }
            } else {
                $mensaje = "Error: Solo se permiten imágenes JPG.";
            }
        }
    }
}


// 3. CONTROLADOR DE ELIMINACIONES (MÉTODO GET) - BAJAS
// BORRAR PRODUCTO
// BORRAR PRODUCTO PROTEGIDO
if (isset($_GET['eliminar_producto'])) {
    $idProd = intval($_GET['eliminar_producto']);

    // Primero verificamos la imagen para no dejar archivos huérfanos
    $stmtImg = $pdo->prepare("SELECT imagen FROM productos WHERE id = :id");
    $stmtImg->execute([':id' => $idProd]);
    $prod = $stmtImg->fetch();

    if ($prod) {
        try {
            // Intentamos borrar el producto de la base de datos
            $stmtDel = $pdo->prepare("DELETE FROM productos WHERE id = :id");
            $stmtDel->execute([':id' => $idProd]);

            // SI SE BORRA CON ÉXITO: Eliminamos la foto física del servidor
            $rutaFoto = 'uploads/' . $prod['imagen'];
            if (file_exists($rutaFoto)) {
                unlink($rutaFoto);
            }
            $mensaje = "Producto eliminado por completo del catálogo.";
        } catch (PDOException $e) {
            // SI COINCIDE CON UN PEDIDO REAL: Capturamos el error de forma controlada
            $mensaje = "Error de seguridad: No puedes eliminar este producto porque forma parte del historial de pedidos de un cliente. Si ya no te queda stock, te sugerimos editarlo y poner su stock en 0.";
        }
    }
}

// BORRAR CATEGORÍA
if (isset($_GET['eliminar_categoria'])) {
    $idCat = intval($_GET['eliminar_categoria']);
    try {
        $stmtDel = $pdo->prepare("DELETE FROM categorias WHERE id = :id");
        $stmtDel->execute([':id' => $idCat]);
        $mensaje = "Categoría eliminada con éxito.";
    } catch (PDOException $e) {
        $mensaje = "Error de seguridad: No puedes borrar una categoría vinculada a productos en venta.";
    }
}

// ==========================================
// CONTROLADOR PARA ELIMINAR PEDIDOS CANCELADOS (MÉTODO GET)
// ==========================================
if (isset($_GET['eliminar_pedido'])) {
    $idPedidoDel = intval($_GET['eliminar_pedido']);

    // 1. Verificamos que el pedido exista y esté estrictamente en estado 'cancelado'
    $stmtCheckPed = $pdo->prepare("SELECT estado FROM pedidos WHERE id = :id");
    $stmtCheckPed->execute([':id' => $idPedidoDel]);
    $pedDel = $stmtCheckPed->fetch();

    if ($pedDel) {
        if ($pedDel['estado'] === 'cancelado') {
            try {
                // Al borrar el pedido, gracias al ON DELETE CASCADE que pusimos al inicio, 
                // se borrarán automáticamente sus líneas de la tabla pedido_detalles.
                $stmtDelPed = $pdo->prepare("DELETE FROM pedidos WHERE id = :id");
                $stmtDelPed->execute([':id' => $idPedidoDel]);

                $mensaje = "Pedido #$idPedidoDel eliminado por completo del historial.";
                header("Location: admin.php?vista=pedidos&msg=" . urlencode($mensaje));
                exit;
            } catch (PDOException $e) {
                $mensaje = "Error al intentar eliminar el pedido de la base de datos.";
            }
        } else {
            $mensaje = "Error de seguridad: Solo se permite eliminar pedidos cuyo estado sea CANCELADO.";
        }
    }
}

// 4. DETECTAR SOLICITUDES DE EDICIÓN EN LA BARRA DE DIRECCIONES (MÉTODO GET)
// CARGAR PRODUCTO PARA EDITAR
$productoEditar = null;
if (isset($_GET['editar_producto'])) {
    $idEdit = intval($_GET['editar_producto']);
    $stmtEd = $pdo->prepare("SELECT * FROM productos WHERE id = :id");
    $stmtEd->execute([':id' => $idEdit]);
    $productoEditar = $stmtEd->fetch();
}

// CARGAR CATEGORÍA PARA EDITAR
$categoriaEditar = null;
if (isset($_GET['editar_categoria'])) {
    $idEditCat = intval($_GET['editar_categoria']);
    $stmtEdCat = $pdo->prepare("SELECT * FROM categorias WHERE id = :id");
    $stmtEdCat->execute([':id' => $idEditCat]);
    $categoriaEditar = $stmtEdCat->fetch();
}


// 5. CONSULTAR LOS LISTADOS GENERALES DE CONTROL PARA RENDERIZAR LAS TABLAS
// --- REEMPLAZAR LA CONSULTA DE PRODUCTOS POR ESTA LÓGICA DE PAGINACIÓN ---

// 1. Definir cuántos productos queremos mostrar por página
$productosPorPagina = 5;

// 2. Obtener el número de página actual desde la URL (si no viene, por defecto es la 1)
$paginaActual = isset($_GET['pagina']) ? intval($_GET['pagina']) : 1;
if ($paginaActual < 1) {
    $paginaActual = 1;
}

// 3. Contar el total de productos en la base de datos para saber cuántas páginas habrá
$totalProductosQuery = $pdo->query("SELECT COUNT(*) FROM productos")->fetchColumn();
$totalPaginas = ceil($totalProductosQuery / $productosPorPagina);

// Si el usuario pone una página mayor a las existentes, lo mandamos a la última
if ($paginaActual > $totalPaginas && $totalPaginas > 0) {
    $paginaActual = $totalPaginas;
}

// 4. Calcular desde qué número de registro debe empezar a leer MySQL
// Ejemplo: Página 1 empieza en 0. Página 2 empieza en 5.
$offset = ($paginaActual - 1) * $productosPorPagina;

// 5. Consulta SQL con cláusula LIMIT y OFFSET (Crucial para paginar)
$sqlProd = "SELECT p.*, c.nombre AS nombre_categoria 
            FROM productos p 
            INNER JOIN categorias c ON p.categoria_id = c.id 
            ORDER BY p.id DESC 
            LIMIT :limite OFFSET :offset";

$stmtProd = $pdo->prepare($sqlProd);
// Forzamos que los parámetros se traten como números enteros (PDO::PARAM_INT)
$stmtProd->bindValue(':limite', $productosPorPagina, PDO::PARAM_INT);
$stmtProd->bindValue(':offset', $offset, PDO::PARAM_INT);
$stmtProd->execute();

$productos = $stmtProd->fetchAll();
// --- REVISA QUE ESTO ESTÉ JUSTO DEBAJO DE LAS CONSULTAS DE PAGINACIÓN ---

// Volver a consultar las categorías ordenadas alfabéticamente para rellenar el formulario select
$categorias = $pdo->query("SELECT * FROM categorias ORDER BY nombre ASC")->fetchAll();


// (Nota: Mantén tu consulta de $categorias tal como la tenías abajo de esto)
// --- COLOCAR AL FINAL DEL PHP GENERAL (Justo antes de ) ---

// 1. Contar cuántos productos diferentes existen en la base de datos
$totalProductos = $pdo->query("SELECT COUNT(*) FROM productos")->fetchColumn();

// 2. Sumar el stock total acumulado de todas las unidades del almacén
$totalStock = $pdo->query("SELECT SUM(stock) FROM productos")->fetchColumn();
// Si la base de datos está vacía, el resultado es NULL; lo convertimos a 0 de forma segura
$totalStock = $totalStock ? $totalStock : 0;

// 3. Contar cuántas categorías tienes creadas
$totalCategorias = $pdo->query("SELECT COUNT(*) FROM categorias")->fetchColumn();


// ==========================================
// 5. LÓGICA DE PAGINACIÓN Y CARGA PARA CLIENTES
// ==========================================
$clientes = [];
$totalPaginasClientes = 1;
$paginaActualClientes = 1;

if ($vista === 'clientes') {
    // Configurar cuántos clientes ver por página
    $clientesPorPagina = 10;

    // Capturar la página actual desde la URL
    $paginaActualClientes = isset($_GET['pagina']) ? intval($_GET['pagina']) : 1;
    if ($paginaActualClientes < 1) {
        $paginaActualClientes = 1;
    }

    // Contar cuántos usuarios tienen el rol 'cliente'
    $stmtCountCli = $pdo->query("SELECT COUNT(*) FROM usuarios WHERE rol = 'cliente'");
    $totalClientes = $stmtCountCli->fetchColumn();

    // Calcular el total de páginas necesarias
    $totalPaginasClientes = ceil($totalClientes / $clientesPorPagina);

    // Ajustar si el usuario excede la página real
    if ($paginaActualClientes > $totalPaginasClientes && $totalPaginasClientes > 0) {
        $paginaActualClientes = $totalPaginasClientes;
    }

    // Calcular el desplazamiento (offset)
    $offsetClientes = ($paginaActualClientes - 1) * $clientesPorPagina;

    // Extraer los clientes de la página actual ordenados por fecha de registro
    $sqlCli = "SELECT id, nombre, apellido, email, movil, direccion_entrega, creado_en 
               FROM usuarios 
               WHERE rol = 'cliente' 
               ORDER BY id DESC 
               LIMIT :limite OFFSET :offset";

    $stmtCli = $pdo->prepare($sqlCli);
    $stmtCli->bindValue(':limite', $clientesPorPagina, PDO::PARAM_INT);
    $stmtCli->bindValue(':offset', $offsetClientes, PDO::PARAM_INT);
    $stmtCli->execute();

    $clientes = $stmtCli->fetchAll();
}

// Contar la cantidad total de clientes registrados
$totalClientesReg = $pdo->query("SELECT COUNT(*) FROM usuarios WHERE rol = 'cliente'")->fetchColumn();

// ==========================================
// 6. CONTROLADOR DE ACCIONES PARA PEDIDOS (MÉTODO POST)
// ==========================================
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['accion']) && $_POST['accion'] === 'cambiar_estado_pedido') {
    $idPedido = intval($_POST['id_pedido']);
    $nuevoEstado = trim($_POST['nuevo_estado']);

    // Lista de estados válidos para mayor seguridad
    $estadosValidos = ['pendiente', 'procesado', 'enviado', 'entregado', 'cancelado'];

    if ($idPedido > 0 && in_array($nuevoEstado, $estadosValidos)) {

        $stmtStatus = $pdo->prepare("UPDATE pedidos SET estado = :estado WHERE id = :id");
        $stmtStatus->execute([':estado' => $nuevoEstado, ':id' => $idPedido]);
        $mensaje = "Estado del pedido #$idPedido actualizado a " . strtoupper($nuevoEstado) . ".";

        // Redirección limpia para evitar reenvíos de formulario
        header("Location: admin.php?vista=pedidos&msg=" . urlencode($mensaje));
        exit;
    }
}

// ==========================================
// 7. LÓGICA DE PAGINACIÓN Y CARGA DE PEDIDOS
// ==========================================
$pedidosAdmin = [];
$totalPaginasPedidos = 1;
$paginaActualPedidos = 1;

if ($vista === 'pedidos') {
    $pedidosPorPagina = 10;

    $paginaActualPedidos = isset($_GET['pagina']) ? intval($_GET['pagina']) : 1;
    if ($paginaActualPedidos < 1) {
        $paginaActualPedidos = 1;
    }

    // Contar cuántos pedidos totales existen
    $totalPedidosCount = $pdo->query("SELECT COUNT(*) FROM pedidos")->fetchColumn();
    $totalPaginasPedidos = ceil($totalPedidosCount / $pedidosPorPagina);

    if ($paginaActualPedidos > $totalPaginasPedidos && $totalPaginasPedidos > 0) {
        $paginaActualPedidos = $totalPaginasPedidos;
    }

    $offsetPedidos = ($paginaActualPedidos - 1) * $pedidosPorPagina;

    // Consulta avanzada: Traemos el pedido junto con el nombre del cliente que lo hizo
    $sqlPedAdmin = "SELECT p.*, u.nombre, u.apellido, u.email 
                    FROM pedidos p 
                    INNER JOIN usuarios u ON p.usuario_id = u.id 
                    ORDER BY p.fecha DESC 
                    LIMIT :limite OFFSET :offset";

    $stmtPedAdmin = $pdo->prepare($sqlPedAdmin);
    $stmtPedAdmin->bindValue(':limite', $pedidosPorPagina, PDO::PARAM_INT);
    $stmtPedAdmin->bindValue(':offset', $offsetPedidos, PDO::PARAM_INT);
    $stmtPedAdmin->execute();

    $pedidosAdmin = $stmtPedAdmin->fetchAll();
}


// Contar la cantidad de pedidos que están en estado pendiente
$totalPedidosPendientes = $pdo->query("SELECT COUNT(*) FROM pedidos WHERE estado = 'pendiente'")->fetchColumn();


?>

<!DOCTYPE html>
<html lang="es">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Panel de Administración - Dashboard</title>

    <link rel="stylesheet" href="./estilos/admin.css">
</head>

<body>

    <!-- MENÚ LATERAL (SIDEBAR) -->
    <div class="sidebar">
        <h2>Dashboard Admin</h2>
        <a href="admin.php?vista=productos" class="<?php echo $vista === 'productos' ? 'activo' : ''; ?>">📦 Productos</a>
        <a href="admin.php?vista=categorias" class="<?php echo $vista === 'categorias' ? 'activo' : ''; ?>">🏷️ Categorías</a>
        <a href="admin.php?vista=clientes" class="<?php echo $vista === 'clientes' ? 'activo' : ''; ?>">👥 Clientes</a>
        <!-- NUEVA OPCIÓN DE PEDIDOS -->
        <a href="admin.php?vista=pedidos" class="<?php echo $vista === 'pedidos' ? 'activo' : ''; ?>">📋 Pedidos</a>

        <a href="logout.php" style="color: #ff7675; border-left-color: transparent;">❌ Cerrar Sesión</a>
        <a href="index.php" class="btn-web" target="_blank">👁️ Ver Sitio Web</a>
    </div>



    <!-- SECCIÓN CENTRAL DE CONTENIDOS -->
    <div class="contenido">

        <!-- Colocar justo al inicio de <div class="contenido"> -->

        <div class="barra-estadisticas" style="display: grid; grid-template-columns: repeat(auto-fit, minmax(220px, 1fr)); gap: 20px;">
            <!-- Tarjeta 1: Total de productos -->
            <div class="tarjeta-estadistica">
                <div class="icono-est">📦</div>
                <div class="info-est">
                    <h4>Productos Diferentes</h4>
                    <p><?php echo $totalProductos; ?></p>
                </div>
            </div>

            <!-- Tarjeta 2: Unidades en almacén -->
            <div class="tarjeta-estadistica stock">
                <div class="icono-est">📊</div>
                <div class="info-est">
                    <h4>Total Unidades Stock</h4>
                    <p><?php echo number_format($totalStock, 0, ',', '.'); ?></p>
                </div>
            </div>

            <!-- Tarjeta 3: Categorías totales -->
            <!-- <div class="tarjeta-estadistica categorias">
                <div class="icono-est">🏷️</div>
                <div class="info-est">
                    <h4>Categorías Creadas</h4>
                    <p><?php echo $totalCategorias; ?></p>
                </div>
            </div> -->

            <!-- Tarjeta 4: Clientes Totales (Nueva) -->
            <div class="tarjeta-estadistica clientes" style="border-top: 4px solid #9b59b6;">
                <div class="icono-est" style="background: rgba(155, 89, 182, 0.1); color: #9b59b6; padding: 10px; border-radius: 50%; font-size: 1.5rem; width: 40px; height: 40px; display: flex; align-items: center; justify-content: center;">👥</div>
                <div class="info-est" style="margin-left: 15px;">
                    <h4 style="font-size: 0.85rem; color: #7f8c8d; text-transform: uppercase; margin: 0; font-weight: 600; letter-spacing: 0.5px;">Clientes Totales</h4>
                    <p style="font-size: 1.6rem; font-weight: bold; color: #2c3e50; margin: 5px 0 0 0;"><?php echo $totalClientesReg; ?></p>
                </div>
            </div>

            <!-- Tarjeta 5: Pedidos Pendientes (Nueva) -->
            <div class="tarjeta-estadistica pendientes" style="border-top: 4px solid #e67e22;">
                <div class="icono-est" style="background: rgba(230, 126, 34, 0.1); color: #e67e22; padding: 10px; border-radius: 50%; font-size: 1.5rem; width: 40px; height: 40px; display: flex; align-items: center; justify-content: center;">⏳</div>
                <div class="info-est" style="margin-left: 15px;">
                    <h4 style="font-size: 0.85rem; color: #7f8c8d; text-transform: uppercase; margin: 0; font-weight: 600; letter-spacing: 0.5px;">Pedidos Pendientes</h4>
                    <p style="font-size: 1.6rem; font-weight: bold; color: #2c3e50; margin: 5px 0 0 0;"><?php echo $totalPedidosPendientes; ?></p>
                </div>
            </div>
        </div>



        <!-- Notificaciones Dinámicas -->
        <?php if (isset($mensaje) && $mensaje !== ""): ?>
            <div class="notificacion"><?php echo $mensaje; ?></div>
        <?php endif; ?>

        <!-- VISTA: CRUDS DE PRODUCTOS -->
        <?php if ($vista === 'productos'): ?>
            <div class="panel-grid">

                <!-- Formulario Inteligente (Añadir / Editar Producto) -->
                <div class="tarjeta-admin">
                    <h3><?php echo $productoEditar ? 'Editar Producto #' . $productoEditar['id'] : 'Nuevo Producto'; ?></h3>
                    <form action="admin.php?vista=productos" method="POST" enctype="multipart/form-data">
                        <input type="hidden" name="accion" value="<?php echo $productoEditar ? 'editar_producto_confirmado' : 'nuevo_producto'; ?>">

                        <?php if ($productoEditar): ?>
                            <input type="hidden" name="id_producto" value="<?php echo $productoEditar['id']; ?>">
                            <input type="hidden" name="imagen_actual" value="<?php echo $productoEditar['imagen']; ?>">
                        <?php endif; ?>

                        <label>Título del Producto:</label>
                        <input type="text" name="titulo" required value="<?php echo $productoEditar ? htmlspecialchars($productoEditar['titulo']) : ''; ?>">

                        <label>Descripción:</label>
                        <textarea name="descripcion" rows="3" required><?php echo $productoEditar ? htmlspecialchars($productoEditar['descripcion']) : ''; ?></textarea>

                        <label>Categoría:</label>
                        <select name="categoria_id" required>
                            <option value="">-- Seleccionar --</option>
                            <?php foreach ($categorias as $cat): ?>
                                <option value="<?php echo $cat['id']; ?>" <?php echo ($productoEditar && $productoEditar['categoria_id'] == $cat['id']) ? 'selected' : ''; ?>>
                                    <?php echo htmlspecialchars($cat['nombre']); ?>
                                </option>
                            <?php endforeach; ?>
                        </select>

                        <label>Precio (€):</label>
                        <!-- Agregamos class="form-control" -->
                        <input type="number" step="0.01" name="precio" class="form-control" required value="<?php echo $productoEditar ? $productoEditar['precio'] : ''; ?>">

                        <label>Stock en Almacén:</label>
                        <!-- Agregamos class="form-control" -->
                        <input type="number" name="stock" class="form-control" required value="<?php echo $productoEditar ? $productoEditar['stock'] : ''; ?>">

                        <label>Imagen (JPG) <?php echo $productoEditar ? '<span>(Opcional para mantener actual)</span>' : ''; ?>:</label>
                        <!-- Agregamos class="form-control" -->
                        <input type="file" name="imagen" accept=".jpg, .jpeg, .webp" class="form-control" <?php echo $productoEditar ? '' : 'required'; ?>>

                        <!-- Agregamos class="btn-submit" para el botón -->
                        <button type="submit" class="btn-submit" style="background-color: <?php echo $productoEditar ? '#e67e22' : '#3498db'; ?>;">
                            <?php echo $productoEditar ? 'Actualizar Cambios' : 'Guardar Producto'; ?>
                        </button>

                        <?php if ($productoEditar): ?>
                            <a href="admin.php?vista=productos">Cancelar Edición</a>
                        <?php endif; ?>
                    </form>
                </div>

                <!-- Tabla de Listado e Inventario de Productos -->
                <div class="tarjeta-admin">
                    <h3>Inventario Actual</h3>
                    <table>
                        <thead>
                            <tr>
                                <th>Imagen</th>
                                <th>Título / Categoría</th>
                                <th>Precio</th>
                                <th>Stock</th>
                                <th>Acciones</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($productos as $producto): ?>
                                <tr>
                                    <td><img src="uploads/<?php echo $producto['imagen']; ?>" alt=""></td>
                                    <td>
                                        <strong><?php echo htmlspecialchars($producto['titulo']); ?></strong><br>
                                        <small><?php echo htmlspecialchars($producto['nombre_categoria']); ?></small>
                                    </td>
                                    <td><?php echo number_format($producto['precio'], 2, ',', '.'); ?> €</td>
                                    <td>
                                        <?php if ($producto['stock'] <= 3): ?>
                                            <span class="alerta-stock"><?php echo $producto['stock']; ?> uds (¡Bajo!)</span>
                                        <?php else: ?>
                                            <?php echo $producto['stock']; ?> uds
                                        <?php endif; ?>
                                    </td>
                                    <td>
                                        <a href="admin.php?editar_producto=<?php echo $producto['id']; ?>&vista=productos">Editar</a>
                                        <a href="admin.php?eliminar_producto=<?php echo $producto['id']; ?>&vista=productos" onclick="return confirm('¿Seguro que deseas eliminar este producto y su imagen física?');">Borrar</a>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                    <!-- ... Aquí termina tu </table> ... -->
                    </table>

                    <!-- NUEVA BARRA DE PAGINACIÓN -->
                    <?php if ($totalPaginas > 1): ?>
                        <div class="paginacion">
                            <!-- Botón Anterior -->
                            <?php if ($paginaActual > 1): ?>
                                <a href="admin.php?vista=productos&pagina=<?php echo $paginaActual - 1; ?>" class="btn-pag">« Anterior</a>
                            <?php endif; ?>

                            <!-- Números de páginas intermedias -->
                            <?php for ($i = 1; $i <= $totalPaginas; $i++): ?>
                                <a href="admin.php?vista=productos&pagina=<?php echo $i; ?>" class="btn-pag <?php echo $i === $paginaActual ? 'activo' : ''; ?>">
                                    <?php echo $i; ?>
                                </a>
                            <?php endfor; ?>

                            <!-- Botón Siguiente -->
                            <?php if ($paginaActual < $totalPaginas): ?>
                                <a href="admin.php?vista=productos&pagina=<?php echo $paginaActual + 1; ?>" class="btn-pag">Siguiente »</a>
                            <?php endif; ?>
                        </div>
                    <?php endif; ?>

                </div> <!-- Fin de la tarjeta-admin del inventario -->

            </div>
    </div>
<?php endif; ?>

<!-- VISTA: CRUDS DE CATEGORÍAS -->
<?php if ($vista === 'categorias'): ?>
    <div class="panel-grid">

        <!-- Formulario Inteligente (Añadir / Editar Categoría) -->
        <div class="tarjeta-admin">
            <h3><?php echo $categoriaEditar ? 'Editar Categoría #' . $categoriaEditar['id'] : 'Nueva Categoría'; ?></h3>
            <form action="admin.php?vista=categorias" method="POST">
                <input type="hidden" name="accion" value="<?php echo $categoriaEditar ? 'editar_categoria_confirmada' : 'nueva_categoria'; ?>">

                <?php if ($categoriaEditar): ?>
                    <input type="hidden" name="id_categoria" value="<?php echo $categoriaEditar['id']; ?>">
                <?php endif; ?>

                <!-- Busca este bloque del formulario de categorías y agrégale las clases -->
                <label>Nombre de la Categoría:</label>
                <!-- Agregamos class="form-control" -->
                <input type="text" name="nombre_categoria" class="form-control" required placeholder="Ej: Accesorios" value="<?php echo $categoriaEditar ? htmlspecialchars($categoriaEditar['nombre']) : ''; ?>">

                <!-- Agregamos class="btn-submit" -->
                <button type="submit" class="btn-submit" style="background-color: <?php echo $categoriaEditar ? '#e67e22' : '#3498db'; ?>;">
                    <?php echo $categoriaEditar ? 'Actualizar Categoría' : 'Agregar Categoría'; ?>
                </button>
                <?php if ($categoriaEditar): ?>
                    <a href="admin.php?vista=categorias">Cancelar Edición</a>
                <?php endif; ?>
            </form>
        </div>

        <!-- Tabla de Listado de Categorías -->
        <div class="tarjeta-admin">
            <h3>Categorías Registradas</h3>
            <table>
                <thead>
                    <tr>
                        <th>ID</th>
                        <th>Nombre de Categoría</th>
                        <th>Acciones</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($categorias as $c): ?>
                        <tr>
                            <td>#<?php echo $c['id']; ?></td>
                            <td><strong><?php echo htmlspecialchars($c['nombre']); ?></strong></td>
                            <td>
                                <a href="admin.php?editar_categoria=<?php echo $c['id']; ?>&vista=categorias">Editar</a>
                                <a href="admin.php?eliminar_categoria=<?php echo $c['id']; ?>&vista=categorias" onclick="return confirm('¿Seguro que deseas borrar esta categoría?');">Borrar</a>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>
<?php endif; ?>

<!-- VISTA: LISTADO DE CLIENTES (USUARIOS) -->
<?php if ($vista === 'clientes'): ?>
    <div class="panel-grid" style="grid-template-columns: 1fr;"> <!-- Usamos 1 columna completa para que la tabla de clientes sea ancha y cómoda de leer -->

        <!-- Tabla de Listado de Clientes -->
        <div class="tarjeta-admin">
            <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 15px;">
                <h3 style="margin: 0;">Clientes Registrados</h3>
                <span style="background: #2c3e50; color: white; padding: 4px 10px; border-radius: 20px; font-size: 0.85rem; font-weight: bold;">
                    Página <?php echo $paginaActualClientes; ?> de <?php echo $totalPaginasClientes; ?>
                </span>
            </div>

            <table>
                <thead>
                    <tr>
                        <th>ID</th>
                        <th>Nombre y Apellido</th>
                        <th>Correo Electrónico</th>
                        <th>Teléfono Móvil</th>
                        <th>Dirección de Entrega</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($clientes)): ?>
                        <tr>
                            <td colspan="5" style="text-align: center; color: #7f8c8d; padding: 20px;">
                                No hay clientes registrados en el sistema todavía.
                            </td>
                        </tr>
                    <?php else: ?>
                        <?php foreach ($clientes as $cliente): ?>
                            <tr>
                                <td><strong>#<?php echo $cliente['id']; ?></strong></td>
                                <td>
                                    <strong><?php echo htmlspecialchars($cliente['nombre']); ?></strong>
                                    <?php echo htmlspecialchars($cliente['apellido'] ?? ''); ?>
                                </td>
                                <td>
                                    <a href="mailto:<?php echo htmlspecialchars($cliente['email']); ?>" style="color: #3498db; text-decoration: none;">
                                        <?php echo htmlspecialchars($cliente['email']); ?>
                                    </a>
                                </td>
                                <td>
                                    <?php echo !empty($cliente['movil']) ? htmlspecialchars($cliente['movil']) : '<em style="color:#b2bec3;">No registrado</em>'; ?>
                                </td>
                                <td>
                                    <?php echo !empty($cliente['direccion_entrega']) ? htmlspecialchars($cliente['direccion_entrega']) : '<em style="color:#b2bec3;">No registrada</em>'; ?>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
            </table>

            <!-- BARRA DE PAGINACIÓN DE CLIENTES -->
            <?php if ($totalPaginasClientes > 1): ?>
                <div class="paginacion" style="margin-top: 20px;">
                    <!-- Botón Anterior -->
                    <?php if ($paginaActualClientes > 1): ?>
                        <a href="admin.php?vista=clientes&pagina=<?php echo $paginaActualClientes - 1; ?>" class="btn-pag">« Anterior</a>
                    <?php endif; ?>

                    <!-- Números de páginas intermedias -->
                    <?php for ($i = 1; $i <= $totalPaginasClientes; $i++): ?>
                        <a href="admin.php?vista=clientes&pagina=<?php echo $i; ?>" class="btn-pag <?php echo $i === $paginaActualClientes ? 'activo' : ''; ?>">
                            <?php echo $i; ?>
                        </a>
                    <?php endfor; ?>

                    <!-- Botón Siguiente -->
                    <?php if ($paginaActualClientes < $totalPaginasClientes): ?>
                        <a href="admin.php?vista=clientes&pagina=<?php echo $paginaActualClientes + 1; ?>" class="btn-pag">Siguiente »</a>
                    <?php endif; ?>
                </div>
            <?php endif; ?>

        </div> <!-- Fin de la tarjeta-admin -->
    </div>
<?php endif; ?>

<!-- Acá inserto -->
<!-- VISTA: GESTIÓN DE PEDIDOS DEL NEGOCIO -->
<?php if ($vista === 'pedidos'): ?>
    <div class="panel-grid" style="grid-template-columns: 1fr;">

        <div class="tarjeta-admin">
            <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 15px;">
                <h3 style="margin: 0;">Gestión de Pedidos de Clientes</h3>
                <span style="background: #2c3e50; color: white; padding: 4px 10px; border-radius: 20px; font-size: 0.85rem; font-weight: bold;">
                    Página <?php echo $paginaActualPedidos; ?> de <?php echo $totalPaginasPedidos; ?>
                </span>
            </div>

            <table>
                <thead>
                    <tr>
                        <th>Nº Pedido</th>
                        <th>Cliente / Contacto</th>
                        <th>Fecha y Hora</th>
                        <th>Dirección de Envío</th>
                        <th>Total</th>
                        <th>Estado Actual</th>
                        <th>Acción</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($pedidosAdmin)): ?>
                        <tr>
                            <td colspan="7" style="text-align: center; color: #7f8c8d; padding: 20px;">
                                No se ha registrado ninguna venta en la tienda todavía.
                            </td>
                        </tr>
                    <?php else: ?>
                        <?php foreach ($pedidosAdmin as $pedido):
                            // Colores dinámicos para identificar visualmente los estados de un vistazo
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
                            <tr>
                                <td>
                                    <a href="#" class="enlace-ver-pedido" data-id="<?php echo $pedido['id']; ?>" style="color: #3498db; font-weight: bold; text-decoration: underline;">
                                        #<?php echo $pedido['id']; ?>
                                    </a>
                                </td>
                                <td>
                                    <strong><?php echo htmlspecialchars($pedido['nombre'] . ' ' . $pedido['apellido']); ?></strong><br>
                                    <small style="color: #7f8c8d;"><?php echo htmlspecialchars($pedido['email']); ?></small>
                                </td>
                                <td style="color: #7f8c8d; font-size: 0.85rem;">
                                    <?php echo date("d/m/Y H:i", strtotime($pedido['fecha'])); ?>
                                </td>
                                <td style="max-width: 200px; font-size: 0.85rem; color: #34495e;">
                                    <?php echo htmlspecialchars($pedido['direccion_envio']); ?>
                                </td>
                                <td style="font-weight: bold; color: #2c3e50;">
                                    <?php echo number_format($pedido['total'], 2, ',', '.'); ?> €
                                </td>
                                <td>
                                    <span style="background: <?php echo $colorFondo; ?>; color: <?php echo $colorTexto; ?>; padding: 4px 10px; border-radius: 20px; font-size: 0.75rem; font-weight: bold; text-transform: uppercase;">
                                        <?php echo htmlspecialchars($pedido['estado']); ?>
                                    </span>
                                </td>
                                <>
                                    <!-- Formulario en línea para actualizar el estado del pedido -->
                                    <form action="admin.php?vista=pedidos" method="POST" style="display: flex; gap: 5px; align-items: center;">
                                        <input type="hidden" name="accion" value="cambiar_estado_pedido">
                                        <input type="hidden" name="id_pedido" value="<?php echo $pedido['id']; ?>">

                                        <select name="nuevo_estado" style="padding: 4px; font-size: 0.85rem; border-radius: 4px; border: 1px solid #bdc3c7;">
                                            <option value="pendiente" <?php echo $pedido['estado'] === 'pendiente' ? 'selected' : ''; ?>>Pendiente</option>
                                            <option value="procesado" <?php echo $pedido['estado'] === 'procesado' ? 'selected' : ''; ?>>Procesado</option>
                                            <option value="enviado" <?php echo $pedido['estado'] === 'enviado' ? 'selected' : ''; ?>>Enviado</option>
                                            <option value="entregado" <?php echo $pedido['estado'] === 'entregado' ? 'selected' : ''; ?>>Entregado</option>
                                            <option value="cancelado" <?php echo $pedido['estado'] === 'cancelado' ? 'selected' : ''; ?>>Cancelar</option>
                                        </select>

                                        <button type="submit" style="background: #2c3e50; color: white; border: none; padding: 5px 8px; border-radius: 4px; font-size: 0.8rem; cursor: pointer; font-weight: bold;">
                                            💾
                                        </button>
                                    </form>
                                <td>
                                    <!-- Contenedor flexible para alinear el formulario y el botón de borrado -->
                                    <div style="display: flex; gap: 8px; align-items: center;">

                                        <!-- Tu formulario actual del selector de estados -->
                                        <form action="admin.php?vista=pedidos" method="POST" style="display: flex; gap: 5px; align-items: center; margin: 0;">
                                            <input type="hidden" name="accion" value="cambiar_estado_pedido">
                                            <input type="hidden" name="id_pedido" value="<?php echo $pedido['id']; ?>">

                                            <select name="nuevo_estado" style="padding: 4px; font-size: 0.85rem; border-radius: 4px; border: 1px solid #bdc3c7;">
                                                <option value="pendiente" <?php echo $pedido['estado'] === 'pendiente' ? 'selected' : ''; ?>>Pendiente</option>
                                                <option value="procesado" <?php echo $pedido['estado'] === 'procesado' ? 'selected' : ''; ?>>Procesado</option>
                                                <option value="enviado" <?php echo $pedido['estado'] === 'enviado' ? 'selected' : ''; ?>>Enviado</option>
                                                <option value="entregado" <?php echo $pedido['estado'] === 'entregado' ? 'selected' : ''; ?>>Entregado</option>
                                                <option value="cancelado" <?php echo $pedido['estado'] === 'cancelado' ? 'selected' : ''; ?>>Cancelar</option>
                                            </select>

                                            <button type="submit" title="Guardar Estado" style="background: #2c3e50; color: white; border: none; padding: 5px 8px; border-radius: 4px; font-size: 0.8rem; cursor: pointer; font-weight: bold;">
                                                💾
                                            </button>
                                        </form>

                                        <!-- BOTÓN ELIMINAR EXCLUSIVO PARA CANCELADOS -->
                                        <?php if ($pedido['estado'] === 'cancelado'): ?>
                                            <a href="admin.php?vista=pedidos&eliminar_pedido=<?php echo $pedido['id']; ?>"
                                                onclick="return confirm('¿Seguro que deseas eliminar este pedido cancelado de forma permanente? Esta acción no se puede deshacer.');"
                                                title="Eliminar Pedido"
                                                style="background: #e74c3c; color: white; padding: 4px 8px; border-radius: 4px; text-decoration: none; font-size: 0.8rem; font-weight: bold; display: inline-flex; align-items: center; justify-content: center; height: 25px; transition: background 0.2s;"
                                                onmouseover="this.style.background='#c0392b';"
                                                onmouseout="this.style.background='#e74c3c';">
                                                🗑️
                                            </a>
                                        <?php endif; ?>

                                    </div>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
            </table>

            <!-- PAGINACIÓN DE PEDIDOS -->
            <?php if ($totalPaginasPedidos > 1): ?>
                <div class="paginacion" style="margin-top: 20px;">
                    <?php if ($paginaActualPedidos > 1): ?>
                        <a href="admin.php?vista=pedidos&pagina=<?php echo $paginaActualPedidos - 1; ?>" class="btn-pag">« Anterior</a>
                    <?php endif; ?>

                    <?php for ($i = 1; $i <= $totalPaginasPedidos; $i++): ?>
                        <a href="admin.php?vista=pedidos&pagina=<?php echo $i; ?>" class="btn-pag <?php echo $i === $paginaActualPedidos ? 'activo' : ''; ?>">
                            <?php echo $i; ?>
                        </a>
                    <?php endfor; ?>

                    <?php if ($paginaActualPedidos < $totalPaginasPedidos): ?>
                        <a href="admin.php?vista=pedidos&pagina=<?php echo $paginaActualPedidos + 1; ?>" class="btn-pag">Siguiente »</a>
                    <?php endif; ?>
                </div>
            <?php endif; ?>

        </div>
    </div>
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