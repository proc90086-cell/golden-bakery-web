<?php
/* Pestaña "Iniciar sesión" para los jefes */
require __DIR__ . '/auth.php';

if (jefe()) { header('Location: admin.php'); exit; }

$error = null;
$usuario = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verificar_csrf();
    $usuario = trim($_POST['usuario'] ?? '');
    try {
        if (iniciar_sesion($usuario, $_POST['clave'] ?? '')) {
            header('Location: admin.php');
            exit;
        }
        $error = 'Usuario o contraseña incorrectos.';
    } catch (PDOException $ex) {
        $error = 'No se pudo conectar con la base de datos. ¿Están encendidos Apache y MySQL en XAMPP?';
    }
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>Iniciar sesión · Golden Bakery</title>
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=Fraunces:opsz,wght@9..144,600;9..144,700&family=Poppins:wght@400;500;600&display=swap" rel="stylesheet">
  <link rel="stylesheet" href="sitio.css">
</head>
<body>
<header class="encabezado">
  <nav class="contenedor barra">
    <a class="marca" href="index.php">Golden Bakery</a>
    <div class="menu">
      <a href="index.php">Volver al sitio</a>
    </div>
  </nav>
</header>

<section class="seccion crema">
  <div class="contenedor login">
    <form class="formulario" method="post">
      <div class="titulo-login">
        <p class="etiqueta">Acceso para jefes</p>
        <h2>Iniciar sesión</h2>
        <p>Ingresa para ver el registro de pedidos.</p>
      </div>
      <?php if ($error): ?><div class="aviso error"><?= e($error) ?></div><?php endif; ?>
      <input type="hidden" name="csrf" value="<?= csrf_token() ?>">
      <label>Usuario<input name="usuario" value="<?= e($usuario) ?>" autocomplete="username" required autofocus></label>
      <label>Contraseña<input type="password" name="clave" autocomplete="current-password" required></label>
      <button class="btn btn-primario ancho" type="submit">Ingresar</button>
    </form>
  </div>
</section>

<footer class="pie">Golden Bakery · Minitortas personalizadas · Huánuco, Perú · © <?= date('Y') ?></footer>
</body>
</html>
