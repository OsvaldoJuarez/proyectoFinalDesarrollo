<?php
require_once __DIR__ . '/includes/init.php';

if (is_logged()) {
    redirect('index.php');
}
$next = safe_next($_GET['next'] ?? $_POST['next'] ?? '');
$errores = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    check_csrf();
    $nombre = trim($_POST['nombre'] ?? '');
    $email = strtolower(trim($_POST['email'] ?? ''));
    $tel = trim($_POST['telefono'] ?? '');
    $pass = $_POST['password'] ?? '';
    $pass2 = $_POST['password2'] ?? '';

    if (mb_strlen($nombre) < 3) $errores['nombre'] = 'Escribe tu nombre completo.';
    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) $errores['email'] = 'Correo no válido.';
    if ($tel !== '' && !preg_match('/^\d{10}$/', $tel)) $errores['telefono'] = 'Escribe 10 dígitos.';
    if (strlen($pass) < 8 || !preg_match('/[A-Z]/', $pass) || !preg_match('/\d/', $pass)) {
        $errores['password'] = 'Mínimo 8 caracteres, con una mayúscula y un número.';
    }
    if ($pass !== $pass2) $errores['password2'] = 'Las contraseñas no coinciden.';
    if (empty($_POST['terminos'])) $errores['terminos'] = 'Debes aceptar los términos.';

    if (!$errores) {
        $st = db()->prepare('SELECT 1 FROM usuarios WHERE email = ?');
        $st->execute([$email]);
        if ($st->fetch()) {
            $errores['email'] = 'Ya existe una cuenta con ese correo.';
        }
    }
    if (!$errores) {
        db()->prepare('INSERT INTO usuarios (nombre, email, password_hash, telefono, rol) VALUES (?,?,?,?,?)')
            ->execute([$nombre, $email, password_hash($pass, PASSWORD_DEFAULT), $tel ?: null, 'cliente']);
        login($email, $pass);
        flash('success', '¡Tu cuenta fue creada! Ya puedes comprar.');
        if ($next) {
            header('Location: ' . $next);
            exit;
        }
        redirect('catalogo.php');
    }
}

function ferr(array $errores, string $c): string
{
    return isset($errores[$c]) ? '<p class="field-error">' . e($errores[$c]) . '</p>' : '';
}

$titulo = 'Crear cuenta';
$seccion = 'registro';
require __DIR__ . '/includes/header.php';
?>
<section class="container section auth">
  <div class="card form-card auth-card">
    <h1 class="page-title">Crear cuenta</h1>
    <form method="post" data-validate novalidate>
      <?= csrf_field() ?>
      <input type="hidden" name="next" value="<?= e($next) ?>">
      <div class="field"><label for="nombre">Nombre completo</label>
        <input id="nombre" name="nombre" required minlength="3" autocomplete="name" value="<?= old('nombre') ?>"><?= ferr($errores, 'nombre') ?></div>
      <div class="field"><label for="email">Correo electrónico</label>
        <input type="email" id="email" name="email" required autocomplete="email" value="<?= old('email') ?>"><?= ferr($errores, 'email') ?></div>
      <div class="field"><label for="telefono">Teléfono <span class="muted">(opcional)</span></label>
        <input id="telefono" name="telefono" inputmode="numeric" pattern="\d{10}" data-msg="Escribe 10 dígitos." autocomplete="tel" value="<?= old('telefono') ?>"><?= ferr($errores, 'telefono') ?></div>
      <div class="field"><label for="password">Contraseña</label>
        <div class="password-wrap">
          <input type="password" id="password" name="password" required data-strong autocomplete="new-password">
          <button type="button" class="toggle-pass" aria-label="Mostrar contraseña">Ver</button>
        </div>
        <div class="strength" aria-hidden="true"><span id="strength-bar"></span></div>
        <p class="muted small">Mínimo 8 caracteres, con una mayúscula y un número.</p><?= ferr($errores, 'password') ?></div>
      <div class="field"><label for="password2">Confirma la contraseña</label>
        <input type="password" id="password2" name="password2" required data-match="password" autocomplete="new-password"><?= ferr($errores, 'password2') ?></div>
      <label class="check"><input type="checkbox" name="terminos" value="1" required <?= isset($_POST['terminos']) ? 'checked' : '' ?>>
        Acepto los <a href="<?= url('nosotros.php#terminos') ?>" target="_blank">términos y el aviso de privacidad</a></label>
      <?= ferr($errores, 'terminos') ?>
      <button class="btn btn-primary btn-lg btn-block" type="submit">Crear cuenta</button>
    </form>
    <p class="auth-alt">¿Ya tienes cuenta? <a href="<?= url('login.php') ?>">Inicia sesión</a></p>
  </div>
</section>
<?php require __DIR__ . '/includes/footer.php'; ?>
