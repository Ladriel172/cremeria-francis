/* ============================================================
   CREMERÍA FRANCIS — JavaScript principal
   /assets/js/app.js
   ============================================================ */

'use strict';

// ── Sidebar toggle (mobile) ──────────────────────────────────
document.addEventListener('DOMContentLoaded', () => {

  const sidebarToggle = document.getElementById('cf-sidebar-toggle');
  const sidebar       = document.getElementById('cf-sidebar');

  if (sidebarToggle && sidebar) {
    sidebarToggle.addEventListener('click', () => {
      sidebar.classList.toggle('open');
    });
    // Cerrar al click fuera
    document.addEventListener('click', (e) => {
      if (!sidebar.contains(e.target) && !sidebarToggle.contains(e.target)) {
        sidebar.classList.remove('open');
      }
    });
  }

  // ── Cerrar alertas automáticamente ──
  document.querySelectorAll('.cf-alert[data-auto-close]').forEach(el => {
    setTimeout(() => {
      el.style.transition = 'opacity .4s';
      el.style.opacity = '0';
      setTimeout(() => el.remove(), 400);
    }, 4000);
  });

  // ── Confirmar eliminaciones ──
  document.querySelectorAll('[data-confirm]').forEach(el => {
    el.addEventListener('click', (e) => {
      const msg = el.dataset.confirm || '¿Estás seguro de que deseas eliminar este registro?';
      if (!confirm(msg)) e.preventDefault();
    });
  });

  // ── Preview de imagen al seleccionar archivo ──
  document.querySelectorAll('.cf-img-input').forEach(input => {
    input.addEventListener('change', function () {
      const preview = document.querySelector(this.dataset.preview);
      if (!preview) return;
      const file = this.files[0];
      if (!file) return;
      const reader = new FileReader();
      reader.onload = (e) => {
        preview.innerHTML = `<img src="${e.target.result}" alt="Preview">`;
      };
      reader.readAsDataURL(file);
    });
  });

  // ── Modales genéricos ──
  document.querySelectorAll('[data-modal-open]').forEach(btn => {
    btn.addEventListener('click', () => {
      const id = btn.dataset.modalOpen;
      document.getElementById(id)?.classList.add('show');
    });
  });
  document.querySelectorAll('[data-modal-close]').forEach(btn => {
    btn.addEventListener('click', () => {
      const id = btn.dataset.modalClose;
      document.getElementById(id)?.classList.remove('show');
    });
  });
  // Cerrar modal con click en backdrop
  document.querySelectorAll('.cf-modal-backdrop').forEach(backdrop => {
    backdrop.addEventListener('click', (e) => {
      if (e.target === backdrop) backdrop.classList.remove('show');
    });
  });

  // ── Marcar nav item activo ──
  const current = window.location.pathname;
  document.querySelectorAll('.cf-nav-item').forEach(item => {
    const href = item.getAttribute('href') || item.dataset.href || '';
    if (href && current.includes(href)) {
      item.classList.add('active');
    }
  });

});

// ============================================================
// POS — Módulo del punto de venta
// ============================================================

const POS = (() => {

  let cart = [];          // [{producto_id, nombre, precio, cantidad, subtotal}]
  let ivaPct = 0;         // se carga desde PHP

  // Inicializar POS
  function init(iva = 0) {
    ivaPct = parseFloat(iva) || 0;
    renderCart();
    bindEvents();

    // Escáner de código de barras (Enter en el campo de búsqueda)
    const scanInput = document.getElementById('pos-barcode');
    if (scanInput) {
      scanInput.addEventListener('keydown', (e) => {
        if (e.key === 'Enter') {
          e.preventDefault();
          buscarPorCodigo(scanInput.value.trim());
          scanInput.value = '';
          scanInput.focus();
        }
      });
    }
  }

  // Buscar producto por código de barras (AJAX)
  function buscarPorCodigo(codigo) {
    if (!codigo) return;
    fetch(`${APP_URL}/controllers/PosController.php?action=buscar&q=${encodeURIComponent(codigo)}`)
      .then(r => r.json())
      .then(data => {
        if (data.success && data.productos.length === 1) {
          agregarProducto(data.productos[0]);
        } else if (data.productos && data.productos.length > 1) {
          mostrarResultadosBusqueda(data.productos);
        } else {
          showToast('Producto no encontrado', 'danger');
        }
      })
      .catch(() => showToast('Error al buscar producto', 'danger'));
  }

  // Buscar por nombre (live search)
  function buscarPorNombre(q) {
    if (q.length < 2) {
      document.getElementById('pos-search-results')?.classList.add('d-none');
      return;
    }
    fetch(`${APP_URL}/controllers/PosController.php?action=buscar&q=${encodeURIComponent(q)}`)
      .then(r => r.json())
      .then(data => {
        if (data.success) mostrarResultadosBusqueda(data.productos);
      });
  }

  function mostrarResultadosBusqueda(productos) {
    const wrap = document.getElementById('pos-search-results');
    if (!wrap) return;
    if (!productos.length) {
      wrap.innerHTML = '<div class="p-2 text-dim" style="font-size:.85rem">Sin resultados</div>';
    } else {
      wrap.innerHTML = productos.map(p => `
        <div class="pos-result-item" data-id="${p.id}"
             onclick="POS.agregarProducto(${JSON.stringify(p).replace(/"/g, '&quot;')})"
             style="padding:.6rem 1rem;cursor:pointer;border-bottom:1px solid var(--cf-border);font-size:.85rem;display:flex;justify-content:space-between;align-items:center;transition:background .15s"
             onmouseover="this.style.background='var(--cf-surface2)'"
             onmouseout="this.style.background=''">
          <div>
            <div style="font-weight:700">${escHtml(p.nombre)}</div>
            <div style="font-size:.72rem;color:var(--cf-text-dim)">${escHtml(p.codigo_barras || '')} · Stock: ${p.stock}</div>
          </div>
          <span style="color:var(--cf-success);font-weight:800">$${parseFloat(p.precio_venta).toFixed(2)}</span>
        </div>
      `).join('');
    }
    wrap.classList.remove('d-none');
  }

  // Agregar producto al carrito
  function agregarProducto(p) {
    document.getElementById('pos-search-results')?.classList.add('d-none');
    const idx = cart.findIndex(i => i.producto_id === p.id);
    if (idx >= 0) {
      if (cart[idx].cantidad >= parseInt(p.stock)) {
        showToast('Stock insuficiente', 'warning'); return;
      }
      cart[idx].cantidad++;
      cart[idx].subtotal = +(cart[idx].cantidad * cart[idx].precio).toFixed(2);
    } else {
      if (p.stock < 1) { showToast('Producto sin stock', 'danger'); return; }
      cart.push({
        producto_id: p.id,
        nombre:      p.nombre,
        precio:      parseFloat(p.precio_venta),
        cantidad:    1,
        subtotal:    parseFloat(p.precio_venta),
        stock:       parseInt(p.stock),
      });
    }
    renderCart();
    showToast(`${p.nombre} agregado`, 'success');
  }

  // Cambiar cantidad
  function cambiarCantidad(idx, delta) {
    const item = cart[idx];
    if (!item) return;
    const nueva = item.cantidad + delta;
    if (nueva < 1) { eliminarItem(idx); return; }
    if (nueva > item.stock) { showToast('Stock insuficiente', 'warning'); return; }
    cart[idx].cantidad = nueva;
    cart[idx].subtotal = +(nueva * item.precio).toFixed(2);
    renderCart();
  }

  function eliminarItem(idx) {
    cart.splice(idx, 1);
    renderCart();
  }

  function limpiarCarrito() {
    if (cart.length && !confirm('¿Limpiar el carrito?')) return;
    cart = [];
    renderCart();
  }

  // Calcular totales
  function calcularTotales() {
    const subtotal = +cart.reduce((s, i) => s + i.subtotal, 0).toFixed(2);
    const iva      = +(subtotal * ivaPct / 100).toFixed(2);
    const total    = +(subtotal + iva).toFixed(2);
    return { subtotal, iva, total };
  }

  // Renderizar carrito
  function renderCart() {
    const listEl    = document.getElementById('pos-cart-items');
    const emptyEl   = document.getElementById('pos-cart-empty');
    const countEl   = document.getElementById('pos-cart-count');
    const subtotalEl= document.getElementById('pos-subtotal');
    const ivaEl     = document.getElementById('pos-iva');
    const totalEl   = document.getElementById('pos-total');
    const checkoutBtn= document.getElementById('pos-checkout-btn');

    if (!listEl) return;
    const { subtotal, iva, total } = calcularTotales();

    if (cart.length === 0) {
      listEl.innerHTML  = '';
      if (emptyEl) emptyEl.style.display = 'flex';
    } else {
      if (emptyEl) emptyEl.style.display = 'none';
      listEl.innerHTML = cart.map((item, idx) => `
        <div class="cf-cart-item">
          <div class="cf-cart-item-name">
            ${escHtml(item.nombre)}
            <div style="font-size:.7rem;color:var(--cf-text-dim)">$${item.precio.toFixed(2)} c/u</div>
          </div>
          <div class="cf-qty-control">
            <button class="cf-qty-btn" onclick="POS.cambiarCantidad(${idx},-1)">−</button>
            <span class="cf-qty-num">${item.cantidad}</span>
            <button class="cf-qty-btn" onclick="POS.cambiarCantidad(${idx},1)">+</button>
          </div>
          <span class="cf-cart-item-price">$${item.subtotal.toFixed(2)}</span>
          <button class="cf-qty-btn" style="color:var(--cf-danger)" onclick="POS.eliminarItem(${idx})" title="Eliminar">×</button>
        </div>
      `).join('');
    }

    if (countEl)    countEl.textContent  = cart.reduce((s,i) => s + i.cantidad, 0);
    if (subtotalEl) subtotalEl.textContent = `$${subtotal.toFixed(2)}`;
    if (ivaEl)      ivaEl.textContent    = `$${iva.toFixed(2)}`;
    if (totalEl)    totalEl.textContent  = `$${total.toFixed(2)}`;
    if (checkoutBtn) checkoutBtn.disabled = cart.length === 0;

    // Calcular cambio si hay monto recibido
    calcularCambio();
  }

  // Calcular cambio
  function calcularCambio() {
    const { total } = calcularTotales();
    const montoEl   = document.getElementById('pos-monto-recibido');
    const cambioEl  = document.getElementById('pos-cambio');
    if (!montoEl || !cambioEl) return;
    const recibido = parseFloat(montoEl.value) || 0;
    const cambio   = recibido - total;
    cambioEl.textContent = cambio >= 0 ? `$${cambio.toFixed(2)}` : '-';
    cambioEl.style.color = cambio < 0 ? 'var(--cf-danger)' : 'var(--cf-success)';
  }

  // Procesar venta
  function procesarVenta() {
    if (cart.length === 0) return;
    const { subtotal, iva, total } = calcularTotales();
    const metodo    = document.getElementById('pos-metodo-pago')?.value || 'efectivo';
    const recibido  = parseFloat(document.getElementById('pos-monto-recibido')?.value) || total;
    const cambio    = +(recibido - total).toFixed(2);

    if (metodo === 'efectivo' && recibido < total) {
      showToast('El monto recibido es menor al total', 'danger'); return;
    }

    const payload = { subtotal, iva, total, metodo_pago: metodo, monto_recibido: recibido, cambio, items: cart };

    document.getElementById('pos-checkout-btn').disabled = true;
    document.getElementById('pos-checkout-btn').innerHTML = '<span class="cf-spinner" style="width:16px;height:16px;border-width:2px"></span> Procesando...';

    fetch(`${APP_URL}/controllers/PosController.php?action=procesar`, {
      method: 'POST',
      headers: { 'Content-Type': 'application/json' },
      body: JSON.stringify(payload),
    })
    .then(r => r.json())
    .then(data => {
      if (data.success) {
        cart = [];
        renderCart();
        showToast('¡Venta registrada con éxito!', 'success');
        // Abrir ticket
        setTimeout(() => {
          window.open(`${APP_URL}/views/tickets/ticket.php?id=${data.venta_id}`, '_blank', 'width=420,height=700');
        }, 300);
      } else {
        showToast(data.message || 'Error al procesar la venta', 'danger');
      }
    })
    .catch(() => showToast('Error de conexión', 'danger'))
    .finally(() => {
      const btn = document.getElementById('pos-checkout-btn');
      if (btn) { btn.disabled = false; btn.innerHTML = '<i class="bi bi-bag-check"></i> Cobrar'; }
    });
  }

  function bindEvents() {
    const montoInput = document.getElementById('pos-monto-recibido');
    if (montoInput) montoInput.addEventListener('input', calcularCambio);

    const nameSearch = document.getElementById('pos-search-name');
    if (nameSearch) {
      let debounceT;
      nameSearch.addEventListener('input', () => {
        clearTimeout(debounceT);
        debounceT = setTimeout(() => buscarPorNombre(nameSearch.value.trim()), 280);
      });
    }
  }

  return { init, agregarProducto, cambiarCantidad, eliminarItem, limpiarCarrito, procesarVenta, buscarPorNombre };

})();


// ============================================================
// Utilidades globales
// ============================================================

// Toast notifications
function showToast(msg, type = 'info') {
  let container = document.getElementById('cf-toast-container');
  if (!container) {
    container = document.createElement('div');
    container.id = 'cf-toast-container';
    Object.assign(container.style, {
      position: 'fixed', bottom: '1.5rem', right: '1.5rem',
      zIndex: '99999', display: 'flex', flexDirection: 'column', gap: '.5rem',
    });
    document.body.appendChild(container);
  }

  const colorMap = {
    success: 'var(--cf-success)', danger: 'var(--cf-danger)',
    warning: 'var(--cf-warning)', info: 'var(--cf-info)',
  };
  const iconMap = {
    success: 'check-circle', danger: 'x-circle',
    warning: 'exclamation-triangle', info: 'info-circle',
  };

  const toast = document.createElement('div');
  Object.assign(toast.style, {
    background: 'var(--cf-surface)',
    border: `1px solid ${colorMap[type] || colorMap.info}`,
    borderRadius: '10px',
    padding: '.75rem 1.1rem',
    display: 'flex', alignItems: 'center', gap: '.6rem',
    color: 'var(--cf-text)',
    fontSize: '.88rem',
    fontWeight: '600',
    boxShadow: '0 8px 32px rgba(0,0,0,.4)',
    maxWidth: '300px',
    animation: 'fadeIn .25s ease',
  });
  toast.innerHTML = `
    <i class="bi bi-${iconMap[type] || 'info-circle'}" style="color:${colorMap[type]};font-size:1.1rem;flex-shrink:0"></i>
    <span>${escHtml(msg)}</span>
  `;
  container.appendChild(toast);
  setTimeout(() => {
    toast.style.transition = 'opacity .3s, transform .3s';
    toast.style.opacity = '0';
    toast.style.transform = 'translateY(6px)';
    setTimeout(() => toast.remove(), 300);
  }, 3000);
}

// Escape HTML
function escHtml(str) {
  return String(str || '')
    .replace(/&/g, '&amp;').replace(/</g, '&lt;')
    .replace(/>/g, '&gt;').replace(/"/g, '&quot;');
}

// Formatear moneda
function formatMoney(n) {
  return '$' + parseFloat(n || 0).toLocaleString('es-MX', { minimumFractionDigits: 2, maximumFractionDigits: 2 });
}

// APP_URL global (se define en cada vista PHP)
window.APP_URL = window.APP_URL || '';

// Hacer POS accesible globalmente
window.POS = POS;