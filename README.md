TÍTULO: Comercio E V1.0 (Contrucción basada en IA)
---------------------------------------------------------------------
AUTOR: Marcelo Berretta (marcelo.berretta@hotmail.com) Uso libre
---------------------------------------------------------------------
La web en producción se puede ver en

https://comercio.free.nf


![alt text](img/image.png)

DESCRIPCIÓN: Es una aplicación sencilla que permite vender productos.
Consta de un perfil adminisstrador y otro cliente.
Tiene preinstalado ambos:
Administrador: admin@tienda.com clave Admin123
Cliente: ana@tienda.com clave Ana123
Ambos datos están en la parte inferior de la pantalle del login.

![alt text](img/image-1.png)

---------------------------------------------------------------------
INSTALACIÓN: Consta de tres partes bien diferenciadas.
a.- Copiar todos los archivos y carpetas a un hosting.
b.- Descomprimir la base de datos comercio.sql 
c.- Configurar el archivo bd.php con los datos que nos brinda el servidos

    $host = ''; Hosting de la base de datos
    $db   = ''; Nombre de la base de datos
    $user = ''; Usuario para ingresar a phpMyAdmin
    $pass = ''; Contraseña para ingresar a phpMyAdmin
---------------------------------------------------------------------
ACCIONES DISPONIBLES Desde el Dashboard del administrador

![alt text](img/image-2.png)

- Gestionar productos
    Altas, bajas, edición y eliminación de cada producto.
    Para dar de alta debe existir previamente una categoría.
    Cada producto consta de un título, una descripción, una categoría
    un precio y una imagen jpg.
    El sistema avisa stock crítico.
    El inventario está paginado.
- Gestionar categorías
    Alta, baja, edición y eliminación de cada categoría.
    Cada categoría consta de un nombre.
    Las categorías están paginadas.
- Gestionar clientes
    De cada cliente podemos ver:
        Nombre y Apellido, Correo Electrónico, Teléfono Móvil y Dirección de Entrega
    La tabla clientes está paginada
- Gestionar pedidos
    Se pueden filtrar por pendientes, procesados, enviados, entregados y cancelar
    Una vez seleccionada la acción, debemos Guardar su estado.
    Solo los pedidos con estado cancelar, y guardados, pueden ser eliminados.
    Para ver que artículos tiene cada pedido debemos cliquear su ID.
    La tabla pedidos está paginada.
- Ver el sitio Web
- Cerrar sesión

![alt text](img/image-3.png)

El dashboard tiene cuatro tarjetas que nos muestran constanteente:
- Cantidad de productos diferentes.
- Stock total
- Total de clientes
- Total de pedidos
---------------------------------------------------------------------
ACCIONES DISPONIBLES Desde el Dashboard del cliente
Aquí hay que hacer una diferenciación, si el cliente está logueado o no.
Cliente no logueado:

![alt text](img/image-5.png)

-  Desde el menú superior
    Ir al index desde "Mi tienda"
    Ir al carrito
        En el contenido del carro se podrá ver
            Artículo, cantidad, precio unitario y precio total.
            Eliminar todos los artículos de un tipo 
            Vaciar en carrito completo
        Iniciar sesión para comprar
        Seguir comprando
    Iniciar sesión
    Registrarse

        ![alt text](img/image-6.png)

- Puede filtrar por
    Título
    Categoría
- Desde el cuepro de la web
    Ver de cada artículo
        Categoría
        Imagen
        Título
        Descripción
        Precio
        Stock
        Botón Comprar
    Al cliquear sobre la imagen (fuera del botón comprar) podrá ver más detalles
    desde una nueva página eclusiva de ese artículo.
    Las tarjetas de los artículos están paginadas.
    Comprar uno o varios artículos, iguales o distintos que iran cargándose en el 
    carrito de la barra de menú en números en rojo.

    Cliente logueado:

    ![alt text](img/image-4.png)

    - Todo lo que puede hacer un cliente sin loguearse, más:
    - Desde el menú superior:
        Acceder a su perfil
            Ver su correo electrónico
            Editar su nombre, apellido, móvil y dirección de entrega

            ![alt text](img/image-7.png)

            Ver detalles de pedidos. Para ver artículos de un pedido hay que clicar en el ID

            ![alt text](img/image-8.png)

            ![alt text](img/image-9.png)

        Ver un saludo personalizado
        Cerrar sesión
    - Desde la sección del carro:
        Confirmar y realizar el pedido

        ![alt text](img/image-10.png)
        
        Una vez realizado el pedido se puede
            Ver el pedido
            Seguir comprando
