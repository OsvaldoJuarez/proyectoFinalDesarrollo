<?php
/** Funciones auxiliares de presentación, seguridad y carrito. */

/** Escapa texto para imprimirlo en HTML. */
function e($valor): string
{
    return htmlspecialchars((string) $valor, ENT_QUOTES, 'UTF-8');
}

/** Construye una URL relativa a la raíz del sitio. */
function url(string $ruta = ''): string
{
    return BASE_URL . ltrim($ruta, '/');
}

function redirect(string $ruta): void
{
    header('Location: ' . (preg_match('#^https?://#', $ruta) ? $ruta : url($ruta)));
    exit;
}

/** Formato de moneda: $1,499.00 */
function money($monto): string
{
    return '$' . number_format((float) $monto, 2);
}

function fecha_corta(string $fecha): string
{
    $meses = ['ene', 'feb', 'mar', 'abr', 'may', 'jun', 'jul', 'ago', 'sep', 'oct', 'nov', 'dic'];
    $t = strtotime($fecha);
    return date('d', $t) . ' ' . $meses[(int) date('n', $t) - 1] . ' ' . date('Y', $t);
}

/* ---------- Mensajes flash (se muestran una sola vez) ---------- */
function flash(string $tipo, string $mensaje): void
{
    $_SESSION['flash'][] = ['tipo' => $tipo, 'msg' => $mensaje];
}

function render_flash(): string
{
    $html = '';
    foreach ($_SESSION['flash'] ?? [] as $f) {
        $html .= '<div class="alert alert-' . e($f['tipo']) . '" role="status">' . e($f['msg'])
            . '<button type="button" class="alert-close" aria-label="Cerrar">&times;</button></div>';
    }
    unset($_SESSION['flash']);
    return $html;
}

/* ---------- Protección CSRF ---------- */
function csrf_token(): string
{
    if (empty($_SESSION['csrf'])) {
        $_SESSION['csrf'] = bin2hex(random_bytes(16));
    }
    return $_SESSION['csrf'];
}

function csrf_field(): string
{
    return '<input type="hidden" name="csrf" value="' . csrf_token() . '">';
}

function check_csrf(): void
{
    $token = $_POST['csrf'] ?? ($_SERVER['HTTP_X_CSRF_TOKEN'] ?? '');
    if (!hash_equals(csrf_token(), (string) $token)) {
        http_response_code(400);
        exit('Solicitud no válida (token CSRF). Recarga la página e inténtalo de nuevo.');
    }
}

/** Devuelve el valor previo de un campo (para repoblar formularios). */
function old(string $campo, $defecto = ''): string
{
    return e($_POST[$campo] ?? $defecto);
}

/* ---------- Etiquetas legibles ---------- */
function etiqueta_estatus(string $estatus): string
{
    $map = ['pagado' => 'Pagado', 'enviado' => 'Enviado', 'entregado' => 'Entregado', 'cancelado' => 'Cancelado'];
    return '<span class="badge badge-' . e($estatus) . '">' . e($map[$estatus] ?? $estatus) . '</span>';
}

function etiqueta_version(string $v): string
{
    return $v === 'retro' ? 'Retro' : 'Réplica';
}

function etiqueta_metodo(string $m): string
{
    return ['tarjeta' => 'Tarjeta (simulado)', 'transferencia' => 'Transferencia (simulado)', 'oxxo' => 'Pago en OXXO (simulado)'][$m] ?? $m;
}

/* ---------- Carrito ---------- */
function cart_items(int $usuarioId): array
{
    $sql = 'SELECT c.id, c.cantidad, i.id AS inventario_id, i.talla, i.stock,
                   p.id AS producto_id, p.nombre, p.precio, p.imagen, p.activo
            FROM carrito c
            JOIN inventario i ON i.id = c.inventario_id
            JOIN productos p ON p.id = i.producto_id
            WHERE c.usuario_id = ?
            ORDER BY c.agregado_en';
    $st = db()->prepare($sql);
    $st->execute([$usuarioId]);
    return $st->fetchAll();
}

function cart_totals(array $items): array
{
    $subtotal = 0;
    $piezas = 0;
    foreach ($items as $it) {
        $subtotal += $it['precio'] * $it['cantidad'];
        $piezas += $it['cantidad'];
    }
    $envio = $piezas > 0 ? COSTO_ENVIO : 0;
    return ['subtotal' => $subtotal, 'envio' => $envio, 'total' => $subtotal + $envio, 'piezas' => $piezas];
}

function cart_count(): int
{
    if (!is_logged()) {
        return 0;
    }
    $st = db()->prepare('SELECT COALESCE(SUM(cantidad),0) FROM carrito WHERE usuario_id = ?');
    $st->execute([current_user()['id']]);
    return (int) $st->fetchColumn();
}

/** Tarjeta de producto reutilizable en inicio y catálogo. */
function product_card(array $p): string
{
    $agotado = isset($p['stock_total']) && (int) $p['stock_total'] === 0;
    return '<article class="card product-card">'
        . '<a href="' . url('producto.php?id=' . (int) $p['id']) . '" class="product-link">'
        . '<div class="product-img"><img src="' . url($p['imagen']) . '" alt="' . e($p['nombre']) . '" loading="lazy">'
        . '<span class="tag tag-' . e($p['version']) . '">' . etiqueta_version($p['version']) . '</span>'
        . ($agotado ? '<span class="tag tag-agotado">Agotado</span>' : '')
        . '</div>'
        . '<div class="product-body"><p class="product-team">' . e($p['equipo']) . '</p>'
        . '<h3 class="product-name">' . e($p['nombre']) . '</h3>'
        . '<p class="product-price">' . money($p['precio']) . '</p></div></a></article>';
}
