 // Esperamos a que la página se cargue por completo
    window.addEventListener('DOMContentLoaded', (event) => {
        // Buscamos si existe el elemento con la clase .notificacion en la pantalla
        const alerta = document.querySelector('.notificacion');

        if (alerta) {
            // Configuramos un temporizador de 2000 milisegundos (2 segundos)
            setTimeout(() => {
                // Le aplicamos una transición suave de opacidad
                alerta.style.transition = "opacity 0.5s ease";
                alerta.style.opacity = "0";

                // Una vez que termina de desvanecerse (0.5s), la eliminamos del diseño
                setTimeout(() => {
                    alerta.style.display = "none";
                }, 500);

            }, 2000);
        }
    });

    document.addEventListener("DOMContentLoaded", function () {
    const modal = document.getElementById("modalPedido");
    const cerrarBtn = document.getElementById("cerrarModal");
    const contenido = document.getElementById("modalContenido");
    const titulo = document.getElementById("modalTitulo");

    // Escuchar el clic en cualquier número de pedido
    document.querySelectorAll(".enlace-ver-pedido").forEach(enlace => {
        enlace.addEventListener("click", function (e) {
            e.preventDefault();
            const idPedido = this.getAttribute("data-id");
            titulo.textContent = "Detalles del Pedido #" + idPedido;
            contenido.innerHTML = "<p style='color: #7f8c8d; text-align:center;'>Cargando productos...</p>";
            modal.style.display = "flex";

            // Petición AJAX en segundo plano al extractor que creamos en el Paso 1
            fetch("pedido_detalle_ajax.php?id=" + idPedido)
                .then(response => response.json())
                .then(data => {
                    if (data.error) {
                        contenido.innerHTML = `<p style="color: #e74c3c;">${data.error}</p>`;
                        return;
                    }

                    if (data.length === 0) {
                        contenido.innerHTML = "<p style='color: #7f8c8d;'>No hay artículos en este pedido.</p>";
                        return;
                    }

                    // Construimos la lista de artículos limpia dentro del modal
                    let html = '<div style="display: flex; flex-direction: column; gap: 12px;">';
                    let totalCalculado = 0;

                    data.forEach(item => {
                        const subtotal = item.precio_unitario * item.cantidad;
                        totalCalculado += subtotal;
                        
                        html += `
                            <div style="display: flex; align-items: center; justify-content: space-between; border-bottom: 1px solid #f1f2f6; padding-bottom: 10px;">
                                <div style="display: flex; align-items: center; gap: 15px;">
                                    <img src="uploads/${item.imagen}" style="width: 45px; height: 45px; object-fit: cover; border-radius: 4px; border: 1px solid #eee;">
                                    <div>
                                        <strong style="color: #2c3e50; display:block; font-size:0.95rem;">${item.titulo}</strong>
                                        <small style="color: #7f8c8d;">${parseFloat(item.precio_unitario).toFixed(2).replace('.', ',')} € x ${item.cantidad}</small>
                                    </div>
                                </div>
                                <span style="font-weight: bold; color: #2c3e50;">${subtotal.toFixed(2).replace('.', ',')} €</span>
                            </div>
                        `;
                    });

                    html += `
                        <div style="display: flex; justify-content: space-between; font-weight: bold; font-size: 1.1rem; color: #2c3e50; margin-top: 10px; padding-top: 5px;">
                            <span>Total del Pedido:</span>
                            <span>${totalCalculado.toFixed(2).replace('.', ',')} €</span>
                        </div>
                    </div>`;

                    contenido.innerHTML = html;
                })
                .catch(() => {
                    contenido.innerHTML = "<p style='color: #e74c3c;'>Error al conectar con el servidor.</p>";
                });
        });
    });

    // Cerrar ventana al pulsar la X
    if (cerrarBtn) {
        cerrarBtn.addEventListener("click", () => modal.style.display = "none");
    }

    // Cerrar ventana si se hace clic fuera del recuadro blanco
    window.addEventListener("click", (e) => {
        if (e.target === modal) modal.style.display = "none";
    });
});
