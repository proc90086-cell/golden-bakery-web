<?php
/**
 * (Página pública) Entrega los pedidos en JSON para copiarlos a XAMPP.
 * Solo responde si se envía el usuario y la contraseña de un jefe (POST).
 */
require __DIR__ . '/auth.php';
header('Content-Type: application/json; charset=utf-8');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    exit(json_encode(['error' => 'Usa POST']));
}

try {
    crear_tabla_usuarios();
    $st = db()->prepare('SELECT clave FROM usuarios WHERE usuario = ?');
    $st->execute([$_POST['usuario'] ?? '']);
    $hash = $st->fetchColumn();
    if (!$hash || !password_verify($_POST['clave'] ?? '', $hash)) {
        http_response_code(401);
        exit(json_encode(['error' => 'Usuario o contraseña de la página web incorrectos.']));
    }
    $pedidos = db()->query('SELECT * FROM pedidos ORDER BY id')->fetchAll();
    echo json_encode(['pedidos' => $pedidos], JSON_UNESCAPED_UNICODE);
} catch (PDOException $ex) {
    http_response_code(500);
    echo json_encode(['error' => 'Error de base de datos en la página web.']);
}
