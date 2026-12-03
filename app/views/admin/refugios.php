<?php /** Gestión de refugios. */ ?>
<div class="d-flex justify-content-between align-items-start gap-3 flex-wrap mb-4">
  <div>
    <h1 class="h2 mb-1">Gestión de refugios</h1>
    <p class="text-secondary mb-0">Refugios y rescatistas registrados en la plataforma</p>
  </div>
</div>
<div class="card border-0 shadow-sm rounded-4 overflow-hidden">
  <div class="table-responsive">
    <table class="table table-hover mb-0 align-middle">
      <thead>
        <tr>
          <th>Refugio</th>
          <th>Dirección</th>
          <th>Tipo</th>
          <th>Publicadas</th>
          <th>Estado</th>
          <th>Acción</th>
        </tr>
      </thead>
      <tbody>
        <?php if (empty($refugios)): ?>
          <tr>
            <td colspan="6" class="text-center text-secondary py-4">No hay refugios registrados para mostrar.</td>
          </tr>
        <?php else: ?>
          <?php foreach ($refugios as $r):
            $tipo = ($r['tipo_refugio'] ?? '') !== '' ? str_replace('_', ' ', (string) $r['tipo_refugio']) : '—';
            $direccion = ($r['direccion'] ?? '') !== '' ? (string) $r['direccion'] : '—';
            $estado = (string) ($r['estado_cuenta'] ?? 'activo');
          ?>
            <tr>
              <td><b><?= e($r['nombre_refugio']) ?></b></td>
              <td><?= e($direccion) ?></td>
              <td class="text-capitalize"><?= e($tipo) ?></td>
              <td><?= (int) ($r['publicadas'] ?? 0) ?></td>
              <td><?= badge($estado) ?></td>
              <td>
                <button
                  type="button"
                  class="btn btn-sm btn-outline-dark"
                  data-confirm="¿Suspender o activar a <?= e($r['nombre_refugio']) ?>?"
                  data-confirm-title="Cambiar estado del refugio"
                >Suspender</button>
              </td>
            </tr>
          <?php endforeach; ?>
        <?php endif; ?>
      </tbody>
    </table>
  </div>
</div>
