<?php
function cabecera(string $titulo): void
{ ?>
<!DOCTYPE html>
<html lang="es">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title><?= e($titulo) ?> · Golden Bakery</title>
  <link rel="stylesheet" href="estilos.css">
</head>
<body>
<header class="encabezado">
  <div class="contenedor barra">
    <a class="marca" href="index.php">Golden Bakery</a>
    <nav>
      <a href="index.php">Ver sitio</a>
      <a href="admin.php">Registro de pedidos</a>
      <a class="btn btn-primario btn-chico" href="pedido.php">+ Nuevo pedido</a>
      <?php if (function_exists('jefe') && jefe()): ?>
        <span class="usuario"><?= e(jefe()['usuario']) ?></span>
        <a href="logout.php">Cerrar sesión</a>
      <?php endif; ?>
    </nav>
  </div>
</header>
<main class="contenedor">
<?php if ($m = flash()): ?>
  <div class="aviso" role="status"><?= e($m) ?></div>
<?php endif;
}

function pie(): void
{ ?>
</main>
<footer class="pie">Golden Bakery · Minitortas personalizadas · Huánuco, Perú · © <?= date('Y') ?></footer>
</body>
</html>
<?php }
