<?php
/* App shell: light sidebar (≥992px), topbar, bottom tab bar + FAB (<992px), toasts.
   Views set, before requiring this file:
     $pageTitle  raw page title (escaped once, here)
     $backUrl    optional: shows a back button in the topbar
     $crumb      optional: small label above the title on desktop
     $hideTabbar optional: true on full-screen forms (create/edit)
     $topAction  optional: ['label', 'icon', 'href' => url | 'modal' => id, 'fab' => bool]
                 On phones a modal action shows as a topbar icon, a link with 'fab' as a floating button. */
require __DIR__ . '/head.php';
require_once __DIR__ . '/../../models/Pasanaku.php';

$currentPage   = $_GET['page']   ?? 'dashboard';
$currentAction = $_GET['action'] ?? 'index';
$currentPkId   = (int)($_GET['id'] ?? 0);
$adminNombre   = $_SESSION['admin_nombre'] ?? 'Admin';
$adminEmail    = $_SESSION['admin_email']  ?? '';

$tabs = [
  'inicio'    => ['Inicio',    'bi-house',         'bi-house-fill',        '?page=dashboard'],
  'personas'  => ['Personas',  'bi-people',        'bi-people-fill',       '?page=personas'],
  'historial' => ['Historial', 'bi-clock-history', 'bi-clock-history',     '?page=historial'],
  'perfil'    => ['Perfil',    'bi-person-circle', 'bi-person-circle',     '?page=perfil'],
];
$activeTab = ['personas' => 'personas', 'historial' => 'historial', 'perfil' => 'perfil'][$currentPage] ?? 'inicio';
$navPasanakus = Pasanaku::activos();

$renderAction = function (array $a, string $class, bool $iconOnly) {
  $inner = '<i class="bi ' . $a['icon'] . '" aria-hidden="true"></i>' . ($iconOnly ? '' : e($a['label']));
  $label = $iconOnly ? ' aria-label="' . e($a['label']) . '"' : '';
  $tid = $iconOnly ? 'topbar-phone-action' : 'topbar-action';
  if (!empty($a['modal'])) {
    return '<button type="button" class="' . $class . '" data-open-modal="' . e($a['modal']) . '" data-testid="' . $tid . '"' . $label . '>' . $inner . '</button>';
  }
  return '<a href="' . e($a['href']) . '" class="' . $class . '" data-testid="' . $tid . '"' . $label . '>' . $inner . '</a>';
};
?>
<body class="<?= !empty($hideTabbar) ? 'no-tabbar' : 'has-tabbar' ?>">

<aside class="sidebar" aria-label="Navegación principal" data-testid="sidebar">
  <a href="?page=dashboard" class="logo side-logo"><span class="logo-mark"><i class="bi bi-coin" aria-hidden="true"></i></span>Pasanaku</a>
  <div class="side-scroll">
    <nav class="side-nav">
      <?php foreach ($tabs as $id => [$label, $icon, $iconOn, $href]): ?>
        <a href="<?= $href ?>" class="side-item" <?= $activeTab === $id ? 'aria-current="page"' : '' ?>>
          <i class="bi <?= $activeTab === $id ? $iconOn : $icon ?>" aria-hidden="true"></i><?= $label ?>
        </a>
      <?php endforeach; ?>
    </nav>
    <?php if ($navPasanakus): ?>
      <div class="side-label">Pasanakus activos</div>
      <nav class="side-nav" aria-label="Pasanakus activos">
        <?php foreach ($navPasanakus as $navPk):
          $isCur = $currentPage === 'pasanaku' && in_array($currentAction, ['detail', 'edit'], true) && $currentPkId === (int)$navPk['id']; ?>
          <a href="?page=pasanaku&action=detail&id=<?= (int)$navPk['id'] ?>" class="side-item side-pk" <?= $isCur ? 'aria-current="page"' : '' ?>>
            <span class="dot" aria-hidden="true"></span><span class="ellipsis"><?= e($navPk['nombre']) ?></span>
          </a>
        <?php endforeach; ?>
      </nav>
    <?php endif; ?>
    <a href="?page=pasanaku&action=create" class="pk-btn pk-btn-secondary side-new"><i class="bi bi-plus-lg" aria-hidden="true"></i>Nuevo pasanaku</a>
  </div>
  <div class="side-foot">
    <?= avatar($adminNombre) ?>
    <div class="who"><strong class="ellipsis"><?= e($adminNombre) ?></strong><span class="ellipsis"><?= e($adminEmail) ?></span></div>
    <a href="?page=logout" class="icon-btn sm" aria-label="Cerrar sesión" title="Cerrar sesión"><i class="bi bi-box-arrow-right"></i></a>
  </div>
</aside>

<div class="main">
  <header class="topbar">
    <div class="topbar-inner <?= !empty($backUrl) ? 'has-back' : '' ?>">
      <?php if (!empty($backUrl)): ?>
        <a href="<?= e($backUrl) ?>" class="icon-btn" aria-label="Volver"><i class="bi bi-chevron-left"></i></a>
      <?php endif; ?>
      <div class="topbar-heading">
        <?php if (!empty($crumb)): ?><span class="crumb ellipsis"><?= e($crumb) ?></span><?php endif; ?>
        <h1 class="topbar-title"><?= e($pageTitle ?? 'Pasanaku') ?></h1>
      </div>
      <?php if (!empty($topAction)): ?>
        <?php if (!empty($topAction['modal'])) echo $renderAction($topAction, 'icon-btn topbar-phone-action', true); ?>
        <?= $renderAction($topAction, 'pk-btn pk-btn-primary topbar-desk-action', false) ?>
      <?php endif; ?>
    </div>
  </header>

  <?php if (empty($hideTabbar)): ?>
  <nav class="tabbar" aria-label="Navegación principal" data-testid="tabbar">
    <?php foreach ($tabs as $id => [$label, $icon, $iconOn, $href]): ?>
      <a href="<?= $href ?>" class="tab" <?= $activeTab === $id ? 'aria-current="page"' : '' ?>>
        <span class="tab-ico"><i class="bi <?= $activeTab === $id ? $iconOn : $icon ?>" aria-hidden="true"></i></span><?= $label ?>
      </a>
    <?php endforeach; ?>
  </nav>
  <?php endif; ?>

  <?php if (!empty($topAction['fab'])): ?>
  <a href="<?= e($topAction['href']) ?>" class="fab" data-testid="fab"><i class="bi <?= $topAction['icon'] ?>" aria-hidden="true"></i><?= e($topAction['label']) ?></a>
  <?php endif; ?>

  <!-- Flash messages arrive as toasts; app.js adds timers and close buttons. -->
  <div class="toasts" role="status" aria-live="polite" data-testid="toasts">
    <?php foreach (['flash' => 'success', 'flash_error' => 'error'] as $key => $type):
      if (empty($_SESSION[$key])) continue; ?>
      <div class="pk-toast <?= $type ?>" data-testid="toast">
        <span class="t-ico"><i class="bi <?= $type === 'success' ? 'bi-check-lg' : 'bi-exclamation-lg' ?>" aria-hidden="true"></i></span>
        <div class="t-body"><strong><?= e($_SESSION[$key]) ?></strong></div>
        <button type="button" class="icon-btn" data-dismiss-toast aria-label="Cerrar aviso"><i class="bi bi-x-lg"></i></button>
      </div>
      <?php unset($_SESSION[$key]); ?>
    <?php endforeach; ?>
  </div>

  <main class="content">
