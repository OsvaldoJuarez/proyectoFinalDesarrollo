<?php /* Vista parcial: requiere $pedido y $detalle. */ ?>
<div class="order-detail">
  <div class="card">
    <h2 class="card-title">Artículos</h2>
    <ul class="cart-list compact">
      <?php foreach ($detalle as $d): ?>
        <li class="cart-item">
          <img src="<?= url($d['imagen']) ?>" alt="" class="cart-thumb">
          <div class="cart-info"><span class="cart-name"><?= e($d['nombre_producto']) ?></span>
            <p class="muted small">Talla <?= e($d['talla']) ?> · <?= (int) $d['cantidad'] ?> × <?= money($d['precio_unitario']) ?></p></div>
          <div class="cart-right"><p class="cart-line"><?= money($d['cantidad'] * $d['precio_unitario']) ?></p></div>
        </li>
      <?php endforeach; ?>
    </ul>
    <dl class="summary-list">
      <div><dt>Subtotal</dt><dd><?= money($pedido['subtotal']) ?></dd></div>
      <div><dt>Envío</dt><dd><?= money($pedido['costo_envio']) ?></dd></div>
      <div class="summary-total"><dt>Total</dt><dd><?= money($pedido['total']) ?> MXN</dd></div>
    </dl>
  </div>
  <div class="card">
    <h2 class="card-title">Envío y pago</h2>
    <p><strong><?= e($pedido['nombre_destinatario']) ?></strong><br>
      <?= e($pedido['calle']) ?>, Col. <?= e($pedido['colonia']) ?><br>
      <?= e($pedido['ciudad']) ?>, <?= e($pedido['estado']) ?>, C.P. <?= e($pedido['cp']) ?><br>
      Tel. <?= e($pedido['telefono']) ?></p>
    <p>Fecha: <?= fecha_corta($pedido['fecha']) ?>, <?= date('H:i', strtotime($pedido['fecha'])) ?> h<br>
      Método: <?= etiqueta_metodo($pedido['metodo_pago']) ?><br>
      Referencia: <code><?= e($pedido['referencia_pago']) ?></code></p>
    <ol class="timeline" aria-label="Seguimiento">
      <?php
      $pasos = ['pagado' => 'Pagado', 'enviado' => 'Enviado', 'entregado' => 'Entregado'];
      $orden = array_keys($pasos);
      $pos = array_search($pedido['estatus'], $orden, true);
      foreach ($pasos as $k => $v):
          $hecho = $pedido['estatus'] !== 'cancelado' && $pos !== false && array_search($k, $orden, true) <= $pos; ?>
        <li class="<?= $hecho ? 'done' : '' ?>"><?= $v ?></li>
      <?php endforeach; ?>
      <?php if ($pedido['estatus'] === 'cancelado'): ?><li class="cancel">Cancelado</li><?php endif; ?>
    </ol>
  </div>
</div>
