<?php
/**
 * Conexión a la base de datos.
 * Los datos de conexión se leen de VARIABLES DE ENTORNO (nunca se escriben en el código):
 *   DB_HOST, DB_PORT, DB_NAME, DB_USER, DB_PASS, DB_SSL (true/false)
 * En la nube (Render) se configuran en "Environment". En tu PC puedes usar XAMPP
 * con los valores por defecto (localhost, root, sin contraseña).
 */

function env(string $key, ?string $default = null): ?string
{
    $v = getenv($key);
    return ($v === false || $v === '') ? $default : $v;
}

function db(): PDO
{
    static $pdo = null;
    if ($pdo) return $pdo;

    $opts = [
        PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        PDO::ATTR_EMULATE_PREPARES   => false,
    ];

    if (env('DB_DRIVER') === 'sqlite') {               // solo para pruebas rápidas
        $pdo = new PDO('sqlite:' . env('DB_NAME', __DIR__ . '/local.sqlite'), null, null, $opts);
    } else {
        $host = env('DB_HOST', 'localhost');
        $port = env('DB_PORT', '3306');
        $name = env('DB_NAME', 'golden_bakery');
        $dsn  = "mysql:host=$host;port=$port;dbname=$name;charset=utf8mb4";

        // Las bases en la nube (TiDB Cloud, Aiven…) exigen conexión cifrada (SSL/TLS)
        if (filter_var(env('DB_SSL', 'false'), FILTER_VALIDATE_BOOLEAN)) {
            $opts[PDO::MYSQL_ATTR_SSL_CA] = env('DB_SSL_CA', '/etc/ssl/certs/ca-certificates.crt');
            $opts[PDO::MYSQL_ATTR_SSL_VERIFY_SERVER_CERT] = true;
        }
        try {
            $pdo = new PDO($dsn, env('DB_USER', 'root'), env('DB_PASS', ''), $opts);
        } catch (PDOException $ex) {
            // 1049 = la base no existe (ej. XAMPP recién instalado): se crea y se vuelve a conectar
            if ((int)($ex->errorInfo[1] ?? 0) !== 1049 && !str_contains($ex->getMessage(), '[1049]')) throw $ex;
            $srv = new PDO("mysql:host=$host;port=$port;charset=utf8mb4", env('DB_USER', 'root'), env('DB_PASS', ''), $opts);
            $srv->exec("CREATE DATABASE IF NOT EXISTS `$name` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci");
            $pdo = new PDO($dsn, env('DB_USER', 'root'), env('DB_PASS', ''), $opts);
        }
    }

    crear_tabla($pdo);
    return $pdo;
}

/** Crea la tabla automáticamente la primera vez (equivale a ejecutar schema.sql). */
function crear_tabla(PDO $pdo): void
{
    $sqlite = $pdo->getAttribute(PDO::ATTR_DRIVER_NAME) === 'sqlite';
    $id     = $sqlite ? 'INTEGER PRIMARY KEY AUTOINCREMENT' : 'INT AUTO_INCREMENT PRIMARY KEY';
    $pdo->exec("CREATE TABLE IF NOT EXISTS pedidos (
        id            $id,
        cliente       VARCHAR(100) NOT NULL,
        telefono      VARCHAR(20)  NOT NULL,
        producto      VARCHAR(60)  NOT NULL,
        celebracion   VARCHAR(40)  NOT NULL,
        tema          VARCHAR(120),
        fecha_entrega DATE         NOT NULL,
        mensaje       VARCHAR(255),
        precio        DECIMAL(8,2) NOT NULL DEFAULT 0,
        estado        VARCHAR(20)  NOT NULL DEFAULT 'Pendiente',
        creado_en     TIMESTAMP    DEFAULT CURRENT_TIMESTAMP
    )");
}

/* ---------- utilidades comunes ---------- */

/* Catálogo: nombre => [precio en soles, detalle]. Precios accesibles para Huánuco. */
const CATALOGO = [
    'Bento cake'                    => [25, 'Mini torta de 10 cm en cajita, 2 a 3 porciones, con frase corta.'],
    'Minitorta personalizada'       => [35, 'Torta de 12 cm, 4 a 6 porciones, con colores y mensaje a tu elección.'],
    'Minitorta con personaje'       => [45, 'Torta de 12 cm, 6 porciones, con personaje o topper temático.'],
    'Torta mediana personalizada'   => [80, 'Torta de 18 cm, 12 a 15 porciones, ideal para la fiesta.'],
    'Torta grande personalizada'    => [120, 'Torta de 24 cm, 25 a 30 porciones, para eventos grandes.'],
    'Cupcakes decorados'            => [30, 'Caja de 6 cupcakes con crema y decoración a juego.'],
    'Cupcakes decorados x12'        => [55, 'Caja de 12 cupcakes decorados para compartir.'],
    'Galletas decoradas'            => [18, 'Caja de 6 galletas de mantequilla decoradas con glasé.'],
    'Cake pops'                     => [24, 'Caja de 6 cake pops de chocolate decorados.'],
    'Brownies decorados'            => [20, 'Caja de 6 brownies de chocolate con toppings.'],
    'Box sorpresa'                  => [45, 'Bento cake + 4 cupcakes + tarjeta, listo para regalar.'],
    'Combo de celebración'          => [60, 'Minitorta personalizada + 6 cupcakes a juego.'],
];
const PRODUCTOS    = ['Bento cake', 'Minitorta personalizada', 'Minitorta con personaje', 'Torta mediana personalizada',
                      'Torta grande personalizada', 'Cupcakes decorados', 'Cupcakes decorados x12', 'Galletas decoradas',
                      'Cake pops', 'Brownies decorados', 'Box sorpresa', 'Combo de celebración'];

function precio_de(string $producto): float
{
    return (float)(CATALOGO[$producto][0] ?? 0);
}
const CELEBRACIONES = ['Cumpleaños', 'Aniversario', 'Graduación', 'Personajes', 'Otro'];
const ESTADOS      = ['Pendiente', 'En preparación', 'Entregado', 'Cancelado'];

function e(?string $s): string
{
    return htmlspecialchars((string)$s, ENT_QUOTES, 'UTF-8');
}

session_start();

function csrf_token(): string
{
    return $_SESSION['csrf'] ??= bin2hex(random_bytes(16));
}

function verificar_csrf(): void
{
    if (!hash_equals($_SESSION['csrf'] ?? '', $_POST['csrf'] ?? '')) {
        http_response_code(400);
        exit('Solicitud no válida. Vuelve a intentarlo.');
    }
}

function flash(?string $msg = null): ?string
{
    if ($msg !== null) { $_SESSION['flash'] = $msg; return null; }
    $m = $_SESSION['flash'] ?? null;
    unset($_SESSION['flash']);
    return $m;
}
