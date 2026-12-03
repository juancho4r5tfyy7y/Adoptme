<?php

/** Conexión PDO reutilizable a la base de datos MySQL. */
class Database
{
    private static ?PDO $pdo = null;

    public static function conectar(): PDO
    {
        if (self::$pdo === null) {
            $dsn = sprintf(
                'mysql:host=%s;dbname=%s;charset=utf8mb4',
                BD_HOST,
                BD_NOMBRE
            );

            self::$pdo = new PDO($dsn, BD_USUARIO, BD_CLAVE, [
                PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
                PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                PDO::ATTR_EMULATE_PREPARES => false,
            ]);
        }

        return self::$pdo;
    }
}

/**
 * Gestión de usuarios reales para autenticación y registro.
 */
class Usuario
{
    public static function buscarPorCorreo(string $correo): ?array
    {
        $correo = strtolower(trim($correo));

        if ($correo === '') {
            return null;
        }

        $consulta = Database::conectar()->prepare(
            'SELECT * FROM usuarios WHERE correo = :correo LIMIT 1'
        );
        $consulta->execute([':correo' => $correo]);

        $registro = $consulta->fetch();
        return is_array($registro) ? $registro : null;
    }

    public static function buscarPorId(int $id): ?array
    {
        if ($id <= 0) {
            return null;
        }

        $consulta = Database::conectar()->prepare(
            'SELECT * FROM usuarios WHERE id_usuario = :id LIMIT 1'
        );
        $consulta->execute([':id' => $id]);

        $registro = $consulta->fetch();
        return is_array($registro) ? $registro : null;
    }

    public static function existeCorreo(string $correo): bool
    {
        return self::buscarPorCorreo($correo) !== null;
    }

    public static function existeDocumento(string $documento): bool
    {
        $documento = trim($documento);

        if ($documento === '') {
            return false;
        }

        $consulta = Database::conectar()->prepare(
            'SELECT 1 FROM usuarios WHERE numero_documento = :documento LIMIT 1'
        );
        $consulta->execute([':documento' => $documento]);

        return $consulta->fetchColumn() !== false;
    }

    public static function tieneRolAdministrador(int $id): bool
    {
        if ($id <= 0) {
            return false;
        }

        $consulta = Database::conectar()->prepare(
            "SELECT 1
             FROM usuarios_roles ur
             INNER JOIN roles r ON r.id_rol = ur.id_rol
             WHERE ur.id_usuario = :id
               AND LOWER(r.nombre_rol) IN ('administrador', 'admin')
             LIMIT 1"
        );
        $consulta->execute([':id' => $id]);

        return $consulta->fetchColumn() !== false;
    }

    /** Construye la sesión desde las relaciones de acceso existentes. */
    public static function datosSesion(array $usuario): ?array
    {
        if (($usuario['estado_cuenta'] ?? '') !== 'activo') return null;
        $id = (int) $usuario['id_usuario'];
        $admin = self::tieneRolAdministrador($id);
        $refugio = Refugio::buscarPorUsuario($id);
        if (!$admin && $refugio && $refugio['estado_cuenta'] !== 'activo') return null;
        return [
            'id' => $id,
            'nombre' => trim($usuario['nombres'] . ' ' . $usuario['apellidos']),
            'email' => $usuario['correo'],
            'rol' => $admin ? 'admin' : ($refugio ? 'refugio' : 'usuario'),
            'refugio_id' => $refugio ? (int) $refugio['id_refugio'] : null,
        ];
    }

    /*  autenticar comprueba las credenciales del usuario durante el inicio de sesion*/ 
    public static function autenticar(string $correo, string $password): ?array
    {
        $usuario = self::buscarPorCorreo($correo);

        if (!$usuario) {
            return null;
        }

        if (($usuario['estado_cuenta'] ?? '') !== 'activo') {
            return null;
        }

        if (!password_verify($password, (string) $usuario['contrasena'])) {
            return null;
        }

        return $usuario;
    }

    public static function crear(array $datos): ?int
    {
        /**extrae los valores del formulario */
        $correo = strtolower(trim((string) ($datos['correo'] ?? '')));
        $password = (string) ($datos['password'] ?? '');
        $nombres = trim((string) ($datos['nombres'] ?? ''));
        $apellidos = trim((string) ($datos['apellidos'] ?? ''));
        $documento = trim((string) ($datos['documento'] ?? ''));
        $telefono = trim((string) ($datos['telefono'] ?? ''));
        $direccion = trim((string) ($datos['direccion'] ?? ''));
        $terminos = !empty($datos['terminos']) ? 1 : 0;

        /** valida que los datos sean correctos */
        if (!filter_var($correo, FILTER_VALIDATE_EMAIL)
            || (strlen($password) < 8 || strlen($password) > 72 || str_contains($password, "\0"))
            || $nombres === ''
            || $documento === '') {
            return null;
        }

           /*valida para evitar que se ingrse un correo o documento que ya exista */
        if (self::existeCorreo($correo) || self::existeDocumento($documento)) {
            return null;
        }
        /** permite almacenar una version hash protegida en la bd en lugar de guardarla
         * directamente
        */
        $contrasena = password_hash($password, PASSWORD_BCRYPT);
        $apellidos = $apellidos === '' ? 'Usuario' : $apellidos;

        /** liego el insert ala Base de datos */
        $consulta = Database::conectar()->prepare(
            'INSERT INTO usuarios (
                nombres,
                apellidos,
                numero_documento,
                correo,
                telefono,
                direccion,
                contrasena,
                terminos_aceptados,
                fecha_aceptacion_terminos
            ) VALUES (
                :nombres,
                :apellidos,
                :documento,
                :correo,
                :telefono,
                :direccion,
                :contrasena,
                :terminos,
                CASE WHEN :fecha_aceptacion_terminos = 1 THEN NOW() ELSE NULL END
            )'
        );

        /** y ejecuta la consulta */

        $consulta->execute([
            ':nombres' => $nombres,
            ':apellidos' => $apellidos,
            ':documento' => $documento,
            ':correo' => $correo,
            ':telefono' => $telefono,
            ':direccion' => $direccion,
            ':contrasena' => $contrasena,
            ':terminos' => $terminos,
            ':fecha_aceptacion_terminos' => $terminos,
        ]);

        return (int) Database::conectar()->lastInsertId();
    }

    public static function existeCorreoExcluyendoId(string $correo, int $excluirId): bool
    {
        $correo = strtolower(trim($correo));
        if ($correo === '') {
            return false;
        }

        $consulta = Database::conectar()->prepare(
            'SELECT 1 FROM usuarios WHERE correo = :correo AND id_usuario <> :id LIMIT 1'
        );
        $consulta->execute([
            ':correo' => $correo,
            ':id' => $excluirId,
        ]);

        return $consulta->fetchColumn() !== false;
    }

    public static function existeDocumentoExcluyendoId(string $documento, int $excluirId): bool
    {
        $documento = trim($documento);
        if ($documento === '') {
            return false;
        }

        $consulta = Database::conectar()->prepare(
            'SELECT 1 FROM usuarios WHERE numero_documento = :documento AND id_usuario <> :id LIMIT 1'
        );
        $consulta->execute([
            ':documento' => $documento,
            ':id' => $excluirId,
        ]);

        return $consulta->fetchColumn() !== false;
    }

    /** Indica si el usuario corresponde a una cuenta institucional propietaria en la tabla refugios. */
    public static function esCuentaDeRefugio(int $idUsuario): bool
    {
        if ($idUsuario <= 0) {
            return false;
        }

        $consulta = Database::conectar()->prepare(
            'SELECT 1 FROM refugios WHERE id_usuario = :id_prop LIMIT 1'
        );
        $consulta->execute([':id_prop' => $idUsuario]);

        return $consulta->fetchColumn() !== false;
    }

    /** Lista los usuarios (incluidos administradores generales y de refugio), excluyendo cuentas institucionales de refugios y eliminados. */
    public static function listarParaAdmin(): array
    {
        $consulta = Database::conectar()->query(
            "SELECT
                u.id_usuario,
                u.nombres,
                u.apellidos,
                u.numero_documento,
                u.correo,
                u.telefono,
                u.direccion,
                u.estado_cuenta,
                u.fecha_registro,
                EXISTS (
                    SELECT 1
                    FROM usuarios_roles ur
                    INNER JOIN roles r ON r.id_rol = ur.id_rol
                    WHERE ur.id_usuario = u.id_usuario
                      AND LOWER(r.nombre_rol) IN ('administrador', 'admin')
                ) AS es_admin,
                (
                    SELECT rf2.nombre_refugio
                    FROM refugio_miembros rm
                    INNER JOIN refugios rf2 ON rf2.id_refugio = rm.id_refugio
                    WHERE rm.id_usuario = u.id_usuario
                      AND rm.rol_miembro = 'Administrador'
                      AND rm.estado_invitacion = 'aceptada'
                    ORDER BY rm.id_miembro ASC
                    LIMIT 1
                ) AS nombre_refugio_admin
             FROM usuarios u
             WHERE u.estado_cuenta <> 'eliminado'
               AND NOT EXISTS (
                   SELECT 1 FROM refugios rf WHERE rf.id_usuario = u.id_usuario
               )
             ORDER BY u.fecha_registro DESC, u.id_usuario DESC"
        );

        /** esta funcion fecth all obtiene todos los datos encontrados */
        return $consulta->fetchAll();
    }

    /** Actualiza el estado de cuenta de un usuario (activo/inactivo). */
    public static function cambiarEstado(int $id, string $estado): bool
    {
        if ($id <= 0 || !in_array($estado, ['activo', 'inactivo'], true)) {
            return false;
        }

        $consulta = Database::conectar()->prepare(
            "UPDATE usuarios
             SET estado_cuenta = :estado,
                 fecha_desactivacion = CASE
                     WHEN :estado_desact = 'inactivo' THEN COALESCE(fecha_desactivacion, NOW())
                     ELSE NULL
                 END
             WHERE id_usuario = :id
               AND estado_cuenta <> 'eliminado'"
        );

        return $consulta->execute([
            ':estado' => $estado,
            ':estado_desact' => $estado,
            ':id' => $id,
        ]);
    }

    /** Asigna o revoca el rol de Administrador en usuarios_roles. */
    public static function asignarRolAdministrador(int $idUsuario, bool $esAdmin): bool
    {
        if ($idUsuario <= 0) {
            return false;
        }

        $pdo = Database::conectar();

        if ($esAdmin) {
            $consultaRol = $pdo->query(
                "SELECT id_rol
                 FROM roles
                 WHERE LOWER(nombre_rol) IN ('administrador', 'admin')
                 ORDER BY id_rol ASC
                 LIMIT 1"
            );
            $idRol = $consultaRol->fetchColumn();

            if ($idRol === false) {
                return false;
            }

            $consulta = $pdo->prepare(
                'INSERT IGNORE INTO usuarios_roles (id_usuario, id_rol) VALUES (:id_usuario, :id_rol)'
            );

            return $consulta->execute([
                ':id_usuario' => $idUsuario,
                ':id_rol' => (int) $idRol,
            ]);
        }

        $consulta = $pdo->prepare(
            "DELETE ur
             FROM usuarios_roles ur
             INNER JOIN roles r ON r.id_rol = ur.id_rol
             WHERE ur.id_usuario = :id_usuario
               AND LOWER(r.nombre_rol) IN ('administrador', 'admin')"
        );

        return $consulta->execute([':id_usuario' => $idUsuario]);
    }

    /** Actualiza los datos básicos, estado y opcionalmente contraseña desde el panel admin. */
    public static function actualizarDesdeAdmin(int $id, array $datos): bool
    {
        $nombres = trim((string) ($datos['nombres'] ?? ''));
        $apellidos = trim((string) ($datos['apellidos'] ?? ''));
        $documento = trim((string) ($datos['documento'] ?? ''));
        $correo = strtolower(trim((string) ($datos['correo'] ?? '')));
        $telefono = trim((string) ($datos['telefono'] ?? ''));
        $direccion = trim((string) ($datos['direccion'] ?? ''));
        $estado = (string) ($datos['estado'] ?? 'activo');
        $password = (string) ($datos['password'] ?? '');

        if ($id <= 0
            || $nombres === ''
            || $apellidos === ''
            || $documento === ''
            || !filter_var($correo, FILTER_VALIDATE_EMAIL)
            || !in_array($estado, ['activo', 'inactivo'], true)) {
            return false;
        }

        if (self::existeCorreoExcluyendoId($correo, $id)
            || self::existeDocumentoExcluyendoId($documento, $id)) {
            return false;
        }

        $parametros = [
            ':nombres' => $nombres,
            ':apellidos' => $apellidos,
            ':documento' => $documento,
            ':correo' => $correo,
            ':telefono' => $telefono,
            ':direccion' => $direccion,
            ':estado' => $estado,
            ':estado_desact' => $estado,
            ':id' => $id,
        ];

        $sqlPassword = '';
        if ($password !== '') {
            if (strlen($password) < 8 || strlen($password) > 72 || str_contains($password, "\0")) {
                return false;
            }
            $sqlPassword = ', contrasena = :contrasena';
            $parametros[':contrasena'] = password_hash($password, PASSWORD_BCRYPT);
        }

        $consulta = Database::conectar()->prepare(
            "UPDATE usuarios
             SET nombres = :nombres,
                 apellidos = :apellidos,
                 numero_documento = :documento,
                 correo = :correo,
                 telefono = :telefono,
                 direccion = :direccion,
                 estado_cuenta = :estado,
                 fecha_desactivacion = CASE
                     WHEN :estado_desact = 'inactivo' THEN COALESCE(fecha_desactivacion, NOW())
                     ELSE NULL
                 END
                 {$sqlPassword}
             WHERE id_usuario = :id
               AND estado_cuenta <> 'eliminado'"
        );

        return $consulta->execute($parametros);
    }

    /** Realiza el borrado lógico del usuario conservando la integridad referencial. */
    public static function eliminarLogico(int $id): bool
    {
        if ($id <= 0) {
            return false;
        }

        $consulta = Database::conectar()->prepare(
            "UPDATE usuarios
             SET estado_cuenta = 'eliminado',
                 fecha_eliminacion = NOW()
             WHERE id_usuario = :id
               AND estado_cuenta <> 'eliminado'"
        );

        $consulta->execute([':id' => $id]);
        return $consulta->rowCount() > 0;
    }
}

/**
 * Registro y consulta de refugios en la base de datos.
 */
class Refugio
{
    public static function buscarPorUsuario(int $idUsuario): ?array
    {
        if ($idUsuario <= 0) {
            return null;
        }

        $consulta = Database::conectar()->prepare(
            "SELECT r.*
             FROM refugios r
             WHERE r.id_usuario = :id_propietario
                OR EXISTS (
                    SELECT 1
                    FROM refugio_miembros rm
                    WHERE rm.id_refugio = r.id_refugio
                      AND rm.id_usuario = :id_miembro
                      AND rm.rol_miembro = 'Administrador'
                      AND rm.estado_invitacion = 'aceptada'
                )
             LIMIT 1"
        );
        $consulta->execute([
            ':id_propietario' => $idUsuario,
            ':id_miembro' => $idUsuario,
        ]);

        $registro = $consulta->fetch();
        return is_array($registro) ? $registro : null;
    }


    public static function crear(array $datos, int $idUsuario): ?int
    {
        $nombre = trim((string) ($datos['nombre'] ?? ''));
        $direccion = trim((string) ($datos['direccion'] ?? ''));
        $telefono = trim((string) ($datos['telefono'] ?? ''));
        $correo = strtolower(trim((string) ($datos['correo'] ?? '')));
        $documento = trim((string) ($datos['documento'] ?? ''));
        $nombreContacto = trim((string) ($datos['nombre_contacto'] ?? ''));
        $correoContacto = strtolower(trim((string) ($datos['correo_contacto'] ?? '')));
        $cargoContacto = trim((string) ($datos['cargo_contacto'] ?? 'Administrador'));
        /** hay 3 tipos definidos si se ingresa uno que no coincide se pone por defecto
         * fundacion
         */
        $tipo = in_array((string) ($datos['tipo'] ?? ''), ['fundación', 'albergue', 'rescatista_independiente'], true)
            ? (string) $datos['tipo']
            : 'fundación';

        if ($idUsuario <= 0
            || $nombre === ''
            || $direccion === ''
            || $telefono === ''
            || $correo === ''
            || $documento === ''
            || $nombreContacto === ''
            || !filter_var($correoContacto, FILTER_VALIDATE_EMAIL)) {
            return null;
        }

        $consulta = Database::conectar()->prepare(
            'INSERT INTO refugios (
                id_usuario,
                nombre_refugio,
                direccion,
                telefono,
                correo,
                documento_legal,
                tipo_refugio,
                nombre_contacto,
                cargo_contacto,
                correo_contacto
            ) VALUES (
                :id_usuario,
                :nombre_refugio,
                :direccion,
                :telefono,
                :correo,
                :documento_legal,
                :tipo_refugio,
                :nombre_contacto,
                :cargo_contacto,
                :correo_contacto
            )'
        );

        $consulta->execute([
            ':id_usuario' => $idUsuario,
            ':nombre_refugio' => $nombre,
            ':direccion' => $direccion,
            ':telefono' => $telefono,
            ':correo' => $correo,
            ':documento_legal' => $documento,
            ':tipo_refugio' => $tipo,
            ':nombre_contacto' => $nombreContacto,
            ':cargo_contacto' => $cargoContacto,
            ':correo_contacto' => $correoContacto,
        ]);

        return (int) Database::conectar()->lastInsertId();
    }


    public static function agregarAdministrador(int $idRefugio, int $idUsuario, string $correo): bool
    {
        $correo = strtolower(trim($correo));

        if ($idRefugio <= 0 || $idUsuario <= 0 || !filter_var($correo, FILTER_VALIDATE_EMAIL)) {
            return false;
        }

/** primero comprueba si ya hay un admin aceptado en ese refugio */
        $pdo = Database::conectar();
        $consulta = $pdo->prepare(
            "SELECT 1
             FROM refugio_miembros
             WHERE id_refugio = :id_refugio
               AND estado_invitacion = 'aceptada'
               AND rol_miembro = 'Administrador'
             LIMIT 1"
        );
        $consulta->execute([':id_refugio' => $idRefugio]);

        /* * si encuentra uno no dejara seguir */
        if ($consulta->fetchColumn() !== false) {
            return false;
        }

        $consulta = $pdo->prepare(
            "INSERT INTO refugio_miembros (
                id_refugio,
                correo_invitado,
                id_usuario,
                rol_miembro,
                estado_invitacion
             ) VALUES (
                :id_refugio,
                :correo_invitado,
                :id_usuario,
                'Administrador',
                'aceptada'
             )"
        );

        return $consulta->execute([
            ':id_refugio' => $idRefugio,
            ':correo_invitado' => $correo,
            ':id_usuario' => $idUsuario,
        ]);
    }

    /** Lista los refugios reales registrados en la base de datos junto con el conteo de mascotas publicadas. */
    public static function listarParaAdmin(): array
    {
        $consulta = Database::conectar()->query(
            "SELECT
                r.id_refugio,
                r.nombre_refugio,
                r.direccion,
                r.tipo_refugio,
                r.estado_cuenta,
                r.correo,
                r.telefono,
                r.fecha_registro,
                COUNT(m.id_mascota) AS publicadas
             FROM refugios r
             LEFT JOIN mascotas m
               ON m.id_refugio = r.id_refugio
              AND m.estado_publicacion = 'publicado'
             WHERE r.estado_cuenta <> 'eliminado'
             GROUP BY
                r.id_refugio,
                r.nombre_refugio,
                r.direccion,
                r.tipo_refugio,
                r.estado_cuenta,
                r.correo,
                r.telefono,
                r.fecha_registro
             ORDER BY r.fecha_registro DESC, r.id_refugio DESC"
        );

        return $consulta->fetchAll();
    }

}
