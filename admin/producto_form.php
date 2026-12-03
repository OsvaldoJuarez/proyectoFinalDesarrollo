<?php
require_once __DIR__ . '/../includes/init.php';
require_admin();

$id = (int) ($_GET['id'] ?? 0);
$pdo = db();
$p = ['equipo_id' => '', 'nombre' => '', 'descripcion' => '', 'temporada' => '2025/26', 'version' => 'replica',
      'precio' => '', 'imagen' => '', 'destacado' => 0, 'activo' => 1];
$stock = array_fill_keys(TALLAS, 0);

if ($id) {
    $st = $pdo->prepare('SELECT * FROM productos WHERE id = ?');
    $st->execute([$id]);
    $p = $st->fetch();
    if (!$p) {
        flash('error', 'Producto no encontrado.');
        redirect('admin/productos.php');
    }
    $st = $pdo->prepare('SELECT talla, stock FROM inventario WHERE producto_id = ?');
    $st->execute([$id]);
    foreach ($st->fetchAll() as $r) $stock[$r['talla']] = (int) $r['stock'];
}

$errores = [];
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    check_csrf();
    $p = array_merge($p, [
        'equipo_id' => (int) ($_POST['equipo_id'] ?? 0),
        'nombre' => trim($_POST['nombre'] ?? ''),
        'descripcion' => trim($_POST['descripcion'] ?? ''),
        'temporada' => trim($_POST['temporada'] ?? ''),
        'version' => ($_POST['version'] ?? '') === 'retro' ? 'retro' : 'replica',
        'precio' => $_POST['precio'] ?? '',
        'destacado' => isset($_POST['destacado']) ? 1 : 0,
        'activo' => isset($_POST['activo']) ? 1 : 0,
    ]);
    foreach (TALLAS as $t) $stock[$t] = max(0, (int) ($_POST['stock'][$t] ?? 0));

    if (!$p['equipo_id']) $errores['equipo_id'] = 'Elige un equipo.';
    if (mb_strlen($p['nombre']) < 5) $errores['nombre'] = 'Escribe un nombre descriptivo.';
    if ($p['descripcion'] === '') $errores['descripcion'] = 'Agrega una descripción.';
    if ($p['temporada'] === '') $errores['temporada'] = 'Indica la temporada.';
    if (!is_numeric($p['precio']) || $p['precio'] <= 0) $errores['precio'] = 'El precio debe ser mayor a 0.';

    // Imagen: obligatoria al crear, opcional al editar
    if (!empty($_FILES['imagen']['name'])) {
        $ext = strtolower(pathinfo($_FILES['imagen']['name'], PATHINFO_EXTENSION));
        if (!in_array($ext, ['jpg', 'jpeg', 'png', 'webp', 'svg'], true)) {
            $errores['imagen'] = 'Formatos permitidos: JPG, PNG, WEBP o SVG.';
        } elseif ($_FILES['imagen']['size'] > 2 * 1024 * 1024) {
            $errores['imagen'] = 'La imagen no debe pesar más de 2 MB.';
        } elseif ($_FILES['imagen']['error'] !== UPLOAD_ERR_OK) {
            $errores['imagen'] = 'No se pudo subir la imagen.';
        } else {
            $nombreArchivo = 'prod-' . date('YmdHis') . '-' . bin2hex(random_bytes(3)) . '.' . $ext;
            move_uploaded_file($_FILES['imagen']['tmp_name'], __DIR__ . '/../assets/img/productos/' . $nombreArchivo);
            $p['imagen'] = 'assets/img/productos/' . $nombreArchivo;
        }
    } elseif (!$p['imagen']) {
        $errores['imagen'] = 'Sube una imagen del producto.';
    }

    if (!$errores) {
        $pdo->beginTransaction();
        $vals = [$p['equipo_id'], $p['nombre'], $p['descripcion'], $p['temporada'], $p['version'], $p['precio'], $p['imagen'], $p['destacado'], $p['activo']];
        if ($id) {
            $pdo->prepare('UPDATE productos SET equipo_id=?, nombre=?, descripcion=?, temporada=?, version=?, precio=?, imagen=?, destacado=?, activo=? WHERE id=?')
                ->execute([...$vals, $id]);
        } else {
            $pdo->prepare('INSERT INTO productos (equipo_id, nombre, descripcion, temporada, version, precio, imagen, destacado, activo) VALUES (?,?,?,?,?,?,?,?,?)')
                ->execute($vals);
            $id = (int) $pdo->lastInsertId();
        }
        $inv = $pdo->prepare('INSERT INTO inventario (producto_id, talla, stock) VALUES (?,?,?) ON DUPLICATE KEY UPDATE stock = VALUES(stock)');
        foreach ($stock as $t => $s) $inv->execute([$id, $t, $s]);
        $pdo->commit();
        flash('success', 'Producto guardado.');
        redirect('admin/productos.php');
    }
}

$equipos = $pdo->query('SELECT e.id, e.nombre, l.nombre AS liga FROM equipos e JOIN ligas l ON l.id = e.liga_id ORDER BY l.id, e.nombre')->fetchAll();
function aerr(array $errores, string $c): string
{
    return isset($errores[$c]) ? '<p class="field-error">' . e($errores[$c]) . '</p>' : '';
}

$titulo = $id ? 'Editar producto' : 'Nuevo producto';
$seccion = 'productos';
$esAdmin = true;
require __DIR__ . '/../includes/header.php';
?>
<section class="container section">
  <a href="<?= url('admin/productos.php') ?>" class="link-back">← Productos</a>
  <h1 class="page-title"><?= $titulo ?></h1>
  <form method="post" enctype="multipart/form-data" class="card form-card form-wide" data-validate novalidate>
    <?= csrf_field() ?>
    <div class="two-col">
      <div>
        <div class="field"><label for="equipo_id">Equipo</label>
          <select id="equipo_id" name="equipo_id" required>
            <option value="">Selecciona…</option>
            <?php $ligaAct = null; foreach ($equipos as $eq):
                if ($eq['liga'] !== $ligaAct) { if ($ligaAct) echo '</optgroup>'; echo '<optgroup label="' . e($eq['liga']) . '">'; $ligaAct = $eq['liga']; } ?>
              <option value="<?= $eq['id'] ?>" <?= (int) $p['equipo_id'] === (int) $eq['id'] ? 'selected' : '' ?>><?= e($eq['nombre']) ?></option>
            <?php endforeach; echo '</optgroup>'; ?>
          </select><?= aerr($errores, 'equipo_id') ?></div>
        <div class="field"><label for="nombre">Nombre</label>
          <input id="nombre" name="nombre" required minlength="5" value="<?= e($p['nombre']) ?>"><?= aerr($errores, 'nombre') ?></div>
        <div class="field"><label for="descripcion">Descripción</label>
          <textarea id="descripcion" name="descripcion" rows="4" required><?= e($p['descripcion']) ?></textarea><?= aerr($errores, 'descripcion') ?></div>
        <div class="field-row">
          <div class="field"><label for="temporada">Temporada</label>
            <input id="temporada" name="temporada" required value="<?= e($p['temporada']) ?>"><?= aerr($errores, 'temporada') ?></div>
          <div class="field"><label for="version">Versión</label>
            <select id="version" name="version">
              <option value="replica" <?= $p['version'] === 'replica' ? 'selected' : '' ?>>Réplica</option>
              <option value="retro" <?= $p['version'] === 'retro' ? 'selected' : '' ?>>Retro</option>
            </select></div>
        </div>
        <div class="field"><label for="precio">Precio (MXN)</label>
          <input type="number" id="precio" name="precio" min="1" step="0.01" required value="<?= e($p['precio']) ?>"><?= aerr($errores, 'precio') ?></div>
      </div>
      <div>
        <div class="field"><label for="imagen">Imagen</label>
          <?php if ($p['imagen']): ?><img src="<?= url($p['imagen']) ?>" alt="" class="img-preview" id="img-preview">
          <?php else: ?><img src="" alt="" class="img-preview hidden" id="img-preview"><?php endif; ?>
          <input type="file" id="imagen" name="imagen" accept=".jpg,.jpeg,.png,.webp,.svg" <?= $p['imagen'] ? '' : 'required' ?>>
          <p class="muted small">JPG, PNG, WEBP o SVG, máximo 2 MB.</p><?= aerr($errores, 'imagen') ?></div>
        <fieldset class="field"><legend>Existencias por talla</legend>
          <div class="stock-grid">
            <?php foreach (TALLAS as $t): ?>
              <label><span><?= $t ?></span><input type="number" min="0" name="stock[<?= $t ?>]" value="<?= (int) $stock[$t] ?>"></label>
            <?php endforeach; ?>
          </div></fieldset>
        <label class="check"><input type="checkbox" name="destacado" <?= $p['destacado'] ? 'checked' : '' ?>> Mostrar en destacadas (inicio)</label>
        <label class="check"><input type="checkbox" name="activo" <?= $p['activo'] ? 'checked' : '' ?>> Visible en la tienda</label>
      </div>
    </div>
    <button class="btn btn-primary btn-lg" type="submit">Guardar producto</button>
  </form>
</section>
<?php require __DIR__ . '/../includes/footer.php'; ?>
