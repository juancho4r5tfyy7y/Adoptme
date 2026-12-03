<?php /** Formulario de adopción responsable. */ ?>
<nav class="small fw-bold text-secondary mb-3"><a href="<?= url('mascota', ['id' => $m['id']]) ?>" class="text-decoration-none"><?= e($m['nombre']) ?></a> / <span class="text-dark">Solicitud de adopción</span></nav>
<div class="d-flex justify-content-between align-items-start gap-3 flex-wrap mb-4"><div><h1 class="h2 mb-1">Adoptar a <?= e($m['nombre']) ?></h1><p class="text-secondary mb-0">Vista previa del formulario. No se enviarán solicitudes.</p></div></div>

<?php if (!empty($_SESSION['error'])): ?>
  <div class="alert alert-danger small mb-3"><?= e($_SESSION['error']) ?></div>
  <?php unset($_SESSION['error']); ?>
<?php endif; ?>

<form class="card border-0 shadow-sm rounded-4 p-4 content-max-660" data-inactivo method="post" action="#">
  <input data-field="id_mascota" type="hidden" value="<?= (int) $m['id'] ?>">
  <div class="small text-uppercase fw-bold text-secondary mb-3">Sobre tu vivienda</div>
  <div class="row g-3 mb-2">
    <div class="col-sm-6">
      <label class="form-label fw-bold small">Tipo de vivienda</label>
      <select class="form-select" required data-field="tipo_vivienda">
        <option value="">Selecciona</option>
        <option value="Casa">Casa</option>
        <option value="Apartamento">Apartamento</option>
      </select>
    </div>
    <div class="col-sm-6">
      <label class="form-label fw-bold small">Tamaño aproximado</label>
      <input class="form-control" placeholder="Ej. 80 m²" required data-field="tamano_vivienda">
    </div>
    <div class="col-12">
      <label class="form-check"><input type="checkbox" class="form-check-input" data-field="tiene_patio"> Mi vivienda tiene patio o espacio exterior</label>
    </div>
  </div>
  <div class="small text-uppercase fw-bold text-secondary mb-3 mt-4">Motivo de adopción</div>
  <textarea class="form-control mb-2" rows="4" required minlength="20" placeholder="Cuéntale al refugio por qué quieres adoptar y qué experiencia tienes (mín. 20 caracteres)" data-field="motivo"></textarea>
  <div class="small text-uppercase fw-bold text-secondary mb-3 mt-4">Compromisos de cuidado responsable</div>
  <?php foreach (['Me comprometo a brindar alimentación, atención veterinaria y espacio adecuado.', 'Entiendo que la adopción es una responsabilidad a largo plazo.', 'Autorizo una visita de seguimiento del refugio si es necesario.'] as $c): ?>
    <label class="form-check mb-2"><input type="checkbox" class="form-check-input" value="1" required data-field="compromisos_aceptados"> <?= $c ?></label>
  <?php endforeach; ?>
  <div class="d-flex gap-2 mt-4"><a class="btn btn-outline-dark" href="<?= url('mascota', ['id' => $m['id']]) ?>">Cancelar</a><button class="btn btn-primary" type="button" data-inactivo>Enviar solicitud</button></div>
</form>
