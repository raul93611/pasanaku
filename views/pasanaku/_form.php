<?php
/* Shared create/edit form. Expects $formAction, $values (nombre, monto, periodo,
   fecha_inicio), $submitLabel, $cancelUrl, optional $error and $hiddenId. */
?>
<form class="form-shell" method="POST" action="<?= e($formAction) ?>" data-loading="Guardando…">
  <?php if (!empty($hiddenId)): ?><input type="hidden" name="id" value="<?= (int)$hiddenId ?>"><?php endif; ?>

  <?php if (!empty($error)): ?>
    <div class="pk-alert pk-alert-red mb" role="alert"><i class="bi bi-exclamation-circle" aria-hidden="true"></i><div><?= e($error) ?></div></div>
  <?php endif; ?>

  <section class="pk-card form-sec">
    <h3><i class="bi bi-info-circle" aria-hidden="true"></i>Datos del grupo</h3>
    <p class="sec-desc">El monto es lo que aporta cada persona en cada ronda.</p>
    <div class="field">
      <label for="f-nombre">Nombre del pasanaku</label>
      <input id="f-nombre" class="input" type="text" name="nombre" value="<?= e($values['nombre']) ?>" placeholder="Ej: Pasanaku Oficina 2027" required>
    </div>
    <div class="two" style="margin-top:14px">
      <div class="field">
        <label for="f-monto">Monto por ronda</label>
        <div class="input-wrap prefix-txt"><span class="prefix">Bs</span>
          <input id="f-monto" class="input num" type="number" name="monto" min="1" step="0.01" inputmode="decimal" value="<?= e((string)$values['monto']) ?>" placeholder="500" required>
        </div>
      </div>
      <div class="field">
        <label for="f-fecha">Fecha de inicio</label>
        <input id="f-fecha" class="input" type="date" name="fecha_inicio" value="<?= e($values['fecha_inicio']) ?>">
      </div>
    </div>
    <div class="field" style="margin-top:14px">
      <span class="label" id="f-periodo">Período</span>
      <div class="seg" role="radiogroup" aria-labelledby="f-periodo">
        <?php foreach (PERIODOS as $k => $label): ?>
          <input type="radio" name="periodo" id="periodo-<?= $k ?>" value="<?= $k ?>" <?= $values['periodo'] === $k ? 'checked' : '' ?>>
          <label for="periodo-<?= $k ?>"><?= $label ?></label>
        <?php endforeach; ?>
      </div>
    </div>
  </section>

  <div class="sticky-bar">
    <a href="<?= e($cancelUrl) ?>" class="pk-btn pk-btn-secondary btn-desk">Cancelar</a>
    <button type="submit" class="pk-btn pk-btn-primary pk-btn-lg"><i class="bi bi-check-lg" aria-hidden="true"></i><?= e($submitLabel) ?></button>
  </div>
</form>
