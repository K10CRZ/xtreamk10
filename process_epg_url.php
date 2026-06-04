<?php
@ini_set('memory_limit', '512M');
@set_time_limit(0);

require_once(__DIR__ . '/api/controles/db.php');

header('Content-Type: application/json; charset=utf-8');

function epg_xmltv_to_mysql_datetime_url($s)
{
    if (!is_string($s) || $s === '') return null;
    $s = trim($s);
    if (preg_match('/^(\d{14})/', $s, $m)) {
        $v = $m[1];
        $dt = DateTime::createFromFormat('YmdHis', $v);
        if ($dt instanceof DateTime) return $dt->format('Y-m-d H:i:s');
    }
    $ts = strtotime($s);
    if ($ts === false) return null;
    return date('Y-m-d H:i:s', $ts);
}

function epg_url_ensure_tables(PDO $pdo): void
{
    $pdo->exec("CREATE TABLE IF NOT EXISTS epg_channels (
        id VARCHAR(255) NOT NULL,
        name VARCHAR(255) NULL,
        display_name VARCHAR(255) NULL,
        icon_url TEXT NULL,
        updated_at TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
        PRIMARY KEY (id),
        INDEX idx_name (name)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci");

    $pdo->exec("CREATE TABLE IF NOT EXISTS epg_data (
        id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
        channel_id VARCHAR(255) NOT NULL,
        start_time DATETIME NOT NULL,
        end_time DATETIME NOT NULL,
        title TEXT NOT NULL,
        description TEXT NULL,
        PRIMARY KEY (id),
        INDEX idx_channel_start (channel_id, start_time),
        INDEX idx_start_time (start_time),
        INDEX idx_end_time (end_time)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci");
}

function epg_download($url)
{
    $ch = curl_init();
    curl_setopt_array($ch, [
        CURLOPT_URL => $url,
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_FOLLOWLOCATION => true,
        CURLOPT_CONNECTTIMEOUT => 20,
        CURLOPT_TIMEOUT => 120,
        CURLOPT_SSL_VERIFYPEER => false,
        CURLOPT_SSL_VERIFYHOST => false,
        CURLOPT_USERAGENT => 'EPG-Importer/1.0',
    ]);
    $data = curl_exec($ch);
    $err = curl_error($ch);
    $code = (int)curl_getinfo($ch, CURLINFO_HTTP_CODE);
    curl_close($ch);

    if ($data === false || $code >= 400) {
        throw new Exception('Falha ao baixar EPG: ' . ($err ?: ('HTTP ' . $code)));
    }
    return $data;
}

try {
    $url = isset($_GET['url']) ? trim((string)$_GET['url']) : '';
    if ($url === '') {
        throw new Exception('Parâmetro url é obrigatório');
    }

    $raw = epg_download($url);

    // tenta detectar gzip pelo começo (1F 8B)
    if (strlen($raw) >= 2 && ord($raw[0]) === 0x1f && ord($raw[1]) === 0x8b) {
        $decoded = @gzdecode($raw);
        if ($decoded !== false) {
            $raw = $decoded;
        }
    }

    if (stripos(ltrim($raw), '<tv') === false && stripos(ltrim($raw), '<?xml') === false) {
        throw new Exception('Conteúdo baixado não parece XMLTV');
    }

    $xml = @simplexml_load_string($raw);
    if (!$xml) {
        throw new Exception('Falha ao ler XML');
    }

    $pdo = conectar_bd();
    if (!$pdo) throw new Exception('Falha ao conectar ao banco');
    epg_url_ensure_tables($pdo);

    $cutoff = new DateTime('today');
    $cutoffStr = $cutoff->format('Y-m-d 00:00:00');

    $pdo->beginTransaction();

    $stmtUpsertChannel = $pdo->prepare(
        "INSERT INTO epg_channels (id, name, display_name, icon_url) VALUES (:id, :name, :display_name, :icon_url)
         ON DUPLICATE KEY UPDATE name = VALUES(name), display_name = VALUES(display_name), icon_url = VALUES(icon_url)"
    );
    $stmtDelete = $pdo->prepare('DELETE FROM epg_data WHERE channel_id = :cid AND start_time >= :cutoff');
    $stmtInsert = $pdo->prepare('INSERT INTO epg_data (channel_id, start_time, end_time, title, description) VALUES (:cid, :st, :et, :t, :d)');

    $channelsImported = 0;
    $programsImported = 0;

    // canais
    if (isset($xml->channel)) {
        foreach ($xml->channel as $ch) {
            $cid = trim((string)$ch['id']);
            if ($cid === '') continue;
            $name = trim((string)$ch->{'display-name'});
            $icon = '';
            if (isset($ch->icon)) {
                $icon = trim((string)$ch->icon['src']);
            }

            $stmtUpsertChannel->execute([
                ':id' => $cid,
                ':name' => ($name !== '' ? $name : $cid),
                ':display_name' => ($name !== '' ? $name : $cid),
                ':icon_url' => ($icon !== '' ? $icon : null),
            ]);
        }
    }

    // programas
    if (isset($xml->programme)) {
        foreach ($xml->programme as $p) {
            $cid = trim((string)$p['channel']);
            if ($cid === '') continue;

            $start = epg_xmltv_to_mysql_datetime_url((string)$p['start']);
            $stop = epg_xmltv_to_mysql_datetime_url((string)$p['stop']);
            if (!$start || !$stop) continue;
            if ($start < $cutoffStr) continue;

            $title = trim((string)$p->title);
            if ($title === '') $title = '-';
            $desc = trim((string)$p->desc);
            if ($desc === '') $desc = null;

            // delete apenas 1x por canal (lazy)
            static $deleted = [];
            if (!isset($deleted[$cid])) {
                $stmtDelete->execute([':cid' => $cid, ':cutoff' => $cutoffStr]);
                $deleted[$cid] = true;
                $channelsImported++;
            }

            $stmtInsert->execute([
                ':cid' => $cid,
                ':st' => $start,
                ':et' => $stop,
                ':t' => $title,
                ':d' => $desc,
            ]);
            $programsImported++;
        }
    }

    $pdo->commit();

    echo json_encode([
        'success' => true,
        'message' => 'Importação via URL concluída',
        'channels' => $channelsImported,
        'programs' => $programsImported,
    ], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
} catch (Throwable $e) {
    if (isset($pdo) && $pdo instanceof PDO && $pdo->inTransaction()) {
        $pdo->rollBack();
    }
    http_response_code(500);
    echo json_encode([
        'success' => false,
        'message' => $e->getMessage(),
    ], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
}
