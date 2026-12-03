<?php
require_once __DIR__ . '/includes/init.php';

$next = safe_next($_GET['next'] ?? $_POST['next'] ?? '');
if (is_logged()) {
    redirect(is_admin() ? 'admin/index.php' : 'index.php');
}

$error = null;
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    check_csrf();
    $error = login($_POST['email'] ?? '', $_POST['password'] ?? '');
    if (!$error) {
        flash('success', 'Bienvenido(a), ' . explode(' ', current_user()['nombre'])[0] . '.');
        if ($next) {
            header('Location: ' . $next);
            exit;
        }
        redirect(is_admin() ? 'admin/index.php' : 'index.php');
    }
}

$titulo = 'Iniciar sesión';
$seccion = 'login';
require __DIR__ . '/includes/header.php';
?>
<section class="container section auth">
  <div class="card form-card auth-card">
    <h1 class="page-title">Iniciar sesión</h1>
    <?php if ($error): ?><div class="alert alert-error" role="alert"><?= e($error) ?></div><?php endif; ?>
    <form method="post" data-validate novalidate>
      <?= csrf_field() ?>
      <input type="hidden" name="next" value="<?= e($next) ?>">
      <div class="field"><label for="email">Correo electrónico</label>
        <input type="email" id="email" name="email" required autocomplete="email" value="<?= old('email') ?>"></div>
      <div class="field"><label for="password">Contraseña</label>
        <div class="password-wrap">
          <input type="password" id="password" name="password" required autocomplete="current-password">
          <button type="button" class="toggle-pass" aria-label="Mostrar contraseña">Ver</button>
        </div></div>
      <button class="btn btn-primary btn-lg btn-block" type="submit">Entrar</button>
    </form>
    <p class="auth-alt">¿No tienes cuenta? <a href="<?= url('registro.php' . ($next ? '?next=' . urlencode($next) : '')) ?>">Regístrate</a></p>
  </div>
</section>
<?php require __DIR__ . '/includes/footer.php'; ?>
