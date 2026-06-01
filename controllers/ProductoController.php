<?php
// ============================================================
// CREMERÍA FRANCIS — Controlador Productos
// /controllers/ProductoController.php
// ============================================================

require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../config/Database.php';
require_once __DIR__ . '/../helpers/helpers.php';
require_once __DIR__ . '/../models/Model.php';
require_once __DIR__ . '/../models/ProductoModel.php';
require_once __DIR__ . '/../models/CategoriaModel.php';  // en InventarioModel.php
require_once __DIR__ . '/../models/InventarioModel.php';

session_init();
auth_check();

$action = $_GET['action'] ?? 'index';
$model  = new ProductoModel();

switch ($action) {

  // ── Listar ─────────────────────────────────────────────────
  case 'index':
    redirect(APP_URL . '/views/productos/index.php');
    break;

  // ── Guardar (crear o editar) ────────────────────────────────
  case 'guardar':
    if ($_SERVER['REQUEST_METHOD'] !== 'POST' || !csrf_validate()) {
        set_flash('danger', 'Acción no válida.');
        redirect(APP_URL . '/views/productos/index.php');
    }

    $id = (int)clean_post('id', 0);

    $data = [
        'codigo_barras' => clean_post('codigo_barras'),
        'nombre'        => clean_post('nombre'),
        'categoria_id'  => (int)clean_post('categoria_id', 0),
        'descripcion'   => clean_post('descripcion'),
        'precio_compra' => (float)clean_post('precio_compra', 0),
        'precio_venta'  => (float)clean_post('precio_venta', 0),
        'stock'         => (int)clean_post('stock', 0),
        'stock_minimo'  => (int)clean_post('stock_minimo', 5),
        'tipo_medida'   => clean_post('tipo_medida', 'pieza'),
        'activo'        => (int)clean_post('activo', 1),
    ];

    // Validaciones básicas
    $errores = [];
    if (empty($data['nombre']))       $errores[] = 'El nombre es obligatorio.';
    if ($data['categoria_id'] < 1)    $errores[] = 'Selecciona una categoría.';
    if ($data['precio_venta'] <= 0)   $errores[] = 'El precio de venta debe ser mayor a cero.';

    if ($errores) {
        set_flash('danger', implode(' ', $errores));
        $redir = $id ? "editar.php?id=$id" : "nuevo.php";
        redirect(APP_URL . "/views/productos/$redir");
    }

    // Subir imagen si se proporcionó
 echo '<pre>';

echo "FILES:\n";
print_r($_FILES);

echo "\n\nUPLOADS_PATH:\n";
echo UPLOADS_PATH;

echo "\n\nEXISTE CARPETA:\n";
var_dump(is_dir(UPLOADS_PATH));

if (!empty($_FILES['imagen']['name'])) {

    $filename = upload_image($_FILES['imagen']);

    echo "\n\nRESULTADO UPLOAD:\n";
    var_dump($filename);

} else {

    echo "\n\nNO LLEGO IMAGEN\n";

}

echo '</pre>';
exit;

    if ($id) {
        // Editar
        $ok = $model->actualizar($id, $data);
        set_flash($ok ? 'success' : 'danger', $ok ? 'Producto actualizado correctamente.' : 'Error al actualizar.');
    } else {
        // Crear
        $nuevoId = $model->crear($data);
        if ($nuevoId) {
            // Registrar movimiento de inventario inicial si stock > 0
            if ($data['stock'] > 0) {
                $invModel = new InventarioModel();
                $invModel->registrarMovimiento([
                    'producto_id'     => $nuevoId,
                    'usuario_id'      => (int)$_SESSION['user_id'],
                    'tipo_movimiento' => 'entrada',
                    'cantidad'        => $data['stock'],
                    'motivo'          => 'Stock inicial al registrar producto',
                ]);
            }
            set_flash('success', 'Producto creado correctamente.');
        } else {
            set_flash('danger', 'Error al crear el producto. Verifica que el código de barras no esté duplicado.');
        }
    }

    redirect(APP_URL . '/views/productos/index.php');
    break;

  // ── Eliminar (soft delete) ─────────────────────────────────
  case 'eliminar':
    auth_admin();
    if (!csrf_validate()) {
        set_flash('danger', 'Token inválido.');
        redirect(APP_URL . '/views/productos/index.php');
    }
    $id = (int)clean_post('id', 0);
    if ($id < 1) {
        set_flash('danger', 'ID inválido.');
        redirect(APP_URL . '/views/productos/index.php');
    }
    $ok = $model->softDelete($id);
    set_flash($ok ? 'success' : 'danger', $ok ? 'Producto desactivado.' : 'Error al desactivar.');
    redirect(APP_URL . '/views/productos/index.php');
    break;

  default:
    redirect(APP_URL . '/views/productos/index.php');
}
