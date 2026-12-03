<?php
require_once __DIR__ . '/includes/init.php';
$titulo = 'Nosotros';
$seccion = 'nosotros';
require __DIR__ . '/includes/header.php';
?>
<section class="container section prose">
  <h1 class="page-title">Sobre Wispy's Jerseys</h1>
  <p>Somos una tienda en línea poblana dedicada a la venta de playeras de futbol de los clubes y selecciones más populares del mundo.
    Manejamos dos líneas: <strong>réplica</strong> de la temporada actual y <strong>retro</strong>, inspirada en temporadas históricas.</p>

  <h2 id="envios">Envíos</h2>
  <p>Enviamos a todo México con una <strong>tarifa fija de <?= money(COSTO_ENVIO) ?> MXN</strong> por pedido, sin importar el número de piezas.
    El tiempo de entrega es de 3 a 7 días hábiles a partir de que el pedido cambia a estatus <em>Enviado</em>.</p>

  <h2 id="cambios">Cambios y devoluciones</h2>
  <p>Aceptamos cambios de talla dentro de los 15 días naturales posteriores a la entrega, siempre que la playera conserve etiquetas y no haya sido usada.
    Puedes cancelar tu pedido desde <em>Mis pedidos</em> mientras no haya sido enviado.</p>

  <h2 id="terminos">Términos y aviso de privacidad</h2>
  <p>Los datos que registras (nombre, correo, teléfono y dirección de envío) se usan únicamente para procesar tus pedidos.
    Los pagos de este sitio son <strong>simulados</strong>: no se realizan cargos reales ni se almacenan datos de tarjetas.</p>

  <h2 id="contacto">Contacto</h2>
  <ul>
    <li>Correo: contacto@wispysjerseys.mx</li>
    <li>WhatsApp: 222 123 4567</li>
    <li>Horario de atención: lunes a sábado, 10:00 a 19:00 h</li>
  </ul>
</section>
<?php require __DIR__ . '/includes/footer.php'; ?>
