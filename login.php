<?php
// 1. INICIAR EL SISTEMA DE SESIONES (Obligatorio arriba de todo)
session_start();

// 2. INVOCAR TU CONEXIÓN CENTRALIZADA
include 'bd.php';

$error = "";

// Capturar el mensaje de acceso denegado enviado por la URL desde admin.php
if (isset($_GET['msg'])) {
    $error = $_GET['msg'];
}

// 3. PROCESAR EL FORMULARIO DE ACCESO (MÉTODO POST)
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email    = trim($_POST['email']);
    $password = $_POST['password'];

    if (empty($email) || empty($password)) {
        $error = "Por favor, rellena todos los campos.";
    } else {
        // Buscar al usuario por su correo electrónico
        $stmt = $pdo->prepare("SELECT * FROM usuarios WHERE email = :email");
        $stmt->execute([':email' => $email]);
        $usuario = $stmt->fetch();

        // Si el usuario existe, validamos la contraseña encriptada
        if ($usuario && password_verify($password, $usuario['password'])) {

            // ¡Clave correcta! Guardamos los datos clave en la sesión del navegador
            $_SESSION['usuario_id']     = $usuario['id'];
            $_SESSION['usuario_nombre'] = $usuario['nombre'];
            $_SESSION['usuario_rol']    = $usuario['rol'];

            // Redirección inteligente según el rol del usuario
            if ($usuario['rol'] === 'admin') {
                // Si eres tú, te manda directo al panel de control
                header("Location: admin.php");
            } else {
                // Si es un cliente, lo manda al catálogo principal
                header("Location: index.php");
            }
            exit;
        } else {
            // Por seguridad, usamos un mensaje genérico (no decimos si falló el correo o la clave)
            $error = "El correo electrónico o la contraseña son incorrectos.";
        }
    }
}
?>

<!DOCTYPE html>
<html lang="es">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Iniciar Sesión</title>
    <link rel="stylesheet" href="./estilos/login.css">
</head>

<body>

    <div class="contenedor-login">
        <h2>Iniciar Sesión</h2>

        <!-- Alerta de error si las credenciales fallan -->
        <?php if ($error !== ""): ?>
            <div class="alerta-error"><?php echo $error; ?></div>
        <?php endif; ?>

        <form action="login.php" method="POST">
            <label>Correo Electrónico:</label>
            <input type="email" name="email" class="form-control" placeholder="correo@ejemplo.com" required value="<?php echo isset($email) ? htmlspecialchars($email) : ''; ?>">

            <label>Contraseña:</label>
            <input type="password" name="password" class="form-control" placeholder="Introduce tu contraseña" required>

            <button type="submit" class="btn-login">Entrar al Sistema</button>
        </form>

        <div class="enlaces-secundarios">
            <a href="registro.php">¿No tienes cuenta? Regístrate aquí</a><br><br>
            <a href="index.php" style="color: #7f8c8d;">← Volver a la tienda</a>
        </div>
    </div>

</body>

</html>