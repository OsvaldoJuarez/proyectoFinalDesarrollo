<?php
/** Autenticación y control de acceso por rol. */

function current_user(): ?array
{
    return $_SESSION['usuario'] ?? null;
}

function is_logged(): bool
{
    return isset($_SESSION['usuario']);
}

function is_admin(): bool
{
    return is_logged() && $_SESSION['usuario']['rol'] === 'admin';
}

/** Intenta iniciar sesión. Devuelve null si tuvo éxito o un mensaje de error. */
function login(string $email, string $password): ?string
{
    $st = db()->prepare('SELECT * FROM usuarios WHERE email = ?');
    $st->execute([trim(strtolower($email))]);
    $u = $st->fetch();
    if (!$u || !password_verify($password, $u['password_hash'])) {
        return 'Correo o contraseña incorrectos.';
    }
    if (!$u['activo']) {
        return 'Tu cuenta está desactivada. Contacta a la tienda.';
    }
    session_regenerate_id(true);
    $_SESSION['usuario'] = [
        'id' => (int) $u['id'],
        'nombre' => $u['nombre'],
        'email' => $u['email'],
        'rol' => $u['rol'],
    ];
    return null;
}

function logout(): void
{
    $_SESSION = [];
    if (ini_get('session.use_cookies')) {
        $p = session_get_cookie_params();
        setcookie(session_name(), '', time() - 42000, $p['path'], $p['domain'], $p['secure'], $p['httponly']);
    }
    session_destroy();
}

/** Restringe la página a usuarios con sesión; si no, manda al login y vuelve después. */
function require_login(): void
{
    if (!is_logged()) {
        flash('info', 'Inicia sesión para continuar.');
        redirect('login.php?next=' . urlencode($_SERVER['REQUEST_URI']));
    }
    // Si un administrador desactivó la cuenta mientras tenía sesión abierta
    $st = db()->prepare('SELECT activo FROM usuarios WHERE id = ?');
    $st->execute([current_user()['id']]);
    if (!$st->fetchColumn()) {
        logout();
        session_start();
        flash('error', 'Tu cuenta fue desactivada.');
        redirect('login.php');
    }
}

/** Restringe la página al rol administrador. */
function require_admin(): void
{
    require_login();
    if (!is_admin()) {
        http_response_code(403);
        flash('error', 'No tienes permiso para entrar a esa sección.');
        redirect('index.php');
    }
}

/** Solo permite redirecciones internas después del login. */
function safe_next(?string $next): string
{
    if ($next && str_starts_with($next, '/') && !str_starts_with($next, '//')) {
        return $next;
    }
    return '';
}
