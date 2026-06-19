<?php
// 1. Iniciar el sistema de sesiones
session_start();

// 2. Vincular la conexión a la base de datos
include 'bd.php';

// Inicializar el carrito en la sesión si no existe todavía
if (!isset($_SESSION['carrito'])) {
    $_SESSION['carrito'] = [];
}

// 3. Controlar las acciones del carrito
if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    $accion = isset($_POST['accion']) ? $_POST['accion'] : '';
    $id_producto = isset($_POST['id_producto']) ? intval($_POST['id_producto']) : 0;

    // ACCIÓN: AGREGAR PRODUCTO AL CARRITO
    if ($accion === 'agregar' && $id_producto > 0) {

        // Verificar que el producto exista realmente en la base de datos y comprobar su stock
        $stmt = $pdo->prepare("SELECT id, titulo, precio, stock FROM productos WHERE id = :id");
        $stmt->execute([':id' => $id_producto]);
        $producto = $stmt->fetch();

        if ($producto) {
            // Si el producto ya está en el carrito, aumentamos su cantidad
            if (isset($_SESSION['carrito'][$id_producto])) {

                // Validamos que no supere el stock disponible antes de aumentar
                if ($_SESSION['carrito'][$id_producto]['cantidad'] < $producto['stock']) {
                    $_SESSION['carrito'][$id_producto]['cantidad']++;
                }
            } else {
                // Si es un producto nuevo en el carrito, lo metemos con cantidad 1
                $_SESSION['carrito'][$id_producto] = [
                    'id'       => $producto['id'],
                    'titulo'   => $producto['titulo'],
                    'precio'   => $producto['precio'],
                    'cantidad' => 1
                ];
            }
        }
    }
        // ACCIÓN: VACIAR EL CARRITO COMPLETO
    if ($accion === 'vaciar') {
        $_SESSION['carrito'] = [];
    }
    // ACCIÓN: ELIMINAR UN PRODUCTO ESPECÍFICO DEL CARRITO
    if ($accion === 'eliminar' && $id_producto > 0) {
        if (isset($_SESSION['carrito'][$id_producto])) {
            unset($_SESSION['carrito'][$id_producto]);
        }
    }

}

// 4. Redirigir siempre de vuelta a la página desde la que venía el cliente
header("Location: " . $_SERVER['HTTP_REFERER']);
exit;
