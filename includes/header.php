<?php
/**
 * Encabezado común. Variables opcionales antes de incluirlo:
 *   $titulo  - título de la página
 *   $seccion - clave del menú activo (inicio, catalogo, nosotros, carrito, pedidos, perfil, admin)
 *   $esAdmin - true en las páginas del panel de administración
 */
$titulo  = $titulo ?? SITE_NAME;
$seccion = $seccion ?? '';
$esAdmin = $esAdmin ?? false;
$usuario = current_user();
$enCarrito = cart_count();
function nav_activo(string $clave, string $actual): string
{
    return $clave === $actual ? ' class="active" aria-current="page"' : '';
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <meta name="description" content="<?= e(SITE_NAME) ?> - Playeras de futbol de clubes y selecciones, réplica y retro. Envío a todo México.">
  <title><?= e($titulo) ?> | <?= e(SITE_NAME) ?></title>
  <link rel="icon" href="<?= url('assets/img/logo.svg') ?>" type="image/svg+xml">
  <link rel="stylesheet" href="<?= url('assets/css/styles.css') ?>">
</head>
<body class="<?= $esAdmin ? 'is-admin' : '' ?>"
      data-base="<?= e(BASE_URL) ?>"
      data-logged="<?= $usuario ? '1' : '0' ?>"
      data-rol="<?= e($usuario['rol'] ?? 'visitante') ?>"
      data-csrf="<?= e(csrf_token()) ?>">
<a class="skip-link" href="#contenido">Saltar al contenido</a>
<header class="site-header">
  <div class="container header-inner">
    <a class="brand" href="<?= url('index.php') ?>">
      <img src="<?= url('assets/img/logo.svg') ?>" alt="" width="40" height="40">
      <span class="brand-text">Wispy's <strong>Jerseys</strong></span>
    </a>
    <?php if (!$esAdmin): ?>
    <a class="cart-btn" href="<?= url('carrito.php') ?>" data-requires-login aria-label="Carrito, <?= $enCarrito ?> piezas">
      <svg viewBox="0 0 24 24" width="24" height="24" aria-hidden="true"><path fill="currentColor" d="M7 18a2 2 0 1 0 0 4 2 2 0 0 0 0-4Zm10 0a2 2 0 1 0 0 4 2 2 0 0 0 0-4ZM5.2 4l.4 2H21l-2 8H7.4l.4 2H19v2H6.2L3.6 4H1V2h3.8l.4 2Z"/></svg>
      <span class="cart-count" id="cart-count"><?= $enCarrito ?></span>
    </a>
    <?php endif; ?>
    <button class="menu-toggle" type="button" aria-expanded="false" aria-controls="menu-principal" aria-label="Abrir menú">
      <span></span><span></span><span></span>
    </button>
    <nav id="menu-principal" class="main-nav" aria-label="Menú principal">
      <ul>
        <?php if ($esAdmin): ?>
          <li><a href="<?= url('admin/index.php') ?>"<?= nav_activo('dashboard', $seccion) ?>>Resumen</a></li>
          <li><a href="<?= url('admin/productos.php') ?>"<?= nav_activo('productos', $seccion) ?>>Productos</a></li>
          <li><a href="<?= url('admin/equipos.php') ?>"<?= nav_activo('equipos', $seccion) ?>>Equipos y ligas</a></li>
          <li><a href="<?= url('admin/pedidos.php') ?>"<?= nav_activo('pedidos', $seccion) ?>>Pedidos</a></li>
          <li><a href="<?= url('admin/usuarios.php') ?>"<?= nav_activo('usuarios', $seccion) ?>>Usuarios</a></li>
          <li><a href="<?= url('admin/reportes.php') ?>"<?= nav_activo('reportes', $seccion) ?>>Reportes</a></li>
          <li><a href="<?= url('index.php') ?>">Ver tienda</a></li>
        <?php else: ?>
          <li><a href="<?= url('index.php') ?>"<?= nav_activo('inicio', $seccion) ?>>Inicio</a></li>
          <li><a href="<?= url('catalogo.php') ?>"<?= nav_activo('catalogo', $seccion) ?>>Catálogo</a></li>
          <li><a href="<?= url('nosotros.php') ?>"<?= nav_activo('nosotros', $seccion) ?>>Nosotros</a></li>
          <?php if ($usuario): ?>
            <li><a href="<?= url('pedidos.php') ?>"<?= nav_activo('pedidos', $seccion) ?>>Mis pedidos</a></li>
            <li><a href="<?= url('perfil.php') ?>"<?= nav_activo('perfil', $seccion) ?>>Mi perfil</a></li>
            <?php if ($usuario['rol'] === 'admin'): ?>
              <li><a href="<?= url('admin/index.php') ?>" class="nav-admin">Panel admin</a></li>
            <?php endif; ?>
          <?php endif; ?>
        <?php endif; ?>
        <?php if ($usuario): ?>
          <li class="nav-user"><span>Hola, <?= e(explode(' ', $usuario['nombre'])[0]) ?></span>
            <a href="<?= url('logout.php') ?>" class="btn btn-sm btn-outline-light">Salir</a></li>
        <?php else: ?>
          <li><a href="<?= url('login.php') ?>"<?= nav_activo('login', $seccion) ?>>Iniciar sesión</a></li>
          <li><a href="<?= url('registro.php') ?>" class="btn btn-sm btn-accent">Crear cuenta</a></li>
        <?php endif; ?>
      </ul>
    </nav>
  </div>
</header>
<main id="contenido" class="site-main">
  <div class="container flash-zone"><?= render_flash() ?></div>
