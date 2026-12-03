# ADOPT ME — versión compacta para exposición

## Ejecutar
PHP 8+ con pdo_mysql y MySQL. Conserva tu base adopt_me existente; si es nueva, importa database/schema.sql. Configura las credenciales en app/config/config.php (por defecto localhost, adopt_me, root, clave vacía). Desde la carpeta del proyecto ejecuta `php -S localhost:8000 -t public` y abre http://localhost:8000. En XAMPP puedes usar C:/xampp/php/php.exe en lugar de php. Solo public debe estar expuesto por HTTP.

## Explicación MVC
- Modelo.php: conexión PDO, consultas de usuarios y registro de refugios para autenticación.
- Controlador.php: login, registro, logout y navegación de los roles.
- views/: interfaces originales por módulo; funciones.php contiene utilidades de presentación y CSRF.
- config.php: configuración MySQL y rutas autorizadas.
- public/index.php: entrada, sesión, validación de permisos y despacho.
- estilos.css y app.js: presentación e interacciones visuales.
- Bootstrap: solo CSS y JS necesarios. schema.sql se mantiene intacto.

Las operaciones de negocio están desactivadas; los ejemplos visuales no son registros reales. El registro público no concede rol de administrador. La autenticación requiere la base real. No se ha probado contra MySQL en este entorno.
