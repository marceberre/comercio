
document.querySelectorAll('form[action="carrito_acciones.php"]').forEach(formulario => {
    formulario.addEventListener('submit', function(e) {
        // Evitamos que la página se recargue o parpadee
        e.preventDefault(); 
        
        // Capturamos los datos del formulario de forma interna
        const datos = new FormData(this);
        
        // Enviamos los datos al backend en segundo plano de manera invisible
        fetch('carrito_acciones.php', {
            method: 'POST',
            body: datos
        })
        .then(() => {
            // Buscamos la burbuja roja del carrito en el menú superior
            let burbuja = document.querySelector('.navbar-enlace span');
            
            if (burbuja) {
                // Si ya existe la burbuja, le sumamos 1 de manera visual e inmediata
                burbuja.textContent = parseInt(burbuja.textContent) + 1;
            } else {
                // Si no existía (carrito vacío), podemos recargar un instante o crearla.
                // Para no complicar el CSS en este paso, forzamos un recargo limpio manteniendo la posición:
                location.reload();
            }
            
            // Opcional: Puedes cambiar temporalmente el texto del botón a "¡Añadido! "
            const boton = formulario.querySelector('.btn-agregar-carrito');
            const textoOriginal = boton.innerHTML;
            boton.innerHTML = "✅ ¡Añadido!";
            boton.style.background = "#27ae60";
            setTimeout(() => {
                boton.innerHTML = textoOriginal;
                boton.style.background = "#2ecc71";
            }, 1000);
        });
    });
});

