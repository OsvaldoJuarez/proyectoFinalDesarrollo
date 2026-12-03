<?php
require_once __DIR__ . '/includes/init.php';
require_login();

$uid = current_user()['id'];
$errores = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    check_csrf();
    if (($_POST['accion'] ?? '') === 'datos') {
        $nombre = trim($_POST['nombre'] ?? '');
        $tel = trim($_POST['telefono'] ?? '');
        if (mb_strlen($nombre) < 3) $errores['nombre'] = 'Escribe tu nombre completo.';
        if ($tel !== '' && !preg_match('/^\d{10}$/', $tel)) $errores['telefono'] = 'Escribe 10 dígitos.';
        if (!$errores) {
            db()->prepare('UPDATE usuarios SET nombre = ?, telefono = ? WHERE id = ?')->execute([$nombre, $tel ?: null, $uid]);
            $_SESSION['usuario']['nombre'] = $nombre;
            flash('success', 'Datos actualizados.');
            redirect('perfil.php');
        }
    } elseif (($_POST['accion'] ?? '') === 'password') {
        $st = db()->prepare('SELECT password_hash FROM usuarios WHERE id = ?');
        $st->execute([$uid]);
        $nueva = $_POST['nueva'] ?? '';
        if (!password_verify($_POST['actual'] ?? '', $st->fetchColumn())) {
            $errores['actual'] = 'La contraseña actual no es correcta.';
        } elseif (strlen($nueva) < 8 || !preg_match('/[A-Z]/', $nueva) || !preg_match('/\d/', $nueva)) {
            $errores['nueva'] = 'Mínimo 8 caracteres, con una mayúscula y un número.';
        } elseif ($nueva !== ($_POST['nueva2'] ?? '')) {
            $errores['nueva2'] = 'Las contraseñas no coinciden.';
        } else {
            db()->prepare('UPDATE usuarios SET password_hash = ? WHERE id = ?')->execute([password_hash($nueva, PASSWORD_DEFAULT), $uid]);
            flash('success', 'Contraseña actualizada.');
            redirect('perfil.php');
        }
    }
}

$st = db()->prepare('SELECT * FROM usuarios WHERE id = ?');
$st->execute([$uid]);
$u = $st->fetch();

function perr(array $errores, string $c): string
{
    return isset($errores[$c]) ? '<p class="field-error">' . e($errores[$c]) . '</p>' : '';
}

$titulo = 'Mi perfil';
$seccion = 'perfil';
require __DIR__ . '/includes/header.php';
?>
<section class="container section">
  <h1 class="page-title">Mi perfil</h1>
  <div class="two-col">
    <form method="post" class="card form-card" data-validate novalidate>
      <?= csrf_field() ?>
      <input type="hidden" name="accion" value="datos">
      <h2 class="card-title">Datos personales</h2>
      <div class="field"><label for="email">Correo</label>
        <input id="email" value="<?= e($u['email']) ?>" disabled></div>
      <div class="field"><label for="nombre">Nombre completo</label>
        <input id="nombre" name="nombre" required minlength="3" value="<?= e($u['nombre']) ?>"><?= perr($errores, 'nombre') ?></div>
      <div class="field"><label for="telefono">Teléfono</label>
        <input id="telefono" name="telefono" inputmode="numeric" pattern="\d{10}" data-msg="Escribe 10 dígitos." value="<?= e($u['telefono']) ?>"><?= perr($errores, 'telefono') ?></div>
      <p class="muted small">Cliente desde <?= fecha_corta($u['creado_en']) ?></p>
      <button class="btn btn-primary" type="submit">Guardar cambios</button>
    </form>

    <form method="post" class="card form-card" data-validate novalidate>
      <?= csrf_field() ?>
      <input type="hidden" name="accion" value="password">
      <h2 class="card-title">Cambiar contraseña</h2>
      <div class="field"><label for="actual">Contraseña actual</label>
        <input type="password" id="actual" name="actual" required autocomplete="current-password"><?= perr($errores, 'actual') ?></div>
      <div class="field"><label for="nueva">Nueva contraseña</label>
        <input type="password" id="nueva" name="nueva" required data-strong autocomplete="new-password"><?= perr($errores, 'nueva') ?></div>
      <div class="field"><label for="nueva2">Confirma la nueva contraseña</label>
        <input type="password" id="nueva2" name="nueva2" required data-match="nueva" autocomplete="new-password"><?= perr($errores, 'nueva2') ?></div>
      <button class="btn btn-primary" type="submit">Actualizar contraseña</button>
    </form>
  </div>
</section>
<?php require __DIR__ . '/includes/footer.php'; ?>
