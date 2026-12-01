<?php
/* REGISTRAR (sin id) y EDITAR (con ?id=) un pedido */
require __DIR__ . '/auth.php';
requiere_login();   // solo jefes con sesión iniciada
require __DIR__ . '/layout.php';

$id = (int)($_GET['id'] ?? $_POST['id'] ?? 0);
$pedido = [
    'cliente' => '', 'telefono' => '', 'producto' => PRODUCTOS[1], 'celebracion' => CELEBRACIONES[0],
    'tema' => '', 'fecha_entrega' => date('Y-m-d', strtotime('+3 days')), 'mensaje' => '',
    'precio' => precio_de(PRODUCTOS[1]), 'estado' => 'Pendiente',
];
$errores = [];

if ($id) {
    $st = db()->prepare('SELECT * FROM pedidos WHERE id = ?');
    $st->execute([$id]);
    $fila = $st->fetch();
    if (!$fila) { flash('El pedido no existe o ya fue eliminado.'); header('Location: admin.php'); exit; }
    $pedido = $fila;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verificar_csrf();
    foreach (array_keys($pedido) as $k) {
        if (isset($_POST[$k])) $pedido[$k] = trim($_POST[$k]);
    }

    // Validaciones
    if (mb_strlen($pedido['cliente']) < 2)                       $errores['cliente'] = 'Escribe el nombre del cliente.';
    if (!preg_match('/^\+?[0-9 ]{6,15}$/', $pedido['telefono']))  $errores['telefono'] = 'Escribe un teléfono válido (solo números).';
    if (!in_array($pedido['producto'], PRODUCTOS, true))          $errores['producto'] = 'Elige un producto.';
    if (!in_array($pedido['celebracion'], CELEBRACIONES, true))   $errores['celebracion'] = 'Elige qué se celebra.';
    if (!in_array($pedido['estado'], ESTADOS, true))              $errores['estado'] = 'Elige un estado.';
    $f = DateTime::createFromFormat('Y-m-d', $pedido['fecha_entrega']);
    if (!$f || $f->format('Y-m-d') !== $pedido['fecha_entrega'])  $errores['fecha_entrega'] = 'Elige una fecha válida.';
    if (!is_numeric($pedido['precio']) || $pedido['precio'] < 0)  $errores['precio'] = 'Escribe un precio válido (ej. 45.00).';

    if (!$errores) {
        $datos = [
            $pedido['cliente'], $pedido['telefono'], $pedido['producto'], $pedido['celebracion'],
            $pedido['tema'] ?: null, $pedido['fecha_entrega'], $pedido['mensaje'] ?: null,
            $pedido['precio'], $pedido['estado'],
        ];
        if ($id) {
            $st = db()->prepare('UPDATE pedidos SET cliente=?, telefono=?, producto=?, celebracion=?, tema=?,
                                 fecha_entrega=?, mensaje=?, precio=?, estado=? WHERE id=?');
            $st->execute([...$datos, $id]);
            flash("Pedido #$id actualizado correctamente.");
        } else {
            $st = db()->prepare('INSERT INTO pedidos (cliente, telefono, producto, celebracion, tema,
                                 fecha_entrega, mensaje, precio, estado) VALUES (?,?,?,?,?,?,?,?,?)');
            $st->execute($datos);
            flash('Pedido #' . db()->lastInsertId() . ' registrado correctamente.');
        }
        header('Location: admin.php');
        exit;
    }
}

function campo_error(array $errores, string $k): void
{
    if (isset($errores[$k])) echo '<p class="error">' . e($errores[$k]) . '</p>';
}

cabecera($id ? "Editar pedido #$id" : 'Nuevo pedido');
?>
<section class="titulo-seccion">
  <p class="etiqueta"><?= $id ? 'Editar' : 'Registrar' ?></p>
  <h1><?= $id ? "Editar pedido #$id" : 'Nuevo pedido' ?></h1>
  <p class="bajada"><?= $id ? 'Modifica los datos y guarda los cambios.' : 'Completa los datos del pedido de tu cliente.' ?></p>
</section>

<form class="formulario" method="post" novalidate>
  <input type="hidden" name="csrf" value="<?= csrf_token() ?>">
  <input type="hidden" name="id" value="<?= $id ?>">

  <div class="fila">
    <label>Nombre del cliente
      <input name="cliente" value="<?= e($pedido['cliente']) ?>" placeholder="Escribe el nombre" maxlength="100" required>
      <?php campo_error($errores, 'cliente'); ?>
    </label>
    <label>Teléfono / WhatsApp
      <input name="telefono" value="<?= e($pedido['telefono']) ?>" placeholder="Ej.: 954531249" maxlength="20" inputmode="tel" required>
      <?php campo_error($errores, 'telefono'); ?>
    </label>
  </div>

  <div class="fila">
    <label>Producto
      <select name="producto" id="producto">
        <?php foreach (PRODUCTOS as $o): ?><option value="<?= e($o) ?>" data-precio="<?= precio_de($o) ?>" <?= $pedido['producto'] === $o ? 'selected' : '' ?>><?= e($o) ?> — S/ <?= number_format(precio_de($o), 2) ?></option><?php endforeach; ?>
      </select>
      <?php campo_error($errores, 'producto'); ?>
    </label>
    <label>¿Qué celebra?
      <select name="celebracion">
        <?php foreach (CELEBRACIONES as $o): ?><option <?= $pedido['celebracion'] === $o ? 'selected' : '' ?>><?= e($o) ?></option><?php endforeach; ?>
      </select>
      <?php campo_error($errores, 'celebracion'); ?>
    </label>
  </div>

  <label>Personaje o tema (opcional)
    <input name="tema" value="<?= e($pedido['tema']) ?>" placeholder="Ej.: Stitch, mariposas, colores pastel" maxlength="120">
  </label>

  <div class="fila fila-3">
    <label>Fecha de entrega
      <input type="date" name="fecha_entrega" value="<?= e($pedido['fecha_entrega']) ?>" required>
      <?php campo_error($errores, 'fecha_entrega'); ?>
    </label>
    <label>Precio (S/)
      <input type="number" name="precio" id="precio" value="<?= e((string)$pedido['precio']) ?>" min="0" step="0.50" placeholder="45.00" required>
      <?php campo_error($errores, 'precio'); ?>
    </label>
    <label>Estado
      <select name="estado">
        <?php foreach (ESTADOS as $o): ?><option <?= $pedido['estado'] === $o ? 'selected' : '' ?>><?= e($o) ?></option><?php endforeach; ?>
      </select>
      <?php campo_error($errores, 'estado'); ?>
    </label>
  </div>

  <label>Mensaje o detalle (opcional)
    <textarea name="mensaje" rows="3" maxlength="255" placeholder="Ej.: Feliz cumpleaños, mamá"><?= e($pedido['mensaje']) ?></textarea>
  </label>

  <div class="botones">
    <button class="btn btn-primario" type="submit"><?= $id ? 'Guardar cambios' : 'Registrar pedido' ?></button>
    <a class="btn btn-secundario" href="admin.php">Cancelar</a>
  </div>
</form>
<script>
// Al cambiar el producto se pone su precio (se puede ajustar a mano si el diseño es especial)
document.getElementById('producto').addEventListener('change', e => {
  document.getElementById('precio').value = e.target.selectedOptions[0].dataset.precio;
});
</script>
<?php pie();
