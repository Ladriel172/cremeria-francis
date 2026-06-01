<?php
// ============================================================
// CREMERÍA FRANCIS — Usuarios
// /views/usuarios/index.php
// ============================================================

require_once __DIR__ . '/../../config/config.php';
require_once __DIR__ . '/../../config/Database.php';
require_once __DIR__ . '/../../helpers/helpers.php';
require_once __DIR__ . '/../../models/Model.php';
require_once __DIR__ . '/../../models/UsuarioModel.php';

session_init();
auth_admin();

$userM   = new UsuarioModel();
$usuarios= $userM->getAll();
$current = current_user();

$title    = 'Usuarios';
$topTitle = 'Gestión de Usuarios';
$active   = 'usuarios';

include __DIR__ . '/../partials/head.php';
include __DIR__ . '/../partials/sidebar.php';
include __DIR__ . '/../partials/topbar.php';
?>

<div class="cf-content cf-fade-in">

  <div style="display:grid;grid-template-columns:1fr 340px;gap:1.25rem;align-items:start">

    <!-- Tabla de usuarios -->
    <div class="cf-card" style="padding:0;overflow:hidden">
      <div class="cf-card-header" style="padding:1rem 1.5rem">
        <span class="cf-card-title">
          <i class="bi bi-people" style="color:var(--cf-primary)"></i>
          Usuarios del sistema
          <span class="cf-badge cf-badge-primary"><?= count($usuarios) ?></span>
        </span>
      </div>

      <table class="cf-table">
        <thead>
          <tr>
            <th style="width:44px">#</th>
            <th>Nombre</th>
            <th>Correo</th>
            <th style="text-align:center">Rol</th>
            <th style="text-align:center">Estado</th>
            <th>Creado</th>
            <th style="text-align:center">Acciones</th>
          </tr>
        </thead>
        <tbody>
        <?php foreach ($usuarios as $u): ?>
          <tr>
            <td style="color:var(--cf-text-dim);font-size:.8rem"><?= $u['id'] ?></td>
            <td>
              <div class="d-flex align-center gap-1">
                <div class="cf-avatar" style="width:32px;height:32px;font-size:.8rem">
                  <?= strtoupper(substr($u['nombre'], 0, 1)) ?>
                </div>
                <span style="font-weight:600"><?= htmlspecialchars($u['nombre']) ?></span>
                <?php if ((int)$u['id'] === (int)$current['id']): ?>
                  <span class="cf-badge cf-badge-info" style="font-size:.65rem">Tú</span>
                <?php endif; ?>
              </div>
            </td>
            <td style="font-size:.85rem;color:var(--cf-text-muted)"><?= htmlspecialchars($u['correo']) ?></td>
            <td style="text-align:center">
              <span class="cf-badge cf-badge-<?= $u['rol'] === 'admin' ? 'warning' : 'info' ?>">
                <i class="bi bi-<?= $u['rol'] === 'admin' ? 'shield-check' : 'person' ?>"></i>
                <?= $u['rol'] === 'admin' ? 'Admin' : 'Vendedor' ?>
              </span>
            </td>
            <td style="text-align:center">
              <span class="cf-badge cf-badge-<?= $u['activo'] ? 'success' : 'gray' ?>">
                <?= $u['activo'] ? 'Activo' : 'Inactivo' ?>
              </span>
            </td>
            <td style="font-size:.8rem;color:var(--cf-text-dim)">
              <?= date('d/m/Y', strtotime($u['created_at'])) ?>
            </td>
            <td style="text-align:center">
              <div class="d-flex align-center gap-1" style="justify-content:center">
                <button class="cf-btn cf-btn-outline cf-btn-sm"
                        onclick="editarUsuario(<?= htmlspecialchars(json_encode($u)) ?>)"
                        title="Editar">
                  <i class="bi bi-pencil"></i>
                </button>
                <?php if ((int)$u['id'] !== (int)$current['id']): ?>
                <form method="POST"
                      action="<?= APP_URL ?>/controllers/UsuarioController.php?action=eliminar"
                      data-confirm="¿Desactivar al usuario «<?= htmlspecialchars($u['nombre']) ?>»?">
                  <?= csrf_field() ?>
                  <input type="hidden" name="id" value="<?= $u['id'] ?>">
                  <button type="submit" class="cf-btn cf-btn-danger cf-btn-sm" title="Desactivar">
                    <i class="bi bi-person-x"></i>
                  </button>
                </form>
                <?php endif; ?>
              </div>
            </td>
          </tr>
        <?php endforeach; ?>
        </tbody>
      </table>
    </div>

    <!-- Formulario nuevo / editar usuario -->
    <div class="cf-card" style="position:sticky;top:calc(var(--cf-topbar-h) + 1rem)">
      <div class="cf-card-header">
        <span class="cf-card-title" id="form-user-title">
          <i class="bi bi-person-plus" style="color:var(--cf-success)"></i> Nuevo usuario
        </span>
        <button id="btn-reset-form" class="cf-btn cf-btn-outline cf-btn-sm" style="display:none"
                onclick="resetForm()">
          <i class="bi bi-x"></i> Cancelar edición
        </button>
      </div>

      <form id="form-usuario"
            action="<?= APP_URL ?>/controllers/UsuarioController.php?action=guardar"
            method="POST" novalidate>
        <?= csrf_field() ?>
        <input type="hidden" name="id" id="u_id" value="0">

        <div class="cf-form-group">
          <label class="cf-label" for="u_nombre">Nombre completo *</label>
          <input type="text" id="u_nombre" name="nombre" class="cf-input"
                 placeholder="Ej: María González" required>
        </div>

        <div class="cf-form-group">
          <label class="cf-label" for="u_correo">Correo electrónico *</label>
          <input type="email" id="u_correo" name="correo" class="cf-input"
                 placeholder="correo@ejemplo.com" required>
        </div>

        <div class="cf-form-group">
          <label class="cf-label" for="u_password">
            Contraseña
            <span id="lbl-pass-hint" style="color:var(--cf-text-dim);font-weight:400;text-transform:none;letter-spacing:0">
              (dejar en blanco para no cambiar)
            </span>
          </label>
          <input type="password" id="u_password" name="password" class="cf-input"
                 placeholder="Mínimo 6 caracteres" autocomplete="new-password">
        </div>

        <div class="cf-form-group">
          <label class="cf-label">Rol *</label>
          <div style="display:grid;grid-template-columns:1fr 1fr;gap:.5rem">
            <label style="cursor:pointer">
              <input type="radio" name="rol" value="vendedor" checked style="display:none" class="rol-radio">
              <div class="rol-opt rol-active-v"
                   onclick="selectRol('vendedor', this)"
                   style="border:1px solid var(--cf-border);border-radius:var(--cf-radius);padding:.6rem;text-align:center;font-size:.8rem;font-weight:700;cursor:pointer;transition:all .15s;background:rgba(6,182,212,.15);border-color:var(--cf-info);color:var(--cf-info)">
                <i class="bi bi-person" style="display:block;font-size:1.2rem;margin-bottom:.2rem"></i>
                Vendedor
              </div>
            </label>
            <label style="cursor:pointer">
              <input type="radio" name="rol" value="admin" style="display:none" class="rol-radio">
              <div class="rol-opt"
                   onclick="selectRol('admin', this)"
                   style="border:1px solid var(--cf-border);border-radius:var(--cf-radius);padding:.6rem;text-align:center;font-size:.8rem;font-weight:700;cursor:pointer;transition:all .15s">
                <i class="bi bi-shield-check" style="display:block;font-size:1.2rem;margin-bottom:.2rem"></i>
                Admin
              </div>
            </label>
          </div>
        </div>

        <div class="cf-form-group" id="grupo-activo" style="display:none">
          <label class="cf-label">Estado</label>
          <select name="activo" id="u_activo" class="cf-select">
            <option value="1">Activo</option>
            <option value="0">Inactivo</option>
          </select>
        </div>

        <button type="submit" class="cf-btn cf-btn-primary w-100" id="btn-submit-user"
                style="justify-content:center">
          <i class="bi bi-check-lg"></i> Crear usuario
        </button>

      </form>
    </div><!-- formulario -->

  </div><!-- grid -->
</div>

<?php
$extraJs = <<<'JS'
<script>
function selectRol(rol, el) {
  document.querySelectorAll('.rol-opt').forEach(e => {
    e.style.background = ''; e.style.borderColor = 'var(--cf-border)'; e.style.color = '';
    e.closest('label').querySelector('input').checked = false;
  });
  el.style.background   = rol === 'admin' ? 'rgba(245,158,11,.15)' : 'rgba(6,182,212,.15)';
  el.style.borderColor  = rol === 'admin' ? 'var(--cf-warning)' : 'var(--cf-info)';
  el.style.color        = rol === 'admin' ? 'var(--cf-warning)' : 'var(--cf-info)';
  el.closest('label').querySelector('input').checked = true;
}

function editarUsuario(u) {
  document.getElementById('u_id').value     = u.id;
  document.getElementById('u_nombre').value = u.nombre;
  document.getElementById('u_correo').value = u.correo;
  document.getElementById('u_password').value = '';
  document.getElementById('u_activo').value  = u.activo;
  document.getElementById('grupo-activo').style.display = 'block';
  document.getElementById('lbl-pass-hint').style.display = 'inline';
  document.getElementById('btn-reset-form').style.display = 'inline-flex';
  document.getElementById('btn-submit-user').innerHTML = '<i class="bi bi-check-lg"></i> Guardar cambios';
  document.getElementById('form-user-title').innerHTML =
    '<i class="bi bi-pencil" style="color:var(--cf-primary)"></i> Editar usuario';

  // Marcar rol
  document.querySelectorAll('.rol-radio').forEach(r => {
    r.checked = r.value === u.rol;
    if (r.checked) selectRol(u.rol, r.closest('label').querySelector('.rol-opt'));
  });

  document.getElementById('u_nombre').scrollIntoView({ behavior: 'smooth', block: 'center' });
}

function resetForm() {
  document.getElementById('form-usuario').reset();
  document.getElementById('u_id').value = '0';
  document.getElementById('grupo-activo').style.display = 'none';
  document.getElementById('btn-reset-form').style.display = 'none';
  document.getElementById('btn-submit-user').innerHTML = '<i class="bi bi-check-lg"></i> Crear usuario';
  document.getElementById('form-user-title').innerHTML =
    '<i class="bi bi-person-plus" style="color:var(--cf-success)"></i> Nuevo usuario';
  // Reset rol a vendedor
  document.querySelectorAll('.rol-opt').forEach(e => {
    e.style.background = ''; e.style.borderColor = 'var(--cf-border)'; e.style.color = '';
  });
  document.querySelector('[onclick="selectRol(\'vendedor\', this)"]').click();
}
</script>
JS;
include __DIR__ . '/../partials/footer.php';
?>
