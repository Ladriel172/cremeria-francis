<?php
// ============================================================
// CREMERÍA FRANCIS — Dashboard
// /views/dashboard/index.php
// ============================================================

require_once __DIR__ . '/../../config/config.php';
require_once __DIR__ . '/../../config/Database.php';
require_once __DIR__ . '/../../helpers/helpers.php';
require_once __DIR__ . '/../../models/Model.php';
require_once __DIR__ . '/../../models/UsuarioModel.php';
require_once __DIR__ . '/../../models/ProductoModel.php';
require_once __DIR__ . '/../../models/VentaModel.php';

session_init();
auth_check();

// ── Datos ──────────────────────────────────────────────────
$ventaM   = new VentaModel();
$prodM    = new ProductoModel();
$userM    = new UsuarioModel();

$ventaHoy   = $ventaM->totalHoy();
$ventaSem   = $ventaM->totalSemana();
$ventaMes   = $ventaM->totalMes();
$numHoy     = $ventaM->ventasHoyCount();
$numProds   = $prodM->totalRegistrados();
$bajoStock  = $prodM->totalBajoStock();
$agotados   = $prodM->totalAgotados();
$numUsers   = $userM->totalActivos();
$masVendidos= $prodM->masVendidos(5);
$ultVentas  = $ventaM->ultimas(8);
$graficaDias= $ventaM->ventasPorDia(14);
$graficaMet = $ventaM->porMetodoPago();

$title    = 'Dashboard';
$topTitle = 'Dashboard';
$active   = 'dashboard';

include __DIR__ . '/../partials/head.php';
include __DIR__ . '/../partials/sidebar.php';
include __DIR__ . '/../partials/topbar.php';
?>

<div class="cf-content cf-fade-in">

  <!-- KPI Row -->
  <div style="display:grid;grid-template-columns:repeat(auto-fill,minmax(200px,1fr));gap:1rem;margin-bottom:1.75rem">

    <div class="cf-kpi">
      <div class="cf-kpi-icon success"><i class="bi bi-cash-stack"></i></div>
      <div>
        <div class="cf-kpi-label">Ventas hoy</div>
        <div class="cf-kpi-value">$<?= number_format($ventaHoy, 2) ?></div>
        <div class="cf-kpi-sub"><?= $numHoy ?> transacciones</div>
      </div>
    </div>

    <div class="cf-kpi">
      <div class="cf-kpi-icon primary"><i class="bi bi-calendar-week"></i></div>
      <div>
        <div class="cf-kpi-label">Esta semana</div>
        <div class="cf-kpi-value">$<?= number_format($ventaSem, 2) ?></div>
        <div class="cf-kpi-sub">Últimos 7 días</div>
      </div>
    </div>

    <div class="cf-kpi">
      <div class="cf-kpi-icon info"><i class="bi bi-calendar-month"></i></div>
      <div>
        <div class="cf-kpi-label">Este mes</div>
        <div class="cf-kpi-value">$<?= number_format($ventaMes, 2) ?></div>
        <div class="cf-kpi-sub"><?= date('F Y') ?></div>
      </div>
    </div>

    <div class="cf-kpi">
      <div class="cf-kpi-icon primary"><i class="bi bi-box-seam"></i></div>
      <div>
        <div class="cf-kpi-label">Productos</div>
        <div class="cf-kpi-value"><?= $numProds ?></div>
        <div class="cf-kpi-sub">Registrados activos</div>
      </div>
    </div>

    <div class="cf-kpi">
      <div class="cf-kpi-icon warning"><i class="bi bi-exclamation-triangle"></i></div>
      <div>
        <div class="cf-kpi-label">Bajo stock</div>
        <div class="cf-kpi-value" style="color:var(--cf-warning)"><?= $bajoStock ?></div>
        <div class="cf-kpi-sub">Requieren reposición</div>
      </div>
    </div>

    <div class="cf-kpi">
      <div class="cf-kpi-icon danger"><i class="bi bi-x-circle"></i></div>
      <div>
        <div class="cf-kpi-label">Agotados</div>
        <div class="cf-kpi-value" style="color:var(--cf-danger)"><?= $agotados ?></div>
        <div class="cf-kpi-sub">Sin existencias</div>
      </div>
    </div>

    <div class="cf-kpi">
      <div class="cf-kpi-icon info"><i class="bi bi-people"></i></div>
      <div>
        <div class="cf-kpi-label">Usuarios</div>
        <div class="cf-kpi-value"><?= $numUsers ?></div>
        <div class="cf-kpi-sub">Activos en el sistema</div>
      </div>
    </div>

  </div>

  <!-- Gráficas -->
  <div style="display:grid;grid-template-columns:2fr 1fr;gap:1.25rem;margin-bottom:1.75rem">

    <!-- Ventas 14 días -->
    <div class="cf-card">
      <div class="cf-card-header">
        <span class="cf-card-title"><i class="bi bi-graph-up" style="color:var(--cf-primary)"></i> Ventas últimos 14 días</span>
      </div>
      <div class="cf-chart-wrap">
        <canvas id="chart-ventas-dias"></canvas>
      </div>
    </div>

    <!-- Método de pago -->
    <div class="cf-card">
      <div class="cf-card-header">
        <span class="cf-card-title"><i class="bi bi-pie-chart" style="color:var(--cf-success)"></i> Métodos de pago</span>
      </div>
      <div class="cf-chart-wrap" style="height:220px">
        <canvas id="chart-metodos"></canvas>
      </div>
    </div>

  </div>

  <!-- Más vendidos + Últimas ventas -->
  <div style="display:grid;grid-template-columns:1fr 1fr;gap:1.25rem">

    <!-- Más vendidos -->
    <div class="cf-card">
      <div class="cf-card-header">
        <span class="cf-card-title"><i class="bi bi-trophy" style="color:var(--cf-warning)"></i> Más vendidos (30 días)</span>
        <a href="<?= APP_URL ?>/views/reportes/index.php" class="cf-btn cf-btn-outline cf-btn-sm">Ver más</a>
      </div>
      <?php if (empty($masVendidos)): ?>
        <p style="color:var(--cf-text-dim);font-size:.85rem;text-align:center;padding:2rem">Sin datos aún.</p>
      <?php else: ?>
      <table class="cf-table">
        <thead><tr>
          <th>#</th><th>Producto</th><th style="text-align:right">Uds.</th><th style="text-align:right">Ingresos</th>
        </tr></thead>
        <tbody>
        <?php foreach ($masVendidos as $i => $p): ?>
          <tr>
            <td><span class="cf-badge cf-badge-primary"><?= $i+1 ?></span></td>
            <td style="font-weight:600"><?= htmlspecialchars($p['nombre']) ?></td>
            <td style="text-align:right"><?= $p['total_vendido'] ?></td>
            <td style="text-align:right;color:var(--cf-success)">$<?= number_format($p['total_ingresos'],2) ?></td>
          </tr>
        <?php endforeach; ?>
        </tbody>
      </table>
      <?php endif; ?>
    </div>

    <!-- Últimas ventas -->
    <div class="cf-card">
      <div class="cf-card-header">
        <span class="cf-card-title"><i class="bi bi-receipt" style="color:var(--cf-info)"></i> Últimas ventas</span>
        <a href="<?= APP_URL ?>/views/tickets/historial.php" class="cf-btn cf-btn-outline cf-btn-sm">Ver todas</a>
      </div>
      <?php if (empty($ultVentas)): ?>
        <p style="color:var(--cf-text-dim);font-size:.85rem;text-align:center;padding:2rem">Sin ventas registradas.</p>
      <?php else: ?>
      <table class="cf-table">
        <thead><tr><th>Folio</th><th>Vendedor</th><th>Método</th><th style="text-align:right">Total</th></tr></thead>
        <tbody>
        <?php foreach ($ultVentas as $v): ?>
          <tr>
            <td>
              <a href="<?= APP_URL ?>/views/tickets/ticket.php?id=<?= $v['id'] ?>"
                 style="color:var(--cf-primary);font-size:.82rem"><?= $v['folio'] ?></a>
            </td>
            <td style="font-size:.85rem"><?= htmlspecialchars($v['vendedor']) ?></td>
            <td>
              <span class="cf-badge cf-badge-<?= $v['metodo_pago'] === 'efectivo' ? 'success' : ($v['metodo_pago'] === 'tarjeta' ? 'info' : 'warning') ?>">
                <?= ucfirst($v['metodo_pago']) ?>
              </span>
            </td>
            <td style="text-align:right;color:var(--cf-success);font-weight:700">$<?= number_format($v['total'],2) ?></td>
          </tr>
        <?php endforeach; ?>
        </tbody>
      </table>
      <?php endif; ?>
    </div>

  </div><!-- grid -->

</div><!-- .cf-content -->

<?php
// Preparar datos para Chart.js
$labDias   = json_encode(array_column($graficaDias, 'dia'));
$datDias   = json_encode(array_map(fn($r) => (float)$r['total_dia'], $graficaDias));
$labMet    = json_encode(array_column($graficaMet, 'metodo_pago'));
$datMet    = json_encode(array_map(fn($r) => (float)$r['total'], $graficaMet));

$extraJs = <<<JS
<script>
(function(){
  const chartOpts = {
    plugins:{ legend:{ labels:{ color:'#94A3B8', font:{ size:12 } } } },
    scales: {
      x:{ ticks:{ color:'#64748B' }, grid:{ color:'rgba(51,65,85,.5)' } },
      y:{ ticks:{ color:'#64748B' }, grid:{ color:'rgba(51,65,85,.5)' } },
    }
  };

  // Ventas por día
  new Chart(document.getElementById('chart-ventas-dias'), {
    type: 'bar',
    data: {
      labels: $labDias,
      datasets:[{
        label:'Ventas $',
        data: $datDias,
        backgroundColor:'rgba(37,99,235,.7)',
        borderColor:'#2563EB',
        borderWidth:1,
        borderRadius:5,
      }]
    },
    options:{...chartOpts, responsive:true, maintainAspectRatio:false}
  });

  // Métodos de pago
  new Chart(document.getElementById('chart-metodos'), {
    type: 'doughnut',
    data:{
      labels: $labMet,
      datasets:[{
        data: $datMet,
        backgroundColor:['#10B981','#2563EB','#F59E0B'],
        borderColor:'#1E293B',
        borderWidth:3,
      }]
    },
    options:{
      responsive:true, maintainAspectRatio:false,
      plugins:{ legend:{ position:'bottom', labels:{ color:'#94A3B8', padding:12 } } }
    }
  });
})();
</script>
JS;

include __DIR__ . '/../partials/footer.php';
?>
