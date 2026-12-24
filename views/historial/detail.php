<?php
require_once __DIR__ . '/../layout/helpers.php';
$pageTitle = $pasanaku['nombre'];
$crumb     = 'Historial';
$backUrl   = '?page=historial';

$monto       = (float)$pasanaku['monto_contribucion'];
$totalParts  = count($participantes);
$totalRondas = $numRondas;
$pozo        = $monto * $totalParts;
$totalRecaudado = $pozo * $totalRondas;
$entregadas  = count($entregasMap);
require __DIR__ . '/../layout/header.php';
?>

<section class="pk-card d-head" data-testid="detail-head">
  <div class="d-title-row">
    <div style="min-width:0">
      <h2 class="d-title"><?= e($pasanaku['nombre']) ?></h2>
      <div class="d-sub">
        <span><?= PERIODOS[$pasanaku['periodo']] ?? e($pasanaku['periodo']) ?></span><span aria-hidden="true">·</span>
        <span class="num"><?= formatBs($monto) ?> por persona</span><span aria-hidden="true">·</span>
        <span>Inicio <?= fechaCorta($pasanaku['fecha_inicio']) ?></span>
      </div>
    </div>
    <span class="chip chip-gray"><i class="bi bi-archive" aria-hidden="true"></i>Cerrado</span>
  </div>
  <div class="d-stats">
    <div class="d-stat"><div class="eyebrow">Participantes</div><div class="v num"><?= $totalParts ?></div></div>
    <div class="d-stat pozo"><div class="eyebrow">Total movilizado</div><div class="v num"><?= formatBs($totalRecaudado) ?></div></div>
    <div class="d-stat desk-only"><div class="eyebrow">Rondas entregadas</div><div class="v num"><?= $entregadas ?><small> / <?= $totalRondas ?></small></div></div>
    <div class="d-stat desk-only"><div class="eyebrow">Pozo por ronda</div><div class="v num"><?= formatBs($pozo) ?></div></div>
  </div>
  <?php if ($totalRondas > 0): ?>
  <div class="d-prog">
    <div class="pk-prog-row"><span><strong><?= $entregadas ?></strong> <span class="muted">de <?= $totalRondas ?> rondas entregadas</span></span></div>
    <div class="pk-progress" role="progressbar" aria-label="Rondas entregadas" aria-valuemin="0" aria-valuemax="<?= $totalRondas ?>" aria-valuenow="<?= $entregadas ?>">
      <span style="width:<?= round(min($entregadas, $totalRondas) / $totalRondas * 100) ?>%"></span>
    </div>
  </div>
  <?php endif; ?>
</section>

<div class="section-head"><h2>Rondas<span class="count"><?= $totalRondas ?></span></h2></div>

<?php if (!$totalRondas): ?>
  <div class="pk-card"><?= emptyState('bi-people', 'Sin participantes', 'Este pasanaku se cerró sin participantes.', '', 'compact') ?></div>
<?php endif; ?>

<?php for ($r = 1; $r <= $totalRondas; $r++):
  $receptor = null;
  foreach ($participantes as $p) {
    if ((int)$p['orden'] === $r && $p['activo']) { $receptor = $p; break; }
  }
  $entrega = $entregasMap[$r] ?? null;
  $pagadosCount = count(array_filter($participantes, fn($p) => !empty($pagosMap[$r][$p['id']])));
?>
<details class="pk-card round-card" <?= $r === 1 ? 'open' : '' ?> data-testid="round-<?= $r ?>">
  <summary>
    <i class="bi <?= $entrega ? 'bi-check-circle-fill done' : 'bi-circle' ?> r-ico" aria-hidden="true"></i>
    <div class="p-body">
      <div class="p-name ellipsis">Ronda <?= $r ?><?= $receptor ? ' · ' . e($receptor['nombre']) : '' ?></div>
      <div class="p-sub">
        <?php if ($entrega): ?><span>Entregado el <?= fechaCorta($entrega['fecha_entrega']) ?></span><?php else: ?><span>Sin entrega</span><?php endif; ?>
        <span aria-hidden="true">·</span><span class="num"><?= $pagadosCount ?>/<?= $totalParts ?> pagaron</span>
      </div>
    </div>
    <i class="bi bi-chevron-down chev" aria-hidden="true"></i>
  </summary>
  <div class="r-body">
    <?php foreach ($participantes as $p):
      if (!$p['activo']) continue;
      $pagado = !empty($pagosMap[$r][$p['id']]); ?>
      <div class="pay-row">
        <?= avatar($p['nombre']) ?>
        <div class="p-body">
          <div class="p-name ellipsis" title="<?= e($p['nombre']) ?>"><?= e($p['nombre']) ?></div>
          <?php if ((int)$p['orden'] === $r): ?><div class="p-sub"><span class="text-amber">Receptor</span></div><?php endif; ?>
        </div>
        <span class="chip <?= $pagado ? 'chip-green' : 'chip-amber' ?>"><i class="bi <?= $pagado ? 'bi-check-lg' : 'bi-clock' ?>" aria-hidden="true"></i><?= $pagado ? 'Pagado' : 'Sin pago' ?></span>
      </div>
    <?php endforeach; ?>
    <?php if ($entrega): ?>
    <div class="round-foot">
      <div class="row-between"><span class="muted"><i class="bi bi-cash-coin" aria-hidden="true"></i> Entregado el <?= fechaCorta($entrega['fecha_entrega']) ?></span><strong class="num" style="color:var(--g-700)"><?= formatBs($pozo) ?></strong></div>
      <?php if (!empty($entrega['notas'])): ?>
        <div><div class="eyebrow" style="margin-bottom:6px">Notas de la ronda</div><div class="notes-ro"><?= e($entrega['notas']) ?></div></div>
      <?php endif; ?>
    </div>
    <?php endif; ?>
  </div>
</details>
<?php endfor; ?>

<?php require __DIR__ . '/../layout/footer.php'; ?>
