<?php
require_once __DIR__ . '/includes/init.php';

$id = (int) ($_GET['id'] ?? 0);
$st = db()->prepare(
    'SELECT p.*, e.nombre AS equipo, e.tipo, l.nombre AS liga, l.id AS liga_id
     FROM productos p JOIN equipos e ON e.id = p.equipo_id JOIN ligas l ON l.id = e.liga_id
     WHERE p.id = ? AND p.activo = 1'
);
$st->execute([$id]);
$p = $st->fetch();
if (!$p) {
    http_response_code(404);
    $titulo = 'Producto no encontrado';
    require __DIR__ . '/includes/header.php';
    echo '<section class="container section empty-state"><h1>Producto no encontrado</h1>'
        . '<p>La playera que buscas no existe o ya no está disponible.</p>'
        . '<a class="btn btn-primary" href="' . url('catalogo.php') . '">Volver al catálogo</a></section>';
    require __DIR__ . '/includes/footer.php';
    exit;
}

$inv = db()->prepare("SELECT id, talla, stock FROM inventario WHERE producto_id = ? ORDER BY FIELD(talla,'S','M','L','XL')");
$inv->execute([$id]);
$tallas = $inv->fetchAll();

$rel = db()->prepare(
    "SELECT p.*, e.nombre AS equipo FROM productos p JOIN equipos e ON e.id = p.equipo_id
     WHERE e.liga_id = ? AND p.id <> ? AND p.activo = 1 ORDER BY RAND() LIMIT 4"
);
$rel->execute([$p['liga_id'], $id]);
$relacionados = $rel->fetchAll();

$titulo = $p['nombre'];
$seccion = 'catalogo';
require __DIR__ . '/includes/header.php';
?>
<section class="container section">
  <nav class="breadcrumb" aria-label="Ruta">
    <a href="<?= url('catalogo.php') ?>">Catálogo</a> /
    <a href="<?= url('catalogo.php?liga=' . $p['liga_id']) ?>"><?= e($p['liga']) ?></a> /
    <span><?= e($p['equipo']) ?></span>
  </nav>

  <div class="product-detail">
    <div class="detail-img"><img src="<?= url($p['imagen']) ?>" alt="<?= e($p['nombre']) ?>"></div>
    <div class="detail-info">
      <span class="tag tag-<?= e($p['version']) ?> tag-static"><?= etiqueta_version($p['version']) ?></span>
      <h1 class="detail-title"><?= e($p['nombre']) ?></h1>
      <p class="muted"><?= e($p['equipo']) ?> · <?= e($p['liga']) ?> · Temporada <?= e($p['temporada']) ?></p>
      <p class="detail-price"><?= money($p['precio']) ?> <small>MXN</small></p>
      <p><?= e($p['descripcion']) ?></p>

      <form id="form-agregar" class="add-form" method="post" action="<?= url('api/carrito.php') ?>" data-requires-login>
        <?= csrf_field() ?>
        <input type="hidden" name="accion" value="agregar">
        <fieldset>
          <legend>Elige tu talla</legend>
          <div class="size-pills size-pills-lg">
            <?php foreach ($tallas as $t): ?>
              <label class="pill <?= $t['stock'] == 0 ? 'pill-disabled' : '' ?>" title="<?= $t['stock'] == 0 ? 'Agotada' : $t['stock'] . ' disponibles' ?>">
                <input type="radio" name="inventario_id" value="<?= $t['id'] ?>" data-stock="<?= $t['stock'] ?>" <?= $t['stock'] == 0 ? 'disabled' : '' ?> required>
                <span><?= e($t['talla']) ?></span>
              </label>
            <?php endforeach; ?>
          </div>
          <p class="stock-hint muted" id="stock-hint">Selecciona una talla para ver disponibilidad.</p>
        </fieldset>
        <div class="field qty-field">
          <label for="cantidad">Cantidad</label>
          <div class="qty">
            <button type="button" class="qty-btn" data-step="-1" aria-label="Menos">−</button>
            <input type="number" id="cantidad" name="cantidad" value="1" min="1" max="<?= MAX_POR_PRODUCTO ?>" inputmode="numeric">
            <button type="button" class="qty-btn" data-step="1" aria-label="Más">+</button>
          </div>
        </div>
        <button type="submit" class="btn btn-primary btn-lg btn-block">Agregar al carrito</button>
        <?php if (!is_logged()): ?>
          <p class="muted small">Necesitas <a href="<?= url('login.php?next=' . urlencode($_SERVER['REQUEST_URI'])) ?>">iniciar sesión</a> para comprar.</p>
        <?php endif; ?>
      </form>

      <details class="size-guide">
        <summary>Guía de tallas</summary>
        <table class="table table-compact">
          <thead><tr><th>Talla</th><th>Pecho (cm)</th><th>Largo (cm)</th></tr></thead>
          <tbody><tr><td>S</td><td>96</td><td>70</td></tr><tr><td>M</td><td>102</td><td>72</td></tr>
            <tr><td>L</td><td>108</td><td>74</td></tr><tr><td>XL</td><td>114</td><td>76</td></tr></tbody>
        </table>
      </details>
    </div>
  </div>

  <?php if ($relacionados): ?>
  <h2 class="section-title mt">También te puede gustar</h2>
  <div class="product-grid">
    <?php foreach ($relacionados as $r) echo product_card($r); ?>
  </div>
  <?php endif; ?>
</section>
<?php require __DIR__ . '/includes/footer.php'; ?>
