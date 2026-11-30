<?php
require __DIR__ . '/auth.php';
requiere_login();   // solo jefes con sesión iniciada
require __DIR__ . '/layout.php';

/* CONSULTAR: lista con búsqueda y filtro por estado */
$q      = trim($_GET['q'] ?? '');
$estado = $_GET['estado'] ?? '';
$error  = null;
$pedidos = [];
$resumen = array_fill_keys(ESTADOS, 0);

try {
    $sql = 'SELECT * FROM pedidos WHERE 1=1';
    $p   = [];
    if ($q !== '') {
        $sql .= ' AND (cliente LIKE ? OR telefono LIKE ? OR tema LIKE ? OR producto LIKE ?)';
        array_push($p, "%$q%", "%$q%", "%$q%", "%$q%");
    }
    if (in_array($estado, ESTADOS, true)) {
        $sql .= ' AND estado = ?';
        $p[] = $estado;
    }
    $sql .= ' ORDER BY fecha_entrega ASC, id DESC';
    $st = db()->prepare($sql);
    $st->execute($p);
    $pedidos = $st->fetchAll();

    foreach (db()->query('SELECT estado, COUNT(*) AS n FROM pedidos GROUP BY estado') as $r) {
        $resumen[$r['estado']] = (int)$r['n'];
    }
} catch (PDOException $ex) {
    $error = 'No se pudo conectar con la base de datos. Revisa las variables DB_HOST, DB_PORT, DB_NAME, DB_USER, DB_PASS y DB_SSL. Detalle: ' . $ex->getMessage();
}

cabecera('Registro de pedidos');
?>
<section class="titulo-seccion">
  <p class="etiqueta">Sistema de pedidos</p>
  <h1>Registro de pedidos</h1>
  <p class="bajada">Bienvenido, <?= e(jefe()['nombre']) ?>. Aquí ves todos los pedidos que llegan desde la página web.
    Base de datos: <strong><?= e(env('DB_NAME', 'golden_bakery')) ?></strong> en <strong><?= e(env('DB_HOST', 'localhost')) ?></strong><?= env('DB_HOST') ? '' : ' (XAMPP)' ?>.</p>
</section>

<?php if ($error): ?>
  <div class="aviso aviso-error"><?= e($error) ?></div>
<?php else: ?>

<?php if (!env('DB_HOST')): /* solo en XAMPP */ ?>
<form class="sincronizar" method="post" action="sincronizar.php">
  <input type="hidden" name="csrf" value="<?= csrf_token() ?>">
  <button class="btn btn-primario" type="submit">⟳ Traer pedidos de la página web</button>
  <span class="nota">Copia a esta base de XAMPP los pedidos hechos en golden-bakery-pedidos.onrender.com</span>
</form>
<?php endif; ?>

<div class="resumen">
  <?php foreach ($resumen as $est => $n): ?>
    <a class="dato <?= $estado === $est ? 'activo' : '' ?>" href="?estado=<?= urlencode($est) ?>">
      <strong><?= $n ?></strong><span><?= e($est) ?></span>
    </a>
  <?php endforeach; ?>
</div>

<form class="filtros" method="get">
  <input type="search" name="q" value="<?= e($q) ?>" placeholder="Buscar por cliente, teléfono, producto o tema" aria-label="Buscar">
  <select name="estado" aria-label="Estado">
    <option value="">Todos los estados</option>
    <?php foreach (ESTADOS as $es): ?>
      <option <?= $estado === $es ? 'selected' : '' ?>><?= e($es) ?></option>
    <?php endforeach; ?>
  </select>
  <button class="btn btn-secundario" type="submit">Buscar</button>
  <?php if ($q !== '' || $estado !== ''): ?><a class="enlace" href="admin.php">Limpiar</a><?php endif; ?>
</form>

<?php if (!$pedidos): ?>
  <div class="vacio">
    <p>No hay pedidos<?= ($q || $estado) ? ' que coincidan con la búsqueda' : ' registrados todavía' ?>.</p>
    <a class="btn btn-primario" href="pedido.php">Registrar el primer pedido</a>
  </div>
<?php else: ?>
  <div class="tabla-envoltura">
  <table class="tabla">
    <thead>
      <tr>
        <th>#</th><th>Cliente</th><th>Producto</th><th>Celebración / tema</th>
        <th>Entrega</th><th class="num">Precio</th><th>Estado</th><th class="acciones">Acciones</th>
      </tr>
    </thead>
    <tbody>
    <?php foreach ($pedidos as $r): ?>
      <tr>
        <td data-label="#"><?= (int)$r['id'] ?><?php if (!empty($r['id_nube'])): ?><small>Web</small><?php endif; ?></td>
        <td data-label="Cliente"><div><strong><?= e($r['cliente']) ?></strong><small><?= e($r['telefono']) ?></small></div></td>
        <td data-label="Producto"><?= e($r['producto']) ?></td>
        <td data-label="Celebración"><div><?= e($r['celebracion']) ?><?php if ($r['tema']): ?><small><?= e($r['tema']) ?></small><?php endif; ?></div></td>
        <td data-label="Entrega"><?= e(date('d/m/Y', strtotime($r['fecha_entrega']))) ?></td>
        <td data-label="Precio" class="num">S/ <?= number_format((float)$r['precio'], 2) ?></td>
        <td data-label="Estado"><span class="estado estado-<?= e(strtolower(str_replace([' ', 'ó'], ['-', 'o'], $r['estado']))) ?>"><?= e($r['estado']) ?></span></td>
        <td class="acciones">
          <a class="btn btn-secundario btn-chico" href="pedido.php?id=<?= (int)$r['id'] ?>">Editar</a>
          <form method="post" action="eliminar.php" onsubmit="return confirm('¿Eliminar el pedido #<?= (int)$r['id'] ?> de <?= e(addslashes($r['cliente'])) ?>?');">
            <input type="hidden" name="csrf" value="<?= csrf_token() ?>">
            <input type="hidden" name="id" value="<?= (int)$r['id'] ?>">
            <button class="btn btn-peligro btn-chico" type="submit">Eliminar</button>
          </form>
        </td>
      </tr>
    <?php endforeach; ?>
    </tbody>
  </table>
  </div>
  <p class="nota"><?= count($pedidos) ?> pedido(s) mostrados.</p>
<?php endif; ?>
<?php endif; ?>
<?php pie();
