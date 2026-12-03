<?php
/** Configuración del servidor; las variables de entorno no se exponen al navegador. */
const APP_NOMBRE = 'ADOPT ME';
define('BD_HOST', getenv('BD_HOST') ?: 'localhost');
define('BD_NOMBRE', getenv('BD_NOMBRE') ?: 'adopt_me');
define('BD_USUARIO', getenv('BD_USUARIO') ?: 'root');
define('BD_CLAVE', getenv('BD_CLAVE') !== false ? getenv('BD_CLAVE') : '');

/**
 * Tabla de rutas: ruta => [controlador, método, roles permitidos].
 * Un valor null en roles indica que la ruta es pública.
 */
$rolUsuarios = ['usuario'];
$rolRefugio = ['refugio'];
$rolAdmin = ['admin'];
$rolesRegistrados = ['usuario', 'refugio', 'admin'];

return [
    'home' => ['Controlador', 'inicio', null],
    'nosotros' => ['Controlador', 'inicio', null],
    'catalogo' => ['Controlador', 'catalogo', null],
    'mascota' => ['Controlador', 'detalle', null],
    'login' => ['Controlador', 'login', null],
    'login-post' => ['Controlador', 'procesarLogin', null],
    'registro' => ['Controlador', 'registro', null],
    'registro-post' => ['Controlador', 'procesarRegistro', null],
    'recuperar' => ['Controlador', 'recuperar', null],
    'logout' => ['Controlador', 'logout', null],
    'notificaciones' => ['Controlador', 'notificaciones', $rolesRegistrados],

    // Adoptante.
    'dashboard' => ['Controlador', 'adoptanteDashboard', $rolUsuarios],
    'favoritos' => ['Controlador', 'adoptanteFavoritos', $rolUsuarios],
    'solicitud' => ['Controlador', 'adoptanteSolicitud', $rolUsuarios],
    'seguimiento' => ['Controlador', 'adoptanteSeguimiento', $rolUsuarios],
    'perfil' => ['Controlador', 'adoptantePerfil', $rolUsuarios],

    // Refugio.
    'refugio/dashboard' => ['Controlador', 'refugioDashboard', $rolRefugio],
    'refugio/mascotas' => ['Controlador', 'refugioMascotas', $rolRefugio],
    'refugio/mascota-form' => ['Controlador', 'refugioFormMascota', $rolRefugio],
    'refugio/solicitudes' => ['Controlador', 'refugioSolicitudes', $rolRefugio],
    'refugio/perfil' => ['Controlador', 'refugioPerfil', $rolRefugio],

    // Administrador.
    'admin/dashboard' => ['Controlador', 'adminDashboard', $rolAdmin],
    'admin/usuarios' => ['Controlador', 'adminUsuarios', $rolAdmin],
    'admin/usuarios-crear' => ['Controlador', 'adminUsuarioCrear', $rolAdmin],
    'admin/usuarios-actualizar' => ['Controlador', 'adminUsuarioActualizar', $rolAdmin],
    'admin/usuarios-estado' => ['Controlador', 'adminUsuarioCambiarEstado', $rolAdmin],
    'admin/usuarios-eliminar' => ['Controlador', 'adminUsuarioEliminar', $rolAdmin],
    'admin/refugios' => ['Controlador', 'adminRefugios', $rolAdmin],
    'admin/solicitudes' => ['Controlador', 'adminSolicitudes', $rolAdmin],
    'admin/reportes' => ['Controlador', 'adminReportes', $rolAdmin],
];
