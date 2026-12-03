<?php
require_once __DIR__ . '/includes/init.php';

$destacados = db()->query(
    "SELECT p.*, e.nombre AS equipo,
            (SELECT COALESCE(SUM(stock),0) FROM inventario WHERE producto_id = p.id) AS stock_total
     FROM productos p JOIN equipos e ON e.id = p.equipo_id
     WHERE p.activo = 1 AND p.destacado = 1
     ORDER BY p.creado_en DESC LIMIT 8"
)->fetchAll();

$titulo = 'Inicio';
$seccion = 'inicio';
require __DIR__ . '/includes/header.php';
?>
<section class="hero">
  <div class="container hero-inner">
    <div class="hero-text">
      <p class="eyebrow">Temporada 25/26 · Mundial 2026</p>
      <h1>Viste la pasión de tu equipo</h1>
      <p class="lead">Playeras de los clubes y selecciones más grandes del mundo, en versión réplica y retro. Envío a todo México por <?= money(COSTO_ENVIO) ?>.</p>
      <div class="hero-actions">
        <a href="<?= url('catalogo.php') ?>" class="btn btn-accent btn-lg">Ver catálogo</a>
        <a href="<?= url('catalogo.php?version=retro') ?>" class="btn btn-outline-light btn-lg">Colección retro</a>
      </div>
    </div>
    <div class="hero-art" aria-hidden="true">
      <img src="<?= url('assets/img/productos/playera-seleccion-mexico-local-2026.svg') ?>" alt="">
    </div>
  </div>
</section>

<section class="container section">
  <h2 class="section-title">Compra por categoría</h2>
  <div class="category-grid">
    <a class="category-card" href="<?= url('catalogo.php?tipo=club') ?>">
      <span class="category-name">Clubes</span><span class="category-sub">Europa y Liga MX</span></a>
    <a class="category-card alt" href="<?= url('catalogo.php?tipo=seleccion') ?>">
      <span class="category-name">Selecciones</span><span class="category-sub">Rumbo al Mundial 2026</span></a>
    <a class="category-card dark" href="<?= url('catalogo.php?version=retro') ?>">
      <span class="category-name">Retro</span><span class="category-sub">Clásicos que no pasan de moda</span></a>
  </div>
</section>

<section class="container section">
  <div class="section-head">
    <h2 class="section-title">Destacadas</h2>
    <a href="<?= url('catalogo.php') ?>" class="link-more">Ver todas →</a>
  </div>
  <div class="product-grid">
    <?php foreach ($destacados as $p) echo product_card($p); ?>
  </div>
</section>

<section class="benefits">
  <div class="container benefits-grid">
    <div class="benefit"><strong>Envío fijo <?= money(COSTO_ENVIO) ?></strong><span>A cualquier parte de México, de 3 a 7 días hábiles.</span></div>
    <div class="benefit"><strong>Tallas S a XL</strong><span>Consulta la guía de tallas en cada producto.</span></div>
    <div class="benefit"><strong>Cambios en 15 días</strong><span>Si la talla no te quedó, te la cambiamos.</span></div>
  </div>
</section>
<?php require __DIR__ . '/includes/footer.php'; ?>
