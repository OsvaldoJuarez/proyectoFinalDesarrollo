<?php
/**
 * Endpoint del carrito. Acepta peticiones AJAX (responde JSON) y formularios normales (redirige).
 * Acciones: agregar, actualizar, eliminar.
 */
require_once __DIR__ . '/../includes/init.php';

$esAjax = ($_SERVER['HTTP_X_REQUESTED_WITH'] ?? '') === 'fetch';

function responder(bool $ok, string $msg, array $extra = [], int $codigo = 200): void
{
    global $esAjax;
    if ($esAjax) {
        http_response_code($codigo);
        header('Content-Type: application/json; charset=utf-8');
        echo json_encode(['ok' => $ok, 'mensaje' => $msg] + $extra);
        exit;
    }
    flash($ok ? 'success' : 'error', $msg);
    redirect($extra['redirect'] ?? 'carrito.php');
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    responder(false, 'Método no permitido.', [], 405);
}
if (!is_logged()) {
    responder(false, 'Inicia sesión para usar el carrito.', ['login' => url('login.php')], 401);
}
check_csrf();

$uid = current_user()['id'];
$accion = $_POST['accion'] ?? '';
$pdo = db();

switch ($accion) {
    case 'agregar':
        $invId = (int) ($_POST['inventario_id'] ?? 0);
        $cant = max(1, (int) ($_POST['cantidad'] ?? 1));
        $st = $pdo->prepare('SELECT i.stock, p.activo, p.id AS pid FROM inventario i JOIN productos p ON p.id = i.producto_id WHERE i.id = ?');
        $st->execute([$invId]);
        $inv = $st->fetch();
        if (!$inv || !$inv['activo']) {
            responder(false, 'Selecciona una talla válida.', [], 422);
        }
        $st = $pdo->prepare('SELECT cantidad FROM carrito WHERE usuario_id = ? AND inventario_id = ?');
        $st->execute([$uid, $invId]);
        $yaTiene = (int) $st->fetchColumn();
        $nueva = $yaTiene + $cant;
        $limite = min((int) $inv['stock'], MAX_POR_PRODUCTO);
        if ($nueva > $limite) {
            responder(false, "Solo puedes llevar hasta $limite pieza(s) de esa talla.", [], 422);
        }
        $pdo->prepare('INSERT INTO carrito (usuario_id, inventario_id, cantidad) VALUES (?,?,?)
                       ON DUPLICATE KEY UPDATE cantidad = ?')->execute([$uid, $invId, $nueva, $nueva]);
        responder(true, 'Playera agregada al carrito.', ['count' => cart_count(), 'redirect' => 'producto.php?id=' . $inv['pid']]);

    case 'actualizar':
        $itemId = (int) ($_POST['item_id'] ?? 0);
        $cant = (int) ($_POST['cantidad'] ?? 1);
        $st = $pdo->prepare('SELECT i.stock FROM carrito c JOIN inventario i ON i.id = c.inventario_id WHERE c.id = ? AND c.usuario_id = ?');
        $st->execute([$itemId, $uid]);
        $stock = $st->fetchColumn();
        if ($stock === false) {
            responder(false, 'El artículo ya no está en tu carrito.', [], 404);
        }
        $limite = min((int) $stock, MAX_POR_PRODUCTO);
        if ($cant < 1 || $cant > $limite) {
            responder(false, "La cantidad debe estar entre 1 y $limite.", ['max' => $limite], 422);
        }
        $pdo->prepare('UPDATE carrito SET cantidad = ? WHERE id = ? AND usuario_id = ?')->execute([$cant, $itemId, $uid]);
        break;

    case 'eliminar':
        $itemId = (int) ($_POST['item_id'] ?? 0);
        $pdo->prepare('DELETE FROM carrito WHERE id = ? AND usuario_id = ?')->execute([$itemId, $uid]);
        break;

    default:
        responder(false, 'Acción no reconocida.', [], 400);
}

// Respuesta común para actualizar / eliminar: totales recalculados
$items = cart_items($uid);
$tot = cart_totals($items);
$lineas = [];
foreach ($items as $it) {
    $lineas[$it['id']] = money($it['precio'] * $it['cantidad']);
}
responder(true, $accion === 'eliminar' ? 'Artículo eliminado.' : 'Carrito actualizado.', [
    'count'    => $tot['piezas'],
    'subtotal' => money($tot['subtotal']),
    'envio'    => money($tot['envio']),
    'total'    => money($tot['total']),
    'lineas'   => $lineas,
    'vacio'    => !$items,
]);
