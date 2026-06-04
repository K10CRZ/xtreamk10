<?php
session_start();
require_once(__DIR__ . '/api/controles/db.php');

header('Content-Type: application/json; charset=utf-8');

if (!isset($_SESSION['nivel_admin']) || (int)$_SESSION['nivel_admin'] !== 1) {
    http_response_code(403);
    echo json_encode(['success' => false, 'message' => 'Acesso negado'], JSON_UNESCAPED_UNICODE);
    exit;
}

function epg_iso_to_mysql_datetime($iso)
{
    if (!is_string($iso) || $iso === '') return null;
    $ts = strtotime($iso);
    if ($ts === false) return null;
    return date('Y-m-d H:i:s', $ts);
}

function epg_xmltv_to_mysql_datetime($s)
{
    if (!is_string($s) || $s === '') return null;
    $s = trim($s);

    // formatos comuns: YYYYMMDDHHMMSS, ou YYYYMMDDHHMMSS +0000
    if (preg_match('/^(\d{14})/', $s, $m)) {
        $v = $m[1];
        $dt = DateTime::createFromFormat('YmdHis', $v);
        if ($dt instanceof DateTime) return $dt->format('Y-m-d H:i:s');
    }

    $ts = strtotime($s);
    if ($ts === false) return null;
    return date('Y-m-d H:i:s', $ts);
}

try {
    $raw = file_get_contents('php://input');
    $payload = json_decode($raw, true);

    if (!is_array($payload)) {
        throw new Exception('JSON inválido');
    }

    $channels = $payload['channels'] ?? null;
    if (!is_array($channels)) {
        throw new Exception('Payload inválido: channels');
    }

    $filterDate = isset($payload['filterDate']) ? (string)$payload['filterDate'] : 'today';

    $cutoff = new DateTime('today');
    if ($filterDate === 'tomorrow') {
        $cutoff->modify('+1 day');
    }
    $cutoffStr = $cutoff->format('Y-m-d 00:00:00');

    $pdo = conectar_bd();
    if (!$pdo) {
        throw new Exception('Falha ao conectar ao banco');
    }

    $pdo->beginTransaction();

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

    $stmtUpsertChannel = $pdo->prepare(
        "INSERT INTO epg_channels (id, name, display_name, icon_url) VALUES (:id, :name, :display_name, :icon_url)
         ON DUPLICATE KEY UPDATE name = VALUES(name), display_name = VALUES(display_name), icon_url = VALUES(icon_url)"
    );

    $stmtDeleteEpg = $pdo->prepare('DELETE FROM epg_data WHERE channel_id = :cid AND start_time >= :cutoff');

    $stmtInsertEpg = $pdo->prepare(
        'INSERT INTO epg_data (channel_id, start_time, end_time, title, description)
         VALUES (:channel_id, :start_time, :end_time, :title, :description)'
    );

    $totalPrograms = 0;
    $totalChannels = 0;

    foreach ($channels as $ch) {
        if (!is_array($ch)) continue;

        $cid = isset($ch['id']) ? trim((string)$ch['id']) : '';
        if ($cid === '') continue;

        $name = isset($ch['name']) ? (string)$ch['name'] : null;
        $displayName = isset($ch['displayName']) ? (string)$ch['displayName'] : null;
        $icon = isset($ch['icon']) ? (string)$ch['icon'] : null;

        $stmtUpsertChannel->execute([
            ':id' => $cid,
            ':name' => $name,
            ':display_name' => $displayName,
            ':icon_url' => $icon,
        ]);

        $stmtDeleteEpg->execute([':cid' => $cid, ':cutoff' => $cutoffStr]);

        $programs = $ch['programs'] ?? [];
        if (!is_array($programs)) $programs = [];

        $insertedForChannel = 0;
        foreach ($programs as $p) {
            if (!is_array($p)) continue;

            $start = isset($p['start']) ? epg_xmltv_to_mysql_datetime((string)$p['start']) : null;
            $stop = isset($p['stop']) ? epg_xmltv_to_mysql_datetime((string)$p['stop']) : null;
            if ($start === null || $stop === null) continue;

            // Reaplica corte no servidor por segurança
            if ($start < $cutoffStr) continue;

            $title = isset($p['title']) ? trim((string)$p['title']) : '';
            if ($title === '') $title = '-';

            $desc = null;
            if (isset($p['description']) && (string)$p['description'] !== '') {
                $desc = (string)$p['description'];
            } elseif (isset($p['subTitle']) && (string)$p['subTitle'] !== '') {
                $desc = (string)$p['subTitle'];
            }

            $stmtInsertEpg->execute([
                ':channel_id' => $cid,
                ':start_time' => $start,
                ':end_time' => $stop,
                ':title' => $title,
                ':description' => $desc,
            ]);

            $insertedForChannel++;
        }

        if ($insertedForChannel > 0) {
            $totalChannels++;
            $totalPrograms += $insertedForChannel;
        }
    }

    $pdo->commit();

    echo json_encode([
        'success' => true,
        'message' => 'EPG importado com sucesso',
        'stats' => [
            'channels_total' => $totalChannels,
            'channels_inserted' => $totalChannels,
            'channels_duplicates' => 0,
            'total' => $totalPrograms,
            'inserted' => $totalPrograms,
            'duplicates' => 0,
        ],
        'channels' => $totalChannels,
        'programs' => $totalPrograms,
    ], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
} catch (Throwable $e) {
    if (isset($pdo) && $pdo instanceof PDO && $pdo->inTransaction()) {
        $pdo->rollBack();
    }
    http_response_code(500);
    echo json_encode(['success' => false, 'message' => $e->getMessage()], JSON_UNESCAPED_UNICODE);
}
