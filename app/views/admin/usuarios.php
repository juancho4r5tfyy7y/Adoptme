<?php
/** Gestión de usuarios (CRUD) en el panel de administración. */
$idSesion = (int) ($user['id'] ?? 0);
?>
<div class="d-flex justify-content-between align-items-start gap-3 flex-wrap mb-4">
  <div>
    <h1 class="h2 mb-1">Gestión de usuarios</h1>
    <p class="text-secondary mb-0">Administra las cuentas registradas, sus roles y su estado en la plataforma</p>
  </div>
  <button type="button" class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#modal-usuario-crear">
    <i class="bi bi-person-plus me-1"></i>Nuevo usuario
  </button>
</div>

<?php if (!empty($_SESSION['error'])): ?>
  <div class="alert alert-danger small mb-3"><?= e($_SESSION['error']) ?></div>
  <?php unset($_SESSION['error']); ?>
<?php endif; ?>

<?php if (!empty($_SESSION['success'])): ?>
  <div class="alert alert-success small mb-3"><?= e($_SESSION['success']) ?></div>
  <?php unset($_SESSION['success']); ?>
<?php endif; ?>

<div class="card border-0 shadow-sm rounded-4 overflow-hidden">
  <div class="table-responsive">
    <table class="table table-hover mb-0 align-middle">
      <thead>
        <tr>
          <th>Nombre</th>
          <th>Documento</th>
          <th>Correo</th>
          <th>Teléfono</th>
          <th>Rol</th>
          <th>Registro</th>
          <th>Estado</th>
          <th class="text-end">Acciones</th>
        </tr>
      </thead>
      <tbody>
        <?php if (empty($usuarios)): ?>
          <tr>
            <td colspan="8" class="text-center text-secondary py-4">No hay usuarios registrados para mostrar.</td>
          </tr>
        <?php else: ?>
          <?php foreach ($usuarios as $u):
            $idUsuario = (int) $u['id_usuario'];
            $nombreCompleto = trim(($u['nombres'] ?? '') . ' ' . ($u['apellidos'] ?? ''));
            $esAdmin = !empty($u['es_admin']);
            $nombreRefugioAdmin = trim((string) ($u['nombre_refugio_admin'] ?? ''));
            $rolValor = $esAdmin ? 'admin' : 'usuario';
            $estaActivo = (($u['estado_cuenta'] ?? '') === 'activo');
            $esMismoUsuario = ($idUsuario === $idSesion);
            $fechaRegistro = !empty($u['fecha_registro']) ? date('d/m/Y', strtotime((string) $u['fecha_registro'])) : '—';
          ?>
            <tr>
              <td>
                <b><?= e($nombreCompleto) ?></b>
                <?php if ($esMismoUsuario): ?>
                  <span class="badge bg-light text-dark border ms-1">Tú</span>
                <?php endif; ?>
              </td>
              <td><?= e($u['numero_documento']) ?></td>
              <td><?= e($u['correo']) ?></td>
              <td><?= e(($u['telefono'] ?? '') !== '' ? $u['telefono'] : '—') ?></td>
              <td>
                <div class="d-inline-flex flex-wrap gap-1">
                  <?php if ($esAdmin): ?>
                    <span class="badge bg-dark text-white">Administrador</span>
                  <?php endif; ?>
                  <?php if ($nombreRefugioAdmin !== ''): ?>
                    <span class="badge bg-light text-dark border">Admin. de refugio · <?= e($nombreRefugioAdmin) ?></span>
                  <?php endif; ?>
                  <?php if (!$esAdmin && $nombreRefugioAdmin === ''): ?>
                    <span class="badge bg-light text-dark border">Usuario</span>
                  <?php endif; ?>
                </div>
              </td>
              <td><?= e($fechaRegistro) ?></td>
              <td><?= badge((string) $u['estado_cuenta']) ?></td>
              <td class="text-end">
                <div class="d-inline-flex gap-1 flex-wrap justify-content-end">
                  <button
                    type="button"
                    class="btn btn-sm btn-outline-dark"
                    data-bs-toggle="modal"
                    data-bs-target="#modal-usuario-editar"
                    data-usuario-editar
                    data-id="<?= $idUsuario ?>"
                    data-nombres="<?= e($u['nombres']) ?>"
                    data-apellidos="<?= e($u['apellidos']) ?>"
                    data-documento="<?= e($u['numero_documento']) ?>"
                    data-correo="<?= e($u['correo']) ?>"
                    data-telefono="<?= e($u['telefono'] ?? '') ?>"
                    data-direccion="<?= e($u['direccion'] ?? '') ?>"
                    data-estado="<?= e($u['estado_cuenta']) ?>"
                    data-rol="<?= e($rolValor) ?>"
                    data-es-propio="<?= $esMismoUsuario ? '1' : '0' ?>"
                  >
                    <i class="bi bi-pencil-square me-1"></i>Editar
                  </button>
                  <?php if (!$esMismoUsuario): ?>
                    <form id="form-estado-usuario-<?= $idUsuario ?>" method="post" action="<?= url('admin/usuarios-estado') ?>" class="d-inline">
                      <input type="hidden" name="csrf" value="<?= e(csrf_token()) ?>">
                      <input type="hidden" name="id_usuario" value="<?= $idUsuario ?>">
                      <input type="hidden" name="estado" value="<?= $estaActivo ? 'inactivo' : 'activo' ?>">
                      <button
                        type="button"
                        class="btn btn-sm <?= $estaActivo ? 'btn-outline-warning text-dark' : 'btn-outline-success' ?>"
                        data-confirm="<?= $estaActivo ? '¿Suspender la cuenta de ' . e($nombreCompleto) . '? No podrá iniciar sesión, pero conservará sus datos.' : '¿Reactivar la cuenta de ' . e($nombreCompleto) . '? Podrá volver a iniciar sesión.' ?>"
                        data-confirm-title="<?= $estaActivo ? 'Suspender usuario' : 'Reactivar usuario' ?>"
                        data-confirm-form="form-estado-usuario-<?= $idUsuario ?>"
                      >
                        <i class="bi bi-<?= $estaActivo ? 'pause-circle' : 'play-circle' ?> me-1"></i><?= $estaActivo ? 'Suspender' : 'Reactivar' ?>
                      </button>
                    </form>
                    <form id="form-eliminar-usuario-<?= $idUsuario ?>" method="post" action="<?= url('admin/usuarios-eliminar') ?>" class="d-inline">
                      <input type="hidden" name="csrf" value="<?= e(csrf_token()) ?>">
                      <input type="hidden" name="id_usuario" value="<?= $idUsuario ?>">
                      <button
                        type="button"
                        class="btn btn-sm btn-outline-danger"
                        data-confirm="¿Estás seguro de eliminar la cuenta de <?= e($nombreCompleto) ?>? El usuario perderá el acceso a la plataforma."
                        data-confirm-title="Eliminar usuario"
                        data-confirm-form="form-eliminar-usuario-<?= $idUsuario ?>"
                      >
                        <i class="bi bi-trash me-1"></i>Eliminar
                      </button>
                    </form>
                  <?php endif; ?>
                </div>
              </td>
            </tr>
          <?php endforeach; ?>
        <?php endif; ?>
      </tbody>
    </table>
  </div>
</div>

<!-- Modal Crear Usuario -->
<div class="modal fade" id="modal-usuario-crear" tabindex="-1" aria-labelledby="titulo-modal-crear" aria-hidden="true">
  <div class="modal-dialog modal-lg modal-dialog-centered">
    <div class="modal-content border-0 shadow-lg rounded-4">
      <form id="form-usuario-crear" method="post" action="<?= url('admin/usuarios-crear') ?>" data-usuario-form data-password-requerida="1">
        <input type="hidden" name="csrf" value="<?= e(csrf_token()) ?>">
        <div class="modal-header border-0 pb-0 px-4 pt-4">
          <h2 class="modal-title h5 fw-bold" id="titulo-modal-crear">Registrar nuevo usuario</h2>
          <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Cerrar"></button>
        </div>
        <div class="modal-body p-4">
          <div class="alert alert-danger small d-none" data-form-error></div>
          <div class="row g-3">
            <div class="col-md-6">
              <label class="form-label fw-semibold" for="crear-nombres">Nombres *</label>
              <input class="form-control" id="crear-nombres" name="nombres" type="text" maxlength="100" required>
            </div>
            <div class="col-md-6">
              <label class="form-label fw-semibold" for="crear-apellidos">Apellidos *</label>
              <input class="form-control" id="crear-apellidos" name="apellidos" type="text" maxlength="100" required>
            </div>
            <div class="col-md-6">
              <label class="form-label fw-semibold" for="crear-documento">Número de documento *</label>
              <input class="form-control" id="crear-documento" name="documento" type="text" inputmode="numeric" pattern="\d{6,12}" maxlength="20" required>
              <div class="form-text">Entre 6 y 12 dígitos numéricos.</div>
            </div>
            <div class="col-md-6">
              <label class="form-label fw-semibold" for="crear-correo">Correo electrónico *</label>
              <input class="form-control" id="crear-correo" name="correo" type="email" maxlength="150" required>
            </div>
            <div class="col-md-6">
              <label class="form-label fw-semibold" for="crear-telefono">Teléfono</label>
              <input class="form-control" id="crear-telefono" name="telefono" type="text" maxlength="20">
            </div>
            <div class="col-md-6">
              <label class="form-label fw-semibold" for="crear-direccion">Dirección</label>
              <input class="form-control" id="crear-direccion" name="direccion" type="text" maxlength="255">
            </div>
            <div class="col-md-6">
              <label class="form-label fw-semibold" for="crear-rol">Rol *</label>
              <select class="form-select" id="crear-rol" name="rol" required>
                <option value="usuario">Usuario (Adoptante)</option>
                <option value="admin">Administrador</option>
              </select>
            </div>
            <div class="col-md-6">
              <label class="form-label fw-semibold" for="crear-estado">Estado *</label>
              <select class="form-select" id="crear-estado" name="estado" required>
                <option value="activo">Activo</option>
                <option value="inactivo">Inactivo</option>
              </select>
            </div>
            <div class="col-md-6">
              <label class="form-label fw-semibold" for="crear-password">Contraseña *</label>
              <div class="input-group">
                <input class="form-control" id="crear-password" name="password" type="password" minlength="8" maxlength="72" required>
                <button class="btn btn-outline-dark" type="button" data-pw="#crear-password">Ver</button>
              </div>
              <div class="form-text">Mínimo 8 caracteres.</div>
            </div>
            <div class="col-md-6">
              <label class="form-label fw-semibold" for="crear-confirm-password">Confirmar contraseña *</label>
              <div class="input-group">
                <input class="form-control" id="crear-confirm-password" name="confirm_password" type="password" minlength="8" maxlength="72" required>
                <button class="btn btn-outline-dark" type="button" data-pw="#crear-confirm-password">Ver</button>
              </div>
            </div>
          </div>
        </div>
        <div class="modal-footer border-0 px-4 pb-4 pt-0">
          <button type="button" class="btn btn-outline-dark" data-bs-dismiss="modal">Cancelar</button>
          <button type="submit" class="btn btn-primary">Guardar usuario</button>
        </div>
      </form>
    </div>
  </div>
</div>

<!-- Modal Editar Usuario -->
<div class="modal fade" id="modal-usuario-editar" tabindex="-1" aria-labelledby="titulo-modal-editar" aria-hidden="true">
  <div class="modal-dialog modal-lg modal-dialog-centered">
    <div class="modal-content border-0 shadow-lg rounded-4">
      <form id="form-usuario-editar" method="post" action="<?= url('admin/usuarios-actualizar') ?>" data-usuario-form data-password-requerida="0">
        <input type="hidden" name="csrf" value="<?= e(csrf_token()) ?>">
        <input type="hidden" name="id_usuario" id="editar-id" value="">
        <div class="modal-header border-0 pb-0 px-4 pt-4">
          <h2 class="modal-title h5 fw-bold" id="titulo-modal-editar">Editar usuario</h2>
          <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Cerrar"></button>
        </div>
        <div class="modal-body p-4">
          <div class="alert alert-danger small d-none" data-form-error></div>
          <div class="alert alert-warning small d-none" id="editar-aviso-propio">
            Estás editando tu propia cuenta: no puedes desactivarla ni quitarte el rol de Administrador.
          </div>
          <div class="row g-3">
            <div class="col-md-6">
              <label class="form-label fw-semibold" for="editar-nombres">Nombres *</label>
              <input class="form-control" id="editar-nombres" name="nombres" type="text" maxlength="100" required>
            </div>
            <div class="col-md-6">
              <label class="form-label fw-semibold" for="editar-apellidos">Apellidos *</label>
              <input class="form-control" id="editar-apellidos" name="apellidos" type="text" maxlength="100" required>
            </div>
            <div class="col-md-6">
              <label class="form-label fw-semibold" for="editar-documento">Número de documento *</label>
              <input class="form-control" id="editar-documento" name="documento" type="text" inputmode="numeric" pattern="\d{6,12}" maxlength="20" required>
            </div>
            <div class="col-md-6">
              <label class="form-label fw-semibold" for="editar-correo">Correo electrónico *</label>
              <input class="form-control" id="editar-correo" name="correo" type="email" maxlength="150" required>
            </div>
            <div class="col-md-6">
              <label class="form-label fw-semibold" for="editar-telefono">Teléfono</label>
              <input class="form-control" id="editar-telefono" name="telefono" type="text" maxlength="20">
            </div>
            <div class="col-md-6">
              <label class="form-label fw-semibold" for="editar-direccion">Dirección</label>
              <input class="form-control" id="editar-direccion" name="direccion" type="text" maxlength="255">
            </div>
            <div class="col-md-6">
              <label class="form-label fw-semibold" for="editar-rol">Rol *</label>
              <select class="form-select" id="editar-rol" name="rol" required>
                <option value="usuario">Usuario (Adoptante / Estándar)</option>
                <option value="admin">Administrador</option>
              </select>
            </div>
            <div class="col-md-6">
              <label class="form-label fw-semibold" for="editar-estado">Estado *</label>
              <select class="form-select" id="editar-estado" name="estado" required>
                <option value="activo">Activo</option>
                <option value="inactivo">Inactivo</option>
              </select>
            </div>
            <div class="col-md-6">
              <label class="form-label fw-semibold" for="editar-password">Nueva contraseña (opcional)</label>
              <div class="input-group">
                <input class="form-control" id="editar-password" name="password" type="password" minlength="8" maxlength="72" placeholder="Dejar vacío para mantener">
                <button class="btn btn-outline-dark" type="button" data-pw="#editar-password">Ver</button>
              </div>
            </div>
            <div class="col-md-6">
              <label class="form-label fw-semibold" for="editar-confirm-password">Confirmar nueva contraseña</label>
              <div class="input-group">
                <input class="form-control" id="editar-confirm-password" name="confirm_password" type="password" minlength="8" maxlength="72" placeholder="Repetir solo si cambia">
                <button class="btn btn-outline-dark" type="button" data-pw="#editar-confirm-password">Ver</button>
              </div>
            </div>
          </div>
        </div>
        <div class="modal-footer border-0 px-4 pb-4 pt-0">
          <button type="button" class="btn btn-outline-dark" data-bs-dismiss="modal">Cancelar</button>
          <button type="submit" class="btn btn-primary">Guardar cambios</button>
        </div>
      </form>
    </div>
  </div>
</div>
