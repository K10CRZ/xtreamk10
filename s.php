<?php
require_once __DIR__ . '/api/controles/db.php';

$id = isset($_GET['id']) ? (int)$_GET['id'] : 0;
$pfx = isset($_GET['pfx']) ? (string)$_GET['pfx'] : '';

if ($id <= 0 || $pfx === '') {
    http_response_code(400);
    echo 'Link inválido.';
    exit;
}

$con = conectar_bd();

$stmt = $con->prepare('SELECT c.id, a.token AS admin_token FROM clientes c LEFT JOIN admin a ON c.admin_id = a.id WHERE c.id = :id LIMIT 1');
$stmt->bindValue(':id', $id, PDO::PARAM_INT);
$stmt->execute();
$row = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$row) {
    http_response_code(404);
    echo 'Link inválido.';
    exit;
}

$adminToken = (string)($row['admin_token'] ?? '');
$sig = hash_hmac('sha256', (string)$id, $adminToken);

// valida apenas um prefixo para manter o link curto
$expectedPfx = substr($sig, 0, strlen($pfx));
if (!hash_equals($expectedPfx, $pfx)) {
    http_response_code(403);
    echo 'Link inválido.';
    exit;
}

$host = $_SERVER['HTTP_HOST'] ?? '';
if ($host === '') {
    http_response_code(500);
    echo 'Erro.';
    exit;
}

$dest = 'https://' . $host . '/w/' . (int)$id . '/' . $sig;
header('Location: ' . $dest, true, 302);
exit;
