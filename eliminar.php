<?php
/* ELIMINAR un pedido (solo por POST, con token CSRF) */
require __DIR__ . '/db.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') { header('Location: index.php'); exit; }
verificar_csrf();

$id = (int)($_POST['id'] ?? 0);
$st = db()->prepare('DELETE FROM pedidos WHERE id = ?');
$st->execute([$id]);

flash($st->rowCount() ? "Pedido #$id eliminado." : 'El pedido ya no existía.');
header('Location: index.php');
