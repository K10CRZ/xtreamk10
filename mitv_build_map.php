<?php
@ini_set('memory_limit', '512M');
@set_time_limit(300);

$m3uPath = isset($_GET['m3u']) ? trim($_GET['m3u']) : '';
$m3uUrl = isset($_GET['m3u_url']) ? trim($_GET['m3u_url']) : '';
$m3uPathUrl = isset($_GET['m3u_path']) ? trim($_GET['m3u_path']) : '';
$m3uB64 = isset($_GET['m3u_b64']) ? trim($_GET['m3u_b64']) : '';
$panelUser = isset($_GET['panel_user']) ? trim($_GET['panel_user']) : '';
$panelPass = isset($_GET['panel_pass']) ? trim($_GET['panel_pass']) : '';
$panelType = isset($_GET['panel_type']) ? trim($_GET['panel_type']) : 'm3u_plus';
$panelOutput = isset($_GET['panel_output']) ? trim($_GET['panel_output']) : 'ts';
$outPath = isset($_GET['out']) ? trim($_GET['out']) : '';
$minScore = isset($_GET['min_score']) ? (int)$_GET['min_score'] : 80;

if ($m3uPath === '') {
    $m3uPath = __DIR__ . '/respnse/fontes teste.m3u';
}
if ($outPath === '') {
    $outPath = __DIR__ . '/mitv_channels_map.json';
}

function norm_token($s) {
    $s = strtolower($s);
    $s = str_replace(['.br', 'br#'], ['', ''], $s);
    $s = preg_replace('/[^a-z0-9]+/', '', $s);
    return $s;
}

function str_contains_compat($haystack, $needle) {
    if ($needle === '') {
        return true;
    }
    return strpos($haystack, $needle) !== false;
}

function fetch_url($url) {
    $ch = curl_init($url);
    curl_setopt_array($ch, [
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_FOLLOWLOCATION => true,
        CURLOPT_ENCODING => '',
        CURLOPT_TIMEOUT => 30,
        CURLOPT_CONNECTTIMEOUT => 10,
        CURLOPT_HTTPHEADER => [
            'User-Agent: Mozilla/5.0',
            'Accept: text/html,application/xhtml+xml,application/xml;q=0.9,*/*;q=0.8',
        ],
    ]);
    $body = curl_exec($ch);
    $code = (int)curl_getinfo($ch, CURLINFO_HTTP_CODE);
    $err = curl_error($ch);
    curl_close($ch);
    if ($body === false || $code !== 200) {
        throw new Exception('Falha ao baixar: ' . $url . ' HTTP=' . $code . ' err=' . $err);
    }
    return $body;
}

function is_http_url($s) {
    return (bool)preg_match('#^https?://#i', $s);
}

function build_self_url_from_path($path) {
    $path = trim($path);
    if ($path === '') {
        throw new Exception('m3u_path vazio');
    }
    if ($path[0] !== '/') {
        $path = '/' . $path;
    }
    if (!empty($_SERVER['HTTP_HOST'])) {
        $scheme = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') ? 'https' : 'http';
        return $scheme . '://' . $_SERVER['HTTP_HOST'] . $path;
    }
    throw new Exception('Não foi possível montar URL do host atual (HTTP_HOST vazio)');
}

function extract_tvg_ids_from_m3u($m3u) {
    $ids = [];
    $idToName = [];
    $extinfCount = 0;
    $withIdCount = 0;
    $samples = [];
    foreach (preg_split('/\R/', $m3u) as $line) {
        if (stripos($line, '#EXTINF:') !== 0) {
            continue;
        }
        $extinfCount++;
        if (count($samples) < 3) {
            $samples[] = $line;
        }

        $id = '';
        if (preg_match('/tvg-id\s*=\s*"([^"]*)"/i', $line, $m)) {
            $id = trim($m[1]);
        } else if (preg_match("/tvg-id\\s*=\\s*'([^']*)'/i", $line, $m)) {
            $id = trim($m[1]);
        } else if (preg_match('/tvg-id\s*=\s*([^\s]+)/i', $line, $m)) {
            $id = trim($m[1]);
            $id = trim($id, "\"' ");
        }

        if ($id !== '') {
            $withIdCount++;
            $ids[$id] = true;
            if (!isset($idToName[$id])) {
                $name = '';
                $pos = strrpos($line, ',');
                if ($pos !== false) {
                    $name = trim(substr($line, $pos + 1));
                }
                $idToName[$id] = $name;
            }
        }
    }
    return [
        'ids' => array_keys($ids),
        'id_to_name' => $idToName,
        'extinf_count' => $extinfCount,
        'with_tvg_id_count' => $withIdCount,
        'samples' => $samples,
    ];
}

function extract_mitv_channels($html) {
    $channels = [];
    if (preg_match_all('#/br/canais/([^\s"\'<>\)]+)#i', $html, $mRel)) {
        foreach ($mRel[1] as $slug) {
            $slug = trim($slug);
            if ($slug === '') {
                continue;
            }
            $base = preg_replace('/-hd$/', '', $slug);
            $baseNorm = norm_token($base);
            if (strlen($baseNorm) < 3) {
                continue;
            }
            $channels[$slug] = [
                'slug' => $slug,
                'norm' => norm_token($slug),
                'base' => $base,
                'base_norm' => $baseNorm,
            ];
        }
    }
    if (preg_match_all('#https?://mi\.tv/br/canais/([^\s"\'<>\)]+)#i', $html, $mAbs)) {
        foreach ($mAbs[1] as $slug) {
            $slug = trim($slug);
            if ($slug === '') {
                continue;
            }
            $base = preg_replace('/-hd$/', '', $slug);
            $baseNorm = norm_token($base);
            if (strlen($baseNorm) < 3) {
                continue;
            }
            $channels[$slug] = [
                'slug' => $slug,
                'norm' => norm_token($slug),
                'base' => $base,
                'base_norm' => $baseNorm,
            ];
        }
    }
    return array_values($channels);
}

function score_match($tvg, $ch) {
    $a = norm_token($tvg);
    $b = $ch['base_norm'];

    if ($a === $b) {
        return 100;
    }
    if (strlen($a) >= 3 && strlen($b) >= 3 && (str_contains_compat($a, $b) || str_contains_compat($b, $a))) {
        return 90;
    }

    $len = max(strlen($a), strlen($b));
    if ($len === 0) {
        return 0;
    }
    $dist = levenshtein($a, $b);
    $score = (int)round(100 * (1 - ($dist / $len)));
    return max(0, min(89, $score));
}

function score_match_with_name($tvgId, $name, $ch) {
    $idTok = norm_token($tvgId);
    if ($idTok !== '' && !ctype_digit($tvgId)) {
        return score_match($tvgId, $ch);
    }

    $nameTok = norm_token($name);
    if ($nameTok === '') {
        return score_match($tvgId, $ch);
    }

    if ($nameTok === $ch['base_norm']) {
        return 100;
    }
    if (strlen($nameTok) >= 3 && strlen($ch['base_norm']) >= 3 && (str_contains_compat($nameTok, $ch['base_norm']) || str_contains_compat($ch['base_norm'], $nameTok))) {
        return 90;
    }

    $len = max(strlen($nameTok), strlen($ch['base_norm']));
    if ($len === 0) {
        return 0;
    }
    $dist = levenshtein($nameTok, $ch['base_norm']);
    $score = (int)round(100 * (1 - ($dist / $len)));
    return max(0, min(89, $score));
}

try {
    $m3uSource = null;
    $m3u = null;

    if ($panelUser !== '' && $panelPass !== '') {
        $m3uPathUrl = '/get.php?username=' . rawurlencode($panelUser)
            . '&password=' . rawurlencode($panelPass)
            . '&type=' . rawurlencode($panelType)
            . '&output=' . rawurlencode($panelOutput);

        $url = build_self_url_from_path($m3uPathUrl);
        $m3uSource = $url;
        $m3u = fetch_url($url);
    } else if ($m3uB64 !== '') {
        $decoded = base64_decode(strtr($m3uB64, '-_', '+/'), true);
        if ($decoded === false || $decoded === '') {
            throw new Exception('m3u_b64 inválido');
        }
        if (!is_http_url($decoded)) {
            throw new Exception('m3u_b64 não contém uma URL http/https válida');
        }
        $m3uSource = $decoded;
        $m3u = fetch_url($decoded);
    } else if ($m3uPathUrl !== '') {
        $url = build_self_url_from_path($m3uPathUrl);
        $m3uSource = $url;
        $m3u = fetch_url($url);
    } else if ($m3uUrl !== '') {
        if (!is_http_url($m3uUrl)) {
            throw new Exception('m3u_url inválida (use http/https)');
        }
        $m3uSource = $m3uUrl;
        $m3u = fetch_url($m3uUrl);
    } else if ($m3uPath !== '' && is_http_url($m3uPath)) {
        $m3uSource = $m3uPath;
        $m3u = fetch_url($m3uPath);
    } else {
        if (!is_file($m3uPath)) {
            throw new Exception('Arquivo M3U não encontrado: ' . $m3uPath);
        }
        $m3uSource = $m3uPath;
        $m3u = file_get_contents($m3uPath);
        if ($m3u === false) {
            throw new Exception('Falha ao ler M3U: ' . $m3uPath);
        }
    }

    $tvgExtract = extract_tvg_ids_from_m3u($m3u);
    $tvgIds = $tvgExtract['ids'];

    $sitemap = fetch_url('https://mi.tv/br/sitemap');
    $mitvChannels = extract_mitv_channels($sitemap);

    $overrides = [
        'aande.br' => 'a-e',
        'discoverchannel.br' => 'discovery',
        'discoveryhomehealth.br' => 'discovery-home-health',
        'discoverytheater.br' => 'discovery-theater-hd',
        'history.br' => 'history-channel',
    ];

    $map = [];
    $unmatched = [];

    foreach ($tvgIds as $tvgId) {
        if (isset($overrides[strtolower($tvgId)])) {
            $map[$tvgId] = $overrides[strtolower($tvgId)];
            continue;
        }

        $name = '';
        if (isset($tvgExtract['id_to_name'][$tvgId])) {
            $name = $tvgExtract['id_to_name'][$tvgId];
        }

        $best = null;
        $bestScore = -1;
        foreach ($mitvChannels as $ch) {
            $sc = score_match_with_name($tvgId, $name, $ch);
            if ($sc > $bestScore) {
                $bestScore = $sc;
                $best = $ch;
            }
        }

        if ($best && $bestScore >= $minScore) {
            $map[$tvgId] = $best['base'];
        } else {
            $unmatched[] = [
                'tvg_id' => $tvgId,
                'best_guess' => $best ? $best['base'] : null,
                'score' => $bestScore,
            ];
        }
    }

    ksort($map);

    $payload = [
        'generated_at' => date(DATE_ATOM),
        'm3u' => $m3uSource,
        'min_score' => $minScore,
        'mitv_debug' => [
            'sitemap_url' => 'https://mi.tv/br/sitemap',
            'channels_found' => count($mitvChannels),
        ],
        'm3u_debug' => [
            'extinf_count' => $tvgExtract['extinf_count'],
            'with_tvg_id_count' => $tvgExtract['with_tvg_id_count'],
            'samples' => $tvgExtract['samples'],
        ],
        'count_mapped' => count($map),
        'count_unmatched' => count($unmatched),
        'map' => $map,
        'unmatched' => $unmatched,
    ];

    $json = json_encode($payload, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_PRETTY_PRINT);
    if ($json === false) {
        throw new Exception('Falha ao gerar JSON');
    }

    if (file_put_contents($outPath, $json) === false) {
        throw new Exception('Falha ao salvar: ' . $outPath);
    }

    header('Content-Type: application/json; charset=utf-8');
    echo $json;
} catch (Throwable $e) {
    http_response_code(500);
    header('Content-Type: application/json; charset=utf-8');
    echo json_encode([
        'ok' => false,
        'error' => $e->getMessage(),
    ], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_PRETTY_PRINT);
}
