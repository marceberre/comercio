<?php
// 1. Iniciar el sistema de sesiones para poder manipularlo
session_start();

// 2. Limpiar todas las variables de sesión del navegador
$_SESSION = array();

// 3. Destruir físicamente la sesión en el servidor
if (ini_get("session.use_cookies")) {
    $params = session_get_cookie_params();
    setcookie(session_name(), '', time() - 42000,
        $params["path"], $params["domain"],
        $params["secure"], $params["httponly"]
    );
}
session_destroy();

// 4. Redirigir al usuario al catálogo principal de forma limpia
header("Location: index.php");
exit;
?>
