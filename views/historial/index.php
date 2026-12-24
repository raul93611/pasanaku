<?php
require_once __DIR__ . '/../layout/helpers.php';
$pageTitle = 'Historial';
$totalMov = array_sum(array_column($pasanakus, 'total_recaudado'));
require __DIR__ . '/../layout/header.php';
?>

<?php if (!$pasanakus): ?>
  <div class="pk-card" data-testid="empty-historial">
    <?= emptyState('bi-archive', 'Sin historial todavía', 'Cuando cierres un pasanaku aparecerá aquí, con todas sus rondas y entregas.') ?>
  </div>
<?php else: ?>
  <div class="h-stats">
    <div class="pk-card h-stat"><div class="eyebrow">Pasanakus cerrados</div><div class="v num"><?= count($pasanakus) ?></div></div>
    <div class="pk-card h-stat"><div class="eyebrow">Total movilizado</div><div class="v num"><?= formatBs($totalMov) ?></div></div>
  </div>

  <div class="section-head"><h2>Cerrados<span class="count"><?= count($pasanakus) ?></span></h2></div>

  <div class="h-list">
  <?php foreach ($pasanakus as $pk): ?>
    <a href="?page=historial&action=detail&id=<?= (int)$pk['id'] ?>" class="h-card" data-testid="h-card-<?= (int)$pk['id'] ?>">
      <span class="h-ico"><i class="bi bi-archive" aria-hidden="true"></i></span>
      <div class="h-body">
        <div class="row-between" style="align-items:flex-start"><div class="h-name clamp2"><?= e($pk['nombre']) ?></div><span class="chip chip-gray">Cerrado</span></div>
        <div class="h-meta"><?= (int)$pk['num_participantes'] ?> participantes · <?= (int)$pk['num_rondas'] ?> rondas · Inicio <?= fechaCorta($pk['fecha_inicio']) ?></div>
        <div class="h-amt num"><?= formatBs($pk['total_recaudado']) ?> <span class="muted">movilizados</span></div>
      </div>
      <i class="bi bi-chevron-right muted" aria-hidden="true"></i>
    </a>
  <?php endforeach; ?>
  </div>
<?php endif; ?>

<?php require __DIR__ . '/../layout/footer.php'; ?>
