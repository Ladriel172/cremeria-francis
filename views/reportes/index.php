<?php
// ============================================================
// CREMERÍA FRANCIS — Reportes
// /views/reportes/index.php
// ============================================================

require_once __DIR__ . '/../../config/config.php';
require_once __DIR__ . '/../../config/Database.php';
require_once __DIR__ . '/../../helpers/helpers.php';
require_once __DIR__ . '/../../models/Model.php';
require_once __DIR__ . '/../../models/VentaModel.php';
require_once __DIR__ . '/../../models/ProductoModel.php';
require_once __DIR__ . '/../../models/UsuarioModel.php';

session_init();
auth_admin();

$ventaM = new VentaModel();
$prodM  = new ProductoModel();
$userM  = new UsuarioModel();

// Filtro de periodo
$periodo  = clean_get('periodo', 'mes');
$fechaD   = clean_get('fecha_desde', date('Y-m-01'));
$fechaH   = clean_get('fecha_hasta', date('Y-m-d'));

// Datos por vendedor
$porVendedor  = $ventaM->porVendedor($fechaD, $fechaH);
// Gráfica de ventas
$grafDias     = $ventaM->ventasPorDia(30);
// Más vendidos (extendido)
$masVendidos  = $prodM->masVendidos(10);
// Inventario
$inventario   = $prodM->inventarioCompleto();

$title    = 'Reportes';
$topTitle = 'Reportes y Estadísticas';
$active   = 'reportes';

include __DIR__ . '/../partials/head.php';
include __DIR__ . '/../partials/sidebar.php';
include __DIR__ . '/../partials/topbar.php';
?>

<div class="cf-content cf-fade-in">

  <!-- Filtro de fechas -->
  <div class="cf-card mb-3" style="margin-bottom:1.25rem;padding:1rem 1.25rem">
    <form method="GET" class="d-flex align-center gap-1" style="flex-wrap:wrap;align-items:flex-end">
      <div>
        <label class="cf-label">Desde</label>
        <input type="date" name="fecha_desde" class="cf-input" style="width:165px"
               value="<?= $fechaD ?>">
      </div>
      <div>
        <label class="cf-label">Hasta</label>
        <input type="date" name="fecha_hasta" class="cf-input" style="width:165px"
               value="<?= $fechaH ?>">
      </div>
      <div style="display:flex;gap:.4rem;align-self:flex-end">
        <?php
        $periodos = ['hoy' => 'Hoy', 'semana' => 'Esta semana', 'mes' => 'Este mes', 'anio' => 'Este año'];
        foreach ($periodos as $k => $label): ?>
          <a href="?periodo=<?= $k ?>&fecha_desde=<?= match($k) {
            'hoy'    => date('Y-m-d'),
            'semana' => date('Y-m-d', strtotime('monday this week')),
            'mes'    => date('Y-m-01'),
            'anio'   => date('Y-01-01'),
          } ?>&fecha_hasta=<?= date('Y-m-d') ?>"
             class="cf-btn cf-btn-sm <?= $periodo === $k ? 'cf-btn-primary' : 'cf-btn-outline' ?>">
            <?= $label ?>
          </a>
        <?php endforeach; ?>
      </div>
      <button type="submit" class="cf-btn cf-btn-success" style="align-self:flex-end">
        <i class="bi bi-funnel"></i> Aplicar
      </button>
    </form>
  </div>

  <!-- Tabs de reportes -->
  <div style="display:flex;gap:.5rem;margin-bottom:1.25rem;border-bottom:1px solid var(--cf-border);padding-bottom:.5rem">
    <?php
    $tabs = [
      'ventas'     => ['bi-graph-up',      'Ventas'],
      'vendedores' => ['bi-people',         'Por vendedor'],
      'productos'  => ['bi-trophy',         'Productos'],
      'inventario' => ['bi-boxes',          'Inventario'],
    ];
    $tab = clean_get('tab', 'ventas');
    foreach ($tabs as $k => [$icon, $label]):
    ?>
      <a href="?tab=<?= $k ?>&fecha_desde=<?= $fechaD ?>&fecha_hasta=<?= $fechaH ?>"
         class="cf-btn cf-btn-sm <?= $tab === $k ? 'cf-btn-primary' : 'cf-btn-outline' ?>">
        <i class="bi <?= $icon ?>"></i> <?= $label ?>
      </a>
    <?php endforeach; ?>

    <!-- Exportar CSV -->
    <div style="margin-left:auto">
      <a href="<?= APP_URL ?>/controllers/ReporteController.php?action=exportar_csv&tab=<?= $tab ?>&fecha_desde=<?= $fechaD ?>&fecha_hasta=<?= $fechaH ?>"
         class="cf-btn cf-btn-outline cf-btn-sm">
        <i class="bi bi-filetype-csv"></i> Exportar CSV
      </a>
    </div>
  </div>

  <!-- ── TAB: Ventas ── -->
  <?php if ($tab === 'ventas'): ?>
  <div class="cf-fade-in">
    <div class="cf-card">
      <div class="cf-card-header">
        <span class="cf-card-title">
          <i class="bi bi-bar-chart" style="color:var(--cf-primary)"></i>
          Ventas diarias — últimos 30 días
        </span>
      </div>
      <div class="cf-chart-wrap" style="height:300px">
        <canvas id="chart-rep-ventas"></canvas>
      </div>
    </div>
  </div>

  <!-- ── TAB: Vendedores ── -->
  <?php elseif ($tab === 'vendedores'): ?>
  <div class="cf-fade-in">
    <div class="cf-card" style="padding:0;overflow:hidden">
      <div class="cf-card-header" style="padding:1rem 1.5rem">
        <span class="cf-card-title">
          <i class="bi bi-people" style="color:var(--cf-info)"></i>
          Ventas por vendedor
          (<?= date('d/m/Y', strtotime($fechaD)) ?> — <?= date('d/m/Y', strtotime($fechaH)) ?>)
        </span>
      </div>
      <?php if (empty($porVendedor)): ?>
        <p style="text-align:center;padding:3rem;color:var(--cf-text-dim)">Sin datos en el periodo seleccionado.</p>
      <?php else: ?>
      <table class="cf-table">
        <thead>
          <tr>
            <th>#</th><th>Vendedor</th><th style="text-align:center">Ventas</th>
            <th style="text-align:right">Total vendido</th><th>Barra</th>
          </tr>
        </thead>
        <tbody>
        <?php
        $maxTotal = max(array_column($porVendedor, 'total_vendido'));
        foreach ($porVendedor as $i => $v):
          $pct = $maxTotal > 0 ? ($v['total_vendido'] / $maxTotal) * 100 : 0;
        ?>
          <tr>
            <td><span class="cf-badge cf-badge-primary"><?= $i+1 ?></span></td>
            <td style="font-weight:700"><?= htmlspecialchars($v['vendedor']) ?></td>
            <td style="text-align:center"><?= $v['num_ventas'] ?></td>
            <td style="text-align:right;color:var(--cf-success);font-weight:700">
              $<?= number_format($v['total_vendido'],2) ?>
            </td>
            <td style="width:180px">
              <div class="cf-stock-bar">
                <div class="cf-stock-fill" style="width:<?= round($pct) ?>%;background:var(--cf-primary)"></div>
              </div>
            </td>
          </tr>
        <?php endforeach; ?>
        </tbody>
      </table>
      <?php endif; ?>
    </div>
  </div>

  <!-- ── TAB: Productos más vendidos ── -->
  <?php elseif ($tab === 'productos'): ?>
  <div class="cf-fade-in">
    <div style="display:grid;grid-template-columns:2fr 1fr;gap:1.25rem">
      <div class="cf-card" style="padding:0;overflow:hidden">
        <div class="cf-card-header" style="padding:1rem 1.5rem">
          <span class="cf-card-title">
            <i class="bi bi-trophy" style="color:var(--cf-warning)"></i>
            Top 10 productos más vendidos (30 días)
          </span>
        </div>
        <?php if (empty($masVendidos)): ?>
          <p style="text-align:center;padding:3rem;color:var(--cf-text-dim)">Sin datos aún.</p>
        <?php else: ?>
        <table class="cf-table">
          <thead>
            <tr><th>#</th><th>Producto</th><th style="text-align:right">Unidades</th><th style="text-align:right">Ingresos</th></tr>
          </thead>
          <tbody>
          <?php foreach ($masVendidos as $i => $p): ?>
            <tr>
              <td>
                <span class="cf-badge cf-badge-<?= $i < 3 ? 'warning' : 'gray' ?>"><?= $i+1 ?></span>
              </td>
              <td style="font-weight:600"><?= htmlspecialchars($p['nombre']) ?></td>
              <td style="text-align:right"><?= number_format($p['total_vendido']) ?></td>
              <td style="text-align:right;color:var(--cf-success);font-weight:700">
                $<?= number_format($p['total_ingresos'],2) ?>
              </td>
            </tr>
          <?php endforeach; ?>
          </tbody>
        </table>
        <?php endif; ?>
      </div>

      <!-- Gráfica de pastel de top 5 -->
      <div class="cf-card">
        <div class="cf-card-header">
          <span class="cf-card-title">Top 5 en ventas</span>
        </div>
        <div class="cf-chart-wrap" style="height:280px">
          <canvas id="chart-top5"></canvas>
        </div>
      </div>
    </div>
  </div>

  <!-- ── TAB: Inventario ── -->
  <?php elseif ($tab === 'inventario'): ?>
  <div class="cf-fade-in">

    <!-- KPIs de inventario -->
    <?php
    $totalValor  = array_sum(array_column($inventario, 'valor_inventario'));
    $totalItems  = count($inventario);
    $agotados    = count(array_filter($inventario, fn($p) => $p['stock'] == 0));
    $bajoStock   = count(array_filter($inventario, fn($p) => $p['stock'] > 0 && $p['stock'] <= $p['stock_minimo']));
    ?>
    <div style="display:grid;grid-template-columns:repeat(4,1fr);gap:1rem;margin-bottom:1.25rem">
      <div class="cf-kpi">
        <div class="cf-kpi-icon primary"><i class="bi bi-box-seam"></i></div>
        <div>
          <div class="cf-kpi-label">Total productos</div>
          <div class="cf-kpi-value"><?= $totalItems ?></div>
        </div>
      </div>
      <div class="cf-kpi">
        <div class="cf-kpi-icon success"><i class="bi bi-currency-dollar"></i></div>
        <div>
          <div class="cf-kpi-label">Valor inventario</div>
          <div class="cf-kpi-value">$<?= number_format($totalValor,0) ?></div>
        </div>
      </div>
      <div class="cf-kpi">
        <div class="cf-kpi-icon warning"><i class="bi bi-exclamation-triangle"></i></div>
        <div>
          <div class="cf-kpi-label">Bajo stock</div>
          <div class="cf-kpi-value" style="color:var(--cf-warning)"><?= $bajoStock ?></div>
        </div>
      </div>
      <div class="cf-kpi">
        <div class="cf-kpi-icon danger"><i class="bi bi-x-circle"></i></div>
        <div>
          <div class="cf-kpi-label">Agotados</div>
          <div class="cf-kpi-value" style="color:var(--cf-danger)"><?= $agotados ?></div>
        </div>
      </div>
    </div>

    <div class="cf-card" style="padding:0;overflow:hidden">
      <div class="cf-card-header" style="padding:1rem 1.5rem">
        <span class="cf-card-title">
          <i class="bi bi-table" style="color:var(--cf-info)"></i>
          Inventario actual completo
        </span>
      </div>
      <div style="overflow-x:auto">
        <table class="cf-table">
          <thead>
            <tr>
              <th>Código</th><th>Nombre</th><th>Categoría</th>
              <th style="text-align:right">P.Compra</th>
              <th style="text-align:right">P.Venta</th>
              <th style="text-align:center">Stock</th>
              <th style="text-align:center">Mín.</th>
              <th style="text-align:right">Valor</th>
              <th style="text-align:center">Estado</th>
            </tr>
          </thead>
          <tbody>
          <?php foreach ($inventario as $p):
            $est = $p['stock'] == 0 ? 'danger' : ($p['stock'] <= $p['stock_minimo'] ? 'warning' : 'success');
            $estTxt = $p['stock'] == 0 ? 'Agotado' : ($p['stock'] <= $p['stock_minimo'] ? 'Bajo' : 'OK');
          ?>
            <tr>
              <td style="font-family:monospace;font-size:.8rem;color:var(--cf-text-dim)">
                <?= htmlspecialchars($p['codigo_barras'] ?? '—') ?>
              </td>
              <td style="font-weight:600"><?= htmlspecialchars($p['nombre']) ?></td>
              <td><span class="cf-badge cf-badge-primary"><?= htmlspecialchars($p['categoria']) ?></span></td>
              <td style="text-align:right">$<?= number_format($p['precio_compra'],2) ?></td>
              <td style="text-align:right;color:var(--cf-success)">$<?= number_format($p['precio_venta'],2) ?></td>
              <td style="text-align:center;font-weight:700"><?= $p['stock'] ?></td>
              <td style="text-align:center;color:var(--cf-text-dim)"><?= $p['stock_minimo'] ?></td>
              <td style="text-align:right;font-weight:700">$<?= number_format($p['valor_inventario'],2) ?></td>
              <td style="text-align:center">
                <span class="cf-badge cf-badge-<?= $est ?>"><?= $estTxt ?></span>
              </td>
            </tr>
          <?php endforeach; ?>
          </tbody>
        </table>
      </div>
    </div>
  </div>
  <?php endif; ?>

</div><!-- cf-content -->

<?php
// Preparar datos para gráficas
$labDias = json_encode(array_column($grafDias, 'dia'));
$datDias = json_encode(array_map(fn($r) => (float)$r['total_dia'], $grafDias));

$labTop5 = json_encode(array_map(fn($p) => $p['nombre'], array_slice($masVendidos, 0, 5)));
$datTop5 = json_encode(array_map(fn($p) => (float)$p['total_vendido'], array_slice($masVendidos, 0, 5)));

$extraJs = <<<JS
<script>
const chartOpts = {
  plugins:{ legend:{ labels:{ color:'#94A3B8' } } },
  scales:{
    x:{ ticks:{ color:'#64748B' }, grid:{ color:'rgba(51,65,85,.5)' } },
    y:{ ticks:{ color:'#64748B' }, grid:{ color:'rgba(51,65,85,.5)' } },
  }
};

const c1 = document.getElementById('chart-rep-ventas');
if (c1) new Chart(c1, {
  type: 'line',
  data:{
    labels: $labDias,
    datasets:[{
      label:'Total ($)',
      data: $datDias,
      borderColor:'#2563EB',
      backgroundColor:'rgba(37,99,235,.12)',
      fill:true, tension:.4,
      pointBackgroundColor:'#2563EB',
      pointRadius:4,
    }]
  },
  options:{...chartOpts, responsive:true, maintainAspectRatio:false}
});

const c2 = document.getElementById('chart-top5');
if (c2) new Chart(c2, {
  type:'doughnut',
  data:{
    labels: $labTop5,
    datasets:[{
      data: $datTop5,
      backgroundColor:['#2563EB','#10B981','#F59E0B','#EF4444','#06B6D4'],
      borderColor:'#1E293B', borderWidth:3,
    }]
  },
  options:{
    responsive:true, maintainAspectRatio:false,
    plugins:{ legend:{ position:'bottom', labels:{ color:'#94A3B8', padding:10, font:{size:11} } } }
  }
});
</script>
JS;
include __DIR__ . '/../partials/footer.php';
?>
