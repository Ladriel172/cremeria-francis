<?php
// ============================================================
// CREMERÍA FRANCIS — Controlador Inventario
// /controllers/InventarioController.php
// ============================================================

require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../config/Database.php';
require_once __DIR__ . '/../helpers/helpers.php';
require_once __DIR__ . '/../models/Model.php';
require_once __DIR__ . '/../models/InventarioModel.php';
require_once __DIR__ . '/../models/ProductoModel.php';

session_init();
auth_check();

$action = $_GET['action'] ?? '';

switch ($action) {
  case 'registrar':
    if ($_SERVER['REQUEST_METHOD'] !== 'POST' || !csrf_validate()) {
        set_flash('danger', 'Acción no válida.'); redirect(APP_URL . '/views/inventario/index.php');
    }
    $data = [
        'producto_id'     => (int)clean_post('producto_id', 0),
        'usuario_id'      => (int)$_SESSION['user_id'],
        'tipo_movimiento' => clean_post('tipo_movimiento'),
        'cantidad'        => (int)clean_post('cantidad', 0),
        'motivo'          => clean_post('motivo'),
    ];

$data = [
    'producto_id'     => (int)clean_post('producto_id', 0),
    'usuario_id'      => (int)$_SESSION['user_id'],
    'tipo_movimiento' => clean_post('tipo_movimiento'),
    'cantidad'        => (int)clean_post('cantidad', 0),
    'motivo'          => clean_post('motivo'),
];



$model = new InventarioModel();

$ok = $model->registrarMovimiento($data);

set_flash(
    $ok ? 'success' : 'danger',
    $ok ? 'Movimiento registrado.' : 'Error: verifica que el stock no quede negativo.'
);

redirect(APP_URL . '/views/inventario/index.php');

    if ($data['producto_id'] < 1 || $data['cantidad'] < 1 ||
        !in_array($data['tipo_movimiento'], ['entrada','salida','ajuste'])) {
        set_flash('danger', 'Datos inválidos.'); redirect(APP_URL . '/views/inventario/index.php');
    }
    $model = new InventarioModel();
    $ok = $model->registrarMovimiento($data);
    set_flash($ok ? 'success' : 'danger', $ok ? 'Movimiento registrado.' : 'Error: verifica que el stock no quede negativo.');
    redirect(APP_URL . '/views/inventario/index.php');
    break;

  default:
    redirect(APP_URL . '/views/inventario/index.php');
}
