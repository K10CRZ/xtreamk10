<?php
@ini_set('memory_limit', '512M');
@set_time_limit(600);

require_once(__DIR__ . '/mitv_importer.php');

function mitv_get_base_date($dateStr) {
    $tz = new DateTimeZone('America/Sao_Paulo');
    $baseDate = $dateStr !== ''
        ? DateTime::createFromFormat('Y-m-d', $dateStr, $tz)
        : new DateTime('now', $tz);
    if (!$baseDate) {
        $baseDate = new DateTime('now', $tz);
    }
    $baseDate->setTime(0, 0, 0);
    return $baseDate;
}

function mitv_copy_epg_channel($conn, $fromChannelId, $toChannelId, DateTime $baseDate) {
    $from = (clone $baseDate)->setTime(0, 0, 0);
    $to = (clone $baseDate)->modify('+2 day')->setTime(0, 0, 0);

    $conn->beginTransaction();
    $del = $conn->prepare('DELETE FROM epg_data WHERE channel_id = :channel_id AND start_time >= :from AND start_time < :to');
    $del->execute([
        ':channel_id' => (string)$toChannelId,
        ':from' => $from->format('Y-m-d H:i:s'),
        ':to' => $to->format('Y-m-d H:i:s'),
    ]);

    $ins = $conn->prepare(
        'INSERT INTO epg_data (channel_id, start_time, end_time, title, description) ' .
        'SELECT :to_channel_id, start_time, end_time, title, description FROM epg_data ' .
        'WHERE channel_id = :from_channel_id AND start_time >= :from AND start_time < :to'
    );
    $ins->execute([
        ':to_channel_id' => (string)$toChannelId,
        ':from_channel_id' => (string)$fromChannelId,
        ':from' => $from->format('Y-m-d H:i:s'),
        ':to' => $to->format('Y-m-d H:i:s'),
    ]);

    $conn->commit();
}

$mapFile = isset($_GET['map']) ? trim($_GET['map']) : (__DIR__ . '/mitv_channels_map.json');
$dateStr = isset($_GET['date']) ? trim($_GET['date']) : '';
$dryRun = !empty($_GET['dry_run']);

$auto = !empty($_GET['auto']);
$autoStepMinutes = isset($_GET['auto_step_minutes']) ? (int)$_GET['auto_step_minutes'] : 10;
$autoSeed = isset($_GET['auto_seed']) ? (int)$_GET['auto_seed'] : 0;

$limit = isset($_GET['limit']) ? (int)$_GET['limit'] : 0;
$offset = isset($_GET['offset']) ? (int)$_GET['offset'] : 0;
$delayMs = isset($_GET['delay_ms']) ? (int)$_GET['delay_ms'] : 0;

$tzOffset = isset($_GET['tz_offset']) ? (int)$_GET['tz_offset'] : -120;

$onlyIdsParam = isset($_GET['only_ids']) ? trim((string)$_GET['only_ids']) : '';
$onlyIds = null;
if ($onlyIdsParam !== '') {
    $onlyIds = [];
    foreach (preg_split('/\s*,\s*/', $onlyIdsParam) as $id) {
        $id = trim($id);
        if ($id === '') {
            continue;
        }
        $onlyIds[(string)$id] = true;
    }
}

$skipSlugsParam = isset($_GET['skip_slugs']) ? trim((string)$_GET['skip_slugs']) : '';
$skipSlugs = [];
if ($skipSlugsParam !== '') {
    foreach (preg_split('/\s*,\s*/', $skipSlugsParam) as $s) {
        $s = trim($s);
        if ($s !== '') {
            $skipSlugs[strtolower($s)] = true;
        }
    }
}

$lockFile = __DIR__ . '/mitv_run_all.lock';
$lockHandle = null;

try {
    $lockHandle = fopen($lockFile, 'c');
    if ($lockHandle) {
        if (!flock($lockHandle, LOCK_EX | LOCK_NB)) {
            header('Content-Type: application/json; charset=utf-8');
            echo json_encode([
                'ok' => true,
                'skipped' => true,
                'reason' => 'Já existe uma execução em andamento',
            ], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_PRETTY_PRINT);
            exit;
        }
    }

    if (!is_file($mapFile)) {
        throw new Exception('Mapa não encontrado. Gere primeiro em: /mitv_build_map.php');
    }

    $data = json_decode(file_get_contents($mapFile), true);
    if (!is_array($data) || !isset($data['map']) || !is_array($data['map'])) {
        throw new Exception('Mapa inválido: ' . $mapFile);
    }

    $map = $data['map'];
    ksort($map);

    if (count($map) === 0) {
        throw new Exception('Mapa está vazio (0 canais). Rode primeiro: /mitv_build_map_clean.php?username=...&password=...');
    }

    if (is_array($onlyIds) && count($onlyIds) > 0) {
        $map = array_filter($map, function ($slug, $channelId) use ($onlyIds) {
            return isset($onlyIds[(string)$channelId]);
        }, ARRAY_FILTER_USE_BOTH);
        ksort($map);
    }

    if ($auto) {
        if ($limit <= 0) {
            $limit = 50;
        }

        if ($autoStepMinutes <= 0) {
            $autoStepMinutes = 10;
        }

        $total = count($map);
        $bucketCount = (int)ceil($total / max(1, $limit));
        $stepSeconds = $autoStepMinutes * 60;
        $bucketIndex = 0;

        if ($bucketCount > 0) {
            $bucketIndex = (int)(floor(time() / $stepSeconds) + $autoSeed) % $bucketCount;
        }

        $offset = $bucketIndex * $limit;
    }

    if ($offset < 0) {
        $offset = 0;
    }

    $mapSlice = ($limit > 0)
        ? array_slice($map, $offset, $limit, true)
        : array_slice($map, $offset, null, true);

    $results = [];
    $ok = 0;
    $fail = 0;

    $slugGroups = [];
    foreach ($mapSlice as $tvgId => $slug) {
        $slugKey = (string)$slug;
        if (!isset($slugGroups[$slugKey])) {
            $slugGroups[$slugKey] = [];
        }
        $slugGroups[$slugKey][] = (string)$tvgId;
    }

    $conn = null;
    $baseDate = mitv_get_base_date($dateStr);
    if (!$dryRun) {
        $conn = conectar_bd();
    }

    foreach ($slugGroups as $slug => $channelIds) {
        if (isset($skipSlugs[strtolower((string)$slug)])) {
            foreach ($channelIds as $cid) {
                $results[] = [
                    'ok' => true,
                    'skipped' => true,
                    'slug' => $slug,
                    'channel_id' => (string)$cid,
                ];
                $ok++;
            }
            continue;
        }
        $primaryId = $channelIds[0];

        try {
            $res = mitv_import($slug, (string)$primaryId, $dateStr, $dryRun, $tzOffset);
            $results[] = $res;
            $ok++;

            if (!$dryRun && $conn && count($channelIds) > 1) {
                foreach (array_slice($channelIds, 1) as $otherId) {
                    try {
                        mitv_copy_epg_channel($conn, $primaryId, $otherId, $baseDate);
                        $results[] = [
                            'ok' => true,
                            'slug' => $slug,
                            'channel_id' => (string)$otherId,
                            'copied_from' => (string)$primaryId,
                            'date' => $res['date'] ?? ($dateStr !== '' ? $dateStr : null),
                            'items' => $res['items'] ?? null,
                            'dry_run' => $dryRun,
                        ];
                        $ok++;
                    } catch (Throwable $copyErr) {
                        $results[] = [
                            'ok' => false,
                            'slug' => $slug,
                            'channel_id' => (string)$otherId,
                            'error' => 'Falha ao copiar EPG do canal ' . (string)$primaryId . ': ' . $copyErr->getMessage(),
                        ];
                        $fail++;
                    }

                    if ($delayMs > 0) {
                        usleep($delayMs * 1000);
                    }
                }
            }
        } catch (Throwable $e) {
            foreach ($channelIds as $cid) {
                $results[] = [
                    'ok' => false,
                    'slug' => $slug,
                    'channel_id' => (string)$cid,
                    'error' => $e->getMessage(),
                ];
                $fail++;
            }
        }

        if ($delayMs > 0) {
            usleep($delayMs * 1000);
        }
    }

    $countRan = count($results);
    $nextOffset = $offset + count($mapSlice);
    $hasMore = $nextOffset < count($map);

    header('Content-Type: application/json; charset=utf-8');
    echo json_encode([
        'ok' => $fail === 0,
        'map_file' => $mapFile,
        'date' => $dateStr !== '' ? $dateStr : null,
        'dry_run' => $dryRun,
        'auto' => $auto,
        'auto_step_minutes' => $autoStepMinutes,
        'auto_seed' => $autoSeed,
        'tz_offset' => $tzOffset,
        'only_ids' => $onlyIdsParam !== '' ? $onlyIdsParam : null,
        'offset' => $offset,
        'limit' => $limit,
        'delay_ms' => $delayMs,
        'count_total' => count($map),
        'count_ran' => $countRan,
        'count_ok' => $ok,
        'count_fail' => $fail,
        'next_offset' => $hasMore ? $nextOffset : null,
        'has_more' => $hasMore,
        'results' => $results,
    ], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_PRETTY_PRINT);
} catch (Throwable $e) {
    http_response_code(500);
    header('Content-Type: application/json; charset=utf-8');
    echo json_encode([
        'ok' => false,
        'error' => $e->getMessage(),
    ], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_PRETTY_PRINT);
} finally {
    if ($lockHandle) {
        flock($lockHandle, LOCK_UN);
        fclose($lockHandle);
    }
}
