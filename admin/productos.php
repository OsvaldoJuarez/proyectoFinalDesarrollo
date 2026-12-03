<?php
require_once __DIR__ . '/../includes/init.php';
require_admin();

// Activar / desactivar (baja lógica para no romper el historial de pedidos)
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    check_csrf();
    $id = (int) ($_POST['id'] ?? 0);
    if (($_POST['accion'] ?? '') === 'toggle') {
        db()->prepare('UPDATE productos SET activo = 1 - activo WHERE id = ?')->execute([$id]);
        flash('success', 'Estado del producto actualizado.');
    } elseif (($_POST['accion'] ?? '') === 'eliminar') {
        $st = db()->prepare('SELECT COUNT(*) FROM pedido_detalle WHERE producto_id = ?');
        $st->execute([$id]);
        if ($st->fetchColumn() > 0) {
            flash('error', 'El producto tiene ventas registradas; solo puede desactivarse.');
        } else {
            db()->prepare('DELETE FROM productos WHERE id = ?')->execute([$id]);
            flash('success', 'Producto eliminado.');
        }
    }
    redirect('admin/productos.php');
}

$q = trim($_GET['q'] ?? '');
$sql = 'SELECT p.*, e.nombre AS equipo, (SELECT COALESCE(SUM(stock),0) FROM inventario WHERE producto_id = p.id) AS stock_total
        FROM productos p JOIN equipos e ON e.id = p.equipo_id';
$params = [];
if ($q !== '') {
    $sql .= ' WHERE p.nombre LIKE ? OR e.nombre LIKE ?';
    $params = ["%$q%", "%$q%"];
}
$st = db()->prepare($sql . ' ORDER BY p.id');
$st->execute($params);
$productos = $st->fetchAll();

$titulo = 'Productos';
$seccion = 'productos';
$esAdmin = true;
require __DIR__ . '/../includes/header.php';
?>
<section class="container section">
  <div class="section-head">
    <h1 class="page-title">Productos</h1>
    <a class="btn btn-primary" href="<?= url('admin/producto_form.php') ?>">+ Nuevo producto</a>
  </div>
  <form class="search-bar" method="get">
    <label for="q" class="sr-only">Buscar</label>
    <input type="search" id="q" name="q" value="<?= e($q) ?>" placeholder="Buscar por nombre o equipo">
    <button class="btn btn-ghost">Buscar</button>
  </form>
  <div class="table-wrap"><table class="table table-responsive">
    <thead><tr><th>Imagen</th><th>Producto</th><th>Versión</th><th>Precio</th><th>Stock</th><th>Estado</th><th>Acciones</th></tr></thead>
    <tbody>
    <?php foreach ($productos as $p): ?>
      <tr class="<?= $p['activo'] ? '' : 'row-off' ?>">
        <td data-label="Imagen"><img src="<?= url($p['imagen']) ?>" alt="" class="thumb-sm"></td>
        <td data-label="Producto"><div><strong><?= e($p['nombre']) ?></strong><br><span class="muted small"><?= e($p['equipo']) ?></span></div></td>
        <td data-label="Versión"><?= etiqueta_version($p['version']) ?></td>
        <td data-label="Precio"><?= money($p['precio']) ?></td>
        <td data-label="Stock" class="<?= $p['stock_total'] <= STOCK_BAJO ? 'text-error' : '' ?>"><?= (int) $p['stock_total'] ?></td>
        <td data-label="Estado"><?= $p['activo'] ? '<span class="badge badge-entregado">Activo</span>' : '<span class="badge badge-cancelado">Inactivo</span>' ?></td>
        <td data-label="Acciones" class="actions">
          <a class="btn btn-sm btn-ghost" href="<?= url('admin/producto_form.php?id=' . $p['id']) ?>">Editar</a>
          <form method="post"><?= csrf_field() ?><input type="hidden" name="id" value="<?= $p['id'] ?>"><input type="hidden" name="accion" value="toggle">
            <button class="btn btn-sm btn-ghost"><?= $p['activo'] ? 'Desactivar' : 'Activar' ?></button></form>
          <form method="post" data-confirm="¿Eliminar definitivamente «<?= e($p['nombre']) ?>»?"><?= csrf_field() ?><input type="hidden" name="id" value="<?= $p['id'] ?>"><input type="hidden" name="accion" value="eliminar">
            <button class="btn btn-sm btn-danger-outline">Eliminar</button></form>
        </td>
      </tr>
    <?php endforeach; ?>
    </tbody>
  </table></div>
</section>
<?php require __DIR__ . '/../includes/footer.php'; ?>
