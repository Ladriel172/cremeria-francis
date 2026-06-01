<?php
// ============================================================
// CREMERÍA FRANCIS — Configuración del negocio
// /views/configuracion/index.php
// ============================================================

require_once __DIR__ . '/../../config/config.php';
require_once __DIR__ . '/../../config/Database.php';
require_once __DIR__ . '/../../helpers/helpers.php';
require_once __DIR__ . '/../../models/Model.php';
require_once __DIR__ . '/../../models/InventarioModel.php';
require_once __DIR__ . '/../../models/ConfiguracionModel.php';
require_once __DIR__ . '/../../models/ProductoModel.php';
require_once __DIR__ . '/../../models/CategoriaModel.php';

session_init();
auth_admin();

$configM = new ConfiguracionModel();
$catM    = new CategoriaModel();
$config  = $configM->get();
$cats    = $catM->getAll();

$title    = 'Configuración';
$topTitle = 'Configuración del sistema';
$active   = 'configuracion';

include __DIR__ . '/../partials/head.php';
include __DIR__ . '/../partials/sidebar.php';
include __DIR__ . '/../partials/topbar.php';
?>

<div class="cf-content cf-fade-in">
  <div style="display:grid;grid-template-columns:1fr 1fr;gap:1.25rem;align-items:start">

    <!-- ── Datos del negocio ── -->
    <div class="cf-card">
      <div class="cf-card-header">
        <span class="cf-card-title">
          <i class="bi bi-shop" style="color:var(--cf-primary)"></i>
          Datos del negocio
        </span>
      </div>

      <form action="<?= APP_URL ?>/controllers/ConfiguracionController.php?action=guardar"
            method="POST" enctype="multipart/form-data" novalidate>
        <?= csrf_field() ?>

        <div class="cf-form-group">
          <label class="cf-label" for="nombre_negocio">Nombre del negocio *</label>
          <input type="text" id="nombre_negocio" name="nombre_negocio" class="cf-input"
                 value="<?= htmlspecialchars($config['nombre_negocio'] ?? APP_NAME) ?>" required>
        </div>

        <div class="cf-form-group">
          <label class="cf-label" for="direccion">Dirección</label>
          <input type="text" id="direccion" name="direccion" class="cf-input"
                 placeholder="Av. Principal #123, Col. Centro"
                 value="<?= htmlspecialchars($config['direccion'] ?? '') ?>">
        </div>

        <div class="cf-form-group">
          <label class="cf-label" for="telefono">Teléfono</label>
          <input type="text" id="telefono" name="telefono" class="cf-input"
                 placeholder="(55) 1234-5678"
                 value="<?= htmlspecialchars($config['telefono'] ?? '') ?>">
        </div>

        <div class="cf-form-group">
          <label class="cf-label" for="pie_ticket">Pie de ticket</label>
          <textarea id="pie_ticket" name="pie_ticket" class="cf-textarea" rows="2"
                    placeholder="Ej: Gracias por su compra. ¡Vuelva pronto!"><?= htmlspecialchars($config['pie_ticket'] ?? '') ?></textarea>
        </div>

        <div style="display:grid;grid-template-columns:1fr 1fr 1fr;gap:.875rem">
          <div class="cf-form-group">
            <label class="cf-label" for="iva_porcentaje">IVA (%)</label>
            <input type="number" id="iva_porcentaje" name="iva_porcentaje" class="cf-input"
                   step="0.01" min="0" max="100" placeholder="16"
                   value="<?= $config['iva_porcentaje'] ?? '16.00' ?>">
            <small style="color:var(--cf-text-dim);font-size:.75rem">0 para deshabilitar</small>
          </div>
          <div class="cf-form-group">
            <label class="cf-label" for="moneda">Moneda</label>
            <select id="moneda" name="moneda" class="cf-select">
              <?php foreach (['MXN'=>'MXN - Peso mexicano','USD'=>'USD - Dólar','EUR'=>'EUR - Euro'] as $k=>$v): ?>
                <option value="<?= $k ?>" <?= ($config['moneda'] ?? 'MXN') === $k ? 'selected' : '' ?>>
                  <?= $v ?>
                </option>
              <?php endforeach; ?>
            </select>
          </div>
          <div class="cf-form-group">
            <label class="cf-label" for="simbolo_moneda">Símbolo</label>
            <input type="text" id="simbolo_moneda" name="simbolo_moneda" class="cf-input"
                   maxlength="5" placeholder="$"
                   value="<?= htmlspecialchars($config['simbolo_moneda'] ?? '$') ?>">
          </div>
        </div>

        <!-- Logo -->
        <div class="cf-form-group">
          <label class="cf-label">Logo del negocio</label>
          <div class="d-flex align-center gap-2" style="align-items:flex-start">
            <label class="cf-img-preview" id="logo-preview" style="width:120px;height:80px;flex-shrink:0;cursor:pointer">
              <?php if (!empty($config['logo']) && file_exists(UPLOADS_PATH . $config['logo'])): ?>
                <img src="<?= APP_URL ?>/uploads/<?= htmlspecialchars($config['logo']) ?>" alt="Logo">
              <?php else: ?>
                <div class="cf-img-placeholder">
                  <i class="bi bi-image" style="font-size:1.5rem;display:block;margin-bottom:.2rem"></i>
                  <span style="font-size:.7rem">Seleccionar</span>
                </div>
              <?php endif; ?>
              <input type="file" name="logo" class="cf-img-input" data-preview="#logo-preview"
                     accept="image/jpeg,image/png,image/webp" style="position:absolute;opacity:0;width:0;height:0">
            </label>
            <div style="font-size:.78rem;color:var(--cf-text-dim)">
              <p>Aparece en el ticket de venta.</p>
              <p>JPG, PNG, WebP — máx. 2 MB</p>
            </div>
          </div>
        </div>

        <button type="submit" class="cf-btn cf-btn-primary w-100" style="justify-content:center">
          <i class="bi bi-check-lg"></i> Guardar configuración
        </button>
      </form>
    </div>

    <!-- ── Categorías ── -->
    <div>
      <div class="cf-card">
        <div class="cf-card-header">
          <span class="cf-card-title">
            <i class="bi bi-tags" style="color:var(--cf-success)"></i>
            Categorías de productos
          </span>
        </div>

        <!-- Nueva categoría -->
        <form action="<?= APP_URL ?>/controllers/ConfiguracionController.php?action=nueva_categoria"
              method="POST" class="d-flex gap-1 mb-2" style="margin-bottom:1rem">
          <?= csrf_field() ?>
          <input type="text" name="nombre" class="cf-input" placeholder="Nueva categoría..." required>
          <button type="submit" class="cf-btn cf-btn-success cf-btn-sm">
            <i class="bi bi-plus"></i>
          </button>
        </form>

        <table class="cf-table">
          <thead>
            <tr>
              <th>Nombre</th>
              <th style="text-align:center">Productos</th>
              <th style="text-align:center">Estado</th>
              <th style="text-align:center">Acciones</th>
            </tr>
          </thead>
          <tbody>
          <?php foreach ($cats as $c): ?>
            <tr>
              <td style="font-weight:600"><?= htmlspecialchars($c['nombre']) ?></td>
              <td style="text-align:center">
                <span class="cf-badge cf-badge-info"><?= $c['total_productos'] ?></span>
              </td>
              <td style="text-align:center">
                <span class="cf-badge cf-badge-<?= $c['activo'] ? 'success' : 'gray' ?>">
                  <?= $c['activo'] ? 'Activa' : 'Inactiva' ?>
                </span>
              </td>
              <td style="text-align:center">
                <form method="POST"
                      action="<?= APP_URL ?>/controllers/ConfiguracionController.php?action=toggle_categoria"
                      style="display:inline"
                      <?= $c['total_productos'] > 0 && $c['activo'] ? 'data-confirm="Esta categoría tiene productos asignados. ¿Desactivar de todas formas?"' : '' ?>>
                  <?= csrf_field() ?>
                  <input type="hidden" name="id" value="<?= $c['id'] ?>">
                  <input type="hidden" name="activo" value="<?= $c['activo'] ? 0 : 1 ?>">
                  <button type="submit"
                          class="cf-btn cf-btn-sm <?= $c['activo'] ? 'cf-btn-danger' : 'cf-btn-success' ?>">
                    <i class="bi bi-<?= $c['activo'] ? 'eye-slash' : 'eye' ?>"></i>
                  </button>
                </form>
              </td>
            </tr>
          <?php endforeach; ?>
          </tbody>
        </table>
      </div>

      <!-- Info del sistema -->
      <div class="cf-card" style="margin-top:1.25rem">
        <div class="cf-card-header">
          <span class="cf-card-title">
            <i class="bi bi-info-circle" style="color:var(--cf-info)"></i>
            Información del sistema
          </span>
        </div>
        <div style="font-size:.85rem;display:flex;flex-direction:column;gap:.6rem">
          <?php
          $info = [
            ['bi-code-square',   'Versión',   APP_VERSION],
            ['bi-server',        'PHP',        PHP_VERSION],
            ['bi-database',      'BD',         DB_NAME . '@' . DB_HOST],
            ['bi-globe',         'URL base',   APP_URL],
            ['bi-clock',         'Servidor',   date('d/m/Y H:i:s')],
            ['bi-folder',        'Uploads',    UPLOADS_PATH],
          ];
          foreach ($info as [$icon, $lbl, $val]):
          ?>
          <div class="d-flex align-center" style="gap:.75rem">
            <i class="bi <?= $icon ?>" style="color:var(--cf-text-dim);width:18px;flex-shrink:0"></i>
            <span style="color:var(--cf-text-muted);min-width:80px"><?= $lbl ?>:</span>
            <code style="color:var(--cf-text);background:var(--cf-surface2);padding:.15rem .4rem;border-radius:4px;font-size:.8rem">
              <?= htmlspecialchars($val) ?>
            </code>
          </div>
          <?php endforeach; ?>
        </div>
      </div>

    </div><!-- col derecha -->
  </div><!-- grid -->
</div>

<?php include __DIR__ . '/../partials/footer.php'; ?>
