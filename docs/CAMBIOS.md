# Qué ha cambiado y por qué

La columna «Antes» se comprobó arrancando la tienda original en un ordenador de pruebas, sin publicarla. La columna «Ahora» está cubierta por `tests/run.php`, salvo lo que se indica al final.

## Seguridad

| Antes | Ahora |
|---|---|
| Se podía entrar como administrador sin contraseña, escribiendo SQL en el campo de usuario. | Todas las consultas van preparadas: lo que escribe una persona nunca forma parte del SQL. |
| Desde el panel se podía subir un archivo PHP y ejecutarlo. Junto con lo anterior, cualquiera podía tomar el control del servidor. | Se comprueba que sea una imagen, y el nombre y la extensión los pone el servidor. |
| El archivo `.env`, con la contraseña de la base de datos, se descargaba desde el navegador con el servidor de PHP. | Solo es pública la carpeta `public/`. El resto queda fuera. |
| Contraseñas en MD5, que se descifran con facilidad. | `password_hash`. Las cuentas antiguas siguen entrando y se actualizan solas la primera vez. |
| Un nombre de usuario con código HTML se ejecutaba en la página. | Todo texto se escapa al imprimirlo, y hay una política de contenido (CSP) como segunda barrera. |
| Se borraban pedidos y líneas con un enlace. Otra web podía provocarlo sin que la persona se enterase (CSRF). | Todo cambio va por POST y con un código secreto por sesión. |
| La pantalla de crear producto se abría sin haber entrado. | Permisos comprobados en un solo sitio y leídos de la base de datos en cada petición. |
| La dirección decidía qué archivo se cargaba. | Lista cerrada de secciones; lo demás da 404. |
| Intentos de entrada sin límite y la misma sesión antes y después de entrar. | Cinco fallos y 15 minutos de espera. Sesión nueva al entrar. |

## Fallos de funcionamiento

| Antes | Ahora |
|---|---|
| Se podían pedir −3 unidades y el total salía en negativo. | Cantidad entre 1 y 20, y nunca más de lo que hay. |
| Se podían comprar 999 unidades de un producto agotado, y las existencias no bajaban nunca. | Las existencias bajan al confirmar, dentro de una transacción. La última unidad no se vende dos veces. |
| Editar un producto decía que sí, pero no guardaba nada. | Guarda, valida cada campo y explica el error al lado. |
| «Eliminar» un pedido desde el panel no hacía nada. | Lo anula y devuelve las unidades a la venta. |
| Tras comprar aparecía «Panel de administración». | Página de confirmación con el resumen del pedido. |
| Borrar un pedido lo hacía desaparecer. | Queda como anulado, para no perder el historial. |
| Borrar un producto quitaba sus datos de los pedidos antiguos. | Se retira de la venta y los pedidos siguen completos. |
| El catálogo no enseñaba precio ni imagen. | Imagen, precio, ficha, avisos de pocas unidades y diseño para móvil. |
| Si fallaba el usuario o la contraseña, no se decía nada. | Mensajes claros en todos los formularios. |

## Diseño

- Portada con fotografía a pantalla completa y un trazado que se dibuja paso a paso al bajar. Es SVG calculado en JavaScript, sin librerías.
- Ficha con prueba de color de pared y transición desde el catálogo en los navegadores que la admiten.
- Todo se puede comprar sin JavaScript; sin él se ve el trazado terminado. Con «reducir movimiento» activado, no hay animaciones.
- Imágenes en WebP y en dos tamaños, para que el móvil descargue menos.

## Lo que se ha respetado

La estructura de carpetas, los nombres de clases y las direcciones principales. No se ha rehecho con un framework a propósito: en un encargo real, cambiar lo necesario sale más barato y es más fácil de revisar.

## Comprobado aparte

- Las pruebas pasan con SQLite y con MariaDB 10.11, en PHP 8.3.
- Con 12 clientes comprando a la vez las 3 últimas unidades, y dos clics cada uno, se confirmaron justo 3 pedidos y no hubo errores, en las dos bases de datos.
- El paso desde la versión original se probó con datos de ejemplo. El repositorio original no traía las tablas, así que se dedujeron de su código.

## Lo que no tiene

Pago real, correos, dirección de envío, recuperación de contraseña y facturas. Tampoco se ha probado en un alojamiento real ni en Windows.
