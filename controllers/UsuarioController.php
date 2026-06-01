<?php
// ============================================================
// CREMERÍA FRANCIS — Controlador Usuarios
// /controllers/UsuarioController.php
// ============================================================

require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../config/Database.php';
require_once __DIR__ . '/../helpers/helpers.php';
require_once __DIR__ . '/../models/Model.php';
require_once __DIR__ . '/../models/UsuarioModel.php';

session_init();
auth_admin(); // Solo admins

$action = $_GET['action'] ?? '';
$model  = new UsuarioModel();

switch ($action) {

  case 'guardar':
    if ($_SERVER['REQUEST_METHOD'] !== 'POST' || !csrf_validate()) {
        set_flash('danger', 'Acción no válida.'); redirect(APP_URL . '/views/usuarios/index.php');
    }
    $id     = (int)clean_post('id', 0);
    $nombre = clean_post('nombre');
    $correo = clean_post('correo');
    $pass   = $_POST['password'] ?? '';
    $rol    = in_array(clean_post('rol'), ['admin','vendedor']) ? clean_post('rol') : 'vendedor';
    $activo = (int)clean_post('activo', 1);

    if (empty($nombre) || empty($correo)) {
        set_flash('danger', 'Nombre y correo son obligatorios.');
        redirect(APP_URL . '/views/usuarios/' . ($id ? "editar.php?id=$id" : 'nuevo.php'));
    }
    if (!filter_var($correo, FILTER_VALIDATE_EMAIL)) {
        set_flash('danger', 'El correo no es válido.');
        redirect(APP_URL . '/views/usuarios/' . ($id ? "editar.php?id=$id" : 'nuevo.php'));
    }
    if ($model->correoExiste($correo, $id)) {
        set_flash('danger', 'Este correo ya está registrado.');
        redirect(APP_URL . '/views/usuarios/' . ($id ? "editar.php?id=$id" : 'nuevo.php'));
    }
    if (!$id && empty($pass)) {
        set_flash('danger', 'La contraseña es obligatoria para usuarios nuevos.');
        redirect(APP_URL . '/views/usuarios/nuevo.php');
    }

    if ($id) {
        $ok = $model->actualizar($id, compact('nombre','correo','rol','activo') + ['password' => $pass]);
        set_flash($ok ? 'success' : 'danger', $ok ? 'Usuario actualizado.' : 'Error al actualizar.');
    } else {
        $nuevoId = $model->crear(compact('nombre','correo','rol') + ['password' => $pass]);
        set_flash($nuevoId ? 'success' : 'danger', $nuevoId ? 'Usuario creado correctamente.' : 'Error al crear usuario.');
    }
    redirect(APP_URL . '/views/usuarios/index.php');
    break;

  case 'eliminar':
    if (!csrf_validate()) { set_flash('danger', 'Token inválido.'); redirect(APP_URL . '/views/usuarios/index.php'); }
    $id = (int)clean_post('id', 0);
    if ($id === (int)$_SESSION['user_id']) {
        set_flash('danger', 'No puedes eliminar tu propia cuenta.');
        redirect(APP_URL . '/views/usuarios/index.php');
    }
    $ok = $model->softDelete($id);
    set_flash($ok ? 'success' : 'danger', $ok ? 'Usuario desactivado.' : 'Error.');
    redirect(APP_URL . '/views/usuarios/index.php');
    break;

  default:
    redirect(APP_URL . '/views/usuarios/index.php');
}
