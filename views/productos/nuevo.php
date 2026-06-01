<?php
// ============================================================
// CREMERÍA FRANCIS — Productos: Formulario (nuevo / editar)
// /views/productos/nuevo.php   (editar.php usa el mismo con ?id=)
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

$id      = (int)clean_get('id', 0);
$editing = $id > 0;
$prodM   = new ProductoModel();
$catM    = new CategoriaModel();

$prod = $editing ? $prodM->findConCategoria($id) : [];
if ($editing && !$prod) {
    set_flash('danger', 'Producto no encontrado.');
    redirect(APP_URL . '/views/productos/index.php');
}

$categorias = $catM->getActivas();
$medidas    = ['pieza','kilogramo','litro','gramo','mililitro','caja','bolsa','paquete','metro','otro'];
$title      = $editing ? 'Editar Producto' : 'Nuevo Producto';
$topTitle   = $title;
$active     = 'productos';

include __DIR__ . '/../partials/head.php';
include __DIR__ . '/../partials/sidebar.php';
include __DIR__ . '/../partials/topbar.php';
?>

<div class="cf-content cf-fade-in">
  <div style="max-width:860px;margin:0 auto">

    <div class="cf-card">
      <div class="cf-card-header">
        <span class="cf-card-title">
          <i class="bi bi-<?= $editing ? 'pencil' : 'plus-lg' ?>"></i>
          <?= $editing ? 'Editar producto' : 'Registrar nuevo producto' ?>
        </span>
        <a href="<?= APP_URL ?>/views/productos/index.php" class="cf-btn cf-btn-outline cf-btn-sm">
          <i class="bi bi-arrow-left"></i> Volver
        </a>
      </div>

      <form action="<?= APP_URL ?>/controllers/ProductoController.php?action=guardar"
            method="POST" enctype="multipart/form-data" novalidate>
        <?= csrf_field() ?>
        <input type="hidden" name="id" value="<?= $id ?>">

        <div style="display:grid;grid-template-columns:1fr 1fr;gap:1.25rem">

          <!-- Nombre -->
          <div class="cf-form-group" style="grid-column:1/-1">
            <label class="cf-label" for="nombre">Nombre del producto *</label>
            <input type="text" id="nombre" name="nombre" class="cf-input"
                   placeholder="Ej: Queso Oaxaca 1kg"
                   value="<?= htmlspecialchars($prod['nombre'] ?? '') ?>" required>
          </div>

          <!-- Código de barras -->
          <div class="cf-form-group">
            <label class="cf-label" for="codigo_barras">Código de barras</label>
            <input type="text" id="codigo_barras" name="codigo_barras" class="cf-input"
                   placeholder="Ej: 7501000000001"
                   value="<?= htmlspecialchars($prod['codigo_barras'] ?? '') ?>">
          </div>

          <!-- Categoría -->
          <div class="cf-form-group">
            <label class="cf-label" for="categoria_id">Categoría *</label>
            <select id="categoria_id" name="categoria_id" class="cf-select" required>
              <option value="">— Selecciona —</option>
              <?php foreach ($categorias as $c): ?>
                <option value="<?= $c['id'] ?>"
                  <?= ($prod['categoria_id'] ?? 0) == $c['id'] ? 'selected' : '' ?>>
                  <?= htmlspecialchars($c['nombre']) ?>
                </option>
              <?php endforeach; ?>
            </select>
          </div>

          <!-- Precio compra -->
          <div class="cf-form-group">
            <label class="cf-label" for="precio_compra">Precio de compra ($)</label>
            <input type="number" id="precio_compra" name="precio_compra" class="cf-input"
                   step="0.01" min="0" placeholder="0.00"
                   value="<?= $prod['precio_compra'] ?? '0.00' ?>">
          </div>

          <!-- Precio venta -->
          <div class="cf-form-group">
            <label class="cf-label" for="precio_venta">Precio de venta ($) *</label>
            <input type="number" id="precio_venta" name="precio_venta" class="cf-input"
                   step="0.01" min="0.01" placeholder="0.00"
                   value="<?= $prod['precio_venta'] ?? '0.00' ?>" required>
          </div>

          <!-- Stock -->
          <div class="cf-form-group">
            <label class="cf-label" for="stock">
              <?= $editing ? 'Stock actual' : 'Stock inicial' ?>
            </label>
            <input type="number" id="stock" name="stock" class="cf-input"
                   min="0" placeholder="0"
                   value="<?= $prod['stock'] ?? '0' ?>"
                   <?= $editing ? 'title="Usa el módulo de Inventario para ajustar el stock"' : '' ?>>
            <?php if ($editing): ?>
              <small style="color:var(--cf-text-dim);font-size:.75rem">
                Para ajustar el stock usa el módulo de Inventario.
              </small>
            <?php endif; ?>
          </div>

          <!-- Stock mínimo -->
          <div class="cf-form-group">
            <label class="cf-label" for="stock_minimo">Stock mínimo (alerta)</label>
            <input type="number" id="stock_minimo" name="stock_minimo" class="cf-input"
                   min="0" placeholder="5"
                   value="<?= $prod['stock_minimo'] ?? '5' ?>">
          </div>

          <!-- Tipo de medida -->
          <div class="cf-form-group">
            <label class="cf-label" for="tipo_medida">Tipo de medida</label>
            <select id="tipo_medida" name="tipo_medida" class="cf-select">
              <?php foreach ($medidas as $m): ?>
                <option value="<?= $m ?>" <?= ($prod['tipo_medida'] ?? 'pieza') === $m ? 'selected' : '' ?>>
                  <?= ucfirst($m) ?>
                </option>
              <?php endforeach; ?>
            </select>
          </div>

          <!-- Estado -->
          <?php if ($editing): ?>
          <div class="cf-form-group">
            <label class="cf-label" for="activo">Estado</label>
            <select id="activo" name="activo" class="cf-select">
              <option value="1" <?= ($prod['activo'] ?? 1) == 1 ? 'selected' : '' ?>>Activo</option>
              <option value="0" <?= ($prod['activo'] ?? 1) == 0 ? 'selected' : '' ?>>Inactivo</option>
            </select>
          </div>
          <?php endif; ?>

          <!-- Descripción -->
          <div class="cf-form-group" style="grid-column:1/-1">
            <label class="cf-label" for="descripcion">Descripción</label>
            <textarea id="descripcion" name="descripcion" class="cf-textarea" rows="3"
                      placeholder="Descripción del producto (opcional)"><?= htmlspecialchars($prod['descripcion'] ?? '') ?></textarea>
          </div>

          <!-- Imagen -->
          <div class="cf-form-group" style="grid-column:1/-1">
            <label class="cf-label">Imagen del producto</label>
            <div class="d-flex align-center gap-2" style="align-items:flex-start">
              <label class="cf-img-preview" id="img-preview" style="width:160px;height:160px;flex-shrink:0;cursor:pointer">
                <?php if (!empty($prod['imagen']) && file_exists(UPLOADS_PATH . $prod['imagen'])): ?>
                  <img src="<?= APP_URL ?>/uploads/<?= htmlspecialchars($prod['imagen']) ?>" alt="Imagen">
                <?php else: ?>
                  <div class="cf-img-placeholder">
                    <i class="bi bi-image" style="font-size:2rem;display:block;margin-bottom:.35rem"></i>
                    <span style="font-size:.75rem">Click para seleccionar</span>
                  </div>
                <?php endif; ?>
                <input type="file" name="imagen" class="cf-img-input" data-preview="#img-preview"
                       accept="image/jpeg,image/png,image/webp" style="position:absolute;opacity:0;width:0;height:0">
              </label>
              <div style="font-size:.78rem;color:var(--cf-text-dim)">
                <p>Formatos: JPG, PNG, WebP</p>
                <p>Tamaño máximo: 2 MB</p>
                <p>Recomendado: 400×400 px</p>
              </div>
            </div>
          </div>

        </div><!-- grid -->

        <!-- Margen calculado en vivo -->
        <div style="background:var(--cf-surface2);border-radius:var(--cf-radius);padding:1rem;margin-bottom:1.25rem;font-size:.85rem">
          <strong style="color:var(--cf-text-muted);text-transform:uppercase;font-size:.72rem;letter-spacing:.06em">Margen calculado</strong>
          <div class="d-flex align-center gap-2 mt-1">
            <span>Utilidad: <strong id="lbl-utilidad" style="color:var(--cf-success)">$0.00</strong></span>
            <span>·</span>
            <span>Margen: <strong id="lbl-margen" style="color:var(--cf-info)">0%</strong></span>
          </div>
        </div>

        <!-- Acciones -->
        <div class="d-flex align-center gap-1" style="justify-content:flex-end">
          <a href="<?= APP_URL ?>/views/productos/index.php" class="cf-btn cf-btn-outline">Cancelar</a>
          <button type="submit" class="cf-btn cf-btn-primary">
            <i class="bi bi-check-lg"></i>
            <?= $editing ? 'Guardar cambios' : 'Registrar producto' ?>
          </button>
        </div>

      </form>
    </div>

  </div>
</div>

<?php
$extraJs = <<<JS
<script>
(function(){
  const compra  = document.getElementById('precio_compra');
  const venta   = document.getElementById('precio_venta');
  const lblU    = document.getElementById('lbl-utilidad');
  const lblM    = document.getElementById('lbl-margen');

  function calcular() {
    const c = parseFloat(compra.value) || 0;
    const v = parseFloat(venta.value)  || 0;
    const u = v - c;
    const m = c > 0 ? ((u / c) * 100).toFixed(1) : '—';
    lblU.textContent = '\$' + u.toFixed(2);
    lblU.style.color = u >= 0 ? 'var(--cf-success)' : 'var(--cf-danger)';
    lblM.textContent = m !== '—' ? m + '%' : '—';
  }

  compra.addEventListener('input', calcular);
  venta.addEventListener('input', calcular);
  calcular();
})();
</script>
JS;

include __DIR__ . '/../partials/footer.php';
?>
