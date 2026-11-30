<?php
function cabecera(string $titulo): void
{ ?>
<!DOCTYPE html>
<html lang="es">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title><?= e($titulo) ?> · Golden Bakery</title>
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=Fraunces:opsz,wght@9..144,600&family=Poppins:wght@400;500;600&display=swap" rel="stylesheet">
  <link rel="stylesheet" href="estilos.css">
</head>
<body>
<header class="encabezado">
  <div class="contenedor barra">
    <a class="marca" href="index.php">Golden Bakery</a>
    <nav>
      <a href="index.php">Pedidos</a>
      <a class="btn btn-primario btn-chico" href="pedido.php">+ Nuevo pedido</a>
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
