<?php
require_once __DIR__ . '/includes/init.php';
require_login();

$st = db()->prepare('SELECT p.*, (SELECT SUM(cantidad) FROM pedido_detalle WHERE pedido_id = p.id) AS piezas
                     FROM pedidos p WHERE usuario_id = ? ORDER BY fecha DESC');
$st->execute([current_user()['id']]);
$pedidos = $st->fetchAll();

$titulo = 'Mis pedidos';
$seccion = 'pedidos';
require __DIR__ . '/includes/header.php';
?>
<section class="container section">
  <h1 class="page-title">Mis pedidos</h1>
  <?php if (!$pedidos): ?>
    <div class="empty-state"><p>Aún no tienes pedidos.</p>
      <a class="btn btn-primary" href="<?= url('catalogo.php') ?>">Ir al catálogo</a></div>
  <?php else: ?>
    <div class="order-list">
      <?php foreach ($pedidos as $p): ?>
        <a class="order-card card" href="<?= url('pedido.php?id=' . $p['id']) ?>">
          <div class="order-head"><strong>Pedido #<?= $p['id'] ?></strong><?= etiqueta_estatus($p['estatus']) ?></div>
          <p class="muted small"><?= fecha_corta($p['fecha']) ?> · <?= (int) $p['piezas'] ?> pieza(s)</p>
          <p class="order-total"><?= money($p['total']) ?> MXN</p>
        </a>
      <?php endforeach; ?>
    </div>
  <?php endif; ?>
</section>
<?php require __DIR__ . '/includes/footer.php'; ?>
