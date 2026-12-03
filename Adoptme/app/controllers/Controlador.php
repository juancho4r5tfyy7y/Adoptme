<?php
/** Autenticación, navegación y renderizado de interfaces. */
class Controlador
{
    /**
     * @param string $vista Ruta relativa dentro de app/views, sin extensión.
     * @param array $datos Variables disponibles en la vista.
     * @param string $layout main, panel, auth o auto.
     */
    protected function render(
        string $vista,
        array $datos = [],
        string $layout = 'panel'
    ): void {
        /**recuperar sesion */
        $user = $_SESSION['user'] ?? null;

        if (!is_array($user)) {
            $user = null;
        }

        /**si el usuario esta autenticado usara el diseño panel, si no el de main */
        if ($layout === 'auto') {
            $layout = $user ? 'panel' : 'main';
        }

        // EXTR_SKIP evita que los datos de una vista sobrescriban variables internas.
        extract($datos, EXTR_SKIP);
        $titulo = $titulo ?? APP_NOMBRE;

        ob_start();
        require APP_PATH . "/views/{$vista}.php";
        $contenido = (string) ob_get_clean();

        require APP_PATH . "/views/layouts/{$layout}.php";
    }

    // Admin muestra el panel del dashboard
    public function adminDashboard(): void
    {
        $this->render('admin/dashboard', ['titulo' => 'Panel de administración', 'mascotas' => mascotas_vista(), 'solicitudes' => solicitudes_vista(), 'nUsuarios' => '—', 'nRefugios' => '—'], 'panel');
    }

    public function adminUsuarios(): void
    {
        $this->render('admin/usuarios', [
            'titulo' => 'Usuarios',
            'usuarios' => Usuario::listarParaAdmin(),
        ], 'panel');
    }

    public function adminUsuarioCrear(): void
    {
        $validacion = $this->validarDatosUsuarioAdmin($_POST, true);
        if (!$validacion['ok']) {
            $_SESSION['error'] = $validacion['error'];
            header('Location: ' . url('admin/usuarios'));
            exit;
        }

        $datos = $validacion['datos'];

        if (Usuario::existeCorreo($datos['correo']) || Usuario::existeDocumento($datos['documento'])) {
            $_SESSION['error'] = 'El correo o número de documento ya están registrados.';
            header('Location: ' . url('admin/usuarios'));
            exit;
        }

        $pdo = Database::conectar();

        try {
            $pdo->beginTransaction();

            $usuarioId = Usuario::crear([
                'nombres' => $datos['nombres'],
                'apellidos' => $datos['apellidos'],
                'documento' => $datos['documento'],
                'telefono' => $datos['telefono'],
                'direccion' => $datos['direccion'],
                'correo' => $datos['correo'],
                'password' => $datos['password'],
                'terminos' => 1,
            ]);

            if ($usuarioId === null || $usuarioId <= 0) {
                throw new RuntimeException('No fue posible registrar el usuario.');
            }

            if ($datos['estado'] === 'inactivo' && !Usuario::cambiarEstado($usuarioId, 'inactivo')) {
                throw new RuntimeException('No fue posible establecer el estado inicial del usuario.');
            }

            if ($datos['rol'] === 'admin' && !Usuario::asignarRolAdministrador($usuarioId, true)) {
                throw new RuntimeException('No fue posible asignar el rol de administrador.');
            }

            $pdo->commit();
            $_SESSION['success'] = 'Usuario creado correctamente.';
        } catch (Throwable $error) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            error_log('ADOPT ME - Error al crear usuario desde admin: ' . $error->getMessage());
            $_SESSION['error'] = 'No fue posible crear el usuario. Verifica los datos e inténtalo nuevamente.';
        }

        header('Location: ' . url('admin/usuarios'));
        exit;
    }

    public function adminUsuarioActualizar(): void
    {
        $id = (int) ($_POST['id_usuario'] ?? 0);
        $usuarioActual = Usuario::buscarPorId($id);

        if ($usuarioActual === null || ($usuarioActual['estado_cuenta'] ?? '') === 'eliminado' || Usuario::esCuentaDeRefugio($id)) {
            $_SESSION['error'] = 'El usuario seleccionado no existe o no pertenece al módulo de usuarios.';
            header('Location: ' . url('admin/usuarios'));
            exit;
        }

        $validacion = $this->validarDatosUsuarioAdmin($_POST, false);
        if (!$validacion['ok']) {
            $_SESSION['error'] = $validacion['error'];
            header('Location: ' . url('admin/usuarios'));
            exit;
        }

        $datos = $validacion['datos'];
        $idSesion = (int) ($_SESSION['user']['id'] ?? 0);

        if ($id === $idSesion && ($datos['estado'] !== 'activo' || $datos['rol'] !== 'admin')) {
            $_SESSION['error'] = 'No puedes desactivar tu propia cuenta ni quitarte el rol de administrador.';
            header('Location: ' . url('admin/usuarios'));
            exit;
        }

        if (Usuario::existeCorreoExcluyendoId($datos['correo'], $id)
            || Usuario::existeDocumentoExcluyendoId($datos['documento'], $id)) {
            $_SESSION['error'] = 'El correo o número de documento ya pertenecen a otro usuario.';
            header('Location: ' . url('admin/usuarios'));
            exit;
        }

        $pdo = Database::conectar();

        try {
            $pdo->beginTransaction();

            if (!Usuario::actualizarDesdeAdmin($id, $datos)) {
                throw new RuntimeException('No fue posible actualizar los datos del usuario.');
            }

            if (!Usuario::asignarRolAdministrador($id, $datos['rol'] === 'admin')) {
                throw new RuntimeException('No fue posible actualizar el rol del usuario.');
            }

            $pdo->commit();
            $_SESSION['success'] = 'Usuario actualizado correctamente.';
        } catch (Throwable $error) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            error_log('ADOPT ME - Error al actualizar usuario desde admin: ' . $error->getMessage());
            $_SESSION['error'] = 'No fue posible actualizar el usuario. Inténtalo nuevamente.';
        }

        header('Location: ' . url('admin/usuarios'));
        exit;
    }

    public function adminUsuarioCambiarEstado(): void
    {
        $id = (int) ($_POST['id_usuario'] ?? 0);
        $nuevoEstado = (string) ($_POST['estado'] ?? '');
        $idSesion = (int) ($_SESSION['user']['id'] ?? 0);

        if ($id <= 0 || !in_array($nuevoEstado, ['activo', 'inactivo'], true)) {
            $_SESSION['error'] = 'Solicitud de cambio de estado no válida.';
            header('Location: ' . url('admin/usuarios'));
            exit;
        }

        if ($id === $idSesion && $nuevoEstado === 'inactivo') {
            $_SESSION['error'] = 'No puedes suspender tu propia cuenta de administrador.';
            header('Location: ' . url('admin/usuarios'));
            exit;
        }

        $usuario = Usuario::buscarPorId($id);
        if ($usuario === null || ($usuario['estado_cuenta'] ?? '') === 'eliminado' || Usuario::esCuentaDeRefugio($id)) {
            $_SESSION['error'] = 'El usuario seleccionado no existe o no pertenece al módulo de usuarios.';
            header('Location: ' . url('admin/usuarios'));
            exit;
        }

        if (Usuario::cambiarEstado($id, $nuevoEstado)) {
            $_SESSION['success'] = $nuevoEstado === 'inactivo'
                ? 'Usuario suspendido correctamente.'
                : 'Usuario reactivado correctamente.';
        } else {
            $_SESSION['error'] = 'No fue posible actualizar el estado del usuario.';
        }

        header('Location: ' . url('admin/usuarios'));
        exit;
    }

    public function adminUsuarioEliminar(): void
    {
        $id = (int) ($_POST['id_usuario'] ?? 0);
        $idSesion = (int) ($_SESSION['user']['id'] ?? 0);

        if ($id <= 0) {
            $_SESSION['error'] = 'Usuario no válido.';
            header('Location: ' . url('admin/usuarios'));
            exit;
        }

        if ($id === $idSesion) {
            $_SESSION['error'] = 'No puedes eliminar tu propia cuenta de administrador.';
            header('Location: ' . url('admin/usuarios'));
            exit;
        }

        $usuario = Usuario::buscarPorId($id);
        if ($usuario === null || ($usuario['estado_cuenta'] ?? '') === 'eliminado' || Usuario::esCuentaDeRefugio($id)) {
            $_SESSION['error'] = 'El usuario no existe, ya fue eliminado o no pertenece al módulo de usuarios.';
            header('Location: ' . url('admin/usuarios'));
            exit;
        }

        if (Usuario::eliminarLogico($id)) {
            $_SESSION['success'] = 'Usuario eliminado correctamente.';
        } else {
            $_SESSION['error'] = 'No fue posible eliminar el usuario.';
        }

        header('Location: ' . url('admin/usuarios'));
        exit;
    }

    /** Valida los campos del formulario de creación/edición de usuarios en admin. */
    private function validarDatosUsuarioAdmin(array $input, bool $passwordObligatoria): array
    {
        $nombres = trim((string) ($input['nombres'] ?? ''));
        $apellidos = trim((string) ($input['apellidos'] ?? ''));
        $documento = trim((string) ($input['documento'] ?? ''));
        $correo = strtolower(trim((string) ($input['correo'] ?? '')));
        $telefono = trim((string) ($input['telefono'] ?? ''));
        $direccion = trim((string) ($input['direccion'] ?? ''));
        $estado = (string) ($input['estado'] ?? 'activo');
        $rol = (string) ($input['rol'] ?? 'usuario');
        $password = (string) ($input['password'] ?? '');
        $confirmPassword = (string) ($input['confirm_password'] ?? '');

        if ($nombres === '' || $apellidos === '' || $documento === '' || $correo === '') {
            return ['ok' => false, 'error' => 'Nombres, apellidos, documento y correo son obligatorios.', 'datos' => []];
        }

        if (strlen($nombres) > 100 || strlen($apellidos) > 100 || strlen($correo) > 150
            || strlen($telefono) > 20 || strlen($direccion) > 255) {
            return ['ok' => false, 'error' => 'Uno o más campos superan la longitud máxima permitida.', 'datos' => []];
        }

        if (!preg_match('/^\d{6,12}$/', $documento)) {
            return ['ok' => false, 'error' => 'El número de documento debe tener entre 6 y 12 dígitos.', 'datos' => []];
        }

        if (!filter_var($correo, FILTER_VALIDATE_EMAIL)) {
            return ['ok' => false, 'error' => 'Ingresa un correo electrónico válido.', 'datos' => []];
        }

        if (!in_array($estado, ['activo', 'inactivo'], true)) {
            return ['ok' => false, 'error' => 'Estado de cuenta no válido.', 'datos' => []];
        }

        if (!in_array($rol, ['usuario', 'admin'], true)) {
            return ['ok' => false, 'error' => 'Rol seleccionado no válido.', 'datos' => []];
        }

        if ($passwordObligatoria || $password !== '' || $confirmPassword !== '') {
            if (strlen($password) < 8 || strlen($password) > 72 || str_contains($password, "\0")) {
                return ['ok' => false, 'error' => 'La contraseña debe tener entre 8 y 72 caracteres.', 'datos' => []];
            }
            if ($password !== $confirmPassword) {
                return ['ok' => false, 'error' => 'Las contraseñas no coinciden.', 'datos' => []];
            }
        }

        return [
            'ok' => true,
            'error' => null,
            'datos' => [
                'nombres' => $nombres,
                'apellidos' => $apellidos,
                'documento' => $documento,
                'correo' => $correo,
                'telefono' => $telefono,
                'direccion' => $direccion,
                'estado' => $estado,
                'rol' => $rol,
                'password' => $password,
            ],
        ];
    }

    public function adminRefugios(): void
    {
        $this->render('admin/refugios', [
            'titulo' => 'Refugios',
            'refugios' => Refugio::listarParaAdmin(),
        ], 'panel');
    }

    public function adminSolicitudes(): void
    {
        $this->render('admin/solicitudes', ['titulo' => 'Solicitudes', 'solicitudes' => solicitudes_vista()], 'panel');
    }

    public function adminReportes(): void
    {
        $this->render('admin/reportes', ['titulo' => 'Reportes', 'mascotas' => mascotas_vista(), 'solicitudes' => solicitudes_vista()], 'panel');
    }

    // Adoptante
    public function adoptanteDashboard(): void
    {
        $this->render('usuario/dashboard', ['titulo' => 'Mi panel', 'solicitudes' => solicitudes_vista(), 'recomendadas' => mascotas_vista()], 'panel');
    }

    public function adoptanteFavoritos(): void
    {
        $this->render('usuario/favoritos', ['titulo' => 'Favoritos', 'mascotas' => mascotas_vista()], 'panel');
    }

    public function adoptanteSolicitud(): void
    {
        $this->render('usuario/solicitud', ['titulo' => 'Solicitud de adopción', 'm' => mascota_vista()], 'panel');
    }

    public function adoptanteSeguimiento(): void
    {
        $this->render('usuario/seguimiento', ['titulo' => 'Mis solicitudes', 'solicitudes' => solicitudes_vista()], 'panel');
    }

    public function adoptantePerfil(): void
    {
        $this->render('usuario/perfil', ['titulo' => 'Mi perfil', 'perfil' => Usuario::buscarPorId((int) $_SESSION['user']['id']) ?? []], 'panel');
    }

    // Auth
    public function login(): void
    {
        $this->render('auth/login', ['titulo' => 'Iniciar sesión'], 'auth');
    }

    public function procesarLogin(): void
    {
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            header('Location: ' . url('login'));
            exit;
        }

        $correo = strtolower(trim((string) ($_POST['email'] ?? '')));
        $password = (string) ($_POST['password'] ?? '');

        if ($correo === '' || $password === '') {
            $_SESSION['error'] = 'Debes ingresar tu correo y contraseña.';
            header('Location: ' . url('login'));
            exit;
        }

        $usuario = Usuario::autenticar($correo, $password);

        if ($usuario === null) {
            $_SESSION['error'] = 'Credenciales inválidas. Verifica tus datos.';
            header('Location: ' . url('login'));
            exit;
        }

        $sesion = Usuario::datosSesion($usuario);
        if ($sesion === null) {
            $_SESSION['error'] = 'La cuenta no está habilitada.';
            header('Location: ' . url('login'));
            exit;
        }
        session_regenerate_id(true);
        $_SESSION = ['user' => $sesion];
        $rol = $sesion['rol'];

        $destino = [
            'usuario' => 'dashboard',
            'refugio' => 'refugio/dashboard',
            'admin' => 'admin/dashboard',
        ][$rol];

        header('Location: ' . url($destino));
        exit;
    }

    public function registro(): void
    {
        $this->render('auth/registro', ['titulo' => 'Crear cuenta'], 'auth');
    }

    public function procesarRegistro(): void
    {
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            header('Location: ' . url('registro'));
            exit;
        }

        $tipo = (string) ($_POST['tipo'] ?? 'usuarios');
        if (!in_array($tipo, ['usuarios', 'refugio'], true)) {
            http_response_code(400);
            return;
        }

        $nombres = trim((string) ($_POST['nombre'] ?? ''));
        $documento = trim((string) ($_POST['documento'] ?? ''));
        $telefono = trim((string) ($_POST['telefono'] ?? ''));
        $correo = strtolower(trim((string) ($_POST['email'] ?? '')));
        $direccion = trim((string) ($_POST['direccion'] ?? ''));
        $nombreAdmin = trim((string) ($_POST['nombre_admin'] ?? ''));
        $correoAdmin = strtolower(trim((string) ($_POST['correo_admin'] ?? '')));
        $documentoAdmin = trim((string) ($_POST['documento_admin'] ?? ''));
        $passwordAdmin = (string) ($_POST['password_admin'] ?? '');
        $confirmarPasswordAdmin = (string) ($_POST['confirm_password_admin'] ?? '');
        $password = (string) ($_POST['password'] ?? '');
        $confirmar = (string) ($_POST['confirm_password'] ?? '');
        $terminos = !empty($_POST['terminos']);

        if ($nombres === ''
            || $documento === ''
            || $telefono === ''
            || $correo === ''
            || $direccion === ''
            || $password === ''
            || $confirmar === ''
            || ($tipo === 'refugio'
                && ($nombreAdmin === ''
                    || $correoAdmin === ''
                    || $documentoAdmin === ''
                    || $passwordAdmin === ''
                    || $confirmarPasswordAdmin === ''))) {
            $_SESSION['error'] = 'Todos los campos obligatorios deben completarse.';
            header('Location: ' . url('registro'));
            exit;
        }

        if ($password !== $confirmar) {
            $_SESSION['error'] = 'Las contraseñas no coinciden.';
            header('Location: ' . url('registro'));
            exit;
        }

        if ($tipo === 'refugio' && $passwordAdmin !== $confirmarPasswordAdmin) {
            $_SESSION['error'] = 'La contraseña inicial del administrador no coincide.';
            header('Location: ' . url('registro'));
            exit;
        }

        if (!filter_var($correo, FILTER_VALIDATE_EMAIL)
            || ($tipo === 'refugio' && !filter_var($correoAdmin, FILTER_VALIDATE_EMAIL))
            || strlen($password) < 8 || strlen($password) > 72
            || strlen($nombres) > 100 || strlen($documento) > 20
            || strlen($correo) > 150 || strlen($telefono) > 20 || strlen($direccion) > 255
            || ($tipo === 'usuarios' && !preg_match('/^\d{6,12}$/', $documento))
            || ($tipo === 'refugio'
                && (strlen($passwordAdmin) < 8 || strlen($passwordAdmin) > 72 || strlen($nombreAdmin) > 100 || strlen($correoAdmin) > 150 || !preg_match('/^\d{6,12}$/', $documentoAdmin)))) {
            $_SESSION['error'] = 'Ingresa correos válidos, un documento de administrador de 6 a 12 dígitos y contraseñas de al menos 8 caracteres.';
            header('Location: ' . url('registro'));
            exit;
        }

        if (!$terminos) {
            $_SESSION['error'] = 'Debes aceptar los términos y condiciones.';
            header('Location: ' . url('registro'));
            exit;
        }

        $pdo = Database::conectar();
        $usuarioId = null;
        $refugioId = null;

        try {
            $pdo->beginTransaction();
            $usuarioId = Usuario::crear([
                'nombres' => $nombres,
                'apellidos' => $tipo === 'refugio' ? 'Refugio' : 'Usuario',
                'documento' => $documento,
                'telefono' => $telefono,
                'direccion' => $direccion,
                'correo' => $correo,
                'password' => $password,
                'terminos' => 1,
            ]);

            if ($usuarioId === null) {
                $pdo->rollBack();
                $_SESSION['error'] = 'El correo o documento ya están registrados.';
                header('Location: ' . url('registro'));
                exit;
            }

            if ($tipo === 'refugio') {
                $refugioId = Refugio::crear([
                    'nombre' => $nombres,
                    'direccion' => $direccion,
                    'telefono' => $telefono,
                    'correo' => $correo,
                    'documento' => $documento,
                    'tipo' => 'fundación',
                    'nombre_contacto' => $nombreAdmin,
                    'cargo_contacto' => 'Administrador',
                    'correo_contacto' => $correoAdmin,
                ], $usuarioId);

                if ($refugioId === null) {
                    throw new RuntimeException('No fue posible crear el refugio.');
                }

                $administradorId = Usuario::crear([
                    'nombres' => $nombreAdmin,
                    'apellidos' => 'Administrador',
                    'documento' => $documentoAdmin,
                    'correo' => $correoAdmin,
                    'password' => $passwordAdmin,
                    'terminos' => 0,
                ]);

                if ($administradorId === null) {
                    $pdo->rollBack();
                    $_SESSION['error'] = 'El correo o documento del administrador ya están registrados.';
                    header('Location: ' . url('registro'));
                    exit;
                }

                if (!Refugio::agregarAdministrador($refugioId, $administradorId, $correoAdmin)) {
                    throw new RuntimeException('No fue posible vincular al administrador con el refugio.');
                }
            }

            $pdo->commit();
        } catch (Throwable $error) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }

            error_log('ADOPT ME - No fue posible completar el registro: ' . $error->getMessage());
            $_SESSION['error'] = 'No fue posible completar el registro. Revisa si el correo o documento ya están registrados.';
            header('Location: ' . url('registro'));
            exit;
        }

        $sesion = Usuario::datosSesion(Usuario::buscarPorId($usuarioId) ?? []);
        if ($sesion === null) {
            header('Location: ' . url('login'));
            exit;
        }
        session_regenerate_id(true);
        $_SESSION = ['user' => $sesion];

        $destino = $_SESSION['user']['rol'] === 'refugio' ? 'refugio/dashboard' : 'dashboard';
        header('Location: ' . url($destino));
        exit;
    }

    public function recuperar(): void
    {
        $this->render('auth/recuperar', ['titulo' => 'Recuperar contraseña'], 'auth');
    }

    public function logout(): void
    {
        $_SESSION = [];
        if (ini_get('session.use_cookies')) {
            $cookie = session_get_cookie_params();
            setcookie(session_name(), '', time() - 42000, $cookie['path'], $cookie['domain'], $cookie['secure'], $cookie['httponly']);
        }
        session_destroy();

        header('Location: ' . url('home'));
        exit;
    }

    // Cuenta
    public function notificaciones(): void
    {
        $this->render('notificaciones', [
            'titulo' => 'Notificaciones',
            'lista' => [],
        ]);
    }

    // Public
    public function inicio(): void
    {
        $this->render('public/home', ['titulo' => 'Inicio', 'destacadas' => mascotas_vista()], 'main');
    }

    public function catalogo(): void
    {
        $this->render('public/catalogo', ['titulo' => 'Catálogo', 'mascotas' => mascotas_vista()], 'auto');
    }

    public function detalle(): void
    {
        $this->render('public/detalle', ['titulo' => 'Vista previa', 'm' => mascota_vista(), 'refugio' => null], 'auto');
    }

    public function noEncontrado(): void
    {
        http_response_code(404);
        $this->render('public/404', ['titulo' => 'Página no encontrada'], 'main');
    }

    // Refugio
    public function refugioDashboard(): void
    {
        $this->render('refugio/dashboard', ['titulo' => 'Panel del refugio', 'mascotas' => mascotas_vista(), 'solicitudes' => solicitudes_vista()], 'panel');
    }

    public function refugioMascotas(): void
    {
        $this->render('refugio/mascotas', ['titulo' => 'Gestión de mascotas', 'mascotas' => mascotas_vista()], 'panel');
    }

    public function refugioFormMascota(): void
    {
        $this->render('refugio/form_mascota', ['titulo' => isset($_GET['id']) ? 'Editar mascota (vista previa)' : 'Nueva mascota', 'm' => isset($_GET['id']) ? mascota_vista() : null], 'panel');
    }

    public function refugioSolicitudes(): void
    {
        $this->render('refugio/solicitudes', ['titulo' => 'Solicitudes recibidas', 'solicitudes' => solicitudes_vista(), 'mostrarControlesVista' => true], 'panel');
    }

    public function refugioPerfil(): void
    {
        $this->render('refugio/perfil', ['titulo' => 'Perfil del refugio', 'r' => array_fill_keys(['nombre','tipo','anio','ciudad','correo','telefono','contacto','cargo'], ''), 'administrador' => null], 'panel');
    }
}
