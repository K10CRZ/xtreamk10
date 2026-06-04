<?php

header("Access-Control-Allow-Origin: *");
header("Access-Control-Allow-Methods: GET, OPTIONS");
header("Access-Control-Allow-Headers: Content-Type, Authorization");

if (isset($_SERVER['REQUEST_METHOD']) && strtoupper((string)$_SERVER['REQUEST_METHOD']) === 'OPTIONS') {
    http_response_code(204);
    exit;
}

require_once($_SERVER['DOCUMENT_ROOT'] . '/api/controles/db.php');

date_default_timezone_set('America/Sao_Paulo');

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
        __DIR__ . DIRECTORY_SEPARATOR . 'epg_hits.log',
    ];

    $tmpDir = (string)@sys_get_temp_dir();
    if ($tmpDir !== '') {
        $hitPaths[] = rtrim($tmpDir, "\\/") . DIRECTORY_SEPARATOR . 'epg_hits.log';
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
        @error_log('EPG_HIT\t' . rtrim($hitLine));
    }
} catch (Exception $e) {
}

$conexao = conectar_bd();
if (!$conexao) {
    http_response_code(500);
    header('Content-Type: text/plain; charset=utf-8');
    echo 'Erro de conexão com o banco de dados.';
    exit;
}

// Endpoint público e simples para EPG (XMLTV), pensado para compatibilidade com players.
// - Sem gzip por padrão
// - Sem autenticação
// - Com filename epg.xml
// - idmode=epg (default) usa epg_channel_id como IDs (strings do provedor)

$idMode = isset($_GET['idmode']) ? strtolower(trim((string)$_GET['idmode'])) : 'epg';
if ($idMode !== 'epg' && $idMode !== 'numeric') {
    $idMode = 'epg';
}

$limitProgrammes = isset($_GET['limit']) ? (int)$_GET['limit'] : 0;
if ($limitProgrammes < 0) {
    $limitProgrammes = 0;
}

if (isset($_GET['debug']) && (string)$_GET['debug'] === '1') {
    header('Content-Type: application/json; charset=utf-8');
    header('Cache-Control: no-store, no-cache, must-revalidate, max-age=0');
    header('Pragma: no-cache');

    try {
        $debugChannel = isset($_GET['channel']) ? trim((string)$_GET['channel']) : '';
        $epgCount = (int)$conexao->query('SELECT COUNT(*) FROM epg_data')->fetchColumn();
        $epgMin = $conexao->query('SELECT MIN(start_time) FROM epg_data')->fetchColumn();
        $epgMax = $conexao->query('SELECT MAX(start_time) FROM epg_data')->fetchColumn();

        $sampleEpgChannels = $conexao->query('SELECT channel_id, start_time, end_time FROM epg_data ORDER BY start_time DESC LIMIT 5')->fetchAll(PDO::FETCH_ASSOC);

        $debugInfo = null;
        if ($debugChannel !== '') {
            $stmt = $conexao->prepare('SELECT COUNT(*) FROM epg_data WHERE channel_id = ?');
            $stmt->execute([$debugChannel]);
            $debugCount = (int)$stmt->fetchColumn();

            $stmt2 = $conexao->prepare('SELECT channel_id, start_time, end_time, title FROM epg_data WHERE channel_id = ? ORDER BY start_time DESC LIMIT 5');
            $stmt2->execute([$debugChannel]);
            $debugSample = $stmt2->fetchAll(PDO::FETCH_ASSOC);

            $stmt3 = $conexao->prepare("SELECT id, name, epg_channel_id FROM streams WHERE stream_type='live' AND epg_channel_id = ? ORDER BY id DESC LIMIT 5");
            $stmt3->execute([$debugChannel]);
            $debugStreams = $stmt3->fetchAll(PDO::FETCH_ASSOC);

            $debugInfo = [
                'channel' => $debugChannel,
                'epg_data_count_for_channel' => $debugCount,
                'epg_data_sample_for_channel' => $debugSample,
                'streams_with_epg_channel_id' => $debugStreams,
            ];
        }

        $streamEpgCount = (int)$conexao->query("SELECT COUNT(*) FROM streams WHERE stream_type='live' AND epg_channel_id IS NOT NULL AND epg_channel_id <> ''")->fetchColumn();
        $sampleStreamEpg = $conexao->query("SELECT id, name, epg_channel_id FROM streams WHERE stream_type='live' AND epg_channel_id IS NOT NULL AND epg_channel_id <> '' ORDER BY id DESC LIMIT 5")->fetchAll(PDO::FETCH_ASSOC);

        echo json_encode([
            'success' => true,
            'idMode' => $idMode,
            'debug' => $debugInfo,
            'epg_data' => [
                'count' => $epgCount,
                'min_start_time' => $epgMin,
                'max_start_time' => $epgMax,
                'sample' => $sampleEpgChannels,
            ],
            'streams' => [
                'live_with_epg_channel_id_count' => $streamEpgCount,
                'sample' => $sampleStreamEpg,
            ],
        ], JSON_UNESCAPED_UNICODE);
        exit;
    } catch (Exception $e) {
        http_response_code(500);
        echo json_encode(['success' => false, 'message' => $e->getMessage()], JSON_UNESCAPED_UNICODE);
        exit;
    }
}

header('Content-Type: application/xml; charset=utf-8');
header('Content-Disposition: inline; filename="epg.xml"');
header('Cache-Control: no-store, no-cache, must-revalidate, max-age=0');
header('Pragma: no-cache');
header('X-Content-Type-Options: nosniff');

echo "<?xml version=\"1.0\" encoding=\"UTF-8\"?>\n";
echo "<tv generator-info-name=\"SeuPainelIPTV\">\n";

try {
    if ($idMode === 'epg') {
        // 1 canal por epg_channel_id (evita duplicação de IDs)
        $stmt_channels = $conexao->prepare(
            "SELECT s.epg_channel_id AS cid, MAX(s.name) AS name, MAX(s.stream_icon) AS stream_icon
             FROM streams s
             WHERE s.stream_type = 'live'
               AND s.epg_channel_id IS NOT NULL AND s.epg_channel_id <> ''
             GROUP BY s.epg_channel_id
             ORDER BY MAX(s.name)"
        );
        $stmt_channels->execute();

        while ($s = $stmt_channels->fetch(PDO::FETCH_ASSOC)) {
            $cid = trim((string)$s['cid']);
            if ($cid === '') continue;
            $name = (string)($s['name'] ?? $cid);
            $icon = (string)($s['stream_icon'] ?? '');

            echo '  <channel id="' . htmlspecialchars($cid) . '">' . "\n";
            echo '    <display-name>' . htmlspecialchars($name) . '</display-name>' . "\n";
            if ($icon !== '') {
                echo '    <icon src="' . htmlspecialchars($icon) . '" />' . "\n";
            }
            echo "  </channel>\n";
        }

        $sqlProg =
            "SELECT e.channel_id AS channel_id, e.start_time, e.end_time, e.title, e.description
             FROM epg_data e
             WHERE e.start_time BETWEEN NOW() - INTERVAL 7 DAY AND NOW() + INTERVAL 14 DAY
               AND EXISTS (
                 SELECT 1 FROM streams s
                 WHERE s.stream_type = 'live'
                   AND s.epg_channel_id = e.channel_id
               )
             ORDER BY e.start_time ASC";
        if ($limitProgrammes > 0) {
            $sqlProg .= " LIMIT " . (int)$limitProgrammes;
        }
        $stmt_programmes = $conexao->prepare($sqlProg);
        $stmt_programmes->execute();

        while ($prog = $stmt_programmes->fetch(PDO::FETCH_ASSOC)) {
            $start_formatted = date('YmdHis O', strtotime($prog['start_time']));
            $end_formatted = date('YmdHis O', strtotime($prog['end_time']));
            $progChannel = (string)$prog['channel_id'];

            echo '  <programme start="' . $start_formatted . '" stop="' . $end_formatted . '" channel="' . htmlspecialchars($progChannel) . '">' . "\n";
            echo '    <title lang="pt">' . htmlspecialchars((string)$prog['title']) . '</title>' . "\n";
            if (!empty($prog['description'])) {
                echo '    <desc lang="pt">' . htmlspecialchars((string)$prog['description']) . '</desc>' . "\n";
            }
            echo "  </programme>\n";
        }
    } else {
        // numeric mode (stream_id)
        $stmt_channels = $conexao->prepare(
            "SELECT s.id, s.name, s.stream_icon
             FROM streams s
             WHERE s.stream_type = 'live'
               AND s.epg_channel_id IS NOT NULL AND s.epg_channel_id <> ''
             ORDER BY s.name"
        );
        $stmt_channels->execute();

        while ($s = $stmt_channels->fetch(PDO::FETCH_ASSOC)) {
            $sid = (string)$s['id'];
            $name = (string)($s['name'] ?? $sid);
            $icon = (string)($s['stream_icon'] ?? '');

            echo '  <channel id="' . htmlspecialchars($sid) . '">' . "\n";
            echo '    <display-name>' . htmlspecialchars($name) . '</display-name>' . "\n";
            if ($icon !== '') {
                echo '    <icon src="' . htmlspecialchars($icon) . '" />' . "\n";
            }
            echo "  </channel>\n";
        }

        $sqlProg =
            "SELECT s.id AS stream_id, e.start_time, e.end_time, e.title, e.description
             FROM epg_data e
             INNER JOIN streams s ON s.stream_type = 'live' AND s.epg_channel_id = e.channel_id
             WHERE e.start_time BETWEEN NOW() - INTERVAL 7 DAY AND NOW() + INTERVAL 14 DAY
             ORDER BY e.start_time ASC";
        if ($limitProgrammes > 0) {
            $sqlProg .= " LIMIT " . (int)$limitProgrammes;
        }
        $stmt_programmes = $conexao->prepare($sqlProg);
        $stmt_programmes->execute();

        while ($prog = $stmt_programmes->fetch(PDO::FETCH_ASSOC)) {
            $start_formatted = date('YmdHis O', strtotime($prog['start_time']));
            $end_formatted = date('YmdHis O', strtotime($prog['end_time']));
            $progChannel = (string)$prog['stream_id'];

            echo '  <programme start="' . $start_formatted . '" stop="' . $end_formatted . '" channel="' . htmlspecialchars($progChannel) . '">' . "\n";
            echo '    <title lang="pt">' . htmlspecialchars((string)$prog['title']) . '</title>' . "\n";
            if (!empty($prog['description'])) {
                echo '    <desc lang="pt">' . htmlspecialchars((string)$prog['description']) . '</desc>' . "\n";
            }
            echo "  </programme>\n";
        }
    }
} catch (Exception $e) {
    // Não altera o XML para não quebrar players; apenas loga.
    error_log('Erro epg_public.php: ' . $e->getMessage());
}

echo "</tv>\n";
