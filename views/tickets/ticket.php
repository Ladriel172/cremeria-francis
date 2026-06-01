<?php
// ============================================================
// CREMERÍA FRANCIS — Ticket de Venta
// /views/tickets/ticket.php
// ============================================================

require_once __DIR__ . '/../../config/config.php';
require_once __DIR__ . '/../../config/Database.php';
require_once __DIR__ . '/../../helpers/helpers.php';
require_once __DIR__ . '/../../models/Model.php';
require_once __DIR__ . '/../../models/VentaModel.php';
require_once __DIR__ . '/../../models/ConfiguracionModel.php';

session_init();
auth_check();

$id = (int)clean_get('id', 0);
if ($id < 1) {
    die('ID de venta inválido.');
}

$ventaM  = new VentaModel();
$configM = new ConfiguracionModel();
$venta   = $ventaM->getConDetalle($id);
$config  = $configM->get();

if (!$venta) {
    die('Venta no encontrada.');
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>Ticket #<?= htmlspecialchars($venta['folio']) ?></title>
  <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link href="https://fonts.googleapis.com/css2?family=Nunito:wght@400;600;700;800&display=swap" rel="stylesheet">
  <link rel="stylesheet" href="<?= APP_URL ?>/assets/css/style.css">
  <style>
    body { background: var(--cf-bg); display:flex; flex-direction:column; align-items:center; padding:2rem 1rem; }
    .ticket-actions { display:flex; gap:.75rem; margin-bottom:1.5rem; }
    @media print {
      .ticket-actions { display: none !important; }
      body { background: #fff !important; padding: 0; }
      .ticket-wrap { border: none !important; box-shadow: none !important; }
    }
  </style>
</head>
<body>

  <!-- Botones de acción (no se imprimen) -->
  <div class="ticket-actions">
    <button onclick="window.print()" class="cf-btn cf-btn-primary">
      <i class="bi bi-printer"></i> Imprimir
    </button>
    <a href="<?= APP_URL ?>/views/tickets/historial.php" class="cf-btn cf-btn-outline">
      <i class="bi bi-arrow-left"></i> Historial
    </a>
    <a href="<?= APP_URL ?>/views/pos/index.php" class="cf-btn cf-btn-success">
      <i class="bi bi-plus"></i> Nueva venta
    </a>
  </div>

  <!-- Ticket -->
  <div class="ticket-wrap" id="ticket-print">

    <!-- Encabezado -->
    <div style="text-align:center;margin-bottom:.75rem">
      <?php if (!empty($config['logo']) && file_exists(UPLOADS_PATH . $config['logo'])): ?>
        <img src="<?= APP_URL ?>/uploads/<?= htmlspecialchars($config['logo']) ?>"
             alt="Logo" style="max-height:60px;margin-bottom:.4rem">
      <?php endif; ?>
      <div style="font-weight:900;font-size:1.1rem"><?= htmlspecialchars($config['nombre_negocio'] ?? APP_NAME) ?></div>
      <?php if (!empty($config['direccion'])): ?>
        <div style="font-size:.85rem"><?= htmlspecialchars($config['direccion']) ?></div>
      <?php endif; ?>
      <?php if (!empty($config['telefono'])): ?>
        <div style="font-size:.85rem">Tel: <?= htmlspecialchars($config['telefono']) ?></div>
      <?php endif; ?>
    </div>

    <hr>

    <!-- Datos de la venta -->
    <div style="font-size:.85rem;margin-bottom:.5rem">
      <div>Folio: <strong><?= htmlspecialchars($venta['folio']) ?></strong></div>
      <div>Fecha: <?= date('d/m/Y H:i', strtotime($venta['fecha'])) ?></div>
      <div>Vendedor: <?= htmlspecialchars($venta['vendedor']) ?></div>
    </div>

    <hr>

    <!-- Productos -->
    <table style="width:100%;font-size:.82rem;border-collapse:collapse;margin-bottom:.5rem">
      <thead>
        <tr style="border-bottom:1px dashed #999">
          <th style="text-align:left;padding:.2rem 0">Producto</th>
          <th style="text-align:center;width:40px">Cant</th>
          <th style="text-align:right;width:55px">P.U.</th>
          <th style="text-align:right;width:60px">Total</th>
        </tr>
      </thead>
      <tbody>
      <?php foreach ($venta['items'] as $item): ?>
        <tr>
          <td style="padding:.2rem 0"><?= htmlspecialchars($item['producto_nombre']) ?></td>
          <td style="text-align:center"><?= $item['cantidad'] ?></td>
          <td style="text-align:right">$<?= number_format($item['precio_unitario'], 2) ?></td>
          <td style="text-align:right">$<?= number_format($item['subtotal'], 2) ?></td>
        </tr>
      <?php endforeach; ?>
      </tbody>
    </table>

    <hr>

    <!-- Totales -->
    <div style="font-size:.9rem">
      <?php if ($venta['iva'] > 0): ?>
      <div style="display:flex;justify-content:space-between">
        <span>Subtotal:</span>
        <span>$<?= number_format($venta['subtotal'], 2) ?></span>
      </div>
      <div style="display:flex;justify-content:space-between">
        <span>IVA:</span>
        <span>$<?= number_format($venta['iva'], 2) ?></span>
      </div>
      <?php endif; ?>
      <div style="display:flex;justify-content:space-between;font-weight:900;font-size:1rem;margin-top:.25rem">
        <span>TOTAL:</span>
        <span>$<?= number_format($venta['total'], 2) ?></span>
      </div>

      <?php if ($venta['metodo_pago'] === 'efectivo'): ?>
      <div style="display:flex;justify-content:space-between;margin-top:.4rem;color:#555;font-size:.85rem">
        <span>Recibido:</span>
        <span>$<?= number_format($venta['monto_recibido'], 2) ?></span>
      </div>
      <div style="display:flex;justify-content:space-between;color:#555;font-size:.85rem">
        <span>Cambio:</span>
        <span>$<?= number_format($venta['cambio'], 2) ?></span>
      </div>
      <?php endif; ?>

      <div style="margin-top:.35rem;font-size:.82rem;color:#666">
        Pago: <?= ucfirst($venta['metodo_pago']) ?>
      </div>
    </div>

    <hr>

    <!-- Pie -->
    <div style="text-align:center;font-size:.8rem;color:#666;margin-top:.5rem">
      <?= htmlspecialchars($config['pie_ticket'] ?? 'Gracias por su compra. ¡Vuelva pronto!') ?>
    </div>

  </div><!-- ticket-wrap -->

</body>
</html>
