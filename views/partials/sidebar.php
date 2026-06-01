<?php
// /views/partials/sidebar.php
$user   = current_user();
$isAdmin= $user['rol'] === 'admin';
$active = $active ?? '';
?>
<div class="cf-wrapper">

<aside class="cf-sidebar" id="cf-sidebar">

  <!-- Marca -->
  <div class="cf-sidebar-brand">
    <h1><i class="bi bi-shop" style="color:var(--cf-primary)"></i> <?= APP_NAME ?></h1>
    <span>Sistema POS v<?= APP_VERSION ?></span>
  </div>

  <!-- Navegación -->
  <nav class="cf-nav">

    <div class="cf-nav-label">Principal</div>

    <a href="<?= APP_URL ?>/views/dashboard/index.php"
       class="cf-nav-item <?= $active === 'dashboard' ? 'active' : '' ?>">
      <i class="bi bi-grid-1x2"></i> Dashboard
    </a>

    <a href="<?= APP_URL ?>/views/pos/index.php"
       class="cf-nav-item <?= $active === 'pos' ? 'active' : '' ?>">
      <i class="bi bi-bag-check"></i> Punto de Venta
    </a>

    <div class="cf-nav-label">Catálogos</div>

    <a href="<?= APP_URL ?>/views/productos/index.php"
       class="cf-nav-item <?= $active === 'productos' ? 'active' : '' ?>">
      <i class="bi bi-box-seam"></i> Productos
    </a>

    <a href="<?= APP_URL ?>/views/inventario/index.php"
       class="cf-nav-item <?= $active === 'inventario' ? 'active' : '' ?>">
      <i class="bi bi-archive"></i> Inventario
    </a>

    <a href="<?= APP_URL ?>/views/tickets/historial.php"
       class="cf-nav-item <?= $active === 'ventas' ? 'active' : '' ?>">
      <i class="bi bi-receipt"></i> Ventas / Tickets
    </a>

    <?php if ($isAdmin): ?>

    <div class="cf-nav-label">Administración</div>

    <a href="<?= APP_URL ?>/views/usuarios/index.php"
       class="cf-nav-item <?= $active === 'usuarios' ? 'active' : '' ?>">
      <i class="bi bi-people"></i> Usuarios
    </a>

    <a href="<?= APP_URL ?>/views/reportes/index.php"
       class="cf-nav-item <?= $active === 'reportes' ? 'active' : '' ?>">
      <i class="bi bi-bar-chart-line"></i> Reportes
    </a>

    <a href="<?= APP_URL ?>/views/configuracion/index.php"
       class="cf-nav-item <?= $active === 'configuracion' ? 'active' : '' ?>">
      <i class="bi bi-gear"></i> Configuración
    </a>

    <?php endif; ?>

  </nav>

  <!-- Footer con usuario -->
  <div class="cf-sidebar-footer">
    <div class="cf-user-chip">
      <div class="cf-avatar"><?= strtoupper(substr($user['nombre'], 0, 1)) ?></div>
      <div class="cf-user-info">
        <strong><?= htmlspecialchars($user['nombre']) ?></strong>
        <small><?= $user['rol'] === 'admin' ? 'Administrador' : 'Vendedor' ?></small>
      </div>
    </div>
    <a href="<?= APP_URL ?>/controllers/AuthController.php?action=logout"
       class="cf-btn cf-btn-outline cf-btn-sm w-100 mt-2"
       style="justify-content:center">
      <i class="bi bi-box-arrow-right"></i> Cerrar sesión
    </a>
  </div>

</aside>

<!-- Main wrapper -->
<main class="cf-main">
