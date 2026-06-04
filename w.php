<?php
require_once __DIR__ . '/api/controles/db.php';

$id = isset($_GET['id']) ? (int)$_GET['id'] : 0;
$sig = isset($_GET['sig']) ? (string)$_GET['sig'] : '';

if ($id <= 0 || $sig === '') {
    http_response_code(400);
    echo 'Link inválido.';
    exit;
}

$con = conectar_bd();

$stmt = $con->prepare('SELECT c.*, a.token AS admin_token FROM clientes c LEFT JOIN admin a ON c.admin_id = a.id WHERE c.id = :id LIMIT 1');
$stmt->bindValue(':id', $id, PDO::PARAM_INT);
$stmt->execute();
$row = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$row) {
    http_response_code(404);
    echo 'Cliente não encontrado.';
    exit;
}

$adminToken = (string)($row['admin_token'] ?? '');
$expected = hash_hmac('sha256', (string)$id, $adminToken);

if (!hash_equals($expected, $sig)) {
    http_response_code(403);
    echo 'Link inválido.';
    exit;
}

require_once __DIR__ . '/api/controles/funcoes_conexao.php';
$usuario = (string)($row['usuario'] ?? '');
$senha = (string)($row['senha'] ?? '');
$conexoes = (int)($row['conexoes'] ?? 0);
$Criado_em = (string)($row['Criado_em'] ?? '');
$Vencimento = $row['Vencimento'];
$Whatsapp = (string)($row['Whatsapp'] ?? '');
$admin_id = (int)($row['admin_id'] ?? 0);

$dns_base = buscar_dns_personalizado($admin_id);
$wa_phone = preg_replace('/\D+/', '', $Whatsapp);

$criacaoFmt = $Criado_em ? @date('d-m-Y H:i:s', @strtotime($Criado_em)) : '';
$validadeFmt = $Vencimento === null ? 'Nunca expira' : @date('d-m-Y H:i:s', @strtotime((string)$Vencimento));

$messageLines = [];
$messageLines[] = '✅ *Usuário:* ' . $usuario;
$messageLines[] = '✅ *Senha:* ' . $senha;
$messageLines[] = '🟠 *URL/Port:* ' . $dns_base;
$messageLines[] = '📶 *Máximo de conexões:* ' . ($conexoes === 0 ? 'Ilimitado' : $conexoes);
if ($criacaoFmt !== '') $messageLines[] = '🗓 *Data de Criado:* ' . $criacaoFmt;
$messageLines[] = '🗓 *Data de validade:* ' . $validadeFmt;
$messageLines[] = '';
$messageLines[] = '🟢 *Link (M3U):*';
$messageLines[] = $dns_base . '/get.php?username=' . $usuario . '&password=' . $senha . '&type=m3u_plus&output=ts';
$messageLines[] = '🟢 *Link (HLS):*';
$messageLines[] = $dns_base . '/get.php?username=' . $usuario . '&password=' . $senha . '&type=m3u_plus&output=m3u8';
$messageLines[] = '';
$messageLines[] = '🟢 *Link (M3U Encurtado):*';
$messageLines[] = $dns_base . '/m3u-ts/' . $usuario . '/' . $senha;
$messageLines[] = '🟢 *Link (HLS Encurtado):*';
$messageLines[] = $dns_base . '/m3u-m3u8/' . $usuario . '/' . $senha;
$messageLines[] = '';
$messageLines[] = '🟢 *Link (M3U SSIPTV Encurtado):*';
$messageLines[] = $dns_base . '/ss-ts/' . $usuario . '/' . $senha;
$messageLines[] = '🟢 *Link (HLS SSIPTV Encurtado):*';
$messageLines[] = $dns_base . '/ss-m3u8/' . $usuario . '/' . $senha;
$messageLines[] = '';
$messageLines[] = '♦️ *DNS STB:* Indisponivel';

$messageText = implode("\n", $messageLines);

$displayLines = [];
$displayLines[] = '✅ *Usuário:* ' . $usuario;
$displayLines[] = '✅ *Senha:* ' . $senha;
$displayLines[] = '🟠 *URL/Port:* ' . $dns_base;
$displayLines[] = '📶 *Máximo de conexões:* ' . ($conexoes === 0 ? 'Ilimitado' : $conexoes);
if ($criacaoFmt !== '') $displayLines[] = '🗓 *Data de Criado:* ' . $criacaoFmt;
$displayLines[] = '🗓 *Data de validade:* ' . $validadeFmt;
$displayLines[] = '';
$displayLines[] = 'Clique em "Abrir WhatsApp com mensagem" para ver todas informações.';

$displayText = implode("\n", $displayLines);

$displayHtml = htmlspecialchars($displayText, ENT_QUOTES, 'UTF-8');
$displayHtml = preg_replace(
    '/Clique em &quot;Abrir WhatsApp com mensagem&quot; para ver todas informações\./',
    '<span class="highlight">$0</span>',
    $displayHtml,
    1
);
$displayHtml = nl2br($displayHtml);

$waSendUrl = 'https://api.whatsapp.com/send?text=' . rawurlencode($messageText);
if ($wa_phone !== '') {
    $waSendUrl .= '&phone=' . rawurlencode($wa_phone);
}

?><!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="utf-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1" />
    <title>Dados do Acesso</title>
    <style>
        body { font-family: Arial, sans-serif; background:#0b1220; color:#e5e7eb; margin:0; padding:24px; }
        .card { max-width: 900px; margin: 0 auto; background:#111827; border:1px solid #1f2937; border-radius:12px; overflow:hidden; }
        .header { padding:16px 20px; background:#0ea5e9; color:#0b1220; font-weight:700; }
        .content { padding:18px 20px; }
        pre { white-space: pre-wrap; word-break: break-word; background:#0b1220; border:1px solid #1f2937; padding:14px; border-radius:10px; margin:0; }
        .highlight { display:inline-block; padding:6px 10px; border-radius:8px; background:#f59e0b; color:#0b1220; font-weight:700; }
        .actions { display:flex; gap:10px; flex-wrap:wrap; margin-top:14px; }
        .btn { border:0; padding:10px 14px; border-radius:10px; cursor:pointer; font-weight:700; }
        .btn-copy { background:#38bdf8; color:#0b1220; }
        .btn-wa { background:#22c55e; color:#052e16; text-decoration:none; display:inline-block; }
        .btn-wa2 { background:#1f2937; color:#e5e7eb; text-decoration:none; display:inline-block; border:1px solid #374151; }
        .muted { color:#9ca3af; font-size:12px; margin-top:10px; }
    </style>
</head>
<body>
    <div class="card">
        <div class="header">Dados do Acesso</div>
        <div class="content">
            <pre id="msg"><?php echo $displayHtml; ?></pre>
            <div class="actions">
                <button class="btn btn-copy" type="button" onclick="navigator.clipboard.writeText(document.getElementById('msg').innerText)">Copiar</button>
                <a class="btn btn-wa" href="<?php echo htmlspecialchars($waSendUrl, ENT_QUOTES, 'UTF-8'); ?>" target="_blank" rel="noopener">Abrir WhatsApp com mensagem</a>
            </div>
        </div>
    </div>
</body>
</html>
