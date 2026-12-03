<?php
require_once __DIR__ . '/includes/init.php';
require_login();

$items = cart_items(current_user()['id']);
$tot = cart_totals($items);

$titulo = 'Carrito';
$seccion = 'carrito';
require __DIR__ . '/includes/header.php';
?>
<section class="container section">
  <h1 class="page-title">Tu carrito</h1>

  <div class="empty-state <?= $items ? 'hidden' : '' ?>" id="carrito-vacio">
    <p>Tu carrito está vacío.</p>
    <a class="btn btn-primary" href="<?= url('catalogo.php') ?>">Explorar playeras</a>
  </div>

  <?php if ($items): ?>
  <div class="cart-layout" id="carrito">
    <ul class="cart-list">
      <?php foreach ($items as $it):
          $limite = min((int) $it['stock'], MAX_POR_PRODUCTO); ?>
        <li class="cart-item" data-item="<?= $it['id'] ?>">
          <img src="<?= url($it['imagen']) ?>" alt="" class="cart-thumb">
          <div class="cart-info">
            <a href="<?= url('producto.php?id=' . $it['producto_id']) ?>" class="cart-name"><?= e($it['nombre']) ?></a>
            <p class="muted small">Talla <?= e($it['talla']) ?> · <?= money($it['precio']) ?> c/u</p>
            <?php if ($it['cantidad'] > $it['stock']): ?>
              <p class="text-error small">Solo quedan <?= (int) $it['stock'] ?> pieza(s) de esta talla. Ajusta la cantidad.</p>
            <?php endif; ?>
            <form class="cart-qty-form" method="post" action="<?= url('api/carrito.php') ?>">
              <?= csrf_field() ?>
              <input type="hidden" name="accion" value="actualizar">
              <input type="hidden" name="item_id" value="<?= $it['id'] ?>">
              <label class="sr-only" for="cant-<?= $it['id'] ?>">Cantidad</label>
              <input class="input-qty" type="number" id="cant-<?= $it['id'] ?>" name="cantidad"
                     value="<?= (int) $it['cantidad'] ?>" min="1" max="<?= max(1, $limite) ?>">
              <noscript><button class="btn btn-sm btn-ghost">Actualizar</button></noscript>
            </form>
          </div>
          <div class="cart-right">
            <p class="cart-line" data-line="<?= $it['id'] ?>"><?= money($it['precio'] * $it['cantidad']) ?></p>
            <form method="post" action="<?= url('api/carrito.php') ?>" class="cart-remove-form" data-confirm="¿Quitar esta playera del carrito?">
              <?= csrf_field() ?>
              <input type="hidden" name="accion" value="eliminar">
              <input type="hidden" name="item_id" value="<?= $it['id'] ?>">
              <button class="link-danger" type="submit">Quitar</button>
            </form>
          </div>
        </li>
      <?php endforeach; ?>
    </ul>

    <aside class="summary card">
      <h2 class="summary-title">Resumen</h2>
      <dl class="summary-list">
        <div><dt>Subtotal</dt><dd id="sum-subtotal"><?= money($tot['subtotal']) ?></dd></div>
        <div><dt>Envío (tarifa fija)</dt><dd id="sum-envio"><?= money($tot['envio']) ?></dd></div>
        <div class="summary-total"><dt>Total</dt><dd id="sum-total"><?= money($tot['total']) ?> MXN</dd></div>
      </dl>
      <a href="<?= url('checkout.php') ?>" class="btn btn-primary btn-lg btn-block">Continuar al pago</a>
      <a href="<?= url('catalogo.php') ?>" class="btn btn-ghost btn-block">Seguir comprando</a>
    </aside>
  </div>
  <?php endif; ?>
</section>
<?php require __DIR__ . '/includes/footer.php'; ?>
