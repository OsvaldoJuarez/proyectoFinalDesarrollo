<?php
require_once __DIR__ . '/../includes/init.php';
require_admin();

$pdo = db();
$mesIni = date('Y-m-01');
$kpi = [
    'ventas_mes'  => $pdo->query("SELECT COALESCE(SUM(total),0) FROM pedidos WHERE estatus <> 'cancelado' AND fecha >= '$mesIni'")->fetchColumn(),
    'pedidos_mes' => $pdo->query("SELECT COUNT(*) FROM pedidos WHERE estatus <> 'cancelado' AND fecha >= '$mesIni'")->fetchColumn(),
    'por_enviar'  => $pdo->query("SELECT COUNT(*) FROM pedidos WHERE estatus = 'pagado'")->fetchColumn(),
    'clientes'    => $pdo->query("SELECT COUNT(*) FROM usuarios WHERE rol = 'cliente'")->fetchColumn(),
];
$ultimos = $pdo->query('SELECT p.id, p.fecha, p.total, p.estatus, u.nombre FROM pedidos p JOIN usuarios u ON u.id = p.usuario_id ORDER BY p.fecha DESC LIMIT 5')->fetchAll();
$bajo = $pdo->prepare('SELECT p.id, p.nombre, i.talla, i.stock FROM inventario i JOIN productos p ON p.id = i.producto_id
                       WHERE p.activo = 1 AND i.stock <= ? ORDER BY i.stock, p.nombre LIMIT 10');
$bajo->execute([STOCK_BAJO]);
$bajo = $bajo->fetchAll();

$titulo = 'Panel de administración';
$seccion = 'dashboard';
$esAdmin = true;
require __DIR__ . '/../includes/header.php';
?>
<section class="container section">
  <h1 class="page-title">Resumen</h1>
  <div class="kpi-grid">
    <div class="kpi"><span class="kpi-label">Ventas del mes</span><span class="kpi-value"><?= money($kpi['ventas_mes']) ?></span></div>
    <div class="kpi"><span class="kpi-label">Pedidos del mes</span><span class="kpi-value"><?= (int) $kpi['pedidos_mes'] ?></span></div>
    <div class="kpi kpi-alert"><span class="kpi-label">Por enviar</span><span class="kpi-value"><?= (int) $kpi['por_enviar'] ?></span></div>
    <div class="kpi"><span class="kpi-label">Clientes</span><span class="kpi-value"><?= (int) $kpi['clientes'] ?></span></div>
  </div>

  <div class="two-col">
    <div class="card">
      <div class="section-head"><h2 class="card-title">Últimos pedidos</h2><a class="link-more" href="<?= url('admin/pedidos.php') ?>">Ver todos →</a></div>
      <div class="table-wrap"><table class="table">
        <thead><tr><th>#</th><th>Cliente</th><th>Total</th><th>Estatus</th></tr></thead>
        <tbody>
        <?php foreach ($ultimos as $p): ?>
          <tr><td><a href="<?= url('admin/pedido.php?id=' . $p['id']) ?>"><?= $p['id'] ?></a></td>
            <td><?= e($p['nombre']) ?></td><td><?= money($p['total']) ?></td><td><?= etiqueta_estatus($p['estatus']) ?></td></tr>
        <?php endforeach; ?>
        </tbody></table></div>
    </div>
    <div class="card">
      <h2 class="card-title">Existencias bajas (≤ <?= STOCK_BAJO ?>)</h2>
      <?php if (!$bajo): ?><p class="muted">Todo el inventario está en niveles sanos.</p><?php else: ?>
      <div class="table-wrap"><table class="table">
        <thead><tr><th>Producto</th><th>Talla</th><th>Stock</th></tr></thead>
        <tbody>
        <?php foreach ($bajo as $b): ?>
          <tr><td><a href="<?= url('admin/producto_form.php?id=' . $b['id']) ?>"><?= e($b['nombre']) ?></a></td>
            <td><?= e($b['talla']) ?></td><td class="<?= $b['stock'] == 0 ? 'text-error' : '' ?>"><?= (int) $b['stock'] ?></td></tr>
        <?php endforeach; ?>
        </tbody></table></div>
      <?php endif; ?>
    </div>
  </div>
</section>
<?php require __DIR__ . '/../includes/footer.php'; ?>
