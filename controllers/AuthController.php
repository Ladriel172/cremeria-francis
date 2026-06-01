<?php
// ============================================================
// CREMERÍA FRANCIS — Controlador de Autenticación
// /controllers/AuthController.php
// ============================================================

require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../config/Database.php';
require_once __DIR__ . '/../helpers/helpers.php';
require_once __DIR__ . '/../models/Model.php';
require_once __DIR__ . '/../models/UsuarioModel.php';

session_init();

$action = $_GET['action'] ?? 'login';

switch ($action) {

  // ── Login ──────────────────────────────────────────────────
  case 'login':
    if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
      redirect(APP_URL . '/index.php');
    }

    if (!csrf_validate()) {
      set_flash('danger', 'Token de seguridad inválido. Recarga la página.');
      redirect(APP_URL . '/index.php');
    }

    $correo   = clean_post('correo');
    $password = $_POST['password'] ?? '';

    if (empty($correo) || empty($password)) {
      set_flash('danger', 'Ingresa tu correo y contraseña.');
      redirect(APP_URL . '/index.php');
    }

    $model = new UsuarioModel();
    $user  = $model->autenticar($correo, $password);

    if (!$user) {
      set_flash('danger', 'Credenciales incorrectas o cuenta desactivada.');
      redirect(APP_URL . '/index.php');
    }

    // Iniciar sesión
    session_regenerate_id(true);
    $_SESSION['user_id']     = $user['id'];
    $_SESSION['user_nombre'] = $user['nombre'];
    $_SESSION['user_rol']    = $user['rol'];
    $_SESSION['last_activity'] = time();

    redirect(APP_URL . '/views/dashboard/index.php');
    break;

  // ── Logout ─────────────────────────────────────────────────
  case 'logout':
    session_init();
    $_SESSION = [];
    session_destroy();
    redirect(APP_URL . '/index.php?msg=logged_out');
    break;

  default:
    redirect(APP_URL . '/index.php');
}
