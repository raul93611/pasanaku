<?php
require_once __DIR__ . '/../layout/helpers.php';
$pageTitle = 'Inicio';
$topAction = ['label' => 'Nuevo pasanaku', 'icon' => 'bi-plus-lg', 'href' => '?page=pasanaku&action=create'];
$showFab   = !empty($pasanakus);

$totalPozos = 0; $pendientes = 0; $listos = 0;
foreach ($pasanakus as $pk) {
  $n = count($pk['participantes']);
  $totalPozos += $pk['monto_contribucion'] * $n;
  if ($n > 0 && !$pk['completo']) {
    $pendientes += $n - $pk['pagados_ronda'];
    if ($pk['pagados_ronda'] >= $n) $listos++;
  }
}
$adminNombre = $_SESSION['admin_nombre'] ?? 'Admin';
require __DIR__ . '/../layout/header.php';
?>

<div class="greet">
  <div class="eyebrow"><?= e(fechaHoy()) ?></div>
  <h2>Hola, <?= e(explode(' ', trim($adminNombre))[0]) ?></h2>
</div>

<?php if (empty($pasanakus)): ?>
  <div class="pk-card" data-testid="empty-pasanakus">
    <?= emptyState('bi-piggy-bank', 'Todavía no tienes pasanakus',
      'Crea tu primer grupo, agrega a los participantes y empieza a llevar las rondas.',
      '<a href="?page=pasanaku&action=create" class="pk-btn pk-btn-primary"><i class="bi bi-plus-lg" aria-hidden="true"></i>Crear mi primer pasanaku</a>') ?>
  </div>
<?php else: ?>

  <div class="summary" data-testid="summary">
    <div class="sum-card sum-green">
      <span class="sum-ico"><i class="bi bi-arrow-repeat" aria-hidden="true"></i></span>
      <div><div class="sum-val num"><?= count($pasanakus) ?></div><div class="sum-lbl">Pasanakus activos</div></div>
    </div>
    <div class="sum-card sum-amber">
      <span class="sum-ico"><i class="bi bi-coin" aria-hidden="true"></i></span>
      <div><div class="sum-val num"><?= formatBs($totalPozos) ?></div><div class="sum-lbl">Total en pozos</div></div>
    </div>
    <div class="sum-card sum-wide">
      <span class="sum-ico"><i class="bi bi-hourglass-split" aria-hidden="true"></i></span>
      <div class="grow">
        <div class="sum-val num"><?= $pendientes ?> <?= $pendientes === 1 ? 'pago pendiente' : 'pagos pendientes' ?></div>
        <div class="sum-lbl"><?= $listos ?> <?= $listos === 1 ? 'ronda lista' : 'rondas listas' ?> para entregar</div>
      </div>
    </div>
  </div>

  <div class="section-head"><h2>Tus pasanakus<span class="count"><?= count($pasanakus) ?></span></h2></div>

  <div class="pk-list">
  <?php foreach ($pasanakus as $pk):
    $n = count($pk['participantes']);
    $estado = estadoPasanaku($n, $pk['completo'] ? $n : $pk['entregadas'], $pk['pagados_ronda']);
    $names = array_column($pk['participantes'], 'nombre');
  ?>
    <a href="?page=pasanaku&action=detail&id=<?= (int)$pk['id'] ?>" class="pk-item" data-testid="pk-card-<?= (int)$pk['id'] ?>">
      <div class="pk-top">
        <div style="flex:1;min-width:0">
          <div class="pk-name clamp2"><?= e($pk['nombre']) ?></div>
          <div class="pk-meta">
            <span class="amt num"><?= formatBs($pk['monto_contribucion']) ?></span><span>por ronda</span>
            <span aria-hidden="true">·</span><span><?= PERIODOS[$pk['periodo']] ?? e($pk['periodo']) ?></span>
          </div>
        </div>
        <?= statusChip($estado) ?>
      </div>

      <?php if ($n > 0): ?>
      <div>
        <div class="pk-prog-row">
          <span><strong>Ronda <?= $pk['ronda_actual'] ?></strong> <span class="muted">de <?= $n ?></span></span>
          <span class="muted"><?= $pk['entregadas'] ?> <?= $pk['entregadas'] === 1 ? 'entregada' : 'entregadas' ?></span>
        </div>
        <div class="pk-progress" role="progressbar" aria-label="Rondas entregadas" aria-valuemin="0" aria-valuemax="<?= $n ?>" aria-valuenow="<?= $pk['entregadas'] ?>">
          <span style="width:<?= round(min($pk['entregadas'], $n) / $n * 100) ?>%"></span>
        </div>
      </div>
      <?php else: ?>
      <div class="pk-alert pk-alert-gray" style="margin:0"><i class="bi bi-person-plus" aria-hidden="true"></i><div>Agrega participantes para iniciar las rondas.</div></div>
      <?php endif; ?>

      <div class="pk-foot">
        <div class="avatar-stack">
          <?php foreach (array_slice($names, 0, 4) as $nm) echo avatar($nm, 'sm'); ?>
          <?php if (count($names) > 4): ?><span class="avatar sm more">+<?= count($names) - 4 ?></span><?php endif; ?>
          <?php if (!$names): ?><span class="muted" style="font-size:12.5px">0 participantes</span><?php endif; ?>
        </div>
        <?php if ($pk['completo']): ?>
          <div class="pk-next"><i class="bi bi-stars" style="color:var(--a-700)" aria-hidden="true"></i><strong>Todas las rondas entregadas</strong></div>
        <?php elseif ($pk['receptor']): ?>
          <div class="pk-next"><span>Recibe:</span><strong class="ellipsis"><?= e($pk['receptor']['nombre']) ?></strong></div>
        <?php endif; ?>
      </div>
    </a>
  <?php endforeach; ?>
  </div>

<?php endif; ?>

<?php require __DIR__ . '/../layout/footer.php'; ?>
