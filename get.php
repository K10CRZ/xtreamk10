<?php
//ini_set('memory_limit', '512M'); // Aumenta para 512 MB

// Obtém os parâmetros da URL
$username = isset($_GET['username']) ? $_GET['username'] : null;
$password = isset($_GET['password']) ? $_GET['password'] : null;
$output = isset($_GET['output']) ? $_GET['output'] : "m3u8";

try {
    $hitLine = sprintf(
        "%s\t%s\t%s\t%s\t%s\n",
        date('Y-m-d H:i:s'),
        (string)($_SERVER['REMOTE_ADDR'] ?? ''),
        (string)($_SERVER['REQUEST_METHOD'] ?? ''),
        (string)($_SERVER['HTTP_USER_AGENT'] ?? ''),
        (string)($_SERVER['REQUEST_URI'] ?? '')
    );

    $hitPaths = [
        __DIR__ . DIRECTORY_SEPARATOR . 'get_hits.log',
    ];

    $tmpDir = (string)@sys_get_temp_dir();
    if ($tmpDir !== '') {
        $hitPaths[] = rtrim($tmpDir, "\\/") . DIRECTORY_SEPARATOR . 'get_hits.log';
    }

    $written = false;
    foreach ($hitPaths as $path) {
        $dir = (string)@dirname($path);
        if ($dir !== '' && @is_dir($dir) && @is_writable($dir)) {
            $res = @file_put_contents($path, $hitLine, FILE_APPEND | LOCK_EX);
            if ($res !== false) {
                $written = true;
                break;
            }
        }
    }

    if (!$written) {
        @error_log('GET_HIT\t' . rtrim($hitLine));
    }
} catch (Exception $e) {
}

// Valida os parâmetros
if (empty($username) || empty($password)) {
    die("Username e password são obrigatórios.");
}

// Conecta-se ao banco de dados de usuários
require_once($_SERVER["DOCUMENT_ROOT"] . '/api/controles/db.php');
require_once($_SERVER["DOCUMENT_ROOT"] . '/api/controles/funcoes_conexao.php');
$conexao = conectar_bd();
$query = "SELECT *
          FROM clientes
          WHERE usuario = :username AND senha = :password";
$statement = $conexao->prepare($query);
$statement->bindValue(':username', $username);
$statement->bindValue(':password', $password);
$statement->execute();
$result = $statement->fetch(PDO::FETCH_ASSOC);
if (!$result || ($result["Vencimento"] !== null && strtotime($result["Vencimento"]) < time())) {
    http_response_code(401); // 401 Unauthorized
    die("Username e password incorretos ou conta expirada.");
}

$pacote_id = $result["pacote_id"];

if (isset($_GET['username']) && isset($_GET['password'])) {
    // Obtém o host atual
    $hostUrl = $_SERVER['HTTP_HOST'];
    $scheme = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') ? 'https' : 'http';
    $baseUrl = $scheme . '://' . $hostUrl;

    // Se houver DNS personalizado configurado (revendedor_configuracoes), usa ele para gerar os links
    $adminId = isset($result['admin_id']) ? (int)$result['admin_id'] : 0;

    if ($adminId > 0 && function_exists('buscar_dns_personalizado')) {
        $dnsBaseUrl = buscar_dns_personalizado($adminId);
        if (is_string($dnsBaseUrl) && trim($dnsBaseUrl) !== '') {
            $baseUrl = rtrim(trim($dnsBaseUrl), '/');
        }
    }

    $idMode = isset($_GET['idmode']) ? strtolower(trim((string)$_GET['idmode'])) : 'epg';
    $compatMode = isset($_GET['compat']) ? strtolower(trim((string)$_GET['compat'])) : '';

    $probeMode = isset($_GET['probe']) && (string)$_GET['probe'] === '1';

    $m3uEscape = function ($value) {
        $value = (string)$value;
        $value = str_replace(["\r", "\n"], ' ', $value);
        $value = str_replace('"', "'", $value);
        return $value;
    };

    $xmlEntityEscape = function ($value) {
        $value = (string)$value;
        return htmlspecialchars($value, ENT_XML1 | ENT_QUOTES, 'UTF-8');
    };

    if ($probeMode) {
        header('Content-Type: text/plain; charset=utf-8');
        header('Cache-Control: no-store, no-cache, must-revalidate, max-age=0');
        header('Pragma: no-cache');
        echo "OK\n";
        echo "ua=" . (string)($_SERVER['HTTP_USER_AGENT'] ?? '') . "\n";
        echo "uri=" . (string)($_SERVER['REQUEST_URI'] ?? '') . "\n";
        echo "scheme=" . (string)$scheme . "\n";
        echo "baseUrl=" . (string)$baseUrl . "\n";
        exit;
    }

    // Define o arquivo temporário para o conteúdo M3U
    $tempFile = tempnam(sys_get_temp_dir(), 'playlist_') . '.m3u';

    // Abre o arquivo para escrita
    $fileHandle = fopen($tempFile, 'w');

    // Cabeçalho M3U
    $epgMode = isset($_GET['epg']) ? strtolower(trim((string)$_GET['epg'])) : '';
    if ($epgMode === 'xmltv') {
        $epgUrl = $baseUrl . '/xmltv.php?username=' . rawurlencode($username) . '&password=' . rawurlencode($password);
        if ($idMode === 'epg') {
            $epgUrl .= '&idmode=epg';
        }
    } else {
        // endpoint público (mais compatível com players)
        $epgUrl = $baseUrl . '/epg_public.php';
        if ($idMode === 'epg') {
            // Sem querystring para máxima compatibilidade
            // (epg_public.php já tem idmode=epg como padrão)
        } else {
            $epgUrl .= '?idmode=numeric';
        }
    }
    $epgUrlCompat = ($compatMode === 'dream') ? ($baseUrl . '/epg.xml') : $epgUrl;
    if ($compatMode === 'dream') {
        fwrite($fileHandle, "#EXTM3U url-tvg=\"{$epgUrlCompat}\" x-tvg-url=\"{$epgUrlCompat}\" tvg-url=\"{$epgUrlCompat}\"\n");
        fwrite($fileHandle, "#EXT-X-SESSION-DATA:DATA-ID=\"com.xui.1_5_12r2\"\n");
        fwrite($fileHandle, "#EXT-X-TVG-URL:{$epgUrlCompat}\n");
        fwrite($fileHandle, "#EXT-X-TVG-URL:\"{$epgUrlCompat}\"\n");
        fwrite($fileHandle, "#EXTVLCOPT:epg-url={$epgUrlCompat}\n");
    } else {
        fwrite($fileHandle, "#EXTM3U url-tvg=\"{$epgUrl}\" x-tvg-url=\"{$epgUrl}\" tvg-url=\"{$epgUrl}\"\n");
        fwrite($fileHandle, "#EXT-X-TVG-URL:\"{$epgUrl}\"\n");
        fwrite($fileHandle, "#EXT-X-TVG-URL:{$epgUrl}\n");
        fwrite($fileHandle, "#EXTVLCOPT:epg-url={$epgUrl}\n");
    }

    // Geração de canais e filmes (streams)
    $query = "
        SELECT s.id, s.name, s.stream_icon, s.category_id, s.stream_type, s.container_extension, s.epg_channel_id, c.nome AS category_name
        FROM streams s
        JOIN categoria c ON s.category_id = c.id
        JOIN pacote_categorias pc ON c.id = pc.categoria_id
        WHERE s.stream_type IN ('live', 'movie') AND pc.pacote_id = :pacote_id
    ";

    $stmt = $conexao->prepare($query);
    $stmt->bindParam(':pacote_id', $pacote_id, PDO::PARAM_INT);
    $stmt->execute();

    while ($stream = $stmt->fetch(PDO::FETCH_ASSOC)) {
        $epg_id = (string)$stream['id'];
        if ($idMode === 'epg') {
            $epgIdAlt = isset($stream['epg_channel_id']) ? trim((string)$stream['epg_channel_id']) : '';
            $epg_id = ($epgIdAlt !== '') ? $epgIdAlt : '';
        }
        if ($idMode === 'epg' && $compatMode === 'dream' && $epg_id !== '') {
            $epg_id_safe = $m3uEscape($xmlEntityEscape($epg_id));
        } else {
            $epg_id_safe = $m3uEscape($epg_id);
        }
        $tvg_name_safe = $m3uEscape((string)$stream['name']);
        $logo = isset($stream['stream_icon']) ? $m3uEscape($stream['stream_icon']) : '';
        $group = $m3uEscape((string)($stream['category_name'] ?? ''));
        $nameLine = $m3uEscape((string)$stream['name']);

        $line = "#EXTINF:-1 tvg-id=\"{$epg_id_safe}\" tvg-name=\"{$tvg_name_safe}\" tvg-logo=\"{$logo}\" ";
        $line .= "group-title=\"{$group}\",";
        $line .= $nameLine . "\n";
        if ($stream['stream_type'] === "live") {
            $line .= $baseUrl . "/live/$username/$password/" . $stream['id'] . ".".$output."\n";
        }else{
            $line .= $baseUrl . "/movie/$username/$password/" . $stream['id'] . ".".$stream['container_extension']."\n";
        }
        
        fwrite($fileHandle, $line);
    }

    // Geração de séries
    $query = "
        SELECT e.id, e.series_id, e.title, e.container_extension, e.movie_image, s.name AS series_name, s.category_id, c.nome AS category_name
        FROM series_episodes e
        JOIN series s ON e.series_id = s.id
        JOIN categoria c ON s.category_id = c.id
        JOIN pacote_categorias pc ON c.id = pc.categoria_id
        WHERE pc.pacote_id = :pacote_id
    ";

    $stmt = $conexao->prepare($query);
    $stmt->bindParam(':pacote_id', $pacote_id, PDO::PARAM_INT);
    $stmt->execute();

    while ($episode = $stmt->fetch(PDO::FETCH_ASSOC)) {
        $name = $episode['series_name'] . " - " . $episode['title'];
        $line = "#EXTINF:-1 tvg-id=\"\" tvg-name=\"" . htmlspecialchars($name) . "\" ";
        $line .= "tvg-logo=\"" . htmlspecialchars($episode['movie_image']) . "\" ";
     $line .= "group-title=\"" . htmlspecialchars((string) ($episode['category_name'] ?? '')) . "\",";
        $line .= htmlspecialchars($name) . "\n";
        $line .= $baseUrl . "/series/$username/$password/" . $episode['id'] .".".$episode['container_extension']." \n";
        fwrite($fileHandle, $line);
    }

    // Fecha o arquivo após escrever todo o conteúdo
    fclose($fileHandle);

    // Define os cabeçalhos para download do arquivo
    header('Content-Type: application/octet-stream');
    header('Content-Disposition: attachment; filename="'.$username.'.m3u"');
    header('Content-Length: ' . filesize($tempFile));

    // Lê o arquivo e envia para o cliente
    readfile($tempFile);

    // Remove o arquivo temporário
    unlink($tempFile);

    exit;
}
