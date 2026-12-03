<?php
require_once __DIR__ . '/includes/init.php';

// ---- Lectura de filtros (GET) ----
$f = [
    'q'       => trim($_GET['q'] ?? ''),
    'tipo'    => in_array($_GET['tipo'] ?? '', ['club', 'seleccion'], true) ? $_GET['tipo'] : '',
    'liga'    => (int) ($_GET['liga'] ?? 0),
    'equipo'  => (int) ($_GET['equipo'] ?? 0),
    'talla'   => in_array($_GET['talla'] ?? '', TALLAS, true) ? $_GET['talla'] : '',
    'version' => in_array($_GET['version'] ?? '', ['replica', 'retro'], true) ? $_GET['version'] : '',
    'min'     => is_numeric($_GET['min'] ?? '') ? (float) $_GET['min'] : '',
    'max'     => is_numeric($_GET['max'] ?? '') ? (float) $_GET['max'] : '',
    'orden'   => $_GET['orden'] ?? 'recientes',
];

$where = ['p.activo = 1'];
$params = [];
if ($f['q'] !== '') {
    $where[] = '(p.nombre LIKE ? OR e.nombre LIKE ? OR l.nombre LIKE ?)';
    array_push($params, "%{$f['q']}%", "%{$f['q']}%", "%{$f['q']}%");
}
if ($f['tipo'])    { $where[] = 'e.tipo = ?';     $params[] = $f['tipo']; }
if ($f['liga'])    { $where[] = 'l.id = ?';       $params[] = $f['liga']; }
if ($f['equipo'])  { $where[] = 'e.id = ?';       $params[] = $f['equipo']; }
if ($f['version']) { $where[] = 'p.version = ?';  $params[] = $f['version']; }
if ($f['min'] !== '') { $where[] = 'p.precio >= ?'; $params[] = $f['min']; }
if ($f['max'] !== '') { $where[] = 'p.precio <= ?'; $params[] = $f['max']; }
if ($f['talla']) {
    $where[] = 'EXISTS (SELECT 1 FROM inventario i WHERE i.producto_id = p.id AND i.talla = ? AND i.stock > 0)';
    $params[] = $f['talla'];
}
$ordenes = [
    'recientes'   => 'p.creado_en DESC',
    'precio_asc'  => 'p.precio ASC',
    'precio_desc' => 'p.precio DESC',
    'nombre'      => 'p.nombre ASC',
];
$orderBy = $ordenes[$f['orden']] ?? $ordenes['recientes'];

$sql = "SELECT p.*, e.nombre AS equipo,
               (SELECT COALESCE(SUM(stock),0) FROM inventario WHERE producto_id = p.id) AS stock_total
        FROM productos p
        JOIN equipos e ON e.id = p.equipo_id
        JOIN ligas l ON l.id = e.liga_id
        WHERE " . implode(' AND ', $where) . " ORDER BY $orderBy";
$st = db()->prepare($sql);
$st->execute($params);
$productos = $st->fetchAll();

$ligas = db()->query('SELECT * FROM ligas ORDER BY id')->fetchAll();
$equipos = db()->query('SELECT * FROM equipos ORDER BY nombre')->fetchAll();
$hayFiltros = $f['q'] || $f['tipo'] || $f['liga'] || $f['equipo'] || $f['talla'] || $f['version'] || $f['min'] !== '' || $f['max'] !== '';

$titulo = 'Catálogo';
$seccion = 'catalogo';
require __DIR__ . '/includes/header.php';
?>
<section class="container section">
  <h1 class="page-title">Catálogo</h1>

  <form class="search-bar" method="get" action="<?= url('catalogo.php') ?>" role="search">
    <label for="q" class="sr-only">Buscar playeras</label>
    <input type="search" id="q" name="q" value="<?= e($f['q']) ?>" placeholder="Busca por equipo, liga o temporada…">
    <button class="btn btn-primary" type="submit">Buscar</button>
  </form>

  <div class="catalog-layout">
    <details class="filters" <?= $hayFiltros ? 'open' : '' ?>>
      <summary>Filtros<?= $hayFiltros ? ' (activos)' : '' ?></summary>
      <form method="get" action="<?= url('catalogo.php') ?>" class="filters-form" id="filtros">
        <input type="hidden" name="q" value="<?= e($f['q']) ?>">
        <div class="field">
          <label for="tipo">Tipo</label>
          <select id="tipo" name="tipo">
            <option value="">Todos</option>
            <option value="club" <?= $f['tipo'] === 'club' ? 'selected' : '' ?>>Clubes</option>
            <option value="seleccion" <?= $f['tipo'] === 'seleccion' ? 'selected' : '' ?>>Selecciones</option>
          </select>
        </div>
        <div class="field">
          <label for="liga">Liga</label>
          <select id="liga" name="liga">
            <option value="">Todas</option>
            <?php foreach ($ligas as $l): ?>
              <option value="<?= $l['id'] ?>" <?= $f['liga'] === (int) $l['id'] ? 'selected' : '' ?>><?= e($l['nombre']) ?></option>
            <?php endforeach; ?>
          </select>
        </div>
        <div class="field">
          <label for="equipo">Equipo</label>
          <select id="equipo" name="equipo">
            <option value="">Todos</option>
            <?php foreach ($equipos as $eq): ?>
              <option value="<?= $eq['id'] ?>" data-liga="<?= $eq['liga_id'] ?>" <?= $f['equipo'] === (int) $eq['id'] ? 'selected' : '' ?>><?= e($eq['nombre']) ?></option>
            <?php endforeach; ?>
          </select>
        </div>
        <fieldset class="field">
          <legend>Talla disponible</legend>
          <div class="size-pills">
            <?php foreach (TALLAS as $t): ?>
              <label class="pill"><input type="radio" name="talla" value="<?= $t ?>" <?= $f['talla'] === $t ? 'checked' : '' ?>><span><?= $t ?></span></label>
            <?php endforeach; ?>
          </div>
        </fieldset>
        <div class="field">
          <label for="version">Versión</label>
          <select id="version" name="version">
            <option value="">Todas</option>
            <option value="replica" <?= $f['version'] === 'replica' ? 'selected' : '' ?>>Réplica</option>
            <option value="retro" <?= $f['version'] === 'retro' ? 'selected' : '' ?>>Retro</option>
          </select>
        </div>
        <div class="field-row">
          <div class="field"><label for="min">Precio mín.</label>
            <input type="number" id="min" name="min" min="0" step="50" value="<?= e($f['min']) ?>" placeholder="0"></div>
          <div class="field"><label for="max">Precio máx.</label>
            <input type="number" id="max" name="max" min="0" step="50" value="<?= e($f['max']) ?>" placeholder="2000"></div>
        </div>
        <div class="field">
          <label for="orden">Ordenar por</label>
          <select id="orden" name="orden">
            <option value="recientes" <?= $f['orden'] === 'recientes' ? 'selected' : '' ?>>Más recientes</option>
            <option value="precio_asc" <?= $f['orden'] === 'precio_asc' ? 'selected' : '' ?>>Precio: menor a mayor</option>
            <option value="precio_desc" <?= $f['orden'] === 'precio_desc' ? 'selected' : '' ?>>Precio: mayor a menor</option>
            <option value="nombre" <?= $f['orden'] === 'nombre' ? 'selected' : '' ?>>Nombre (A-Z)</option>
          </select>
        </div>
        <div class="filters-actions">
          <button type="submit" class="btn btn-primary btn-block">Aplicar filtros</button>
          <a href="<?= url('catalogo.php') ?>" class="btn btn-ghost btn-block">Limpiar</a>
        </div>
      </form>
    </details>

    <div>
      <p class="results-count"><?= count($productos) ?> playera<?= count($productos) === 1 ? '' : 's' ?> encontrada<?= count($productos) === 1 ? '' : 's' ?></p>
      <?php if (!$productos): ?>
        <div class="empty-state">
          <p>No encontramos playeras con esos filtros.</p>
          <a class="btn btn-primary" href="<?= url('catalogo.php') ?>">Ver todo el catálogo</a>
        </div>
      <?php else: ?>
        <div class="product-grid">
          <?php foreach ($productos as $p) echo product_card($p); ?>
        </div>
      <?php endif; ?>
    </div>
  </div>
</section>
<?php require __DIR__ . '/includes/footer.php'; ?>
