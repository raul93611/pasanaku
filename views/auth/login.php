<?php
$pageTitle = 'Iniciar sesión';
require __DIR__ . '/../layout/head.php';
?>
<body>
<div class="login">
  <section class="login-brand" data-testid="login-brand">
    <span class="ring" style="width:280px;height:280px;right:-110px;top:-90px" aria-hidden="true"></span>
    <span class="ring" style="width:180px;height:180px;right:-40px;top:-20px" aria-hidden="true"></span>
    <div class="logo"><span class="logo-mark"><i class="bi bi-coin" aria-hidden="true"></i></span>Pasanaku</div>
    <h1>Ahorro rotativo entre personas de confianza.</h1>
    <p>Lleva las rondas, los pagos y las entregas de tus pasanakus en un solo lugar.</p>
    <ul class="login-feats">
      <li><i class="bi bi-arrow-repeat" aria-hidden="true"></i>Rondas y turnos siempre claros</li>
      <li><i class="bi bi-check2-circle" aria-hidden="true"></i>Pagos marcados en un toque</li>
      <li><i class="bi bi-cash-coin" aria-hidden="true"></i>Entregas registradas con notas</li>
    </ul>
  </section>

  <div class="login-form-wrap">
    <form class="login-form" method="POST" action="?page=login&action=post" data-loading="Ingresando…">
      <h2>Ingresa a tu cuenta</h2>
      <p class="sub">Acceso del administrador.</p>
      <?php if (!empty($error)): ?>
        <div class="pk-alert pk-alert-red mb" role="alert"><i class="bi bi-exclamation-circle" aria-hidden="true"></i><div><?= e($error) ?></div></div>
      <?php endif; ?>
      <div class="field">
        <label for="lg-email">Correo electrónico</label>
        <div class="input-wrap"><i class="bi bi-envelope" aria-hidden="true"></i>
          <input id="lg-email" class="input" type="email" name="email" autocomplete="email" value="<?= e($_POST['email'] ?? '') ?>" placeholder="tucorreo@ejemplo.com" required autofocus>
        </div>
      </div>
      <div class="field">
        <label for="lg-pass">Contraseña</label>
        <div class="input-wrap"><i class="bi bi-lock" aria-hidden="true"></i>
          <input id="lg-pass" class="input" type="password" name="password" autocomplete="current-password" placeholder="••••••••" style="padding-right:52px" required>
          <button type="button" class="icon-btn suffix" data-toggle-password="lg-pass" aria-label="Mostrar contraseña"><i class="bi bi-eye"></i></button>
        </div>
      </div>
      <button type="submit" class="pk-btn pk-btn-primary pk-btn-block pk-btn-lg">Ingresar<i class="bi bi-arrow-right" aria-hidden="true"></i></button>
    </form>
  </div>
</div>
<script src="<?= BASE_URL ?>assets/js/app.js?v=<?= @filemtime(__DIR__ . '/../../assets/js/app.js') ?>"></script>
</body>
</html>
