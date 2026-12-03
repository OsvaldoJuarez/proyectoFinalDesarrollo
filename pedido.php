<?php
require_once __DIR__ . '/includes/init.php';
require_once __DIR__ . '/includes/pedidos_lib.php';
require_login();

$id = (int) ($_GET['id'] ?? 0);
$pedido = obtener_pedido($id);
// Un cliente solo puede ver sus propios pedidos
if (!$pedido || ($pedido['usuario_id'] != current_user()['id'] && !is_admin())) {
    flash('error', 'Pedido no encontrado.');
    redirect('pedidos.php');
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['accion'] ?? '') === 'cancelar') {
    check_csrf();
    if ($pedido['estatus'] !== 'pagado') {
        flash('error', 'Solo puedes cancelar pedidos que aún no se han enviado.');
    } else {
        cambiar_estatus($id, 'cancelado');
        flash('success', "El pedido #$id fue cancelado. El reembolso simulado se aplicará a tu método de pago.");
    }
    redirect('pedido.php?id=' . $id);
}

$detalle = detalle_pedido($id);
$titulo = 'Pedido #' . $id;
$seccion = 'pedidos';
require __DIR__ . '/includes/header.php';
?>
<section class="container section">
  <a href="<?= url('pedidos.php') ?>" class="link-back">← Mis pedidos</a>
  <div class="order-head"><h1 class="page-title">Pedido #<?= $id ?></h1><?= etiqueta_estatus($pedido['estatus']) ?></div>
  <?php require __DIR__ . '/includes/pedido_detalle.php'; ?>

  <?php if ($pedido['estatus'] === 'pagado' && $pedido['usuario_id'] == current_user()['id']): ?>
    <form method="post" data-confirm="¿Seguro que quieres cancelar el pedido #<?= $id ?>?">
      <?= csrf_field() ?>
      <input type="hidden" name="accion" value="cancelar">
      <button class="btn btn-danger-outline">Cancelar pedido</button>
    </form>
  <?php endif; ?>
</section>
<?php require __DIR__ . '/includes/footer.php'; ?>
