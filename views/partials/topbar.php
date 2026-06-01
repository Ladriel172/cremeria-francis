<?php
// /views/partials/topbar.php
$topTitle = $topTitle ?? ($title ?? APP_NAME);
?>
  <!-- Topbar -->
  <header class="cf-topbar">
    <div class="d-flex align-center gap-1">
      <button id="cf-sidebar-toggle"
              class="cf-btn cf-btn-outline cf-btn-sm"
              style="display:none;padding:.4rem .6rem"
              aria-label="Menú">
        <i class="bi bi-list" style="font-size:1.2rem"></i>
      </button>
      <span class="cf-topbar-title"><?= htmlspecialchars($topTitle) ?></span>
    </div>
    <div class="cf-topbar-right">
      <span style="font-size:.82rem;color:var(--cf-text-muted)">
        <i class="bi bi-calendar3"></i>
        <?= date('d/m/Y') ?>
      </span>
      <span style="font-size:.82rem;color:var(--cf-text-muted)" id="cf-clock"></span>
    </div>
  </header>

  <!-- Flash message -->
  <?php
  $flash = get_flash();
  if ($flash):
    $icon = match($flash['type']) {
      'success' => 'check-circle',
      'danger'  => 'x-circle',
      'warning' => 'exclamation-triangle',
      default   => 'info-circle',
    };
  ?>
  <div class="cf-alert cf-alert-<?= $flash['type'] ?> cf-fade-in" data-auto-close
       style="margin:1rem 1.75rem 0;border-radius:var(--cf-radius)">
    <i class="bi bi-<?= $icon ?>"></i>
    <?= htmlspecialchars($flash['msg']) ?>
  </div>
  <?php endif; ?>

<?php // /views/partials/footer.php ?>
