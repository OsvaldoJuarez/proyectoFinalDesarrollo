<?php
/**
 * Pago del pedido (SIMULADO). No se procesa dinero real ni se guardan datos de tarjeta.
 */
require_once __DIR__ . '/includes/init.php';
require_login();

$uid = current_user()['id'];
$items = cart_items($uid);
if (!$items) {
    flash('info', 'Tu carrito está vacío.');
    redirect('carrito.php');
}
$tot = cart_totals($items);
$errores = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    check_csrf();
    $d = array_map('trim', [
        'nombre' => $_POST['nombre'] ?? '', 'telefono' => $_POST['telefono'] ?? '',
        'calle' => $_POST['calle'] ?? '', 'colonia' => $_POST['colonia'] ?? '',
        'ciudad' => $_POST['ciudad'] ?? '', 'estado' => $_POST['estado'] ?? '',
        'cp' => $_POST['cp'] ?? '', 'metodo' => $_POST['metodo'] ?? '',
    ]);
    // Validación del lado del servidor (la de JavaScript se puede saltar)
    foreach (['nombre', 'calle', 'colonia', 'ciudad', 'estado'] as $c) {
        if ($d[$c] === '') $errores[$c] = 'Este campo es obligatorio.';
    }
    if (!preg_match('/^\d{10}$/', $d['telefono'])) $errores['telefono'] = 'Escribe 10 dígitos.';
    if (!preg_match('/^\d{5}$/', $d['cp'])) $errores['cp'] = 'El código postal tiene 5 dígitos.';
    if (!in_array($d['metodo'], ['tarjeta', 'transferencia', 'oxxo'], true)) $errores['metodo'] = 'Elige un método de pago.';
    if ($d['metodo'] === 'tarjeta') {
        $num = preg_replace('/\D/', '', $_POST['tarjeta'] ?? '');
        if (strlen($num) !== 16) $errores['tarjeta'] = 'La tarjeta debe tener 16 dígitos.';
        if (!preg_match('/^(0[1-9]|1[0-2])\/\d{2}$/', $_POST['vence'] ?? '')) $errores['vence'] = 'Usa el formato MM/AA.';
        if (!preg_match('/^\d{3}$/', $_POST['cvv'] ?? '')) $errores['cvv'] = 'El CVV tiene 3 dígitos.';
    }

    if (!$errores) {
        $pdo = db();
        try {
            $pdo->beginTransaction();
            // Bloquea las existencias para evitar vender de más si dos clientes compran al mismo tiempo
            $lock = $pdo->prepare('SELECT stock FROM inventario WHERE id = ? FOR UPDATE');
            foreach ($items as $it) {
                $lock->execute([$it['inventario_id']]);
                if ((int) $lock->fetchColumn() < $it['cantidad'] || !$it['activo']) {
                    throw new RuntimeException("Ya no hay suficientes piezas de {$it['nombre']} talla {$it['talla']}.");
                }
            }
            $ref = 'SIM-' . strtoupper(bin2hex(random_bytes(3)));
            $pdo->prepare('INSERT INTO pedidos (usuario_id, subtotal, costo_envio, total, estatus, nombre_destinatario,
                            telefono, calle, colonia, ciudad, estado, cp, metodo_pago, referencia_pago)
                           VALUES (?,?,?,?,?,?,?,?,?,?,?,?,?,?)')
                ->execute([$uid, $tot['subtotal'], $tot['envio'], $tot['total'], 'pagado', $d['nombre'],
                    $d['telefono'], $d['calle'], $d['colonia'], $d['ciudad'], $d['estado'], $d['cp'], $d['metodo'], $ref]);
            $pedidoId = (int) $pdo->lastInsertId();

            $det = $pdo->prepare('INSERT INTO pedido_detalle (pedido_id, producto_id, nombre_producto, talla, cantidad, precio_unitario) VALUES (?,?,?,?,?,?)');
            $baja = $pdo->prepare('UPDATE inventario SET stock = stock - ? WHERE id = ?');
            foreach ($items as $it) {
                $det->execute([$pedidoId, $it['producto_id'], $it['nombre'], $it['talla'], $it['cantidad'], $it['precio']]);
                $baja->execute([$it['cantidad'], $it['inventario_id']]);
            }
            $pdo->prepare('DELETE FROM carrito WHERE usuario_id = ?')->execute([$uid]);
            $pdo->commit();

            flash('success', "¡Pago aprobado! Tu pedido #$pedidoId fue registrado (referencia $ref).");
            redirect('pedido.php?id=' . $pedidoId);
        } catch (RuntimeException $ex) {
            $pdo->rollBack();
            flash('error', $ex->getMessage());
            redirect('carrito.php');
        }
    }
}

$st = db()->prepare('SELECT nombre, telefono FROM usuarios WHERE id = ?');
$st->execute([$uid]);
$perfil = $st->fetch();

function err(array $errores, string $c): string
{
    return isset($errores[$c]) ? '<p class="field-error">' . e($errores[$c]) . '</p>' : '';
}

$titulo = 'Pago';
$seccion = 'carrito';
require __DIR__ . '/includes/header.php';
?>
<section class="container section">
  <h1 class="page-title">Finalizar compra</h1>
  <p class="notice">Este es un <strong>pago simulado</strong> con fines académicos: no se cobra dinero ni se guardan los datos de la tarjeta.</p>

  <div class="cart-layout">
    <form method="post" class="card form-card" data-validate novalidate id="form-checkout">
      <?= csrf_field() ?>
      <h2 class="form-section">1. Dirección de envío</h2>
      <div class="field"><label for="nombre">Nombre de quien recibe</label>
        <input id="nombre" name="nombre" required autocomplete="name" value="<?= old('nombre', $perfil['nombre']) ?>"><?= err($errores, 'nombre') ?></div>
      <div class="field"><label for="telefono">Teléfono (10 dígitos)</label>
        <input id="telefono" name="telefono" required inputmode="numeric" pattern="\d{10}" data-msg="Escribe 10 dígitos." autocomplete="tel"
               value="<?= old('telefono', $perfil['telefono']) ?>"><?= err($errores, 'telefono') ?></div>
      <div class="field"><label for="calle">Calle y número</label>
        <input id="calle" name="calle" required autocomplete="address-line1" value="<?= old('calle') ?>"><?= err($errores, 'calle') ?></div>
      <div class="field"><label for="colonia">Colonia</label>
        <input id="colonia" name="colonia" required value="<?= old('colonia') ?>"><?= err($errores, 'colonia') ?></div>
      <div class="field-row">
        <div class="field"><label for="ciudad">Ciudad</label>
          <input id="ciudad" name="ciudad" required value="<?= old('ciudad', 'Puebla') ?>"><?= err($errores, 'ciudad') ?></div>
        <div class="field"><label for="cp">C.P.</label>
          <input id="cp" name="cp" required inputmode="numeric" pattern="\d{5}" data-msg="El código postal tiene 5 dígitos." value="<?= old('cp') ?>"><?= err($errores, 'cp') ?></div>
      </div>
      <div class="field"><label for="estado">Estado</label>
        <input id="estado" name="estado" required value="<?= old('estado', 'Puebla') ?>"><?= err($errores, 'estado') ?></div>

      <h2 class="form-section">2. Método de pago</h2>
      <div class="pay-methods">
        <?php foreach (['tarjeta' => 'Tarjeta de crédito o débito', 'transferencia' => 'Transferencia SPEI', 'oxxo' => 'Pago en OXXO'] as $k => $v): ?>
          <label class="pay-option"><input type="radio" name="metodo" value="<?= $k ?>" required
            <?= ($_POST['metodo'] ?? 'tarjeta') === $k ? 'checked' : '' ?>> <?= $v ?></label>
        <?php endforeach; ?>
      </div>
      <?= err($errores, 'metodo') ?>
      <div id="datos-tarjeta" class="card-fields">
        <div class="field"><label for="tarjeta">Número de tarjeta</label>
          <input id="tarjeta" name="tarjeta" inputmode="numeric" autocomplete="off" placeholder="4111 1111 1111 1111"
                 data-card required pattern="[\d ]{16,19}" data-msg="La tarjeta debe tener 16 dígitos."><?= err($errores, 'tarjeta') ?></div>
        <div class="field-row">
          <div class="field"><label for="vence">Vence (MM/AA)</label>
            <input id="vence" name="vence" placeholder="08/28" autocomplete="off" required pattern="(0[1-9]|1[0-2])\/\d{2}" data-msg="Usa el formato MM/AA."><?= err($errores, 'vence') ?></div>
          <div class="field"><label for="cvv">CVV</label>
            <input id="cvv" name="cvv" inputmode="numeric" autocomplete="off" required pattern="\d{3}" maxlength="3" data-msg="El CVV tiene 3 dígitos."><?= err($errores, 'cvv') ?></div>
        </div>
      </div>
      <p id="info-otro" class="muted small hidden">Se generará una referencia de pago simulada y el pedido se marcará como pagado.</p>
      <button class="btn btn-primary btn-lg btn-block" type="submit">Pagar <?= money($tot['total']) ?> MXN</button>
    </form>

    <aside class="summary card">
      <h2 class="summary-title">Tu pedido</h2>
      <ul class="mini-list">
        <?php foreach ($items as $it): ?>
          <li><span><?= (int) $it['cantidad'] ?> × <?= e($it['nombre']) ?> (<?= e($it['talla']) ?>)</span><span><?= money($it['precio'] * $it['cantidad']) ?></span></li>
        <?php endforeach; ?>
      </ul>
      <dl class="summary-list">
        <div><dt>Subtotal</dt><dd><?= money($tot['subtotal']) ?></dd></div>
        <div><dt>Envío</dt><dd><?= money($tot['envio']) ?></dd></div>
        <div class="summary-total"><dt>Total</dt><dd><?= money($tot['total']) ?> MXN</dd></div>
      </dl>
    </aside>
  </div>
</section>
<?php require __DIR__ . '/includes/footer.php'; ?>
