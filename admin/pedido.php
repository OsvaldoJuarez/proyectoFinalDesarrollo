<?php
require_once __DIR__ . '/../includes/init.php';
require_once __DIR__ . '/../includes/pedidos_lib.php';
require_admin();

$id = (int) ($_GET['id'] ?? 0);
$pedido = obtener_pedido($id);
if (!$pedido) {
    flash('error', 'Pedido no encontrado.');
    redirect('admin/pedidos.php');
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    check_csrf();
    $nuevo = $_POST['estatus'] ?? '';
    if (cambiar_estatus($id, $nuevo)) {
        flash('success', "Pedido #$id actualizado a «$nuevo».");
    } else {
        flash('error', 'Ese cambio de estatus no está permitido.');
    }
    redirect('admin/pedido.php?id=' . $id);
}

$detalle = detalle_pedido($id);
$siguientes = estatus_siguientes($pedido['estatus']);

$titulo = 'Pedido #' . $id;
$seccion = 'pedidos';
$esAdmin = true;
require __DIR__ . '/../includes/header.php';
?>
<section class="container section">
  <a href="<?= url('admin/pedidos.php') ?>" class="link-back">← Pedidos</a>
  <div class="order-head"><h1 class="page-title">Pedido #<?= $id ?></h1><?= etiqueta_estatus($pedido['estatus']) ?></div>
  <p class="muted">Cliente: <?= e($pedido['cliente']) ?> (<?= e($pedido['email']) ?>)</p>

  <?php if ($siguientes): ?>
  <form method="post" class="card status-form">
    <?= csrf_field() ?>
    <label for="estatus"><strong>Cambiar estatus</strong></label>
    <select id="estatus" name="estatus">
      <?php foreach ($siguientes as $s): ?><option value="<?= $s ?>"><?= ucfirst($s) ?></option><?php endforeach; ?>
    </select>
    <button class="btn btn-primary" data-confirm-select="estatus">Aplicar</button>
    <p class="muted small">Si cancelas, las piezas regresan automáticamente al inventario.</p>
  </form>
  <?php endif; ?>

  <?php require __DIR__ . '/../includes/pedido_detalle.php'; ?>
</section>
<?php require __DIR__ . '/../includes/footer.php'; ?>
