<?php
/**
 * Inicio de sesión de los jefes.
 * Los usuarios se guardan en la tabla `usuarios` (contraseña cifrada con password_hash).
 * La primera vez se crea un usuario inicial con JEFE_USUARIO / JEFE_CLAVE
 * (por defecto: jefe / GoldenBakery2026). Cámbialo desde phpMyAdmin o con otras variables.
 */
require_once __DIR__ . '/db.php';

function crear_tabla_usuarios(): void
{
    $pdo = db();
    $sqlite = $pdo->getAttribute(PDO::ATTR_DRIVER_NAME) === 'sqlite';
    $id = $sqlite ? 'INTEGER PRIMARY KEY AUTOINCREMENT' : 'INT AUTO_INCREMENT PRIMARY KEY';
    $pdo->exec("CREATE TABLE IF NOT EXISTS usuarios (
        id       $id,
        usuario  VARCHAR(50)  NOT NULL UNIQUE,
        nombre   VARCHAR(100) NOT NULL,
        clave    VARCHAR(255) NOT NULL
    )");
    if ((int)$pdo->query('SELECT COUNT(*) FROM usuarios')->fetchColumn() === 0) {
        // En XAMPP (sin DB_HOST) se usa la clave de ejemplo; en internet se exige JEFE_CLAVE.
        $clave = env('JEFE_CLAVE') ?? (env('DB_HOST') ? null : 'GoldenBakery2026');
        if ($clave === null) return;
        $st = $pdo->prepare('INSERT INTO usuarios (usuario, nombre, clave) VALUES (?, ?, ?)');
        $st->execute([env('JEFE_USUARIO', 'jefe'), 'Jefe Golden Bakery', password_hash($clave, PASSWORD_DEFAULT)]);
    }
}

function iniciar_sesion(string $usuario, string $clave): bool
{
    crear_tabla_usuarios();
    $st = db()->prepare('SELECT * FROM usuarios WHERE usuario = ?');
    $st->execute([$usuario]);
    $u = $st->fetch();
    if (!$u || !password_verify($clave, $u['clave'])) return false;
    session_regenerate_id(true);
    $_SESSION['jefe'] = ['id' => $u['id'], 'usuario' => $u['usuario'], 'nombre' => $u['nombre']];
    return true;
}

function jefe(): ?array
{
    return $_SESSION['jefe'] ?? null;
}

/** Úsalo al inicio de cada página privada. */
function requiere_login(): void
{
    if (!jefe()) {
        header('Location: login.php');
        exit;
    }
}
