<?php
// ============================================================
// CREMERÍA FRANCIS — Historial de Ventas / Tickets
// /views/tickets/historial.php
// ============================================================

require_once __DIR__ . '/../../config/config.php';
require_once __DIR__ . '/../../config/Database.php';
require_once __DIR__ . '/../../helpers/helpers.php';
require_once __DIR__ . '/../../models/Model.php';
require_once __DIR__ . '/../../models/VentaModel.php';
require_once __DIR__ . '/../../models/UsuarioModel.php';

session_init();
auth_check();

$ventaM = new VentaModel();
$userM  = new UsuarioModel();
$user   = current_user();

$page = max(1, (int)clean_get('page', 1));
$filtros = [
    'fecha_desde' => clean_get('fecha_desde'),
    'fecha_hasta' => clean_get('fecha_hasta'),
    'metodo_pago' => clean_get('metodo_pago'),
    'usuario_id'  => $user['rol'] === 'admin' ? (int)clean_get('usuario_id', 0) : (int)$user['id'],
];

// Eliminar filtros vacíos
$where = implode(' AND ', array_map(fn($k) => match($k) {
    'fecha_desde' => 'DATE(fecha) >= ?',
    'fecha_hasta' => 'DATE(fecha) <= ?',
    'metodo_pago' => 'metodo_pago = ?',
    'usuario_id'  => 'usuario_id = ?',
    default       => '1',
}, array_keys($filtros)));

if (empty($where)) {
    $where = '1';
}

$pagData = paginate(
    $ventaM->count($where, array_values($filtros)),
    $page
);

$ventas  = $ventaM->listar($filtros, $pagData['offset']);
$vendedores = $user['rol'] === 'admin' ? $userM->getAll() : [];

$title    = 'Historial de Ventas';
$topTitle = 'Ventas y Tickets';
$active   = 'ventas';

include __DIR__ . '/../partials/head.php';
include __DIR__ . '/../partials/sidebar.php';
include __DIR__ . '/../partials/topbar.php';
?>

<div class="cf-content cf-fade-in">

  <!-- Filtros -->
  <div class="cf-card mb-3" style="margin-bottom:1.25rem">
    <form method="GET" class="d-flex align-center gap-1" style="flex-wrap:wrap;align-items:flex-end">
      <div>
        <label class="cf-label">Desde</label>
        <input type="date" name="fecha_desde" class="cf-input"
               value="<?= clean_get('fecha_desde') ?>" style="width:160px">
      </div>
      <div>
        <label class="cf-label">Hasta</label>
        <input type="date" name="fecha_hasta" class="cf-input"
               value="<?= clean_get('fecha_hasta') ?>" style="width:160px">
      </div>
      <div>
        <label class="cf-label">Método</label>
        <select name="metodo_pago" class="cf-select" style="width:140px">
          <option value="">Todos</option>
          <option value="efectivo"      <?= clean_get('metodo_pago') === 'efectivo'      ? 'selected' : '' ?>>Efectivo</option>
          <option value="tarjeta"       <?= clean_get('metodo_pago') === 'tarjeta'       ? 'selected' : '' ?>>Tarjeta</option>
          <option value="transferencia" <?= clean_get('metodo_pago') === 'transferencia' ? 'selected' : '' ?>>Transferencia</option>
        </select>
      </div>
      <?php if ($user['rol'] === 'admin'): ?>
      <div>
        <label class="cf-label">Vendedor</label>
        <select name="usuario_id" class="cf-select" style="width:160px">
          <option value="0">Todos</option>
          <?php foreach ($vendedores as $v): ?>
            <option value="<?= $v['id'] ?>" <?= (int)clean_get('usuario_id') === (int)$v['id'] ? 'selected' : '' ?>>
              <?= htmlspecialchars($v['nombre']) ?>
            </option>
          <?php endforeach; ?>
        </select>
      </div>
      <?php endif; ?>
      <button type="submit" class="cf-btn cf-btn-primary" style="align-self:flex-end">
        <i class="bi bi-funnel"></i> Filtrar
      </button>
      <a href="<?= APP_URL ?>/views/tickets/historial.php" class="cf-btn cf-btn-outline" style="align-self:flex-end">
        <i class="bi bi-x"></i> Limpiar
      </a>
    </form>
  </div>

  <!-- Tabla de ventas -->
  <div class="cf-card" style="padding:0;overflow:hidden">
    <div style="overflow-x:auto">
      <table class="cf-table">
        <thead>
          <tr>
            <th>Folio</th>
            <th>Vendedor</th>
            <th>Fecha</th>
            <th>Método</th>
            <th style="text-align:right">Total</th>
            <th style="text-align:center">Acciones</th>
          </tr>
        </thead>
        <tbody>
        <?php if (empty($ventas)): ?>
          <tr><td colspan="6" style="text-align:center;padding:3rem;color:var(--cf-text-dim)">
            <i class="bi bi-receipt" style="font-size:2rem;display:block;margin-bottom:.5rem"></i>
            No hay ventas que coincidan con los filtros.
          </td></tr>
        <?php else: ?>
          <?php foreach ($ventas as $v): ?>
          <tr>
            <td style="font-family:monospace;font-size:.82rem;color:var(--cf-primary)">
              <a href="<?= APP_URL ?>/views/tickets/ticket.php?id=<?= $v['id'] ?>"
                 style="color:var(--cf-primary)"><?= htmlspecialchars($v['folio']) ?></a>
            </td>
            <td><?= htmlspecialchars($v['vendedor']) ?></td>
            <td style="font-size:.85rem;color:var(--cf-text-muted)">
              <?= date('d/m/Y H:i', strtotime($v['fecha'])) ?>
            </td>
            <td>
              <span class="cf-badge cf-badge-<?= $v['metodo_pago'] === 'efectivo' ? 'success' : ($v['metodo_pago'] === 'tarjeta' ? 'info' : 'warning') ?>">
                <i class="bi bi-<?= $v['metodo_pago'] === 'efectivo' ? 'cash' : ($v['metodo_pago'] === 'tarjeta' ? 'credit-card' : 'phone') ?>"></i>
                <?= ucfirst($v['metodo_pago']) ?>
              </span>
            </td>
            <td style="text-align:right;font-weight:700;color:var(--cf-success)">
              $<?= number_format($v['total'], 2) ?>
            </td>
            <td style="text-align:center">
              <a href="<?= APP_URL ?>/views/tickets/ticket.php?id=<?= $v['id'] ?>"
                 class="cf-btn cf-btn-outline cf-btn-sm" target="_blank" title="Ver ticket">
                <i class="bi bi-eye"></i>
              </a>
              <a href="<?= APP_URL ?>/views/tickets/ticket.php?id=<?= $v['id'] ?>"
                 onclick="window.open(this.href,'_blank','width=420,height=700');return false;"
                 class="cf-btn cf-btn-primary cf-btn-sm" title="Imprimir">
                <i class="bi bi-printer"></i>
              </a>
            </td>
          </tr>
          <?php endforeach; ?>
        <?php endif; ?>
        </tbody>
      </table>
    </div>
  </div>

</div>

<?php include __DIR__ . '/../partials/footer.php'; ?>
