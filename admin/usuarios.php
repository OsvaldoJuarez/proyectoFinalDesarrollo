<?php
require_once __DIR__ . '/../includes/init.php';
require_admin();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    check_csrf();
    $id = (int) ($_POST['id'] ?? 0);
    if ($id === current_user()['id']) {
        flash('error', 'No puedes modificar tu propia cuenta desde aquí.');
    } elseif (($_POST['accion'] ?? '') === 'toggle') {
        db()->prepare('UPDATE usuarios SET activo = 1 - activo WHERE id = ?')->execute([$id]);
        flash('success', 'Estado de la cuenta actualizado.');
    } elseif (($_POST['accion'] ?? '') === 'rol') {
        $rol = ($_POST['rol'] ?? '') === 'admin' ? 'admin' : 'cliente';
        db()->prepare('UPDATE usuarios SET rol = ? WHERE id = ?')->execute([$rol, $id]);
        flash('success', 'Rol actualizado.');
    }
    redirect('admin/usuarios.php');
}

$usuarios = db()->query('SELECT u.*, (SELECT COUNT(*) FROM pedidos WHERE usuario_id = u.id) AS pedidos FROM usuarios u ORDER BY u.id')->fetchAll();

$titulo = 'Usuarios';
$seccion = 'usuarios';
$esAdmin = true;
require __DIR__ . '/../includes/header.php';
?>
<section class="container section">
  <h1 class="page-title">Usuarios</h1>
  <div class="table-wrap"><table class="table table-responsive">
    <thead><tr><th>Nombre</th><th>Correo</th><th>Rol</th><th>Pedidos</th><th>Estado</th><th>Acciones</th></tr></thead>
    <tbody>
    <?php foreach ($usuarios as $u): $yo = $u['id'] == current_user()['id']; ?>
      <tr class="<?= $u['activo'] ? '' : 'row-off' ?>">
        <td data-label="Nombre"><?= e($u['nombre']) ?><?= $yo ? ' <span class="muted">(tú)</span>' : '' ?></td>
        <td data-label="Correo"><?= e($u['email']) ?></td>
        <td data-label="Rol">
          <?php if ($yo): ?>Administrador<?php else: ?>
          <form method="post" class="inline-form"><?= csrf_field() ?><input type="hidden" name="id" value="<?= $u['id'] ?>"><input type="hidden" name="accion" value="rol">
            <label class="sr-only" for="rol-<?= $u['id'] ?>">Rol</label>
            <select id="rol-<?= $u['id'] ?>" name="rol" data-autosubmit>
              <option value="cliente" <?= $u['rol'] === 'cliente' ? 'selected' : '' ?>>Cliente</option>
              <option value="admin" <?= $u['rol'] === 'admin' ? 'selected' : '' ?>>Administrador</option>
            </select></form><?php endif; ?>
        </td>
        <td data-label="Pedidos"><?= (int) $u['pedidos'] ?></td>
        <td data-label="Estado"><?= $u['activo'] ? '<span class="badge badge-entregado">Activa</span>' : '<span class="badge badge-cancelado">Desactivada</span>' ?></td>
        <td data-label="Acciones"><?php if (!$yo): ?>
          <form method="post" data-confirm="¿<?= $u['activo'] ? 'Desactivar' : 'Activar' ?> la cuenta de <?= e($u['nombre']) ?>?"><?= csrf_field() ?>
            <input type="hidden" name="id" value="<?= $u['id'] ?>"><input type="hidden" name="accion" value="toggle">
            <button class="btn btn-sm <?= $u['activo'] ? 'btn-danger-outline' : 'btn-ghost' ?>"><?= $u['activo'] ? 'Desactivar' : 'Activar' ?></button></form>
        <?php endif; ?></td>
      </tr>
    <?php endforeach; ?>
    </tbody>
  </table></div>
</section>
<?php require __DIR__ . '/../includes/footer.php'; ?>
