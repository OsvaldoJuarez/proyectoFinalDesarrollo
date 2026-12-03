</main>
<footer class="site-footer">
  <div class="container footer-grid">
    <div>
      <p class="footer-brand">Wispy's <strong>Jerseys</strong></p>
      <p><?= e(SLOGAN) ?>.</p>
      <p class="muted">Tienda en línea con sede en Puebla, Pue. Envíos a todo México.</p>
    </div>
    <div>
      <h2 class="footer-title">Tienda</h2>
      <ul>
        <li><a href="<?= url('catalogo.php?tipo=club') ?>">Clubes</a></li>
        <li><a href="<?= url('catalogo.php?tipo=seleccion') ?>">Selecciones</a></li>
        <li><a href="<?= url('catalogo.php?version=retro') ?>">Retro</a></li>
      </ul>
    </div>
    <div>
      <h2 class="footer-title">Ayuda</h2>
      <ul>
        <li><a href="<?= url('nosotros.php#envios') ?>">Envíos</a></li>
        <li><a href="<?= url('nosotros.php#cambios') ?>">Cambios y devoluciones</a></li>
        <li><a href="<?= url('nosotros.php#contacto') ?>">Contacto</a></li>
      </ul>
    </div>
  </div>
  <p class="container copyright">&copy; <?= date('Y') ?> Wispy's Jerseys. Proyecto académico &middot; pagos simulados.</p>
</footer>
<div id="toast" class="toast" role="status" aria-live="polite"></div>
<script src="<?= url('assets/js/app.js') ?>"></script>
</body>
</html>
