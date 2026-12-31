# Tienda de láminas en PHP y MySQL

![Portada de la tienda](docs/portada.jpg)

Puesta al día de una tienda hecha en clase, en PHP sin framework. Se mantienen su estructura (MVC con repositorios) y sus direcciones; cambian la seguridad, el funcionamiento de los pedidos y el diseño. Qué se ha cambiado y por qué: [docs/CAMBIOS.md](docs/CAMBIOS.md).

Es una demostración: los pedidos no se cobran ni se envían, los trazados se han dibujado con código para este proyecto y las fotografías son imágenes generadas en 3D con Blender.

## De dónde sale

- **Base:** la web que dio el profesor en clase, publicada con su permiso. El primer guardado de este repositorio ya la mezcla con mejoras, así que no se puede separar línea a línea.
- **Añadido por Daniel Villegas en clase:** quitar productos del carrito, borrar pedidos del historial, panel de administración, edición y borrado de productos.
- **Esta versión:** renovación hecha con mucho apoyo de IA.

![Ficha con prueba de color de pared](docs/ficha.jpg)

La versión de partida era insegura y sigue en el historial solo para poder comparar: no la uses en una web real.

## Arrancarla en Windows

Hace falta PHP 8.1 o superior con `pdo_sqlite` activado. No hay que instalar MySQL ni Composer. Desde esta carpeta, en PowerShell:

```powershell
php bin/instalar.php
php -S localhost:8000 -t public
```

El primer comando enseña el usuario y la contraseña de administración y de un cliente de prueba. Después, abre http://localhost:8000. Para empezar de cero, borra `var/tienda.sqlite` y repite.

Las imágenes que se suben desde el panel se enseñan tal cual. Las del catálogo son recortes con fondo transparente (`…-marco.webp`), por eso se puede cambiar el color de la pared.

## Pruebas

```powershell
php tests/run.php
```

Usa una base de datos temporal; no toca la tuya.

## Con MySQL o MariaDB

Copia `.env.example` a `.env`, pon tus datos y ejecuta `php bin/instalar.php`. Para conservar los datos de la tienda original, usa `database/migrar-desde-original.sql` en vez del instalador, con una copia de seguridad hecha, y pasa a `public/uploads` solo las imágenes que reconozcas.

En un servidor, la carpeta pública tiene que ser `public/`, nunca la raíz del proyecto.

## Estructura

```
public/       Lo único visible desde internet: index.php, estilos, JavaScript e imágenes
controllers/  Qué hacer con cada petición
models/       Productos, pedidos y usuarios, con sus consultas
views/        Páginas
helpers/      Permisos, formularios y subida de imágenes
database/     Tablas y paso desde la versión original
tests/        Pruebas de la tienda completa
```

Letra: Hanken Grotesk, licencia SIL OFL 1.1 (incluida en `public/fuentes`).
