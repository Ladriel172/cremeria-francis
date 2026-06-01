<?php
// ============================================================
// CREMERÍA FRANCIS — Controlador Configuración
// /controllers/ConfiguracionController.php
// ============================================================

require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../config/Database.php';
require_once __DIR__ . '/../helpers/helpers.php';
require_once __DIR__ . '/../models/Model.php';
require_once __DIR__ . '/../models/InventarioModel.php'; // contiene CategoriaModel y ConfiguracionModel
require_once __DIR__ . '/../models/ConfiguracionModel.php';
require_once __DIR__ . '/../models/CategoriaModel.php';

session_init();
auth_admin();

$action = $_GET['action'] ?? '';

switch ($action) {

  // ── Guardar configuración ────────────────────────────────────
  case 'guardar':
    if ($_SERVER['REQUEST_METHOD'] !== 'POST' || !csrf_validate()) {
        set_flash('danger', 'Acción no válida.'); redirect(APP_URL . '/views/configuracion/index.php');
    }
    $data = [
        'nombre_negocio' => clean_post('nombre_negocio'),
        'direccion'      => clean_post('direccion'),
        'telefono'       => clean_post('telefono'),
        'pie_ticket'     => clean_post('pie_ticket'),
        'iva_porcentaje' => (float)clean_post('iva_porcentaje', 0),
        'moneda'         => clean_post('moneda', 'MXN'),
        'simbolo_moneda' => clean_post('simbolo_moneda', '$'),
    ];
    if (empty($data['nombre_negocio'])) {
        set_flash('danger', 'El nombre del negocio es obligatorio.');
        redirect(APP_URL . '/views/configuracion/index.php');
    }
    // Logo
    if (!empty($_FILES['logo']['name'])) {
        $filename = upload_image($_FILES['logo'], UPLOADS_PATH);
        if ($filename) $data['logo'] = $filename;
    }
    $model = new ConfiguracionModel();
    $ok    = $model->guardar($data);
    set_flash($ok ? 'success' : 'danger', $ok ? 'Configuración guardada correctamente.' : 'Error al guardar.');
    redirect(APP_URL . '/views/configuracion/index.php');
    break;

  // ── Nueva categoría ─────────────────────────────────────────
case 'nueva_categoria':

    if ($_SERVER['REQUEST_METHOD'] !== 'POST' || !csrf_validate()) {
        set_flash('danger', 'Acción no válida.');
        redirect(APP_URL . '/views/configuracion/index.php');
    }

    $nombre = trim(clean_post('nombre'));

    if (empty($nombre)) {
        set_flash('danger', 'El nombre es obligatorio.');
        redirect(APP_URL . '/views/configuracion/index.php');
    }

    $catM = new CategoriaModel();

    if ($catM->existe($nombre)) {
        set_flash('warning', 'La categoría ya existe.');
        redirect(APP_URL . '/views/configuracion/index.php');
    }

    $ok = $catM->insert([
        'nombre' => $nombre,
        'activo' => 1
    ]);

    set_flash(
        $ok ? 'success' : 'danger',
        $ok ? 'Categoría creada correctamente.' : 'Error al crear la categoría.'
    );

    redirect(APP_URL . '/views/configuracion/index.php');
    break;

  // ── Toggle categoría ────────────────────────────────────────
  case 'toggle_categoria':
    if ($_SERVER['REQUEST_METHOD'] !== 'POST' || !csrf_validate()) {
        set_flash('danger', 'Acción no válida.'); redirect(APP_URL . '/views/configuracion/index.php');
    }
    $id     = (int)clean_post('id', 0);
    $activo = (int)clean_post('activo', 0);
    $catM   = new CategoriaModel();
    $ok     = $catM->update($id, ['activo' => $activo]);
    set_flash($ok ? 'success' : 'danger', $ok ? 'Categoría actualizada.' : 'Error al actualizar.');
    redirect(APP_URL . '/views/configuracion/index.php');
    break;

  default:
    redirect(APP_URL . '/views/configuracion/index.php');
}
