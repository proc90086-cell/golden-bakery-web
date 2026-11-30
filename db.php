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

const PRODUCTOS    = ['Minitorta personalizada', 'Cupcakes decorados', 'Combo de celebración'];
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
