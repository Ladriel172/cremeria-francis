<?php
// ============================================================
// CREMERÍA FRANCIS — Inventario
// /views/inventario/index.php
// ============================================================

require_once __DIR__ . '/../../config/config.php';
require_once __DIR__ . '/../../config/Database.php';
require_once __DIR__ . '/../../helpers/helpers.php';
require_once __DIR__ . '/../../models/Model.php';
require_once __DIR__ . '/../../models/InventarioModel.php';
require_once __DIR__ . '/../../models/ProductoModel.php';

session_init();
auth_check();

$invM  = new InventarioModel();
$prodM = new ProductoModel();

$page    = max(1, (int)clean_get('page', 1));
$filtros = [
    'tipo'        => clean_get('tipo'),
    'fecha_desde' => clean_get('fecha_desde'),
    'fecha_hasta' => clean_get('fecha_hasta'),
    'producto_id' => (int)clean_get('producto_id', 0),
];
$filtros = array_filter($filtros, fn($v) => $v !== '' && $v !== 0);

$total    = $invM->contarHistorial($filtros);
$pagData  = paginate($total, $page);
$movs     = $invM->historial($filtros, $pagData['offset']);
$productos= $prodM->listar(0, 500, '', 0, 'activo'); // Para el selector

$title    = 'Inventario';
$topTitle = 'Control de Inventario';
$active   = 'inventario';

include __DIR__ . '/../partials/head.php';
include __DIR__ . '/../partials/sidebar.php';
include __DIR__ . '/../partials/topbar.php';
?>

<div class="cf-content cf-fade-in">

  <div style="display:grid;grid-template-columns:1fr 320px;gap:1.25rem;align-items:start">

    <!-- Historial -->
    <div>

      <!-- Filtros -->
      <div class="cf-card mb-3" style="margin-bottom:1.25rem;padding:1rem 1.25rem">
        <form method="GET" class="d-flex align-center gap-1" style="flex-wrap:wrap;align-items:flex-end">
          <div>
            <label class="cf-label">Tipo</label>
            <select name="tipo" class="cf-select" style="width:130px">
              <option value="">Todos</option>
              <option value="entrada"  <?= clean_get('tipo') === 'entrada'  ? 'selected' : '' ?>>Entradas</option>
              <option value="salida"   <?= clean_get('tipo') === 'salida'   ? 'selected' : '' ?>>Salidas</option>
              <option value="ajuste"   <?= clean_get('tipo') === 'ajuste'   ? 'selected' : '' ?>>Ajustes</option>
            </select>
          </div>
          <div>
            <label class="cf-label">Desde</label>
            <input type="date" name="fecha_desde" class="cf-input" style="width:150px"
                   value="<?= clean_get('fecha_desde') ?>">
          </div>
          <div>
            <label class="cf-label">Hasta</label>
            <input type="date" name="fecha_hasta" class="cf-input" style="width:150px"
                   value="<?= clean_get('fecha_hasta') ?>">
          </div>
          <button type="submit" class="cf-btn cf-btn-primary" style="align-self:flex-end">
            <i class="bi bi-funnel"></i> Filtrar
          </button>
          <a href="<?= APP_URL ?>/views/inventario/index.php" class="cf-btn cf-btn-outline" style="align-self:flex-end">
            <i class="bi bi-x"></i> Limpiar
          </a>
        </form>
      </div>

      <div class="cf-card" style="padding:0;overflow:hidden">
        <div class="cf-card-header" style="padding:1rem 1.5rem;border-bottom:1px solid var(--cf-border)">
          <span class="cf-card-title">
            <i class="bi bi-clock-history" style="color:var(--cf-info)"></i>
            Historial de movimientos
            <span class="cf-badge cf-badge-info"><?= $total ?></span>
          </span>
        </div>
        <div style="overflow-x:auto">
          <table class="cf-table">
            <thead>
              <tr>
                <th>Producto</th>
                <th style="text-align:center">Tipo</th>
                <th style="text-align:center">Cant.</th>
                <th style="text-align:center">Anterior</th>
                <th style="text-align:center">Nuevo</th>
                <th>Motivo</th>
                <th>Usuario</th>
                <th>Fecha</th>
              </tr>
            </thead>
            <tbody>
            <?php if (empty($movs)): ?>
              <tr><td colspan="8" style="text-align:center;padding:2.5rem;color:var(--cf-text-dim)">
                No hay movimientos registrados.
              </td></tr>
            <?php else: ?>
              <?php foreach ($movs as $m): ?>
              <tr>
                <td style="font-weight:600;font-size:.85rem"><?= htmlspecialchars($m['producto_nombre']) ?></td>
                <td style="text-align:center">
                  <?php
                  $badgeClass = match($m['tipo_movimiento']) {
                    'entrada' => 'success', 'salida' => 'danger', default => 'warning'
                  };
                  $icon = match($m['tipo_movimiento']) {
                    'entrada' => 'arrow-down-circle', 'salida' => 'arrow-up-circle', default => 'arrows-angle-contract'
                  };
                  ?>
                  <span class="cf-badge cf-badge-<?= $badgeClass ?>">
                    <i class="bi bi-<?= $icon ?>"></i>
                    <?= ucfirst($m['tipo_movimiento']) ?>
                  </span>
                </td>
                <td style="text-align:center;font-weight:700"><?= $m['cantidad'] ?></td>
                <td style="text-align:center;color:var(--cf-text-muted)"><?= $m['stock_anterior'] ?></td>
                <td style="text-align:center;font-weight:700"><?= $m['stock_nuevo'] ?></td>
                <td style="font-size:.8rem;color:var(--cf-text-dim)"><?= htmlspecialchars($m['motivo'] ?? '—') ?></td>
                <td style="font-size:.82rem"><?= htmlspecialchars($m['usuario_nombre']) ?></td>
                <td style="font-size:.8rem;color:var(--cf-text-muted)">
                  <?= date('d/m/Y H:i', strtotime($m['fecha'])) ?>
                </td>
              </tr>
              <?php endforeach; ?>
            <?php endif; ?>
            </tbody>
          </table>
        </div>
      </div>

    </div><!-- historial -->

    <!-- Panel: Nuevo movimiento -->
    <div class="cf-card" style="position:sticky;top:calc(var(--cf-topbar-h) + 1rem)">
      <div class="cf-card-header">
        <span class="cf-card-title"><i class="bi bi-plus-circle" style="color:var(--cf-success)"></i> Nuevo movimiento</span>
      </div>

      <form action="<?= APP_URL ?>/controllers/InventarioController.php?action=registrar"
            method="POST" novalidate>
        <?= csrf_field() ?>

        <div class="cf-form-group">
          <label class="cf-label">Tipo de movimiento *</label>
          <div style="display:grid;grid-template-columns:1fr 1fr 1fr;gap:.4rem">
            <?php
            $tipos = [
              'entrada' => ['success', 'arrow-down-circle', 'Entrada'],
              'salida'  => ['danger',  'arrow-up-circle',   'Salida'],
              'ajuste'  => ['warning', 'arrows-angle-contract', 'Ajuste'],
            ];
            foreach ($tipos as $tipo => [$color, $icon, $label]):
            ?>
            <label style="cursor:pointer">
              <input type="radio" name="tipo_movimiento" value="<?= $tipo ?>"
                     <?= $tipo === 'entrada' ? 'checked' : '' ?>
                     style="display:none" class="inv-type-radio">
              <div class="inv-type-opt <?= $tipo === 'entrada' ? 'inv-active-entrada' : '' ?>"
                   data-tipo="<?= $tipo ?>" data-color="<?= $color ?>"
                   onclick="selectTipo('<?= $tipo ?>', this)"
                   style="border:1px solid var(--cf-border);border-radius:var(--cf-radius);padding:.5rem .35rem;text-align:center;font-size:.75rem;font-weight:700;cursor:pointer;transition:all .15s;<?= $tipo === 'entrada' ? 'background:rgba(16,185,129,.15);border-color:var(--cf-success);color:var(--cf-success)' : '' ?>">
                <i class="bi bi-<?= $icon ?>" style="display:block;font-size:1.1rem;margin-bottom:.2rem"></i>
                <?= $label ?>
              </div>
            </label>
            <?php endforeach; ?>
          </div>
        </div>

        <div class="cf-form-group">
          <label class="cf-label">Producto *</label>
          <select name="producto_id" class="cf-select" required>
            <option value="">— Selecciona —</option>
            <?php foreach ($productos as $p): ?>
              <option value="<?= $p['id'] ?>">
                <?= htmlspecialchars($p['nombre']) ?> (Stock: <?= $p['stock'] ?>)
              </option>
            <?php endforeach; ?>
          </select>
        </div>

        <div class="cf-form-group">
          <label class="cf-label">Cantidad *</label>
          <input type="number" name="cantidad" class="cf-input"
                 min="1" placeholder="1" required>
          <small id="lbl-tipo-help" style="font-size:.75rem;color:var(--cf-success)">
            Se sumará al stock actual
          </small>
        </div>

        <div class="cf-form-group">
          <label class="cf-label">Motivo</label>
          <textarea name="motivo" class="cf-textarea" rows="2"
                    placeholder="Compra, merma, ajuste físico..."></textarea>
        </div>

        <button type="submit" class="cf-btn cf-btn-success w-100" style="justify-content:center">
          <i class="bi bi-check-lg"></i> Registrar movimiento
        </button>

      </form>
    </div>

  </div><!-- grid -->

</div>

<?php
$extraJs = <<<'JS'
<script>
const tipoHelps = {
  entrada: ['success', 'Se sumará al stock actual'],
  salida:  ['danger',  'Se restará del stock actual'],
  ajuste:  ['warning', 'El valor ingresado REEMPLAZA el stock actual'],
};
const colorVars = { success: 'var(--cf-success)', danger: 'var(--cf-danger)', warning: 'var(--cf-warning)' };

function selectTipo(tipo, el) {
  document.querySelectorAll('.inv-type-opt').forEach(e => {
    e.style.background = '';
    e.style.borderColor = 'var(--cf-border)';
    e.style.color = '';
    const r = e.closest('label').querySelector('input');
    if (r) r.checked = false;
  });
  const [color, help] = tipoHelps[tipo];
  const cv = colorVars[color];
  el.style.background   = `rgba(${color === 'success' ? '16,185,129' : color === 'danger' ? '239,68,68' : '245,158,11'},.15)`;
  el.style.borderColor  = cv;
  el.style.color        = cv;
  el.closest('label').querySelector('input').checked = true;
  document.getElementById('lbl-tipo-help').textContent = help;
  document.getElementById('lbl-tipo-help').style.color = cv;
}
</script>
JS;
include __DIR__ . '/../partials/footer.php';
?>
