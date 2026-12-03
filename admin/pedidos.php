<?php
require_once __DIR__ . '/../includes/init.php';
require_admin();

$estatus = in_array($_GET['estatus'] ?? '', ['pagado', 'enviado', 'entregado', 'cancelado'], true) ? $_GET['estatus'] : '';
$sql = 'SELECT p.*, u.nombre AS cliente FROM pedidos p JOIN usuarios u ON u.id = p.usuario_id';
$params = [];
if ($estatus) {
    $sql .= ' WHERE p.estatus = ?';
    $params[] = $estatus;
}
$st = db()->prepare($sql . ' ORDER BY p.fecha DESC');
$st->execute($params);
$pedidos = $st->fetchAll();

$titulo = 'Pedidos';
$seccion = 'pedidos';
$esAdmin = true;
require __DIR__ . '/../includes/header.php';
?>
<section class="container section">
  <h1 class="page-title">Pedidos</h1>
  <nav class="chips" aria-label="Filtrar por estatus">
    <?php foreach (['' => 'Todos', 'pagado' => 'Por enviar', 'enviado' => 'Enviados', 'entregado' => 'Entregados', 'cancelado' => 'Cancelados'] as $k => $v): ?>
      <a class="chip <?= $estatus === $k ? 'active' : '' ?>" href="<?= url('admin/pedidos.php' . ($k ? '?estatus=' . $k : '')) ?>"><?= $v ?></a>
    <?php endforeach; ?>
  </nav>
  <div class="table-wrap"><table class="table table-responsive">
    <thead><tr><th>#</th><th>Fecha</th><th>Cliente</th><th>Total</th><th>Pago</th><th>Estatus</th><th></th></tr></thead>
    <tbody>
    <?php foreach ($pedidos as $p): ?>
      <tr>
        <td data-label="#"><?= $p['id'] ?></td>
        <td data-label="Fecha"><?= fecha_corta($p['fecha']) ?></td>
        <td data-label="Cliente"><?= e($p['cliente']) ?></td>
        <td data-label="Total"><?= money($p['total']) ?></td>
        <td data-label="Pago"><?= e(ucfirst($p['metodo_pago'])) ?></td>
        <td data-label="Estatus"><?= etiqueta_estatus($p['estatus']) ?></td>
        <td data-label=""><a class="btn btn-sm btn-ghost" href="<?= url('admin/pedido.php?id=' . $p['id']) ?>">Gestionar</a></td>
      </tr>
    <?php endforeach; ?>
    <?php if (!$pedidos): ?><tr><td colspan="7" class="muted">Sin pedidos con ese estatus.</td></tr><?php endif; ?>
    </tbody>
  </table></div>
</section>
<?php require __DIR__ . '/../includes/footer.php'; ?>
