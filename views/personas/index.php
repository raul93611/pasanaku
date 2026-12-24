<?php
require_once __DIR__ . '/../layout/helpers.php';
$pageTitle = 'Personas';
$topAction = ['label' => 'Nueva persona', 'icon' => 'bi-person-plus', 'modal' => 'modal-nueva-persona'];
require __DIR__ . '/../layout/header.php';

$total = count($personas);
$todas = $total . ($total === 1 ? ' persona' : ' personas');
$grupos = fn(int $g) => $g . ($g === 1 ? ' grupo' : ' grupos');
$actions = function (array $p) {
  $attrs = 'data-id="' . (int)$p['id'] . '" data-nombre="' . e($p['nombre']) . '"';
  return '<button type="button" class="icon-btn" data-edit-persona ' . $attrs . ' data-telefono="' . e($p['telefono'] ?? '') . '" aria-label="Editar a ' . e($p['nombre']) . '"><i class="bi bi-pencil"></i></button>'
       . '<button type="button" class="icon-btn danger" data-delete-persona ' . $attrs . ' data-grupos="' . (int)$p['grupos_activos'] . '" aria-label="Eliminar a ' . e($p['nombre']) . '"><i class="bi bi-trash3"></i></button>';
};
$searchKey = fn(array $p) => e(mb_strtolower($p['nombre'] . ' ' . ($p['telefono'] ?? '')));
?>

<?php if (!$personas): ?>
  <div class="pk-card" data-testid="empty-personas">
    <?= emptyState('bi-person-plus', 'Aún no tienes personas', 'Agrega a las personas de tu grupo para poder sumarlas a un pasanaku.',
      '<button type="button" class="pk-btn pk-btn-primary" data-open-modal="modal-nueva-persona"><i class="bi bi-person-plus" aria-hidden="true"></i>Agregar persona</button>') ?>
  </div>
<?php else: ?>
  <div class="toolbar">
    <div class="input-wrap"><i class="bi bi-search" aria-hidden="true"></i>
      <input class="input" type="search" id="persona-search" placeholder="Buscar por nombre o teléfono" aria-label="Buscar persona" autocomplete="off">
    </div>
  </div>
  <p class="hint" style="margin:0 2px 10px" aria-live="polite" id="personas-count" data-all="<?= $todas ?>"><?= $todas ?></p>

  <div class="pk-card" data-testid="personas-no-results" hidden>
    <?= emptyState('bi-search', 'Sin resultados', 'No encontramos a nadie con esa búsqueda.',
      '<button type="button" class="pk-btn pk-btn-secondary" data-clear-search>Limpiar búsqueda</button>', 'compact') ?>
    <span data-query hidden></span>
  </div>

  <div class="person-cards" data-results>
    <?php foreach ($personas as $p): $g = (int)$p['grupos_activos']; ?>
      <div class="pk-card person-card" data-testid="persona-card-<?= (int)$p['id'] ?>" data-id="<?= (int)$p['id'] ?>" data-search="<?= $searchKey($p) ?>">
        <?= avatar($p['nombre']) ?>
        <div class="body">
          <div class="name ellipsis" title="<?= e($p['nombre']) ?>"><?= e($p['nombre']) ?></div>
          <div class="meta">
            <span><i class="bi bi-telephone" aria-hidden="true"></i><?= $p['telefono'] ? e($p['telefono']) : 'Sin teléfono' ?></span>
            <span><i class="bi bi-collection" aria-hidden="true"></i><?= $grupos($g) ?></span>
          </div>
        </div>
        <div class="acts"><?= $actions($p) ?></div>
      </div>
    <?php endforeach; ?>
  </div>

  <div class="pk-card person-table" data-results>
    <table class="tbl">
      <thead><tr><th>Nombre</th><th>Teléfono</th><th>Grupos activos</th><th><span class="sr-only">Acciones</span></th></tr></thead>
      <tbody>
      <?php foreach ($personas as $p): $g = (int)$p['grupos_activos']; ?>
        <tr data-testid="persona-row-<?= (int)$p['id'] ?>" data-id="<?= (int)$p['id'] ?>" data-search="<?= $searchKey($p) ?>">
          <td style="max-width:320px"><div class="who"><?= avatar($p['nombre'], 'sm') ?><span class="ellipsis" title="<?= e($p['nombre']) ?>"><?= e($p['nombre']) ?></span></div></td>
          <td class="muted num"><?= $p['telefono'] ? e($p['telefono']) : '—' ?></td>
          <td><span class="chip <?= $g ? 'chip-green' : 'chip-gray' ?>"><?= $grupos($g) ?></span></td>
          <td><div class="acts"><?= $actions($p) ?></div></td>
        </tr>
      <?php endforeach; ?>
      </tbody>
    </table>
  </div>
<?php endif; ?>

<?php foreach (['nueva' => ['Nueva persona', 'store', 'Agregar persona'], 'edit' => ['Editar persona', 'update', 'Guardar cambios']] as $key => [$title, $action, $submit]): ?>
<div class="sheet-overlay" id="modal-<?= $key ?>-persona">
  <div class="sheet-bg"></div>
  <form class="sheet" role="dialog" aria-modal="true" aria-labelledby="ps-<?= $key ?>-title" method="POST" action="?page=personas&action=<?= $action ?>" data-loading="Guardando…">
    <?php if ($key === 'edit'): ?><input type="hidden" name="id"><?php endif; ?>
    <div class="grab" aria-hidden="true"></div>
    <div class="sheet-head">
      <div><h2 id="ps-<?= $key ?>-title"><?= $title ?></h2></div>
      <button type="button" class="icon-btn" data-close-modal aria-label="Cerrar"><i class="bi bi-x-lg"></i></button>
    </div>
    <div class="field">
      <label for="ps-<?= $key ?>-n">Nombre completo</label>
      <input id="ps-<?= $key ?>-n" class="input" type="text" name="nombre" placeholder="Nombre y apellido" required autocomplete="off">
    </div>
    <div class="field">
      <label for="ps-<?= $key ?>-t">Teléfono <span class="opt">(opcional)</span></label>
      <input id="ps-<?= $key ?>-t" class="input num" type="tel" name="telefono" inputmode="tel" placeholder="7XXXXXXX" autocomplete="off">
    </div>
    <div class="sheet-foot">
      <button type="button" class="pk-btn pk-btn-secondary" data-close-modal>Cancelar</button>
      <button type="submit" class="pk-btn pk-btn-primary"><i class="bi bi-check-lg" aria-hidden="true"></i><?= $submit ?></button>
    </div>
  </form>
</div>
<?php endforeach; ?>

<div class="sheet-overlay" id="modal-delete-persona">
  <div class="sheet-bg"></div>
  <form class="sheet" role="dialog" aria-modal="true" aria-labelledby="ps-del-title" method="POST" action="?page=personas&action=delete" data-loading="Eliminando…">
    <input type="hidden" name="id">
    <div class="grab" aria-hidden="true"></div>
    <div class="sheet-head">
      <div>
        <h2 id="ps-del-title">Eliminar persona</h2>
        <p data-if-free>¿Eliminar a <strong data-nombre></strong> del directorio? Esta acción no se puede deshacer.</p>
      </div>
      <button type="button" class="icon-btn" data-close-modal aria-label="Cerrar"><i class="bi bi-x-lg"></i></button>
    </div>
    <div class="pk-alert pk-alert-amber" style="margin:0" data-if-blocked data-testid="delete-blocked">
      <i class="bi bi-exclamation-triangle" aria-hidden="true"></i>
      <div><strong data-nombre></strong> participa en <span data-grupos></span>. Quítala de esos grupos antes de eliminarla.</div>
    </div>
    <div class="sheet-foot">
      <button type="button" class="pk-btn pk-btn-secondary" data-close-modal>Cancelar</button>
      <button type="submit" class="pk-btn pk-btn-danger" data-if-free><i class="bi bi-trash3" aria-hidden="true"></i>Eliminar</button>
    </div>
  </form>
</div>

<?php require __DIR__ . '/../layout/footer.php'; ?>
