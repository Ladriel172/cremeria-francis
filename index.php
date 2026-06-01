<?php
// ============================================================
// CREMERÍA FRANCIS — Login
// /index.php
// ============================================================

require_once __DIR__ . '/config/config.php';
require_once __DIR__ . '/config/Database.php';
require_once __DIR__ . '/helpers/helpers.php';
require_once __DIR__ . '/models/Model.php';
require_once __DIR__ . '/models/UsuarioModel.php';

session_init();

// Si ya hay sesión activa, redirigir al dashboard
if (is_logged()) {
    redirect(APP_URL . '/views/dashboard/index.php');
}

$flash = get_flash();
?>
<!DOCTYPE html>
<html lang="es">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Acceder — <?= APP_NAME ?></title>
  <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link href="https://fonts.googleapis.com/css2?family=Nunito:wght@400;600;700;800;900&display=swap" rel="stylesheet">
  <link rel="stylesheet" href="<?= APP_URL ?>/assets/css/style.css">
</head>
<body>

<div class="cf-login-wrap">
  <div class="cf-login-card cf-fade-in">

    <!-- Logo -->
    <div class="cf-login-logo">
      <div style="font-size:3rem;margin-bottom:.5rem">🧀</div>
      <h1><?= APP_NAME ?></h1>
      <span>Sistema POS — Inicia sesión para continuar</span>
    </div>

    <!-- Flash message -->
    <?php if ($flash): ?>
    <div class="cf-alert cf-alert-<?= $flash['type'] ?>" style="margin-bottom:1.25rem">
      <i class="bi bi-<?= $flash['type'] === 'success' ? 'check-circle' : 'exclamation-triangle' ?>"></i>
      <?= htmlspecialchars($flash['msg']) ?>
    </div>
    <?php endif; ?>

    <!-- Formulario -->
    <form action="<?= APP_URL ?>/controllers/AuthController.php?action=login" method="POST" novalidate>
      <?= csrf_field() ?>

      <div class="cf-form-group">
        <label class="cf-label" for="correo">
          <i class="bi bi-envelope"></i> Correo electrónico
        </label>
        <input
          type="email" id="correo" name="correo"
          class="cf-input"
          placeholder="admin@cremeria.com"
          value="<?= htmlspecialchars($_POST['correo'] ?? '') ?>"
          autocomplete="email"
          required>
      </div>

      <div class="cf-form-group" style="margin-bottom:1.5rem">
        <label class="cf-label" for="password">
          <i class="bi bi-lock"></i> Contraseña
        </label>
        <div style="position:relative">
          <input
            type="password" id="password" name="password"
            class="cf-input"
            placeholder="••••••••"
            autocomplete="current-password"
            required
            style="padding-right:2.75rem">
          <button type="button"
                  onclick="togglePass()"
                  style="position:absolute;right:.75rem;top:50%;transform:translateY(-50%);background:none;border:none;color:var(--cf-text-dim);cursor:pointer;font-size:1.1rem;padding:0"
                  aria-label="Mostrar contraseña">
            <i class="bi bi-eye" id="pass-eye"></i>
          </button>
        </div>
      </div>

      <button type="submit" class="cf-btn cf-btn-primary cf-btn-lg w-100" style="justify-content:center">
        <i class="bi bi-box-arrow-in-right"></i> Iniciar sesión
      </button>
    </form>

    <!-- Credenciales de prueba (solo en dev) -->
    <?php if (APP_ENV === 'development'): ?>
    <div style="margin-top:1.5rem;padding:1rem;background:rgba(37,99,235,.1);border:1px solid rgba(37,99,235,.2);border-radius:var(--cf-radius);font-size:.78rem;color:var(--cf-text-muted)">
      <strong style="color:var(--cf-primary);display:block;margin-bottom:.35rem">
        <i class="bi bi-info-circle"></i> Credenciales de prueba
      </strong>
      Correo: <code style="color:var(--cf-text)">admin@cremeria.com</code><br>
      Contraseña: <code style="color:var(--cf-text)">Admin123!</code>
    </div>
    <?php endif; ?>

  </div>
</div>

<script>
function togglePass() {
  const inp = document.getElementById('password');
  const eye = document.getElementById('pass-eye');
  if (inp.type === 'password') {
    inp.type = 'text';
    eye.className = 'bi bi-eye-slash';
  } else {
    inp.type = 'password';
    eye.className = 'bi bi-eye';
  }
}
</script>
</body>
</html>
