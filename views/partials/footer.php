<?php
echo "<!-- FOOTER CARGADO -->";
?>
  </div><!-- .cf-content -->
</main><!-- .cf-main -->
</div><!-- .cf-wrapper -->

<!-- Chart.js -->
<script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.3/dist/chart.umd.min.js"></script>
<!-- App JS -->
<script src="<?= APP_URL ?>/assets/js/app.js"></script>

<script>
// Reloj en topbar
(function() {
  const el = document.getElementById('cf-clock');
  if (!el) return;
  function tick() {
    const now = new Date();
    el.innerHTML = '<i class="bi bi-clock"></i> ' +
      now.toLocaleTimeString('es-MX', {hour:'2-digit', minute:'2-digit', second:'2-digit'});
  }
  tick();
  setInterval(tick, 1000);
})();

// Toggle sidebar en móvil
document.addEventListener('DOMContentLoaded', () => {
  const toggle = document.getElementById('cf-sidebar-toggle');
  if (toggle && window.innerWidth <= 900) {
    toggle.style.display = 'flex';
  }
  window.addEventListener('resize', () => {
    if (toggle) toggle.style.display = window.innerWidth <= 900 ? 'flex' : 'none';
  });
});
</script>

<?php if (isset($extraJs)): ?>
  <?= $extraJs ?>
<?php endif; ?>

</body>
</html>
