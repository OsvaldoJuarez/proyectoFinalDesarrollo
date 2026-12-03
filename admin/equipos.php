<?php
require_once __DIR__ . '/../includes/init.php';
require_admin();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    check_csrf();
    try {
        if (($_POST['accion'] ?? '') === 'liga') {
            $nombre = trim($_POST['nombre'] ?? '');
            $pais = trim($_POST['pais'] ?? '');
            if ($nombre === '' || $pais === '') throw new InvalidArgumentException('Completa nombre y país de la liga.');
            db()->prepare('INSERT INTO ligas (nombre, pais) VALUES (?,?)')->execute([$nombre, $pais]);
            flash('success', "Liga «$nombre» agregada.");
        } elseif (($_POST['accion'] ?? '') === 'equipo') {
            $nombre = trim($_POST['nombre'] ?? '');
            $liga = (int) ($_POST['liga_id'] ?? 0);
            $tipo = ($_POST['tipo'] ?? '') === 'seleccion' ? 'seleccion' : 'club';
            if ($nombre === '' || !$liga) throw new InvalidArgumentException('Completa nombre y liga del equipo.');
            db()->prepare('INSERT INTO equipos (liga_id, nombre, tipo) VALUES (?,?,?)')->execute([$liga, $nombre, $tipo]);
            flash('success', "Equipo «$nombre» agregado.");
        }
    } catch (InvalidArgumentException $ex) {
        flash('error', $ex->getMessage());
    } catch (PDOException $ex) {
        flash('error', 'Ese registro ya existe.');
    }
    redirect('admin/equipos.php');
}

$ligas = db()->query('SELECT l.*, (SELECT COUNT(*) FROM equipos WHERE liga_id = l.id) AS n FROM ligas l ORDER BY l.id')->fetchAll();
$equipos = db()->query('SELECT e.*, l.nombre AS liga, (SELECT COUNT(*) FROM productos WHERE equipo_id = e.id) AS n
                        FROM equipos e JOIN ligas l ON l.id = e.liga_id ORDER BY l.id, e.nombre')->fetchAll();

$titulo = 'Equipos y ligas';
$seccion = 'equipos';
$esAdmin = true;
require __DIR__ . '/../includes/header.php';
?>
<section class="container section">
  <h1 class="page-title">Equipos y ligas</h1>
  <div class="two-col">
    <form method="post" class="card form-card" data-validate novalidate>
      <?= csrf_field() ?><input type="hidden" name="accion" value="equipo">
      <h2 class="card-title">Nuevo equipo</h2>
      <div class="field"><label for="eq-nombre">Nombre</label><input id="eq-nombre" name="nombre" required></div>
      <div class="field"><label for="eq-liga">Liga</label>
        <select id="eq-liga" name="liga_id" required><option value="">Selecciona…</option>
          <?php foreach ($ligas as $l): ?><option value="<?= $l['id'] ?>"><?= e($l['nombre']) ?></option><?php endforeach; ?>
        </select></div>
      <div class="field"><label for="eq-tipo">Tipo</label>
        <select id="eq-tipo" name="tipo"><option value="club">Club</option><option value="seleccion">Selección</option></select></div>
      <button class="btn btn-primary">Agregar equipo</button>
    </form>
    <form method="post" class="card form-card" data-validate novalidate>
      <?= csrf_field() ?><input type="hidden" name="accion" value="liga">
      <h2 class="card-title">Nueva liga</h2>
      <div class="field"><label for="lg-nombre">Nombre</label><input id="lg-nombre" name="nombre" required></div>
      <div class="field"><label for="lg-pais">País</label><input id="lg-pais" name="pais" required></div>
      <button class="btn btn-primary">Agregar liga</button>
    </form>
  </div>
  <div class="card mt">
    <h2 class="card-title">Equipos registrados (<?= count($equipos) ?>)</h2>
    <div class="table-wrap"><table class="table">
      <thead><tr><th>Equipo</th><th>Liga</th><th>Tipo</th><th>Productos</th></tr></thead>
      <tbody><?php foreach ($equipos as $eq): ?>
        <tr><td><?= e($eq['nombre']) ?></td><td><?= e($eq['liga']) ?></td><td><?= $eq['tipo'] === 'club' ? 'Club' : 'Selección' ?></td><td><?= (int) $eq['n'] ?></td></tr>
      <?php endforeach; ?></tbody></table></div>
  </div>
</section>
<?php require __DIR__ . '/../includes/footer.php'; ?>
