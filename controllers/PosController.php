<?php
// ============================================================
// CREMERÍA FRANCIS — Controlador POS (AJAX)
// /controllers/PosController.php
// ============================================================

require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../config/Database.php';
require_once __DIR__ . '/../helpers/helpers.php';
require_once __DIR__ . '/../models/Model.php';
require_once __DIR__ . '/../models/ProductoModel.php';
require_once __DIR__ . '/../models/VentaModel.php';
require_once __DIR__ . '/../models/InventarioModel.php';
require_once __DIR__ . '/../models/ConfiguracionModel.php';

session_init();
auth_check(); // Requiere sesión activa

$action = $_GET['action'] ?? '';

switch ($action) {

  // ── Buscar productos ────────────────────────────────────────
  case 'buscar':

    $q = trim(clean_get('q'));

    $model = new ProductoModel();

    // Si no hay búsqueda, mostrar todos los productos activos
    if ($q === '') {

        $stmt = Database::getInstance()->query("
            SELECT p.id,
                   p.nombre,
                   p.codigo_barras,
                   p.precio_venta,
                   p.stock,
                   p.tipo_medida,
                   p.imagen,
                   c.nombre AS categoria
            FROM productos p
            LEFT JOIN categorias c
                ON c.id = p.categoria_id
            WHERE p.activo = 1
              AND p.stock > 0
            ORDER BY p.nombre ASC
            LIMIT 100
        ");

        $productos = $stmt->fetchAll();

        json_response([
            'success'   => true,
            'productos' => $productos
        ]);
    }

    $productos = $model->buscarPOS($q);

    json_response([
        'success'   => true,
        'productos' => $productos
    ]);

    break;

  // ── Procesar venta ──────────────────────────────────────────
  case 'procesar':
    if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
      json_response(['success' => false, 'message' => 'Método no permitido'], 405);
    }

    $body = file_get_contents('php://input');
    $data = json_decode($body, true);

    if (!$data || empty($data['items'])) {
      json_response(['success' => false, 'message' => 'Datos inválidos'], 400);
    }

    // Validar items
    $items = [];
    foreach ($data['items'] as $item) {
      if (empty($item['producto_id']) || empty($item['cantidad']) || empty($item['precio'])) {
        json_response(['success' => false, 'message' => 'Item inválido'], 400);
      }
      $items[] = [
        'producto_id'     => (int)$item['producto_id'],
        'cantidad'        => (int)$item['cantidad'],
        'precio_unitario' => (float)$item['precio'],
        'subtotal'        => round((float)$item['precio'] * (int)$item['cantidad'], 2),
      ];
    }

    // Obtener configuración de IVA
    $configModel = new ConfiguracionModel();
    $config      = $configModel->get();
    $ivaPct      = (float)($config['iva_porcentaje'] ?? 0);

    $subtotal = round((float)($data['subtotal'] ?? 0), 2);
    $iva      = round($subtotal * $ivaPct / 100, 2);
    $total    = round($subtotal + $iva, 2);

    $venta = [
        'folio'          => generar_folio(),
        'usuario_id'     => (int)$_SESSION['user_id'],
        'subtotal'       => $subtotal,
        'iva'            => $iva,
        'total'          => $total,
        'metodo_pago'    => in_array($data['metodo_pago'] ?? '', ['efectivo','tarjeta','transferencia'])
                             ? $data['metodo_pago']
                             : 'efectivo',
        'monto_recibido' => round((float)($data['monto_recibido'] ?? $total), 2),
        'cambio'         => round(max(0, (float)($data['monto_recibido'] ?? $total) - $total), 2),
        'notas'          => '',
    ];

    $model    = new VentaModel();
    $ventaId  = $model->registrarVenta($venta, $items);

    if ($ventaId) {
        json_response(['success' => true, 'venta_id' => $ventaId, 'folio' => $venta['folio']]);
    } else {
        json_response(['success' => false, 'message' => 'Error al registrar la venta. Verifica el stock.'], 500);
    }
    break;

  default:
    json_response(['success' => false, 'message' => 'Acción no válida'], 400);
}
