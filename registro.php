<?php
// 1. INVOCAR LA CONEXIÓN CENTRALIZADA
include 'bd.php'; 

// Inicializar variables de control de mensajes
$mensaje = "";
$error = "";

// 2. PROCESAR EL FORMULARIO DE REGISTRO (MÉTODO POST)
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $nombre   = trim($_POST['nombre']);
    $email    = trim($_POST['email']);
    $password = $_POST['password']; // No usamos trim aquí para permitir espacios intencionados en contraseñas complejas

    // Validación básica de campos vacíos
    if (empty($nombre) || empty($email) || empty($password)) {
        $error = "Todos los campos son obligatorios.";
    } 
    // Validar formato de correo electrónico
    elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $error = "El formato del correo electrónico no es válido.";
    } 
    else {
        // Verificar si el email ya está registrado en la base de datos
        $stmtCheck = $pdo->prepare("SELECT COUNT(*) FROM usuarios WHERE email = :email");
        $stmtCheck->execute([':email' => $email]);
        $emailExiste = $stmtCheck->fetchColumn();

        if ($emailExiste > 0) {
            $error = "Este correo electrónico ya está registrado. Intenta iniciar sesión.";
        } else {
            // SEGURIDAD: Encriptar la contraseña de forma irreversible
            $passwordEncriptada = password_hash($password, PASSWORD_DEFAULT);

            // Insertar el nuevo usuario (Por defecto el rol será 'cliente')
            $sql = "INSERT INTO usuarios (nombre, email, password) VALUES (:nombre, :email, :password)";
            $stmt = $pdo->prepare($sql);
            
            $stmt->execute([
                ':nombre'   => $nombre,
                ':email'    => $email,
                ':password' => $passwordEncriptada // Guardamos la versión encriptada de 60 caracteres
            ]);

            $mensaje = "¡Registro completado con éxito! Ya puedes iniciar sesión.";
            
            // Limpiamos las variables para vaciar los campos del formulario tras el éxito
            $nombre = $email = "";
        }
    }
}
?>

<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Registro de Usuario</title>
    <link rel="stylesheet" href="estilos/registro.css">
</head>
<body>

    <div class="contenedor-registro">
        <h2>Crear Cuenta</h2>

        <!-- Mostrar alertas dinámicas de error o éxito -->
        <?php if ($error !== ""): ?>
            <div class="alerta alerta-error"><?php echo $error; ?></div>
        <?php endif; ?>

        <?php if ($mensaje !== ""): ?>
            <div class="alerta alerta-exito"><?php echo $mensaje; ?></div>
        <?php endif; ?>

        <form action="registro.php" method="POST">
            <label>Nombre Completo:</label>
            <input type="text" name="nombre" class="form-control" placeholder="Ej: Juan Pérez" required value="<?php echo isset($nombre) ? htmlspecialchars($nombre) : ''; ?>">

            <label>Correo Electrónico:</label>
            <input type="email" name="email" class="form-control" placeholder="correo@ejemplo.com" required value="<?php echo isset($email) ? htmlspecialchars($email) : ''; ?>">

            <label>Contraseña:</label>
            <!-- El atributo minlength="6" añade una capa básica de validación en el cliente -->
            <input type="password" name="password" class="form-control" placeholder="Mínimo 6 caracteres" minlength="6" required>

            <button type="submit" class="btn-registro">Registrarse</button>
        </form>

        <a href="login.php" class="enlace-login">¿Ya tienes una cuenta? Inicia sesión aquí</a>
    </div>

</body>
</html>