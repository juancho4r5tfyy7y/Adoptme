<?php
/**
 * ADOPT ME — Front controller (único punto de entrada).
 * Lee ?r=ruta, valida el rol de la sesión real y delega al controlador.
 */
ini_set('display_errors', '0');
ini_set('session.use_strict_mode', '1');
session_set_cookie_params([
    'httponly' => true, 'samesite' => 'Lax',
    'secure' => !empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off',
]);
session_start();

define('BASE_URL', rtrim(str_replace('\\', '/', dirname($_SERVER['SCRIPT_NAME'])), '/'));
define('APP_PATH', dirname(__DIR__) . '/app');

// Carga de las tres piezas MVC y de la configuración.
$rutas = require APP_PATH . '/config/config.php';
require APP_PATH . '/views/funciones.php';
require APP_PATH . '/models/Modelo.php';
require APP_PATH . '/controllers/Controlador.php';

$ruta = $_GET['r'] ?? 'home';
// Solo las rutas declaradas pueden ejecutarse.
if (!is_string($ruta) || !isset($rutas[$ruta])) {
    (new Controlador())->noEncontrado();
    exit;
}
[$controlador, $metodo, $rolesPermitidos] = $rutas[$ruta];
$esPost = in_array($ruta, [
    'login-post',
    'registro-post',
    'logout',
    'admin/usuarios-crear',
    'admin/usuarios-actualizar',
    'admin/usuarios-estado',
    'admin/usuarios-eliminar',
], true);
if ($_SERVER['REQUEST_METHOD'] !== ($esPost ? 'POST' : 'GET')) {
    http_response_code(405);
    header('Allow: ' . ($esPost ? 'POST' : 'GET'));
    exit('Método no permitido.');
}
if ($esPost) {
    foreach ($_POST as $valor) {
        if (!is_string($valor)) { http_response_code(400); exit('Solicitud inválida.'); }
    }
    if (!hash_equals(csrf_token(), $_POST['csrf'] ?? '')) {
        http_response_code(403);
        exit('Solicitud inválida. Recarga la página.');
    }
}
try {
    // Los permisos se consultan de nuevo para detectar cambios o revocaciones.
    if (isset($_SESSION['user']) && $ruta !== 'logout') {
        $registro = Usuario::buscarPorId((int) ($_SESSION['user']['id'] ?? 0));
        $sesion = $registro ? Usuario::datosSesion($registro) : null;
        if ($sesion === null) unset($_SESSION['user']);
        else $_SESSION['user'] = $sesion;
    }
    if ($rolesPermitidos !== null) {
        if (!isset($_SESSION['user'])) {
            header('Location: ' . url('login'));
            exit;
        }
        if (!in_array($_SESSION['user']['rol'], $rolesPermitidos, true)) {
            (new Controlador())->noEncontrado();
            exit;
        }
    }
    (new $controlador())->$metodo();
} catch (PDOException $error) {
    error_log('ADOPT ME: error de acceso a la base de datos.');
    http_response_code(503);
    exit('Base de datos no disponible. Verifica la configuración del servidor.');
}
