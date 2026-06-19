<?php
// 1. Conexión a la Base de Datos (Modifica con tus datos)

include 'bd.php'; // Incluimos la conexión a la Base de Datos



// 2. PROCESAR EL ENVÍO DEL FORMULARIO (MÉTODO POST)
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    
    // Recoger y limpiar campos de texto y numéricos
    $titulo       = trim($_POST['titulo']);
    $descripcion  = trim($_POST['descripcion']);
    $categoria_id = intval($_POST['categoria_id']); // ID numérico de la tabla categorías
    $precio       = floatval($_POST['precio']);
    $stock        = intval($_POST['stock']);
    
    // Recoger datos de la imagen cargada
    $archivo        = $_FILES['imagen'];
    $nombreOriginal = $archivo['name'];
    $rutaTemporal   = $archivo['tmp_name'];
    $errorArchivo   = $archivo['error'];
    
    // 3. VALIDAR CONTROL DE ERRORES DE SUBIDA DE ARCHIVOS
    if ($errorArchivo === UPLOAD_ERR_OK) {
        
        // Extraer la extensión del archivo y forzar minúsculas
        $ext = strtolower(pathinfo($nombreOriginal, PATHINFO_EXTENSION));
        
        // Validar que sea estrictamente formato JPG o JPEG
        if ($ext !== 'jpg' && $ext !== 'jpeg') {
            die("Error de validación: Solo se permiten imágenes en formato JPG o JPEG.");
        }
        
        // Definir la carpeta de destino donde se guardarán los archivos físicos
        $carpetaDestino = 'uploads/';
        
        // Asegurarse de que la carpeta existe; si no, la crea con permisos
        if (!is_dir($carpetaDestino)) {
            mkdir($carpetaDestino, 0755, true);
        }
        
        // Generar un nombre único basado en microsegundos para evitar duplicados en el servidor
        $nuevoNombreImagen = uniqid() . '.' . $ext;
        $rutaFinal         = $carpetaDestino . $nuevoNombreImagen;
        
        // 4. MOVER EL ARCHIVO FÍSICO AL SERVIDOR
        if (move_uploaded_file($rutaTemporal, $rutaFinal)) {
            
            // 5. INSERTAR LOS DATOS DE FORMA RELACIONAL EN LA BASE DE DATOS
            $sql = "INSERT INTO productos (titulo, descripcion, categoria_id, precio, stock, imagen) 
                    VALUES (:titulo, :descripcion, :categoria_id, :precio, :stock, :imagen)";
            
            $stmt = $pdo->prepare($sql);
            
            $stmt->execute([
                ':titulo'       => $titulo,
                ':descripcion'  => $descripcion,
                ':categoria_id' => $categoria_id,   // Guardamos la relación numérica
                ':precio'       => $precio,
                ':stock'        => $stock,
                ':imagen'       => $nuevoNombreImagen // Guardamos el nombre único del archivo
            ]);
            
            // Mensaje de éxito amigable
            echo "<div style='font-family: Arial; padding: 20px; background-color: #d4edda; color: #155724; border-radius: 5px; max-width: 500px; margin: 20px auto; text-align: center;'>";
            echo "<h3>¡Producto y archivo guardados con éxito!</h3>";
            echo "<p>El registro se guardó de forma relacional y segura.</p>";
            echo "<a href='formulario.php' style='color: #155724; font-weight: bold; text-decoration: none; margin-right: 15px;'>Subir otro</a>";
            echo "<a href='productos.php' style='color: #155724; font-weight: bold; text-decoration: none;'>Ir al catálogo</a>";
            echo "</div>";
            
        } else {
            echo "<div style='font-family: Arial; padding: 20px; background-color: #f8d7da; color: #721c24; border-radius: 5px; max-width: 500px; margin: 20px auto;'>";
            echo "<strong>Error:</strong> No se pudo mover el archivo físico a la carpeta destino. Verifica los permisos de escritura de la carpeta 'uploads'.";
            echo "</div>";
        }
        
    } else {
        // Controlar si el archivo superaba los límites del servidor o falló la conexión temporal
        echo "<div style='font-family: Arial; padding: 20px; background-color: #f8d7da; color: #721c24; border-radius: 5px; max-width: 500px; margin: 20px auto;'>";
        echo "<strong>Error al subir archivo:</strong> El servidor reportó el código de fallo: " . $errorArchivo;
        echo "</div>";
    }
} else {
    // Si intentan entrar al archivo directamente por la URL sin enviar el formulario
    header("Location: formulario.php");
    exit;
}
?>
