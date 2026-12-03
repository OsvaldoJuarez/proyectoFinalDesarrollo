<?php
require_once __DIR__ . '/../includes/init.php';
require_admin();

$desde = preg_match('/^\d{4}-\d{2}-\d{2}$/', $_GET['desde'] ?? '') ? $_GET['desde'] : date('Y-m-d', strtotime('-6 months'));
$hasta = preg_match('/^\d{4}-\d{2}-\d{2}$/', $_GET['hasta'] ?? '') ? $_GET['hasta'] : date('Y-m-d');
$rango = [$desde . ' 00:00:00', $hasta . ' 23:59:59'];
$pdo = db();
$base = "FROM pedidos p WHERE p.estatus <> 'cancelado' AND p.fecha BETWEEN ? AND ?";

$res = $pdo->prepare("SELECT COUNT(*) AS pedidos, COALESCE(SUM(total),0) AS ventas, COALESCE(AVG(total),0) AS ticket $base");
$res->execute($rango);
$res = $res->fetch();

$porMes = $pdo->prepare("SELECT DATE_FORMAT(fecha,'%Y-%m') AS mes, COUNT(*) AS pedidos, SUM(total) AS ventas $base GROUP BY mes ORDER BY mes");
$porMes->execute($rango);
$porMes = $porMes->fetchAll();
$maxMes = max(array_column($porMes, 'ventas') ?: [1]);

$top = $pdo->prepare("SELECT d.nombre_producto, SUM(d.cantidad) AS piezas, SUM(d.cantidad*d.precio_unitario) AS importe
                      FROM pedido_detalle d JOIN pedidos p ON p.id = d.pedido_id
                      WHERE p.estatus <> 'cancelado' AND p.fecha BETWEEN ? AND ?
                      GROUP BY d.nombre_producto ORDER BY piezas DESC, importe DESC LIMIT 5");
$top->execute($rango);
$top = $top->fetchAll();

$porLiga = $pdo->prepare("SELECT l.nombre, SUM(d.cantidad) AS piezas, SUM(d.cantidad*d.precio_unitario) AS importe
                          FROM pedido_detalle d JOIN pedidos p ON p.id = d.pedido_id
                          JOIN productos pr ON pr.id = d.producto_id JOIN equipos e ON e.id = pr.equipo_id JOIN ligas l ON l.id = e.liga_id
                          WHERE p.estatus <> 'cancelado' AND p.fecha BETWEEN ? AND ?
                          GROUP BY l.nombre ORDER BY importe DESC");
$porLiga->execute($rango);
$porLiga = $porLiga->fetchAll();

$porTalla = $pdo->prepare("SELECT d.talla, SUM(d.cantidad) AS piezas FROM pedido_detalle d JOIN pedidos p ON p.id = d.pedido_id
                           WHERE p.estatus <> 'cancelado' AND p.fecha BETWEEN ? AND ? GROUP BY d.talla ORDER BY FIELD(d.talla,'S','M','L','XL')");
$porTalla->execute($rango);
$porTalla = $porTalla->fetchAll();

$meses = ['01' => 'Ene', '02' => 'Feb', '03' => 'Mar', '04' => 'Abr', '05' => 'May', '06' => 'Jun',
          '07' => 'Jul', '08' => 'Ago', '09' => 'Sep', '10' => 'Oct', '11' => 'Nov', '12' => 'Dic'];

$titulo = 'Reportes de ventas';
$seccion = 'reportes';
$esAdmin = true;
require __DIR__ . '/../includes/header.php';
?>
<section class="container section">
  <h1 class="page-title">Reporte de ventas</h1>
  <form method="get" class="card report-filter">
    <div class="field"><label for="desde">Desde</label><input type="date" id="desde" name="desde" value="<?= e($desde) ?>"></div>
    <div class="field"><label for="hasta">Hasta</label><input type="date" id="hasta" name="hasta" value="<?= e($hasta) ?>"></div>
    <button class="btn btn-primary">Generar</button>
    <button class="btn btn-ghost" type="button" onclick="window.print()">Imprimir</button>
  </form>

  <div class="kpi-grid">
    <div class="kpi"><span class="kpi-label">Ventas</span><span class="kpi-value"><?= money($res['ventas']) ?></span></div>
    <div class="kpi"><span class="kpi-label">Pedidos</span><span class="kpi-value"><?= (int) $res['pedidos'] ?></span></div>
    <div class="kpi"><span class="kpi-label">Ticket promedio</span><span class="kpi-value"><?= money($res['ticket']) ?></span></div>
  </div>

  <div class="two-col">
    <div class="card">
      <h2 class="card-title">Ventas por mes</h2>
      <?php if (!$porMes): ?><p class="muted">Sin ventas en el periodo.</p><?php endif; ?>
      <ul class="bar-chart">
        <?php foreach ($porMes as $m): [$y, $mm] = explode('-', $m['mes']); ?>
          <li><span class="bar-label"><?= $meses[$mm] . ' ' . substr($y, 2) ?></span>
            <span class="bar"><span style="width: <?= round($m['ventas'] / $maxMes * 100) ?>%"></span></span>
            <span class="bar-value"><?= money($m['ventas']) ?></span></li>
        <?php endforeach; ?>
      </ul>
    </div>
    <div class="card">
      <h2 class="card-title">Top 5 playeras</h2>
      <div class="table-wrap"><table class="table">
        <thead><tr><th>Producto</th><th>Piezas</th><th>Importe</th></tr></thead>
        <tbody><?php foreach ($top as $t): ?>
          <tr><td><?= e($t['nombre_producto']) ?></td><td><?= (int) $t['piezas'] ?></td><td><?= money($t['importe']) ?></td></tr>
        <?php endforeach; ?></tbody></table></div>
    </div>
    <div class="card">
      <h2 class="card-title">Ventas por liga</h2>
      <div class="table-wrap"><table class="table">
        <thead><tr><th>Liga</th><th>Piezas</th><th>Importe</th></tr></thead>
        <tbody><?php foreach ($porLiga as $l): ?>
          <tr><td><?= e($l['nombre']) ?></td><td><?= (int) $l['piezas'] ?></td><td><?= money($l['importe']) ?></td></tr>
        <?php endforeach; ?></tbody></table></div>
    </div>
    <div class="card">
      <h2 class="card-title">Piezas vendidas por talla</h2>
      <div class="table-wrap"><table class="table">
        <thead><tr><th>Talla</th><th>Piezas</th></tr></thead>
        <tbody><?php foreach ($porTalla as $t): ?>
          <tr><td><?= e($t['talla']) ?></td><td><?= (int) $t['piezas'] ?></td></tr>
        <?php endforeach; ?></tbody></table></div>
    </div>
  </div>
</section>
<?php require __DIR__ . '/../includes/footer.php'; ?>
