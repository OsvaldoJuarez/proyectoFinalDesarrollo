<?php
/** Funciones de pedidos compartidas entre el área de cliente y el panel de administración. */

function obtener_pedido(int $id): ?array
{
    $st = db()->prepare('SELECT p.*, u.nombre AS cliente, u.email FROM pedidos p JOIN usuarios u ON u.id = p.usuario_id WHERE p.id = ?');
    $st->execute([$id]);
    return $st->fetch() ?: null;
}

function detalle_pedido(int $id): array
{
    $st = db()->prepare('SELECT d.*, pr.imagen FROM pedido_detalle d JOIN productos pr ON pr.id = d.producto_id WHERE d.pedido_id = ?');
    $st->execute([$id]);
    return $st->fetchAll();
}

/** Transiciones válidas del pedido. */
function estatus_siguientes(string $actual): array
{
    return [
        'pagado'    => ['enviado', 'cancelado'],
        'enviado'   => ['entregado'],
        'entregado' => [],
        'cancelado' => [],
    ][$actual] ?? [];
}

/** Cambia el estatus; si se cancela, regresa las piezas al inventario. */
function cambiar_estatus(int $id, string $nuevo): bool
{
    $pdo = db();
    $pedido = obtener_pedido($id);
    if (!$pedido || !in_array($nuevo, estatus_siguientes($pedido['estatus']), true)) {
        return false;
    }
    $pdo->beginTransaction();
    if ($nuevo === 'cancelado') {
        $pdo->prepare('UPDATE inventario i JOIN pedido_detalle d ON d.producto_id = i.producto_id AND d.talla = i.talla
                       SET i.stock = i.stock + d.cantidad WHERE d.pedido_id = ?')->execute([$id]);
    }
    $pdo->prepare('UPDATE pedidos SET estatus = ? WHERE id = ?')->execute([$nuevo, $id]);
    $pdo->commit();
    return true;
}
