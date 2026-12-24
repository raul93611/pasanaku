<?php
require_once __DIR__ . '/../layout/helpers.php';
$pageTitle = 'Perfil';
require __DIR__ . '/../layout/header.php';
$nombre = $admin['nombre'] ?? ($_SESSION['admin_nombre'] ?? 'Admin');
?>

<div class="form-shell">
  <section class="pk-card profile-head">
    <?= avatar($nombre, 'xl') ?>
    <div style="min-width:0">
      <h2 class="ellipsis"><?= e($nombre) ?></h2>
      <div class="muted ellipsis" style="font-size:13px"><?= e($admin['email']) ?></div>
      <span class="chip chip-green" style="margin-top:6px"><i class="bi bi-shield-check" aria-hidden="true"></i>Administrador</span>
    </div>
  </section>

  <form class="pk-card form-sec" method="POST" action="?page=perfil&action=updateEmail" data-loading="Guardando…">
    <h3><i class="bi bi-envelope" aria-hidden="true"></i>Información de acceso</h3>
    <p class="sec-desc">El correo con el que ingresas a Pasanaku.</p>
    <div class="field">
      <label for="pf-email">Correo electrónico</label>
      <input id="pf-email" class="input" type="email" name="email" value="<?= e($admin['email']) ?>" autocomplete="email" required>
    </div>
    <button type="submit" class="pk-btn pk-btn-primary pk-btn-block"><i class="bi bi-check-lg" aria-hidden="true"></i>Guardar correo</button>
  </form>

  <form class="pk-card form-sec" method="POST" action="?page=perfil&action=updatePassword" data-loading="Guardando…">
    <h3><i class="bi bi-shield-lock" aria-hidden="true"></i>Cambiar contraseña</h3>
    <p class="sec-desc">Usa al menos 6 caracteres.</p>
    <div class="field">
      <label for="pf-actual">Contraseña actual</label>
      <input id="pf-actual" class="input" type="password" name="password_actual" autocomplete="current-password" required>
    </div>
    <div class="two" style="margin-top:14px">
      <div class="field">
        <label for="pf-nueva">Nueva contraseña</label>
        <input id="pf-nueva" class="input" type="password" name="password_nuevo" autocomplete="new-password" minlength="6" required>
      </div>
      <div class="field">
        <label for="pf-conf">Confirmar nueva contraseña</label>
        <input id="pf-conf" class="input" type="password" name="password_confirmar" autocomplete="new-password" required>
      </div>
    </div>
    <button type="submit" class="pk-btn pk-btn-primary pk-btn-block"><i class="bi bi-shield-check" aria-hidden="true"></i>Cambiar contraseña</button>
  </form>

  <?php // Shown by app.js when Chrome on Android offers the install. ?>
  <section class="pk-card form-sec" id="install-card" data-testid="install-card" hidden>
    <div class="install-top">
      <img src="<?= BASE_URL ?>assets/icons/pasanaku-icono-192.png" width="48" height="48" alt="">
      <div style="min-width:0">
        <h3>Instala Pasanaku en tu teléfono</h3>
        <p>Ábrelo desde tu pantalla de inicio, como una app.</p>
      </div>
    </div>
    <button type="button" class="pk-btn pk-btn-primary pk-btn-block" id="btn-instalar"><i class="bi bi-download" aria-hidden="true"></i>Instalar app</button>
  </section>

  <a href="?page=logout" class="pk-btn pk-btn-danger-ghost pk-btn-block" style="margin-top:12px"><i class="bi bi-box-arrow-right" aria-hidden="true"></i>Cerrar sesión</a>
</div>

<?php require __DIR__ . '/../layout/footer.php'; ?>
