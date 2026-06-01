<?php
// ============================================================
// CREMERÍA FRANCIS — Punto de Venta (POS)
// /views/pos/index.php
// ============================================================

require_once __DIR__ . '/../../config/config.php';
require_once __DIR__ . '/../../config/Database.php';
require_once __DIR__ . '/../../helpers/helpers.php';
require_once __DIR__ . '/../../models/Model.php';
require_once __DIR__ . '/../../models/ProductoModel.php';
require_once __DIR__ . '/../../models/InventarioModel.php';
require_once __DIR__ . '/../../models/ConfiguracionModel.php';
require_once __DIR__ . '/../../models/CategoriaModel.php';

session_init();
auth_check();

$prodM    = new ProductoModel();
$catM     = new CategoriaModel();
$configM  = new ConfiguracionModel();
$config   = $configM->get();

$categorias = $catM->getActivas();
$ivaPct     = (float)($config['iva_porcentaje'] ?? 0);

$title    = 'Punto de Venta';
$topTitle = 'Punto de Venta';
$active   = 'pos';

include __DIR__ . '/../partials/head.php';
include __DIR__ . '/../partials/sidebar.php';
include __DIR__ . '/../partials/topbar.php';
?>

<div style="padding:1rem 1.25rem;flex:1;display:flex;flex-direction:column">

  <div class="cf-pos-grid">

    <!-- ══ Panel izquierdo: Búsqueda + productos ══ -->
    <div class="cf-pos-products" style="display:flex;flex-direction:column;gap:1rem">

      <!-- Barra de búsqueda / escáner -->
      <div class="cf-card" style="padding:1rem">
        <div style="display:grid;grid-template-columns:1fr 1fr;gap:.75rem">

          <!-- Escáner código de barras -->
          <div>
            <label class="cf-label" style="margin-bottom:.35rem">
              <i class="bi bi-upc-scan"></i> Escanear código
            </label>
            <div class="cf-search-wrap">
              <i class="bi bi-upc-scan"></i>
              <input type="text" id="pos-barcode" class="cf-input"
                     placeholder="Escanear o escribir código… [Enter]"
                     autocomplete="off" autofocus>
            </div>
          </div>

          <!-- Búsqueda por nombre -->
          <div style="position:relative">
            <label class="cf-label" style="margin-bottom:.35rem">
              <i class="bi bi-search"></i> Buscar por nombre
            </label>
            <div class="cf-search-wrap">
              <i class="bi bi-search"></i>
              <input type="text" id="pos-search-name" class="cf-input"
                     placeholder="Nombre del producto..."
                     autocomplete="off">
            </div>
            <!-- Dropdown de resultados -->
            <div id="pos-search-results"
                 class="d-none"
                 style="position:absolute;top:100%;left:0;right:0;background:var(--cf-surface);border:1px solid var(--cf-border);border-radius:var(--cf-radius);z-index:500;max-height:280px;overflow-y:auto;box-shadow:var(--cf-shadow);margin-top:2px">
            </div>
          </div>

        </div>

        <!-- Filtro por categoría -->
        <div style="display:flex;gap:.5rem;flex-wrap:wrap;margin-top:.75rem">
          <button class="cf-btn cf-btn-outline cf-btn-sm cat-filter active-cat" data-cat="0"
                  onclick="filtrarCategoria(0, this)">Todos</button>
          <?php foreach ($categorias as $c): ?>
            <button class="cf-btn cf-btn-outline cf-btn-sm cat-filter" data-cat="<?= $c['id'] ?>"
                    onclick="filtrarCategoria(<?= $c['id'] ?>, this)">
              <?= htmlspecialchars($c['nombre']) ?>
            </button>
          <?php endforeach; ?>
        </div>
      </div>

      <!-- Grid de productos -->
      <div id="pos-products-wrap" class="cf-products-grid">
        <!-- Se carga con JS al inicio y al filtrar -->
        <div style="grid-column:1/-1;text-align:center;padding:2rem;color:var(--cf-text-dim)">
          <span class="cf-spinner" style="margin:0 auto"></span>
          <p style="margin-top:.75rem;font-size:.85rem">Cargando productos...</p>
        </div>
      </div>

    </div><!-- panel izquierdo -->

    <!-- ══ Panel derecho: Carrito ══ -->
    <div class="cf-pos-cart">

      <div class="cf-pos-cart-header">
        <div class="d-flex align-center justify-between">
          <span>
            <i class="bi bi-cart3" style="color:var(--cf-primary)"></i>
            Carrito
            <span class="cf-badge cf-badge-primary" id="pos-cart-count">0</span>
          </span>
          <button class="cf-btn cf-btn-danger cf-btn-sm" onclick="POS.limpiarCarrito()" title="Limpiar carrito">
            <i class="bi bi-trash"></i>
          </button>
        </div>
      </div>

      <!-- Items del carrito -->
      <div class="cf-pos-cart-items" id="pos-cart-items">
        <!-- Estado vacío -->
        <div id="pos-cart-empty"
             style="display:flex;flex-direction:column;align-items:center;justify-content:center;height:100%;color:var(--cf-text-dim);text-align:center;padding:2rem">
          <i class="bi bi-cart-x" style="font-size:3rem;margin-bottom:.75rem;opacity:.4"></i>
          <p style="font-size:.88rem">El carrito está vacío.<br>Agrega productos para comenzar.</p>
        </div>
      </div>

      <!-- Footer: totales + pago -->
      <div class="cf-pos-cart-footer">

        <!-- Totales -->
        <div class="cf-pos-total-row">
          <span>Subtotal:</span>
          <span id="pos-subtotal">$0.00</span>
        </div>
        <?php if ($ivaPct > 0): ?>
        <div class="cf-pos-total-row">
          <span>IVA (<?= $ivaPct ?>%):</span>
          <span id="pos-iva">$0.00</span>
        </div>
        <?php else: ?>
        <input type="hidden" id="pos-iva">
        <?php endif; ?>
        <div class="cf-pos-total-row grand">
          <span>TOTAL:</span>
          <span id="pos-total">$0.00</span>
        </div>

        <hr style="border:none;border-top:1px solid var(--cf-border);margin:.75rem 0">

        <!-- Método de pago -->
        <div class="cf-form-group" style="margin-bottom:.75rem">
          <label class="cf-label">Método de pago</label>
          <div style="display:grid;grid-template-columns:1fr 1fr 1fr;gap:.4rem">
            <label style="cursor:pointer">
              <input type="radio" name="metodo_pago" id="pos-metodo-pago" value="efectivo"
                     checked style="display:none" class="pos-pay-radio">
              <div class="pos-pay-option active-pay"
                   onclick="selectPay('efectivo', this)"
                   style="border:1px solid var(--cf-border);border-radius:var(--cf-radius);padding:.5rem .4rem;text-align:center;font-size:.78rem;font-weight:700;cursor:pointer;transition:all .15s">
                <i class="bi bi-cash" style="display:block;font-size:1.2rem;margin-bottom:.2rem"></i>Efectivo
              </div>
            </label>
            <label style="cursor:pointer">
              <input type="radio" name="metodo_pago" value="tarjeta" style="display:none" class="pos-pay-radio">
              <div class="pos-pay-option"
                   onclick="selectPay('tarjeta', this)"
                   style="border:1px solid var(--cf-border);border-radius:var(--cf-radius);padding:.5rem .4rem;text-align:center;font-size:.78rem;font-weight:700;cursor:pointer;transition:all .15s">
                <i class="bi bi-credit-card" style="display:block;font-size:1.2rem;margin-bottom:.2rem"></i>Tarjeta
              </div>
            </label>
            <label style="cursor:pointer">
              <input type="radio" name="metodo_pago" value="transferencia" style="display:none" class="pos-pay-radio">
              <div class="pos-pay-option"
                   onclick="selectPay('transferencia', this)"
                   style="border:1px solid var(--cf-border);border-radius:var(--cf-radius);padding:.5rem .4rem;text-align:center;font-size:.78rem;font-weight:700;cursor:pointer;transition:all .15s">
                <i class="bi bi-phone" style="display:block;font-size:1.2rem;margin-bottom:.2rem"></i>Transfer.
              </div>
            </label>
          </div>
        </div>

        <!-- Monto recibido + cambio -->
        <div style="display:grid;grid-template-columns:1fr 1fr;gap:.75rem;margin-bottom:.875rem">
          <div>
            <label class="cf-label">Monto recibido</label>
            <input type="number" id="pos-monto-recibido" class="cf-input"
                   step="0.50" min="0" placeholder="0.00"
                   style="font-size:1.1rem;font-weight:700;text-align:right">
          </div>
          <div>
            <label class="cf-label">Cambio</label>
            <div id="pos-cambio"
                 style="font-size:1.3rem;font-weight:800;padding:.55rem .9rem;background:var(--cf-bg);border:1px solid var(--cf-border);border-radius:var(--cf-radius);text-align:right;color:var(--cf-success)">
              —
            </div>
          </div>
        </div>

        <!-- Botón cobrar -->
        <button id="pos-checkout-btn"
                class="cf-btn cf-btn-success cf-btn-lg w-100"
                style="justify-content:center;font-size:1.05rem"
                onclick="POS.procesarVenta()"
                disabled>
          <i class="bi bi-bag-check"></i> Cobrar
        </button>

      </div><!-- cf-pos-cart-footer -->

    </div><!-- cf-pos-cart -->

  </div><!-- cf-pos-grid -->
</div><!-- padding wrap -->

<style>
.active-pay { background:rgba(16,185,129,.15)!important;border-color:var(--cf-success)!important;color:var(--cf-success)!important; }
.cat-filter.active-cat { background:var(--cf-primary);color:#fff;border-color:var(--cf-primary); }
</style>

<?php
$ivaJs = json_encode($ivaPct);
$extraJs = <<<'JS'
<script>
// Inicializar POS con IVA desde PHP
if (typeof POS !== 'undefined') {
    POS.init(16);
}

// Cambiar método de pago
function selectPay(val, el) {
  document.getElementById('pos-metodo-pago').value = val;
  document.querySelectorAll('.pos-pay-option').forEach(e => e.classList.remove('active-pay'));
  el.classList.add('active-pay');
}

// Filtrar por categoría — carga productos en la grilla
let currentCat = 0;

function filtrarCategoria(catId, btn) {
  currentCat = catId;
  document.querySelectorAll('.cat-filter').forEach(b => b.classList.remove('active-cat'));
  btn.classList.add('active-cat');
  cargarProductos(catId);
}

function cargarProductos(catId) {
  const wrap = document.getElementById('pos-products-wrap');
  wrap.innerHTML = '<div style="grid-column:1/-1;text-align:center;padding:2rem;color:var(--cf-text-dim)"><span class="cf-spinner" style="margin:0 auto"></span></div>';
  const q = catId > 0 ? `cat=${catId}` : 'cat=0';
  fetch(`${APP_URL}/controllers/PosController.php?action=buscar&q=&${q}`)
    .then(r => r.json())
    .then(data => renderProductos(data.productos || []))
    .catch(() => { wrap.innerHTML = '<div style="grid-column:1/-1;text-align:center;padding:2rem;color:var(--cf-danger)">Error al cargar productos.</div>'; });
}

function renderProductos(prods) {
  const wrap = document.getElementById('pos-products-wrap');
  if (!prods.length) {
    wrap.innerHTML = '<div style="grid-column:1/-1;text-align:center;padding:2rem;color:var(--cf-text-dim)"><i class="bi bi-box-seam" style="font-size:2rem;display:block;margin-bottom:.5rem"></i>Sin productos disponibles.</div>';
    return;
  }
  wrap.innerHTML = prods.map(p => {
 const imgSrc = p.imagen
    ? `${APP_URL}/uploads/${p.imagen}`
    : `${APP_URL}/assets/img/no-image.svg`;
    return `
      <div class="cf-product-card" onclick='POS.agregarProducto(${JSON.stringify(p)})'>
        <img src="${imgSrc}" alt="${escHtml(p.nombre)}" onerror="this.style.display='none'">
        <div class="cf-pc-name">${escHtml(p.nombre)}</div>
        <div class="cf-pc-price">$${parseFloat(p.precio_venta).toFixed(2)}</div>
        <div class="cf-pc-stock">Stock: ${p.stock} ${escHtml(p.tipo_medida || '')}</div>
      </div>
    `;
  }).join('');
}

// Cerrar dropdown búsqueda al click fuera
document.addEventListener('click', (e) => {
  const res = document.getElementById('pos-search-results');
  const inp = document.getElementById('pos-search-name');
  if (res && !res.contains(e.target) && e.target !== inp) {
    res.classList.add('d-none');
  }
});

// Cargar todos los productos al inicio
cargarProductos(0);
</script>
JS;

include __DIR__ . '/../partials/footer.php';
?>
