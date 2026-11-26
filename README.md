# Entradas Perú — Sistema Laravel para eventos

Proyecto académico de Innovación Tecnológica. Simula una plataforma peruana de venta y validación de entradas para conciertos, festivales, conferencias y eventos.

## Tecnologías
- Laravel 12
- PHP 8.2+
- MySQL / MariaDB de XAMPP
- Blade + CSS responsive

## Instalación en VS Code + XAMPP

### 1. Base de datos
Abre XAMPP y enciende **MySQL**. Apache es opcional para este proyecto porque Laravel usa `php artisan serve`.

En phpMyAdmin crea:

`entradas_peru`

### 2. Terminal de VS Code
Entra a la carpeta del proyecto:

```bash
cd C:\ruta\a\entradas-peru-laravel
```

Instala dependencias:

```bash
composer install
```

Copia configuración:

```bash
copy .env.example .env
php artisan key:generate
```

Edita `.env` si tu MySQL tiene usuario/clave diferente. Configuración típica de XAMPP:

```env
DB_CONNECTION=mysql
DB_HOST=127.0.0.1
DB_PORT=3306
DB_DATABASE=entradas_peru
DB_USERNAME=root
DB_PASSWORD=
```

Después:

```bash
php artisan migrate:fresh --seed
php artisan storage:link
php artisan optimize:clear
php artisan serve
```

Abre: `http://127.0.0.1:8000`

También puedes ejecutar **REPARAR_Y_EJECUTAR.bat** desde la raíz después de configurar `.env`. Este archivo limpia caché, migra, crea datos demo, verifica rutas y arranca Laravel.

## Cuentas demo

| Rol | Correo | Contraseña |
|---|---|---|
| Administrador | admin@entradasperu.test | Admin12345 |
| Organizador | organizador@entradasperu.test | Organizador123 |
| Cliente | cliente@entradasperu.test | Cliente12345 |

## Funciones principales

1. Registro de clientes.
2. Inicio y cierre de sesión.
3. Catálogo de eventos publicados.
4. Búsqueda por nombre, ciudad o categoría.
5. Filtro por ciudad.
6. Detalle completo del evento.
7. Creación de eventos.
8. Edición de eventos.
9. Subida de imagen JPG/PNG/WEBP.
10. Imagen aleatoria automática para eventos sin imagen.
11. Crear varios tipos de entrada.
12. Editar precio y capacidad de entradas.
13. Publicar o pasar evento a borrador.
14. Cancelar o finalizar eventos.
15. Eliminar evento sin ventas.
16. Protección contra eliminación de eventos con ventas.
17. Compra demo de entradas.
18. Generación de orden y tickets digitales.
19. Validación de entradas por código.
20. Panel administrativo con usuarios, roles, eventos, ventas y moderación.

## Acciones administrativas adicionales
- Cambiar roles de usuarios.
- Eliminar usuarios sin historial.
- Publicar/cancelar/finalizar eventos.
- Eliminar eventos sin ventas.
- Validar entradas desde `/validar-entradas`.

## Seguridad académica
- CSRF en formularios.
- Validación de datos.
- Contraseñas con hash de Laravel.
- Middleware de roles.
- Autorización de organizadores sobre sus propios eventos.
- Protección para no eliminar eventos con ventas.
- Protección para no eliminar el último administrador.

## XAMPP sin miedo
No cierres XAMPP a la fuerza mientras MySQL está funcionando. Al terminar una sesión normal:

1. Detén Laravel con `Ctrl + C` en la terminal.
2. En XAMPP pulsa **Stop** en MySQL.
3. Si usas Apache, pulsa **Stop** en Apache.
4. Luego cierra XAMPP.

El proyecto **no necesita copiarse dentro de `htdocs`**. Puede estar en el Escritorio u otra carpeta y ejecutarse con `php artisan serve`.


## Verificación por código Gmail
Consulta `GUIA_VERIFICACION_GMAIL_XAMPP.md` para configurar SMTP Gmail, ejecutar la migración segura y probar códigos de verificación de 6 dígitos. No ejecutes `migrate:fresh` si deseas conservar tus datos.

