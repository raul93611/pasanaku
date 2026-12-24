<?php
require_once __DIR__ . '/../layout/helpers.php';
$pageTitle = $pasanaku['nombre'];
$crumb     = 'Inicio';
$backUrl   = '?page=dashboard';

$pkId   = (int)$pasanaku['id'];
$monto  = (float)$pasanaku['monto_contribucion'];
$activeParticipantes = array_values(array_filter($participantes, fn($p) => $p['activo']));
$n = $totalRondas;
$pozo = $monto * $n;
$entregadas = count(array_unique($entregadasRondas));
$completo = $n > 0 && $entregadas >= $n && !array_diff(range(1, $n), $entregadasRondas);

$receptorActual = null;
foreach ($activeParticipantes as $p) {
  if ((int)$p['orden'] === $ronda) { $receptorActual = $p; break; }
}
if (!$receptorActual && $activeParticipantes) $receptorActual = $activeParticipantes[0];

$yaEntregado = $entregaRonda !== false;
$faltan      = $n - $pagadosCount;
$estado      = estadoPasanaku($n, $completo ? $n : $entregadas, $pagadosEnCurso);
$pendientesEntrega = $n - $entregadas;
$fechaProx   = $n && !$completo ? fechaRonda($pasanaku['fecha_inicio'], $pasanaku['periodo'], $enCurso) : '—';
$pctPagos    = $n ? round($pagadosCount / $n * 100) : 0;
$tabUrl = fn(int $r) => "?page=pasanaku&action=detail&id=$pkId&ronda=$r&tab=$tab";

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
    <?= statusChip($estado) ?>
  </div>
  <div class="d-stats">
    <div class="d-stat"><div class="eyebrow">Ronda</div><div class="v num"><?= $n ? $enCurso : 0 ?><small> / <?= $n ?></small></div></div>
    <div class="d-stat pozo"><div class="eyebrow">Pozo por ronda</div><div class="v num"><?= formatBs($pozo) ?></div></div>
    <div class="d-stat desk-only"><div class="eyebrow">Participantes</div><div class="v num"><?= $n ?></div></div>
    <div class="d-stat desk-only"><div class="eyebrow">Próxima entrega</div><div class="v sm"><?= $fechaProx ?></div></div>
  </div>
  <?php if ($n > 0): ?>
  <div class="d-prog">
    <div class="pk-prog-row">
      <span><strong><?= $entregadas ?></strong> <span class="muted">de <?= $n ?> rondas entregadas</span></span>
      <span class="muted num"><?= round(min($entregadas, $n) / $n * 100) ?>%</span>
    </div>
    <div class="pk-progress" role="progressbar" aria-label="Rondas entregadas" aria-valuemin="0" aria-valuemax="<?= $n ?>" aria-valuenow="<?= $entregadas ?>">
      <span style="width:<?= round(min($entregadas, $n) / $n * 100) ?>%"></span>
    </div>
  </div>
  <?php endif; ?>
  <div class="d-actions">
    <a href="?page=pasanaku&action=edit&id=<?= $pkId ?>" class="pk-btn pk-btn-secondary"><i class="bi bi-pencil" aria-hidden="true"></i>Editar</a>
    <button type="button" class="pk-btn pk-btn-danger-ghost" data-open-modal="modal-cerrar" data-testid="btn-cerrar"><i class="bi bi-archive" aria-hidden="true"></i>Cerrar</button>
  </div>
</section>

<?php if ($completo): ?>
<section class="celebrate">
  <div class="trophy"><i class="bi bi-trophy-fill" aria-hidden="true"></i></div>
  <h3>¡Pasanaku completado!</h3>
  <p>Las <?= $n ?> rondas fueron entregadas. Ciérralo para moverlo al historial.</p>
  <button type="button" class="pk-btn pk-btn-light" data-open-modal="modal-cerrar"><i class="bi bi-archive" aria-hidden="true"></i>Cerrar y mover al historial</button>
</section>
<?php endif; ?>

<?php if ($n > 0): ?>
<div class="rounds-row">
  <div class="rounds-label"><span class="eyebrow">Rondas</span><span class="eyebrow"><?= $entregadas ?>/<?= $n ?> entregadas</span></div>
  <nav class="rounds" aria-label="Seleccionar ronda">
    <?php for ($r = 1; $r <= $n; $r++):
      $done = in_array($r, $entregadasRondas, true);
      $cur  = !$done && $r === $enCurso;
      $cls  = $done ? 'done' : ($cur ? 'current' : 'future'); ?>
      <a href="<?= $tabUrl($r) ?>" class="rchip <?= $cls ?>" data-testid="rchip-<?= $r ?>"
        aria-current="<?= $ronda === $r ? 'true' : 'false' ?>"
        aria-label="Ronda <?= $r ?><?= $done ? ', entregada' : ($cur ? ', en curso' : '') ?>">
        <?php if ($done): ?><i class="bi bi-check-circle-fill" aria-hidden="true"></i><?php endif; ?>
        <?php if ($cur): ?><span class="pulse" aria-hidden="true"></span><?php endif; ?>
        Ronda <?= $r ?>
      </a>
    <?php endfor; ?>
  </nav>
</div>
<?php endif; ?>

<div class="seg-wrap" style="<?= $n ? '' : 'margin-top:14px' ?>">
  <div class="seg" role="group" aria-label="Sección" data-testid="seg">
    <button type="button" data-panel="participantes" aria-pressed="<?= $tab === 'participantes' ? 'true' : 'false' ?>">Participantes</button>
    <button type="button" data-panel="pagos" aria-pressed="<?= $tab === 'pagos' ? 'true' : 'false' ?>">Pagos<?php if ($n): ?> <span class="seg-count num" data-testid="seg-count"><?= $pagadosCount ?>/<?= $n ?></span><?php endif; ?></button>
    <button type="button" data-panel="entrega" aria-pressed="<?= $tab === 'entrega' ? 'true' : 'false' ?>">Entrega</button>
  </div>
</div>

<div class="panels">

  <!-- PARTICIPANTES -->
  <div class="panel <?= $tab === 'participantes' ? 'is-active' : '' ?>" data-panel-name="participantes" data-testid="panel-participantes">
    <section class="pk-card panel-card">
      <div class="panel-head">
        <h3><i class="bi bi-people" aria-hidden="true"></i>Participantes</h3>
        <div class="tools">
          <span class="muted num"><?= $n ?> <?= $n === 1 ? 'persona' : 'personas' ?></span>
          <button type="button" class="icon-btn" data-open-modal="modal-add-participante" aria-label="Agregar participantes"><i class="bi bi-person-plus"></i></button>
        </div>
      </div>
      <?php if (!$participantes): ?>
        <div data-testid="empty-participantes">
          <?= emptyState('bi-person-plus', 'Aún no hay participantes', 'Agrega a las personas del grupo para empezar las rondas.',
            '<button type="button" class="pk-btn pk-btn-primary" data-open-modal="modal-add-participante"><i class="bi bi-plus-lg" aria-hidden="true"></i>Agregar participantes</button>', 'compact') ?>
        </div>
      <?php else: ?>
        <div class="panel-hint"><i class="bi bi-grip-vertical" aria-hidden="true"></i>Arrastra desde el ícono para cambiar el orden de entrega</div>
        <div class="prow-list" id="sortable-participants" data-pasanaku-id="<?= $pkId ?>">
        <?php foreach ($participantes as $p):
          $orden = (int)$p['orden'];
          $recibio = $p['activo'] && isset($entregasByRonda[$orden]);
          $esRonda = $p['activo'] && $orden === $ronda; ?>
          <div class="prow <?= $p['activo'] ? '' : 'is-inactive' ?> <?= $recibio ? 'received' : '' ?>" data-part-id="<?= (int)$p['id'] ?>">
            <?php if ($p['activo']): ?>
              <button type="button" class="handle" aria-label="Arrastrar para mover a <?= e($p['nombre']) ?>"><i class="bi bi-grip-vertical" aria-hidden="true"></i></button>
            <?php else: ?>
              <span class="handle locked"><i class="bi bi-slash-circle" aria-hidden="true"></i></span>
            <?php endif; ?>
            <span class="p-ord num"><?= $orden ?></span>
            <?= avatar($p['nombre']) ?>
            <div class="p-body">
              <div class="p-name ellipsis" title="<?= e($p['nombre']) ?>"><?= e($p['nombre']) ?></div>
              <div class="p-sub">
                <?php if (!$p['activo']): ?>
                  <span class="text-red">Turno saltado</span>
                <?php elseif ($recibio): ?>
                  <span>Recibió · <?= fechaCorta($entregasByRonda[$orden]['fecha_entrega']) ?></span>
                <?php else: ?>
                  <span>Recibe · <?= fechaRonda($pasanaku['fecha_inicio'], $pasanaku['periodo'], $orden) ?></span>
                <?php endif; ?>
                <?php if ($esRonda): ?><span class="chip badge-ronda">Esta ronda</span><?php endif; ?>
              </div>
            </div>
            <?php if ($p['activo']): ?>
              <button type="button" class="icon-btn danger" data-remove-part="<?= (int)$p['id'] ?>" data-nombre="<?= e($p['nombre']) ?>" aria-label="Saltar el turno de <?= e($p['nombre']) ?>"><i class="bi bi-x-lg"></i></button>
            <?php endif; ?>
          </div>
        <?php endforeach; ?>
        </div>
      <?php endif; ?>
    </section>
  </div>

  <!-- PAGOS -->
  <div class="panel <?= $tab === 'pagos' ? 'is-active' : '' ?>" data-panel-name="pagos" data-testid="panel-pagos">
    <section class="pk-card panel-card" id="pagos-panel" data-total="<?= $n ?>" data-monto="<?= $monto ?>" data-en-curso="<?= $ronda === $enCurso ? '1' : '0' ?>">
      <div class="panel-head">
        <h3><i class="bi bi-wallet2" aria-hidden="true"></i>Pagos<?= $n ? ' · Ronda ' . $ronda : '' ?></h3>
        <?php if ($n): ?><span class="muted num" data-testid="pagos-count"><?= $pagadosCount ?> de <?= $n ?> pagaron</span><?php endif; ?>
      </div>
      <?php if (!$n): ?>
        <?= emptyState('bi-wallet2', 'Sin pagos que registrar', 'Los pagos aparecerán cuando agregues participantes.', '', 'compact') ?>
      <?php else: ?>
        <?php if ($yaEntregado): ?>
          <div class="panel-hint"><i class="bi bi-check-circle" aria-hidden="true"></i>Ronda entregada</div>
        <?php endif; ?>
        <div>
        <?php foreach ($activeParticipantes as $p):
          $pid = (int)$p['id'];
          $pagado = !empty($pagadosMap[$pid]);
          $fecha = $pagadosMap[$pid]['fecha'] ?? null;
          $esReceptor = (int)$p['orden'] === $ronda; ?>
          <div class="pay-row" data-testid="pay-row-<?= $pid ?>">
            <?= avatar($p['nombre']) ?>
            <div class="p-body">
              <div class="p-name ellipsis" title="<?= e($p['nombre']) ?>"><?= e($p['nombre']) ?></div>
              <div class="p-sub">
                <?php if ($esReceptor): ?><span class="text-amber">Recibe esta ronda</span>
                <?php else: ?><span class="num">Aporte <?= formatBs($monto) ?></span><?php endif; ?>
                <span class="pay-date" <?= $pagado ? '' : 'hidden' ?>><?= $fecha ? 'Pagó el ' . date('d/m/Y', strtotime($fecha)) : '' ?></span>
              </div>
            </div>
            <button type="button" class="pay-toggle" role="switch" aria-checked="<?= $pagado ? 'true' : 'false' ?>"
              aria-label="Pago de <?= e($p['nombre']) ?>"
              data-part-id="<?= $pid ?>" data-ronda="<?= $ronda ?>" data-pasanaku-id="<?= $pkId ?>">
              <?php if ($pagado): ?><i class="bi bi-check-circle-fill" aria-hidden="true"></i>Pagado
              <?php else: ?><i class="bi bi-circle" aria-hidden="true"></i>Pendiente<?php endif; ?>
            </button>
          </div>
        <?php endforeach; ?>
        </div>
        <div class="pay-total">
          <div class="row-between"><span class="muted">Recaudado</span><span class="big num" id="recaudado-amount"><?= formatBs($pagadosCount * $monto) ?></span></div>
          <div class="row-between"><span class="muted">Total de la ronda</span><strong class="num"><?= formatBs($pozo) ?></strong></div>
          <div class="pk-progress <?= $faltan > 0 ? 'amber' : '' ?>" style="margin-top:10px" role="progressbar" aria-label="Pagos recibidos" aria-valuemin="0" aria-valuemax="<?= $n ?>" aria-valuenow="<?= $pagadosCount ?>">
            <span id="pagos-pct" style="width:<?= $pctPagos ?>%"></span>
          </div>
        </div>
      <?php endif; ?>
    </section>
  </div>

  <!-- ENTREGA -->
  <div class="panel <?= $tab === 'entrega' ? 'is-active' : '' ?>" data-panel-name="entrega" data-testid="panel-entrega">
    <section class="pk-card panel-card">
      <div class="panel-head"><h3><i class="bi bi-cash-coin" aria-hidden="true"></i>Entrega<?= $n ? ' · Ronda ' . $ronda : '' ?></h3></div>
      <?php if (!$n): ?>
        <?= emptyState('bi-cash-coin', 'Sin receptor todavía', 'La entrega se habilita cuando el pasanaku tenga participantes.', '', 'compact') ?>
      <?php else: ?>
      <div class="ent">
        <div class="rcp">
          <div class="rcp-top">
            <?= $receptorActual ? avatar($receptorActual['nombre'], 'lg') : '<span class="avatar lg" style="background:var(--line-2)">?</span>' ?>
            <div style="min-width:0">
              <div class="eyebrow">Receptor de la ronda <?= $ronda ?></div>
              <div class="rcp-name"><?= $receptorActual ? e($receptorActual['nombre']) : 'Sin receptor asignado' ?></div>
            </div>
          </div>
          <div class="rcp-amt">
            <div><div class="eyebrow">Monto a entregar</div><div class="v num"><?= formatBs($pozo) ?></div></div>
            <span class="muted" style="font-size:12.5px"><?= $yaEntregado ? fechaCorta($entregaRonda['fecha_entrega']) : fechaRonda($pasanaku['fecha_inicio'], $pasanaku['periodo'], $ronda) ?></span>
          </div>
        </div>

        <?php if ($yaEntregado): ?>
          <div class="done-block"><i class="bi bi-check-circle-fill" aria-hidden="true"></i>
            <div><strong>Entrega registrada</strong><span class="muted" style="font-size:13px">El <?= fechaCorta($entregaRonda['fecha_entrega']) ?></span></div>
          </div>
          <div>
            <div class="eyebrow" style="margin-bottom:6px">Notas de la ronda</div>
            <?php if (!empty($entregaRonda['notas'])): ?>
              <div class="notes-ro" data-testid="entrega-notas-ro"><?= e($entregaRonda['notas']) ?></div>
            <?php else: ?>
              <div class="notes-ro muted">Sin notas.</div>
            <?php endif; ?>
          </div>
          <?php if (!$completo && $ronda !== $enCurso): ?>
            <a href="<?= $tabUrl($enCurso) ?>" class="pk-btn pk-btn-secondary">Ir a la ronda en curso (<?= $enCurso ?>)<i class="bi bi-arrow-right" aria-hidden="true"></i></a>
          <?php endif; ?>
        <?php else: ?>
          <div>
            <div class="pk-prog-row">
              <span><strong class="num" id="entrega-pagados"><?= $pagadosCount ?> de <?= $n ?></strong> <span class="muted">pagos recibidos</span></span>
              <?php if ($faltan > 0): ?><span class="chip chip-amber" data-testid="entrega-faltan">Faltan <?= $faltan ?></span>
              <?php else: ?><span class="chip chip-green" data-testid="entrega-faltan"><i class="bi bi-check-lg" aria-hidden="true"></i>Completo</span><?php endif; ?>
            </div>
            <div class="pk-progress <?= $faltan > 0 ? 'amber' : '' ?>" role="progressbar" aria-label="Pagos recibidos" aria-valuemin="0" aria-valuemax="<?= $n ?>" aria-valuenow="<?= $pagadosCount ?>">
              <span id="entrega-pct" style="width:<?= $pctPagos ?>%"></span>
            </div>
          </div>
          <div class="field">
            <label for="entrega-notas">Notas de la ronda <span class="opt">(opcional)</span></label>
            <textarea id="entrega-notas" class="input" rows="3" placeholder="Ej: Se entregó en efectivo en la oficina."></textarea>
          </div>
          <button type="button" class="pk-btn pk-btn-primary pk-btn-lg pk-btn-block" id="btn-registrar-entrega" <?= ($faltan > 0 || !$receptorActual) ? 'disabled' : '' ?>>
            <i class="bi bi-cash-coin" aria-hidden="true"></i>Registrar entrega
          </button>
          <p class="hint" id="entrega-hint" style="margin:-6px 0 0;text-align:center" <?= $faltan > 0 ? '' : 'hidden' ?>>
            Se habilita cuando todos hayan pagado (<?= $faltan ?> <?= $faltan === 1 ? 'pendiente' : 'pendientes' ?>).
          </p>
        <?php endif; ?>
      </div>
      <?php endif; ?>
    </section>
  </div>
</div>

<!-- Sheet: fecha de pago -->
<div class="sheet-overlay" id="modal-fecha-pago">
  <div class="sheet-bg"></div>
  <form class="sheet" role="dialog" aria-modal="true" aria-labelledby="fp-title">
    <div class="grab" aria-hidden="true"></div>
    <div class="sheet-head">
      <div><h2 id="fp-title">Registrar pago</h2><p>Confirma el pago de <strong id="pago-nombre-label"></strong> en la ronda <?= $ronda ?>.</p></div>
      <button type="button" class="icon-btn" data-close-modal aria-label="Cerrar"><i class="bi bi-x-lg"></i></button>
    </div>
    <div class="field">
      <label for="pago-fecha-input">Fecha de pago</label>
      <input class="input" type="date" id="pago-fecha-input" value="<?= date('Y-m-d') ?>" max="<?= date('Y-m-d') ?>" required>
    </div>
    <div class="sheet-foot">
      <button type="button" class="pk-btn pk-btn-secondary" data-close-modal>Cancelar</button>
      <button type="submit" class="pk-btn pk-btn-primary" data-testid="confirm-pago" data-autofocus><i class="bi bi-check-lg" aria-hidden="true"></i>Confirmar pago</button>
    </div>
  </form>
</div>

<?php if ($receptorActual && !$yaEntregado): ?>
<!-- Sheet: confirmar entrega -->
<div class="sheet-overlay" id="modal-entrega">
  <div class="sheet-bg"></div>
  <div class="sheet" role="dialog" aria-modal="true" aria-labelledby="ent-title">
    <div class="grab" aria-hidden="true"></div>
    <div class="sheet-head">
      <div>
        <h2 id="ent-title">Confirmar entrega</h2>
        <p>Se marcará la ronda <?= $ronda ?> como entregada.</p>
      </div>
      <button type="button" class="icon-btn" data-close-modal aria-label="Cerrar"><i class="bi bi-x-lg"></i></button>
    </div>
    <dl class="kv">
      <div><dt>Receptor</dt><dd><?= e($receptorActual['nombre']) ?></dd></div>
      <div><dt>Monto</dt><dd class="num" style="color:var(--g-700)"><?= formatBs($pozo) ?></dd></div>
      <div><dt>Ronda</dt><dd><?= $ronda ?> de <?= $n ?></dd></div>
      <div><dt>Fecha</dt><dd><?= fechaCorta(date('Y-m-d')) ?></dd></div>
    </dl>
    <div data-notes-preview hidden>
      <div class="eyebrow" style="margin:14px 0 6px">Notas</div>
      <div class="notes-ro"></div>
    </div>
    <div class="sheet-foot">
      <button type="button" class="pk-btn pk-btn-secondary" data-close-modal>Cancelar</button>
      <button type="button" class="pk-btn pk-btn-primary" data-testid="confirm-entrega"
        data-pasanaku-id="<?= $pkId ?>" data-part-id="<?= (int)$receptorActual['id'] ?>" data-ronda="<?= $ronda ?>"
        data-resumen="<?= e($receptorActual['nombre'] . ' recibió ' . formatBs($pozo)) ?>">
        <i class="bi bi-check-lg" aria-hidden="true"></i>Confirmar entrega
      </button>
    </div>
  </div>
</div>
<?php endif; ?>

<!-- Sheet: cerrar pasanaku -->
<div class="sheet-overlay" id="modal-cerrar">
  <div class="sheet-bg"></div>
  <form class="sheet" role="dialog" aria-modal="true" aria-labelledby="cer-title" method="POST" action="?page=pasanaku&action=finalizar" data-loading="Cerrando…">
    <input type="hidden" name="id" value="<?= $pkId ?>">
    <div class="grab" aria-hidden="true"></div>
    <div class="sheet-head">
      <div>
        <h2 id="cer-title">Cerrar pasanaku</h2>
        <?php if ($completo): ?><p>Se moverá al historial en modo solo lectura.</p><?php endif; ?>
      </div>
      <button type="button" class="icon-btn" data-close-modal aria-label="Cerrar"><i class="bi bi-x-lg"></i></button>
    </div>
    <?php if (!$completo): ?>
      <div class="pk-alert pk-alert-amber" style="margin:0"><i class="bi bi-exclamation-triangle" aria-hidden="true"></i>
        <div><?= $n === 0 ? 'Este pasanaku no tiene participantes.' : ($pendientesEntrega === 1 ? 'Aún queda 1 ronda sin entregar.' : "Aún quedan $pendientesEntrega rondas sin entregar.") ?>
        Al cerrarlo se moverá al historial y ya no podrás registrar pagos ni entregas.</div>
      </div>
    <?php endif; ?>
    <div class="sheet-foot">
      <button type="button" class="pk-btn pk-btn-secondary" data-close-modal>Cancelar</button>
      <button type="submit" class="pk-btn <?= $completo ? 'pk-btn-primary' : 'pk-btn-danger' ?>" data-testid="confirm-cerrar"><i class="bi bi-archive" aria-hidden="true"></i>Cerrar pasanaku</button>
    </div>
  </form>
</div>

<!-- Sheet: saltar turno -->
<div class="sheet-overlay" id="modal-remove-part">
  <div class="sheet-bg"></div>
  <form class="sheet" role="dialog" aria-modal="true" aria-labelledby="rm-title" method="POST" action="?page=pasanaku&action=removeParticipante" data-loading="Guardando…">
    <input type="hidden" name="participante_id">
    <input type="hidden" name="pasanaku_id" value="<?= $pkId ?>">
    <div class="grab" aria-hidden="true"></div>
    <div class="sheet-head">
      <div><h2 id="rm-title">Saltar turno</h2><p>¿Desactivar a <strong data-nombre></strong>? Su turno quedará saltado.</p></div>
      <button type="button" class="icon-btn" data-close-modal aria-label="Cerrar"><i class="bi bi-x-lg"></i></button>
    </div>
    <div class="sheet-foot">
      <button type="button" class="pk-btn pk-btn-secondary" data-close-modal>Cancelar</button>
      <button type="submit" class="pk-btn pk-btn-danger"><i class="bi bi-person-dash" aria-hidden="true"></i>Desactivar</button>
    </div>
  </form>
</div>

<!-- Sheet: agregar participantes -->
<?php
$partPersonaIds = array_column($participantes, 'persona_id');
$disponibles = array_filter($personas, fn($p) => !in_array($p['id'], $partPersonaIds));
?>
<div class="sheet-overlay" id="modal-add-participante">
  <div class="sheet-bg"></div>
  <form class="sheet" role="dialog" aria-modal="true" aria-labelledby="add-title" method="POST" action="?page=pasanaku&action=addParticipante" data-loading="Agregando…">
    <input type="hidden" name="pasanaku_id" value="<?= $pkId ?>">
    <div class="grab" aria-hidden="true"></div>
    <div class="sheet-head">
      <div><h2 id="add-title">Agregar participantes</h2><p>Se agregan al final del orden de entrega.</p></div>
      <button type="button" class="icon-btn" data-close-modal aria-label="Cerrar"><i class="bi bi-x-lg"></i></button>
    </div>
    <?php if (!$disponibles): ?>
      <div class="pk-alert pk-alert-gray" style="margin:0"><i class="bi bi-info-circle" aria-hidden="true"></i>
        <div>Todas las personas del directorio ya están en este pasanaku. <a href="?page=personas">Agregar personas</a></div>
      </div>
      <div class="sheet-foot"><button type="button" class="pk-btn pk-btn-secondary" data-close-modal>Cerrar</button></div>
    <?php else: ?>
      <div class="pick-list">
        <?php foreach ($disponibles as $persona): ?>
        <label class="pick">
          <input type="checkbox" class="check" name="persona_ids[]" value="<?= (int)$persona['id'] ?>">
          <?= avatar($persona['nombre'], 'sm') ?>
          <span class="ellipsis" style="flex:1;font-weight:600"><?= e($persona['nombre']) ?></span>
          <?php if ($persona['telefono']): ?><span class="hint num"><?= e($persona['telefono']) ?></span><?php endif; ?>
        </label>
        <?php endforeach; ?>
      </div>
      <p class="hint" id="add-count-label" style="margin:8px 2px 0">Ninguna seleccionada</p>
      <div class="sheet-foot">
        <button type="button" class="pk-btn pk-btn-secondary" data-close-modal>Cancelar</button>
        <button type="submit" class="pk-btn pk-btn-primary" id="btn-add-submit" disabled><i class="bi bi-person-plus" aria-hidden="true"></i>Agregar</button>
      </div>
    <?php endif; ?>
  </form>
</div>

<?php require __DIR__ . '/../layout/footer.php'; ?>
