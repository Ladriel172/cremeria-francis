<?php
// ============================================================
// CREMERÍA FRANCIS — Productos: Lista
// /views/productos/index.php
// ============================================================

require_once __DIR__ . '/../../config/config.php';
require_once __DIR__ . '/../../config/Database.php';
require_once __DIR__ . '/../../helpers/helpers.php';
require_once __DIR__ . '/../../models/Model.php';
require_once __DIR__ . '/../../models/ProductoModel.php';
require_once __DIR__ . '/../../models/InventarioModel.php';
require_once __DIR__ . '/../../models/CategoriaModel.php';

session_init();
auth_check();

$prodM = new ProductoModel();
$catM  = new CategoriaModel();

// Filtros
$buscar    = clean_get('buscar');
$categoria = (int)clean_get('categoria', 0);
$estado    = clean_get('estado');
$page      = max(1, (int)clean_get('page', 1));

$total     = $prodM->contarFiltrado($buscar, $categoria, $estado);
$paginator = paginate($total, $page);
$productos = $prodM->listar($paginator['offset'], ITEMS_PER_PAGE, $buscar, $categoria, $estado);
$categorias= $catM->getActivas();

$title    = 'Productos';
$topTitle = 'Gestión de Productos';
$active   = 'productos';

include __DIR__ . '/../partials/head.php';
include __DIR__ . '/../partials/sidebar.php';
include __DIR__ . '/../partials/topbar.php';
?>

<div class="cf-content cf-fade-in">

  <!-- Toolbar -->
  <div class="d-flex align-center justify-between mb-3" style="flex-wrap:wrap;gap:.75rem">
    <div class="d-flex align-center gap-1" style="flex-wrap:wrap">

      <!-- Búsqueda -->
      <form method="GET" class="d-flex align-center gap-1" style="flex-wrap:wrap">
        <div class="cf-search-wrap">
          <i class="bi bi-search"></i>
          <input type="text" name="buscar" class="cf-input" placeholder="Buscar por nombre o código..."
                 value="<?= htmlspecialchars($buscar) ?>" style="width:240px">
        </div>

        <select name="categoria" class="cf-select" style="width:160px">
          <option value="0">Todas las categorías</option>
          <?php foreach ($categorias as $c): ?>
            <option value="<?= $c['id'] ?>" <?= $categoria === (int)$c['id'] ? 'selected' : '' ?>>
              <?= htmlspecialchars($c['nombre']) ?>
            </option>
          <?php endforeach; ?>
        </select>

        <select name="estado" class="cf-select" style="width:140px">
          <option value="">Todos</option>
          <option value="activo"   <?= $estado === 'activo'   ? 'selected' : '' ?>>Activos</option>
          <option value="inactivo" <?= $estado === 'inactivo' ? 'selected' : '' ?>>Inactivos</option>
          <option value="bajo"     <?= $estado === 'bajo'     ? 'selected' : '' ?>>Bajo stock</option>
          <option value="agotado"  <?= $estado === 'agotado'  ? 'selected' : '' ?>>Agotados</option>
        </select>

        <button type="submit" class="cf-btn cf-btn-primary">
          <i class="bi bi-funnel"></i> Filtrar
        </button>
        <?php if ($buscar || $categoria || $estado): ?>
          <a href="<?= APP_URL ?>/views/productos/index.php" class="cf-btn cf-btn-outline">
            <i class="bi bi-x"></i> Limpiar
          </a>
        <?php endif; ?>
      </form>
    </div>

    <a href="<?= APP_URL ?>/views/productos/nuevo.php" class="cf-btn cf-btn-success">
      <i class="bi bi-plus-lg"></i> Nuevo producto
    </a>
  </div>

  <!-- Conteo -->
  <p style="font-size:.82rem;color:var(--cf-text-dim);margin-bottom:1rem">
    Mostrando <?= count($productos) ?> de <?= $total ?> productos
  </p>

  <!-- Tabla -->
  <div class="cf-card" style="padding:0;overflow:hidden">
    <div style="overflow-x:auto">
      <table class="cf-table">
        <thead>
          <tr>
            <th style="width:60px">Imagen</th>
            <th>Nombre</th>
            <th>Código</th>
            <th>Categoría</th>
            <th style="text-align:right">P. Venta</th>
            <th style="text-align:center">Stock</th>
            <th style="text-align:center">Estado</th>
            <th style="text-align:center;width:120px">Acciones</th>
          </tr>
        </thead>
        <tbody>
        <?php if (empty($productos)): ?>
          <tr><td colspan="8" style="text-align:center;padding:3rem;color:var(--cf-text-dim)">
            <i class="bi bi-box-seam" style="font-size:2rem;display:block;margin-bottom:.5rem"></i>
            No hay productos que coincidan con los filtros.
          </td></tr>
        <?php else: ?>
          <?php foreach ($productos as $p):
            $stockPct   = $p['stock_minimo'] > 0 ? min(100, ($p['stock'] / max($p['stock_minimo'] * 3, 1)) * 100) : 100;
            $stockColor = $p['stock'] == 0 ? 'var(--cf-danger)' : ($p['stock'] <= $p['stock_minimo'] ? 'var(--cf-warning)' : 'var(--cf-success)');
          ?>
          <tr>
            <td>
              <?php if ($p['imagen'] && file_exists(UPLOADS_PATH . $p['imagen'])): ?>
                <img src="<?= APP_URL ?>/uploads/<?= htmlspecialchars($p['imagen']) ?>"
                     alt="<?= htmlspecialchars($p['nombre']) ?>"
                     style="width:44px;height:44px;object-fit:cover;border-radius:8px;border:1px solid var(--cf-border)">
              <?php else: ?>
                <div style="width:44px;height:44px;background:var(--cf-surface2);border-radius:8px;display:flex;align-items:center;justify-content:center;color:var(--cf-text-dim)">
                  <i class="bi bi-image"></i>
                </div>
              <?php endif; ?>
            </td>
            <td>
              <div style="font-weight:700"><?= htmlspecialchars($p['nombre']) ?></div>
              <?php if ($p['descripcion']): ?>
                <div style="font-size:.75rem;color:var(--cf-text-dim)"><?= htmlspecialchars(substr($p['descripcion'],0,50)) ?>…</div>
              <?php endif; ?>
            </td>
            <td style="font-size:.82rem;color:var(--cf-text-muted);font-family:monospace">
              <?= $p['codigo_barras'] ? htmlspecialchars($p['codigo_barras']) : '—' ?>
            </td>
            <td>
              <span class="cf-badge cf-badge-primary"><?= htmlspecialchars($p['categoria_nombre'] ?? '—') ?></span>
            </td>
            <td style="text-align:right;font-weight:700;color:var(--cf-success)">
              $<?= number_format($p['precio_venta'], 2) ?>
            </td>
            <td style="text-align:center">
              <div style="font-weight:700;color:<?= $stockColor ?>"><?= $p['stock'] ?> <?= $p['tipo_medida'] ?></div>
              <div class="cf-stock-bar" style="width:80px;margin:4px auto 0">
                <div class="cf-stock-fill" style="width:<?= $stockPct ?>%;background:<?= $stockColor ?>"></div>
              </div>
            </td>
            <td style="text-align:center">
              <?php if (!$p['activo']): ?>
                <span class="cf-badge cf-badge-gray">Inactivo</span>
              <?php elseif ($p['stock'] == 0): ?>
                <span class="cf-badge cf-badge-danger">Agotado</span>
              <?php elseif ($p['stock'] <= $p['stock_minimo']): ?>
                <span class="cf-badge cf-badge-warning">Bajo stock</span>
              <?php else: ?>
                <span class="cf-badge cf-badge-success">OK</span>
              <?php endif; ?>
            </td>
            <td style="text-align:center">
              <div class="d-flex align-center gap-1" style="justify-content:center">
                <a href="<?= APP_URL ?>/views/productos/editar.php?id=<?= $p['id'] ?>"
                   class="cf-btn cf-btn-outline cf-btn-sm" title="Editar">
                  <i class="bi bi-pencil"></i>
                </a>
                <form method="POST"
                      action="<?= APP_URL ?>/controllers/ProductoController.php?action=eliminar"
                      style="display:inline"
                      data-confirm="¿Desactivar el producto «<?= htmlspecialchars($p['nombre']) ?>»?">
                  <?= csrf_field() ?>
                  <input type="hidden" name="id" value="<?= $p['id'] ?>">
                  <button type="submit" class="cf-btn cf-btn-danger cf-btn-sm" title="Desactivar">
                    <i class="bi bi-trash"></i>
                  </button>
                </form>
              </div>
            </td>
          </tr>
          <?php endforeach; ?>
        <?php endif; ?>
        </tbody>
      </table>
    </div>

    <!-- Paginación -->
    <?php if ($paginator['total_pages'] > 1): ?>
    <div style="padding:1rem 1.5rem;border-top:1px solid var(--cf-border);display:flex;justify-content:flex-end">
      <div class="cf-pagination">
        <?php
        $base = APP_URL . "/views/productos/index.php?buscar=$buscar&categoria=$categoria&estado=$estado&page=";
        for ($i = 1; $i <= $paginator['total_pages']; $i++):
        ?>
          <a href="<?= $base . $i ?>"
             class="cf-page-btn <?= $i === $paginator['page'] ? 'active' : '' ?>">
            <?= $i ?>
          </a>
        <?php endfor; ?>
      </div>
    </div>
    <?php endif; ?>
  </div>

</div>

<?php include __DIR__ . '/../partials/footer.php'; ?>
