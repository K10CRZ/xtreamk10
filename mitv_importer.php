<?php
@ini_set('memory_limit', '512M');
@set_time_limit(300);

require_once(__DIR__ . '/api/controles/db.php');

function mitv_ensure_epg_table($conn) {
    $sql = "CREATE TABLE IF NOT EXISTS epg_data (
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
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci";

    $conn->exec($sql);
}

function mitv_extract_items_from_dom(DOMXPath $xp) {
    $strategies = [
        "//ul[contains(concat(' ', normalize-space(@class), ' '), ' broadcasts ')]//span[contains(concat(' ', normalize-space(@class), ' '), ' time ')]",
        "//span[contains(concat(' ', normalize-space(@class), ' '), ' time ')]",
        "//time",
        "//span[contains(concat(' ', normalize-space(@class), ' '), ' hour ')]",
    ];

    foreach ($strategies as $expr) {
        $timeNodes = $xp->query($expr);
        if (!$timeNodes || $timeNodes->length === 0) {
            continue;
        }

        $items = [];
        foreach ($timeNodes as $timeNode) {
            $timeText = trim($timeNode->textContent);
            if (!preg_match('/^(\d{2}):(\d{2})$/', $timeText)) {
                continue;
            }

            $container = $timeNode;
            $guard = 0;
            while ($container && !in_array($container->nodeName, ['li', 'article', 'div', 'section'], true) && $guard < 12) {
                $container = $container->parentNode;
                $guard++;
            }
            if (!$container) {
                continue;
            }

            $titleNode = $xp->query(
                './/h2|.//h3|.//a[contains(concat(" ", normalize-space(@class), " "), " title ")]|.//span[contains(concat(" ", normalize-space(@class), " "), " title ")]',
                $container
            )->item(0);
            if (!$titleNode) {
                continue;
            }
            $title = trim(preg_replace('/\s+/', ' ', $titleNode->textContent));
            if ($title === '') {
                continue;
            }

            $subNode = $xp->query(".//span[contains(concat(' ', normalize-space(@class), ' '), ' sub-title ')]", $container)->item(0);
            $sub = $subNode ? trim(preg_replace('/\s+/', ' ', $subNode->textContent)) : '';

            $synNode = $xp->query(".//p[contains(concat(' ', normalize-space(@class), ' '), ' synopsis ')]", $container)->item(0);
            $syn = $synNode ? trim(preg_replace('/\s+/', ' ', $synNode->textContent)) : '';

            $desc = $sub !== '' ? ($sub . ($syn !== '' ? ' - ' . $syn : '')) : $syn;

            $items[] = [
                'time' => $timeText,
                'title' => $title,
                'description' => $desc,
            ];
        }

        if (!empty($items)) {
            return $items;
        }
    }

    return [];
}

function mitv_fetch_mitv_html($url, $slug) {
    $ch = curl_init($url);
    curl_setopt_array($ch, [
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_FOLLOWLOCATION => true,
        CURLOPT_ENCODING => '',
        CURLOPT_TIMEOUT => 30,
        CURLOPT_CONNECTTIMEOUT => 10,
        CURLOPT_HTTPHEADER => [
            'Accept: text/html, */*; q=0.01',
            'Referer: https://mi.tv/br/canais/' . rawurlencode($slug),
            'User-Agent: Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/120 Safari/537.36',
        ],
    ]);

    $html = curl_exec($ch);
    $code = (int)curl_getinfo($ch, CURLINFO_HTTP_CODE);
    $err = curl_error($ch);
    curl_close($ch);

    if ($html === false || $code !== 200) {
        throw new Exception('Falha ao baixar HTML. HTTP=' . $code . ' err=' . $err);
    }

    return $html;
}

function mitv_import($slug, $channelId, $dateStr = '', $dryRun = false, $tzOffsetMinutes = -120) {
    $tz = new DateTimeZone('America/Sao_Paulo');

    $baseDate = $dateStr !== ''
        ? DateTime::createFromFormat('Y-m-d', $dateStr, $tz)
        : new DateTime('now', $tz);

    if (!$baseDate) {
        throw new Exception('Data inválida. Use date=YYYY-MM-DD');
    }
    $baseDate->setTime(0, 0, 0);

    $tzOffsetMinutes = (int)$tzOffsetMinutes;
    $url = 'https://mi.tv/br/async/channel/' . rawurlencode($slug) . '/' . $tzOffsetMinutes;
    $html = mitv_fetch_mitv_html($url, $slug);

    $debug = !empty($_GET['debug']);

    libxml_use_internal_errors(true);
    $dom = new DOMDocument();
    $dom->loadHTML('<?xml encoding="utf-8" ?>' . $html);
    $xp = new DOMXPath($dom);

    $items = mitv_extract_items_from_dom($xp);

    $tried = [
        [
            'slug' => $slug,
            'url' => $url,
            'html_len' => strlen((string)$html),
        ]
    ];

    if (empty($items)) {
        $fallbackSlugs = [];
        if (strtolower((string)$slug) === 'tnt-series') {
            $fallbackSlugs[] = 'tnt-series-hd';
        }

        foreach ($fallbackSlugs as $altSlug) {
            try {
                $altUrl = 'https://mi.tv/br/async/channel/' . rawurlencode($altSlug) . '/' . $tzOffsetMinutes;
                $altHtml = mitv_fetch_mitv_html($altUrl, $altSlug);

                $altDom = new DOMDocument();
                $altDom->loadHTML('<?xml encoding="utf-8" ?>' . $altHtml);
                $altXp = new DOMXPath($altDom);

                $altItems = mitv_extract_items_from_dom($altXp);
                $tried[] = [
                    'slug' => $altSlug,
                    'url' => $altUrl,
                    'html_len' => strlen((string)$altHtml),
                    'items' => count($altItems),
                ];

                if (!empty($altItems)) {
                    $items = $altItems;
                    $url = $altUrl;
                    $html = $altHtml;
                    break;
                }
            } catch (Throwable $ignored) {
            }
        }
    }

    if (empty($items)) {
        if ($debug) {
            $snippet = trim(preg_replace('/\s+/', ' ', strip_tags((string)$html)));
            $snippet = substr($snippet, 0, 400);
            throw new Exception('Não foi possível extrair a programação (HTML mudou ou bloqueio). html_len=' . strlen((string)$html) . ' snippet=' . $snippet . ' tried=' . json_encode($tried, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES));
        }
        throw new Exception('Não foi possível extrair a programação (HTML mudou ou bloqueio).');
    }

    $rows = [];
    $currentDay = clone $baseDate;
    $prevMinutes = null;

    foreach ($items as $it) {
        [$hh, $mm] = array_map('intval', explode(':', $it['time']));
        $minutes = ($hh * 60) + $mm;

        if ($prevMinutes !== null && $minutes < $prevMinutes) {
            $currentDay = (clone $currentDay)->modify('+1 day');
        }
        $prevMinutes = $minutes;

        $start = (clone $currentDay)->setTime($hh, $mm, 0);
        $rows[] = [
            'start' => $start,
            'title' => $it['title'],
            'description' => $it['description'],
        ];
    }

    for ($i = 0; $i < count($rows); $i++) {
        $start = $rows[$i]['start'];
        $end = null;
        if ($i + 1 < count($rows)) {
            $end = $rows[$i + 1]['start'];
        } else {
            $end = (clone $start)->modify('+30 minutes');
        }
        $rows[$i]['end'] = $end;
    }

    $conn = conectar_bd();
    if (!$conn) {
        throw new Exception('Falha ao conectar ao banco de dados.');
    }

    mitv_ensure_epg_table($conn);

    $from = (clone $baseDate)->setTime(0, 0, 0);
    $to = (clone $baseDate)->modify('+2 day')->setTime(0, 0, 0);

    if (!$dryRun) {
        $conn->beginTransaction();
        $del = $conn->prepare('DELETE FROM epg_data WHERE channel_id = :channel_id AND start_time >= :from AND start_time < :to');
        $del->execute([
            ':channel_id' => $channelId,
            ':from' => $from->format('Y-m-d H:i:s'),
            ':to' => $to->format('Y-m-d H:i:s'),
        ]);

        $ins = $conn->prepare(
            'INSERT INTO epg_data (channel_id, start_time, end_time, title, description) VALUES (:channel_id, :start_time, :end_time, :title, :description)'
        );

        foreach ($rows as $r) {
            $ins->execute([
                ':channel_id' => $channelId,
                ':start_time' => $r['start']->format('Y-m-d H:i:s'),
                ':end_time' => $r['end']->format('Y-m-d H:i:s'),
                ':title' => $r['title'],
                ':description' => $r['description'] !== '' ? $r['description'] : null,
            ]);
        }

        $conn->commit();
    }

    return [
        'ok' => true,
        'slug' => $slug,
        'channel_id' => $channelId,
        'date' => $baseDate->format('Y-m-d'),
        'url' => $url,
        'items' => count($rows),
        'dry_run' => $dryRun,
        'sample' => array_slice(array_map(function ($r) {
            return [
                'start' => $r['start']->format(DateTime::ATOM),
                'end' => $r['end']->format(DateTime::ATOM),
                'title' => $r['title'],
            ];
        }, $rows), 0, 5),
    ];
}

if (basename(__FILE__) === basename($_SERVER['SCRIPT_FILENAME'])) {
    $slug = isset($_GET['slug']) ? trim($_GET['slug']) : '';
    $channelId = isset($_GET['channel_id']) ? trim($_GET['channel_id']) : '';
    $dateStr = isset($_GET['date']) ? trim($_GET['date']) : '';
    $dryRun = !empty($_GET['dry_run']);
    $tzOffset = isset($_GET['tz_offset']) ? (int)$_GET['tz_offset'] : -120;

    if ($slug === '' || $channelId === '') {
        http_response_code(400);
        header('Content-Type: application/json; charset=utf-8');
        echo json_encode([
            'ok' => false,
            'error' => 'Informe slug e channel_id. Ex: ?slug=discovery&channel_id=DiscoveryChannel.br&date=2026-01-22'
        ], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_PRETTY_PRINT);
        exit;
    }

    try {
        $result = mitv_import($slug, $channelId, $dateStr, $dryRun, $tzOffset);
        header('Content-Type: application/json; charset=utf-8');
        echo json_encode($result, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_PRETTY_PRINT);
    } catch (Throwable $e) {
        http_response_code(500);
        header('Content-Type: application/json; charset=utf-8');
        echo json_encode([
            'ok' => false,
            'error' => $e->getMessage(),
        ], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_PRETTY_PRINT);
    }
}
