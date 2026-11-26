# Entradas Perú — Verificación de correo por código

## Qué incorpora
- Código aleatorio de 6 dígitos enviado por SMTP.
- Código guardado como hash (no se almacena en texto plano).
- Caducidad de 10 minutos.
- Límite de intentos de verificación y de inicio de sesión.
- Reenvío con espera de 60 segundos y límite de peticiones.
- No permite iniciar sesión hasta verificar el correo.
- Contraseña mínima de 10 caracteres con mayúscula, minúscula y número.
- Las cuentas de demostración del seeder quedan verificadas para poder probar los paneles.

## 1. Antes de empezar
Haz una copia de seguridad de la carpeta del proyecto. No cierres XAMPP a la fuerza. En XAMPP Control Panel inicia MySQL (Apache solo es necesario si usas phpMyAdmin; Laravel se inicia con `php artisan serve`).

## 2. Abrir proyecto en VS Code
Abre la carpeta `entradas-peru-laravel` y abre Terminal > New Terminal. Ejecuta:

```powershell
composer install
Copy-Item .env.example .env -ErrorAction SilentlyContinue
```

Si ya tienes `.env`, NO lo sobrescribas; edítalo conservando tus datos actuales. Comprueba `APP_KEY`; si está vacío, ejecuta `php artisan key:generate`.

## 3. Base de datos MySQL
En `http://localhost/phpmyadmin` crea una base de datos llamada `entradas_peru` con cotejamiento `utf8mb4_unicode_ci` (si aún no existe). En `.env`:

```env
APP_ENV=local
APP_DEBUG=true
APP_URL=http://127.0.0.1:8000
DB_CONNECTION=mysql
DB_HOST=127.0.0.1
DB_PORT=3306
DB_DATABASE=entradas_peru
DB_USERNAME=root
DB_PASSWORD=
```

Adapta usuario/contraseña a tu instalación. NO ejecutes `php artisan migrate:fresh`, porque borra las tablas y sus datos. Ejecuta únicamente:

```powershell
php artisan optimize:clear
php artisan migrate
```

La nueva migración agrega columnas a `users`; no borra las cuentas existentes.

## 4. Configurar Gmail de forma segura
Usa una cuenta Gmail que controles. Activa la verificación en dos pasos de Google y crea una **contraseña de aplicación** en la configuración de seguridad de tu cuenta de Google. Si Google no ofrece esa opción, sigue su ayuda oficial; no uses tu contraseña normal de Gmail.

En `.env`, coloca:

```env
MAIL_MAILER=smtp
MAIL_SCHEME=smtp
MAIL_HOST=smtp.gmail.com
MAIL_PORT=587
MAIL_USERNAME=tu-cuenta@gmail.com
MAIL_PASSWORD=abcdefghijklmnop
MAIL_FROM_ADDRESS=tu-cuenta@gmail.com
MAIL_FROM_NAME="Entradas Perú"
```

Reemplaza los ejemplos por tu correo y contraseña de aplicación. Escribe la contraseña de aplicación sin espacios. **No compartas ni publiques `.env`, la contraseña ni claves en capturas o repositorios.** No pongas credenciales reales en `.env.example`.

Luego ejecuta:

```powershell
php artisan config:clear
php artisan optimize:clear
```

## 5. Ejecutar

```powershell
php artisan route:list
php artisan serve
```

Abre `http://127.0.0.1:8000` y registra una cuenta con un correo al que tengas acceso. Revisa Recibidos y Spam. Introduce el código de 6 dígitos en la pantalla de verificación. Después ya podrás iniciar sesión.

## 6. Cuentas demo (si se ejecutó el seeder previamente)
- Admin: `admin@entradasperu.test` / `Admin12345`
- Organizador: `organizador@entradasperu.test` / `Organizador123`
- Cliente: `cliente@entradasperu.test` / `Cliente12345`

Estas cuentas de prueba se marcan verificadas por el seeder. No uses estas contraseñas en producción. No ejecutes `db:seed` si ya existen usuarios y no sabes si el seeder está protegido contra duplicados.

## 7. Si el correo no llega
1. Revisa Spam.
2. Confirma `MAIL_USERNAME`, `MAIL_PASSWORD`, `MAIL_FROM_ADDRESS`.
3. Asegúrate de usar una contraseña de aplicación, no tu contraseña habitual.
4. Ejecuta `php artisan config:clear`.
5. Revisa `storage/logs/laravel.log`.
6. En caso de fallo, el registro permanece sin verificar y puedes pulsar Reenviar código tras corregir SMTP.

## 8. Seguridad / límites
Esto es una implementación académica. Para producción pública se recomienda además CAPTCHA o Turnstile, políticas de privacidad, recuperación de contraseña, monitoreo antiabuso, HTTPS, copias de seguridad y pruebas de integración. La verificación de email reduce cuentas falsas, pero no demuestra identidad real ni impide por sí sola todos los registros automatizados.
