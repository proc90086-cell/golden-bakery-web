<?php
/* Página pública (diseño de Figma). El formulario "Haz tu pedido" REGISTRA en la base de datos. */
require __DIR__ . '/db.php';

const WHATSAPP = '51954531249';

$galeria = [   // [imagen, título, categoría] en el mismo orden que el diseño
    ['hero-01-gatitos.jpg', 'Gatitos enamorados', 'Cumpleaños'],
    ['g02-superheroe.png', 'Superhéroe de cumpleaños', 'Personajes'],
    ['g03-mariposas.jpg', 'Mariposas en tonos rosa y coral', 'Cumpleaños'],
    ['g04-corazon-10-meses.jpg', 'Corazón de 10 meses', 'Aniversario'],
    ['g05-cerezas.jpg', 'Corazón con cerezas', 'Cumpleaños'],
    ['g06-policia.jpg', 'Tema policía', 'Graduación'],
    ['g07-spiderman.jpg', 'Tema Spider-Man', 'Personajes'],
    ['g08-stitch.jpg', 'Tema Stitch', 'Personajes'],
    ['g09-graduacion.jpg', 'Graduación verde y dorada', 'Graduación'],
    ['g10-corona.jpg', 'Corona de princesa', 'Cumpleaños'],
    ['g04-corazon-10-meses.jpg', 'Lazos rosados', 'Cumpleaños'],
    ['g12-meme.jpg', 'Meme de cumpleaños', 'Cumpleaños'],
];

$f = ['cliente' => '', 'telefono' => '', 'producto' => 'Minitorta personalizada', 'celebracion' => 'Cumpleaños', 'tema' => '', 'fecha_entrega' => '', 'mensaje' => ''];
$errores = [];
$whatsapp_url = null;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verificar_csrf();
    foreach ($f as $k => $v) $f[$k] = trim($_POST[$k] ?? '');

    if (mb_strlen($f['cliente']) < 2)                          $errores[] = 'Escribe tu nombre.';
    if (!preg_match('/^\+?[0-9 ]{6,15}$/', $f['telefono']))     $errores[] = 'Escribe un número de celular válido.';
    if (!isset(CATALOGO[$f['producto']]))                       $errores[] = 'Elige un producto.';
    if (!in_array($f['celebracion'], CELEBRACIONES, true))      $errores[] = 'Elige qué celebras.';
    $d = DateTime::createFromFormat('Y-m-d', $f['fecha_entrega']);
    if (!$d || $d->format('Y-m-d') !== $f['fecha_entrega'])     $errores[] = 'Elige la fecha de entrega.';

    if (!$errores) {
        try {
            $st = db()->prepare('INSERT INTO pedidos (cliente, telefono, producto, celebracion, tema, fecha_entrega, mensaje, precio, estado)
                                 VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)');
            $precio = precio_de($f['producto']);
            $st->execute([$f['cliente'], $f['telefono'], $f['producto'], $f['celebracion'],
                          $f['tema'] ?: null, $f['fecha_entrega'], $f['mensaje'] ?: null, $precio, 'Pendiente']);
            $n = db()->lastInsertId();
            $texto = "Hola Golden Bakery, soy {$f['cliente']}. Pedido #$n:\n"
                   . "- Producto: {$f['producto']} (S/ " . number_format($precio, 2) . ")\n"
                   . "- Celebración: {$f['celebracion']}\n"
                   . ($f['tema'] ? "- Personaje o tema: {$f['tema']}\n" : '')
                   . '- Fecha de entrega: ' . $d->format('d/m/Y') . "\n"
                   . ($f['mensaje'] ? "- Mensaje: {$f['mensaje']}\n" : '');
            $whatsapp_url = 'https://wa.me/' . WHATSAPP . '?text=' . rawurlencode($texto);
            $f = array_map(fn() => '', $f);
            $f['celebracion'] = 'Cumpleaños';
            $f['producto'] = 'Minitorta personalizada';
        } catch (PDOException $ex) {
            $errores[] = 'No pudimos guardar tu pedido en este momento. Escríbenos por WhatsApp.';
        }
    }
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>Golden Bakery · Minitortas personalizadas en Huánuco</title>
  <meta name="description" content="Minitortas personalizadas, cupcakes y combos de celebración en Huánuco.">
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=Fraunces:opsz,wght@9..144,600;9..144,700&family=Poppins:wght@400;500;600&display=swap" rel="stylesheet">
  <link rel="stylesheet" href="sitio.css">
</head>
<body>

<header class="encabezado">
  <nav class="contenedor barra">
    <a class="marca" href="#inicio">Golden Bakery</a>
    <div class="menu">
      <a href="#nosotros">Nosotros</a>
      <a href="#productos">Productos</a>
      <a href="#disenos">Diseños</a>
      <a href="#como-pedir">Cómo pedir</a>
      <a href="#contacto">Contacto</a>
      <a class="pestana-login" href="<?= isset($_SESSION['jefe']) ? 'admin.php' : 'login.php' ?>"><?= isset($_SESSION['jefe']) ? 'Registro de pedidos' : 'Iniciar sesión' ?></a>
    </div>
  </nav>
</header>

<section id="inicio" class="seccion crema">
  <div class="contenedor inicio">
    <div class="inicio-texto">
      <p class="etiqueta">Huánuco · Minitortas personalizadas</p>
      <h1>Una minitorta hecha a tu medida</h1>
      <p class="intro">En Golden Bakery diseñamos cada minitorta según lo que quieras celebrar: el personaje, el mensaje y los colores que elijas. Ideal para cumpleaños, aniversarios y graduaciones.</p>
      <div class="botones">
        <a class="btn btn-primario" href="#contacto">Pedir por WhatsApp</a>
        <a class="btn btn-secundario" href="#disenos">Ver diseños</a>
      </div>
    </div>
    <div class="collage" aria-hidden="true">
      <img class="foto f1" src="img/hero-01-gatitos.jpg" alt="">
      <img class="foto f2" src="img/hero-05-cerezas.jpg" alt="">
      <div class="foto f3"><img src="img/hero-10-corona.jpg" alt=""></div>
    </div>
  </div>
</section>

<section id="nosotros" class="seccion blanco">
  <div class="contenedor nosotros">
    <div>
      <p class="etiqueta">Sobre nosotros</p>
      <h2>Una pastelería de Huánuco con mucho detalle</h2>
      <p>Somos una pastelería especializada en minitortas personalizadas. Cada pedido empieza con una conversación: nos cuentas qué celebras, qué personaje o frase quieres y cómo lo imaginas, y nosotros lo convertimos en una minitorta única.</p>
      <p>Trabajamos por encargo, cuidando el sabor, la decoración y la presentación, para que cada regalo se vea tan bonito como se siente.</p>
    </div>
    <div class="datos">
      <div class="dato"><h3>A medida</h3><p>Diseñamos según tu idea.</p></div>
      <div class="dato"><h3>Hecho a mano</h3><p>Decoración cuidada en cada detalle.</p></div>
      <div class="dato"><h3>Para toda ocasión</h3><p>Cumpleaños, aniversarios y graduaciones.</p></div>
      <div class="dato"><h3>Desde Huánuco</h3><p>Pedidos coordinados por WhatsApp.</p></div>
    </div>
  </div>
</section>

<section id="productos" class="seccion crema">
  <div class="contenedor">
    <div class="titulo-centrado">
      <p class="etiqueta">Productos</p>
      <h2>Lo que puedes pedir</h2>
      <p>Desde una minitorta para una cena especial hasta un combo completo para toda la fiesta.</p>
    </div>
    <div class="catalogo">
      <?php $n = 0; foreach (CATALOGO as $nombre => [$precio, $detalle]): $n++; ?>
        <article class="tarjeta producto">
          <img src="img/insignia-<?= ($n - 1) % 3 + 1 ?>.svg" width="44" height="44" alt="">
          <h3><?= e($nombre) ?></h3>
          <p><?= e($detalle) ?></p>
          <div class="producto-pie">
            <span class="precio">S/ <?= number_format($precio, 2) ?></span>
            <a class="btn btn-secundario btn-pedir" href="#contacto" data-producto="<?= e($nombre) ?>">Pedir</a>
          </div>
        </article>
      <?php endforeach; ?>
    </div>
    <p class="nota-precios">Precios referenciales por unidad o caja. Diseños con más detalle pueden variar; te confirmamos el precio final por WhatsApp.</p>
  </div>
  </div>
</section>

<section id="disenos" class="seccion blanco">
  <div class="contenedor">
    <div class="titulo-centrado">
      <p class="etiqueta">Nuestros diseños</p>
      <h2>Inspírate con nuestras minitortas</h2>
      <p>Haz clic en una foto para verla más grande. Usa los filtros para encontrar el tipo de celebración que buscas.</p>
    </div>
    <div class="filtros" role="group" aria-label="Filtrar diseños">
      <?php foreach (['Todos', 'Cumpleaños', 'Aniversario', 'Graduación', 'Personajes'] as $i => $cat): ?>
        <button type="button" class="filtro<?= $i === 0 ? ' activo' : '' ?>" data-cat="<?= e($cat) ?>"><?= e($cat) ?></button>
      <?php endforeach; ?>
    </div>
    <div class="galeria">
      <?php foreach ($galeria as [$img, $titulo, $cat]): ?>
        <figure class="foto-galeria" data-cat="<?= e($cat) ?>">
          <button type="button" class="ampliar" data-src="img/<?= e($img) ?>" data-titulo="<?= e($titulo) ?>">
            <img src="img/<?= e($img) ?>" alt="<?= e($titulo) ?>" loading="lazy">
          </button>
          <figcaption><strong><?= e($titulo) ?></strong><span><?= e($cat) ?></span></figcaption>
        </figure>
      <?php endforeach; ?>
    </div>
  </div>
</section>

<section id="como-pedir" class="seccion crema">
  <div class="contenedor">
    <div class="titulo-centrado">
      <p class="etiqueta">Cómo pedir</p>
      <h2>Tu minitorta en tres pasos</h2>
      <p>Pide con anticipación para que podamos preparar tu diseño con calma.</p>
    </div>
    <div class="tarjetas">
      <article class="tarjeta"><span class="numero">1</span><h3>Elige o cuéntanos tu idea</h3><p>Escoge un diseño de la galería o envíanos el personaje, la frase o los colores que quieres.</p></article>
      <article class="tarjeta"><span class="numero">2</span><h3>Confirmamos los detalles</h3><p>Coordinamos el tamaño, el sabor, el mensaje y la fecha de entrega.</p></article>
      <article class="tarjeta"><span class="numero">3</span><h3>Recibe tu minitorta</h3><p>La preparamos con tiempo para que llegue lista en la fecha de tu celebración.</p></article>
    </div>
  </div>
</section>

<section id="contacto" class="seccion blanco">
  <div class="contenedor contacto">
    <div class="contacto-datos">
      <p class="etiqueta">Contacto</p>
      <h2>Haz tu pedido</h2>
      <p>Completa el formulario y se abrirá WhatsApp con tu pedido listo para enviar.</p>
      <div class="info"><span>WhatsApp</span><strong>+51 954531249</strong></div>
      <div class="info"><span>Ubicación</span><strong>Huánuco, Perú</strong></div>
      <div class="info"><span>Horario</span><strong>Consulta disponibilidad por WhatsApp</strong></div>
    </div>

    <form class="formulario" method="post" action="#contacto">
      <?php if ($whatsapp_url): ?>
        <div class="aviso ok">
          ¡Gracias! Tu pedido quedó registrado. Ahora envíalo por WhatsApp para confirmarlo.
          <a class="btn btn-primario" href="<?= e($whatsapp_url) ?>" target="_blank" rel="noopener">Abrir WhatsApp</a>
        </div>
      <?php elseif ($errores): ?>
        <div class="aviso error"><?= implode('<br>', array_map('e', $errores)) ?></div>
      <?php endif; ?>
      <input type="hidden" name="csrf" value="<?= csrf_token() ?>">
      <label>Tu nombre<input name="cliente" value="<?= e($f['cliente']) ?>" placeholder="Escribe tu nombre" required maxlength="100"></label>
      <label>Tu celular (WhatsApp)<input name="telefono" value="<?= e($f['telefono']) ?>" placeholder="Ej.: 954531249" required inputmode="tel" maxlength="20"></label>
      <label>Producto
        <select name="producto" id="producto">
          <?php foreach (CATALOGO as $nombre => [$precio]): ?>
            <option value="<?= e($nombre) ?>" <?= $f['producto'] === $nombre ? 'selected' : '' ?>><?= e($nombre) ?> — S/ <?= number_format($precio, 2) ?></option>
          <?php endforeach; ?>
        </select>
      </label>
      <label>¿Qué celebras?
        <select name="celebracion">
          <?php foreach (CELEBRACIONES as $c): ?><option <?= $f['celebracion'] === $c ? 'selected' : '' ?>><?= e($c) ?></option><?php endforeach; ?>
        </select>
      </label>
      <label>Personaje o tema (opcional)<input name="tema" value="<?= e($f['tema']) ?>" placeholder="Ej.: Stitch, mariposas, colores pastel" maxlength="120"></label>
      <label>Fecha de entrega<input type="date" name="fecha_entrega" value="<?= e($f['fecha_entrega']) ?>" min="<?= date('Y-m-d') ?>" required></label>
      <label>Mensaje o detalle (opcional)<textarea name="mensaje" rows="3" placeholder="Ej.: Feliz cumpleaños, mamá" maxlength="255"><?= e($f['mensaje']) ?></textarea></label>
      <button class="btn btn-primario ancho" type="submit">Enviar pedido por WhatsApp</button>
    </form>
  </div>
</section>

<footer class="pie">
  Golden Bakery · Minitortas personalizadas · Huánuco, Perú · © <?= date('Y') ?>
  · <a href="login.php">Acceso para jefes</a>
</footer>

<dialog id="visor" class="visor">
  <button type="button" class="cerrar" aria-label="Cerrar">×</button>
  <img src="" alt="">
  <p></p>
</dialog>

<script>
// Botón "Pedir" de cada producto: lo deja elegido en el formulario
document.querySelectorAll('.btn-pedir').forEach(b => b.addEventListener('click', () => {
  document.getElementById('producto').value = b.dataset.producto;
}));
// Filtros de la galería
document.querySelectorAll('.filtro').forEach(b => b.addEventListener('click', () => {
  document.querySelectorAll('.filtro').forEach(x => x.classList.toggle('activo', x === b));
  document.querySelectorAll('.foto-galeria').forEach(f => {
    f.hidden = b.dataset.cat !== 'Todos' && f.dataset.cat !== b.dataset.cat;
  });
}));
// Ver la foto más grande
const visor = document.getElementById('visor');
document.querySelectorAll('.ampliar').forEach(b => b.addEventListener('click', () => {
  visor.querySelector('img').src = b.dataset.src;
  visor.querySelector('img').alt = b.dataset.titulo;
  visor.querySelector('p').textContent = b.dataset.titulo;
  visor.showModal();
}));
visor.addEventListener('click', e => { if (e.target === visor || e.target.classList.contains('cerrar')) visor.close(); });
</script>
</body>
</html>
