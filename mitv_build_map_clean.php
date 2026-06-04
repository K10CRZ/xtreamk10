<?php
@ini_set('memory_limit', '512M');
@set_time_limit(600);

function fetch_url($url) {
    $ch = curl_init($url);
    curl_setopt_array($ch, [
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_FOLLOWLOCATION => true,
        CURLOPT_ENCODING => '',
        CURLOPT_TIMEOUT => 40,
        CURLOPT_CONNECTTIMEOUT => 15,
        CURLOPT_HTTPHEADER => [
            'User-Agent: Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/120 Safari/537.36',
            'Accept: text/html,application/xhtml+xml,application/xml;q=0.9,*/*;q=0.8',
            'Accept-Language: pt-BR,pt;q=0.9,en;q=0.7',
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

function parse_m3u_entries($m3u) {
    $entries = [];
    $lines = preg_split('/\r\n|\n|\r/', $m3u);
    foreach ($lines as $line) {
        if (stripos($line, '#EXTINF:') !== 0) {
            continue;
        }

        $id = '';
        $tvgName = '';

        if (preg_match('/\btvg-id\s*=\s*"([^"]*)"/i', $line, $m)) {
            $id = trim($m[1]);
        } elseif (preg_match('/\btvg-id\s*=\s*([^\s"]+)/i', $line, $m)) {
            $id = trim($m[1]);
        }
        if (preg_match('/\btvg-name\s*=\s*"([^"]*)"/i', $line, $m2)) {
            $tvgName = trim($m2[1]);
        } elseif (preg_match('/\btvg-name\s*=\s*([^\s"]+)/i', $line, $m2)) {
            $tvgName = trim($m2[1]);
        }

        if ($tvgName === '' && preg_match('/,(.*)$/', $line, $m3)) {
            $tvgName = trim($m3[1]);
        }

        $id = html_entity_decode($id, ENT_QUOTES | ENT_HTML5, 'UTF-8');
        $tvgName = html_entity_decode($tvgName, ENT_QUOTES | ENT_HTML5, 'UTF-8');

        $displayName = '';
        $pos = strrpos($line, ',');
        if ($pos !== false) {
            $displayName = trim(substr($line, $pos + 1));
        }

        $name = $tvgName !== '' ? $tvgName : $displayName;
        if ($id === '') {
            continue;
        }

        $entries[] = [
            'tvg_id' => $id,
            'name' => $name,
        ];
    }
    return $entries;
}

function extract_mitv_slugs_from_sitemap($htmlOrXml) {
    $slugs = [];

    if (preg_match_all('#https?://mi\.tv/br/canais/([a-z0-9\-_%]+)#i', $htmlOrXml, $m)) {
        foreach ($m[1] as $slug) {
            $slug = rawurldecode($slug);
            $slugs[$slug] = true;
        }
    }
    if (preg_match_all('#/br/canais/([a-z0-9\-_%]+)#i', $htmlOrXml, $m2)) {
        foreach ($m2[1] as $slug) {
            $slug = rawurldecode($slug);
            $slugs[$slug] = true;
        }
    }

    $out = array_keys($slugs);
    sort($out);
    return $out;
}

function score_slug($tvgId, $slug) {
    $a = strtolower($tvgId);
    $b = strtolower($slug);
    $a = preg_replace('/[^a-z0-9]+/', '', $a);
    $b = preg_replace('/[^a-z0-9]+/', '', $b);
    if ($a === '' || $b === '') {
        return -1;
    }
    if ($a === $b) {
        return 1000;
    }
    if (strpos($a, $b) !== false || strpos($b, $a) !== false) {
        return 700 - abs(strlen($a) - strlen($b));
    }
    similar_text($a, $b, $pct);
    return (int)round($pct);
}

function tokenize_for_match($s) {
    $s = html_entity_decode((string)$s, ENT_QUOTES | ENT_HTML5, 'UTF-8');
    $s = strtolower((string)$s);
    $s = preg_replace('/\ba\s*&\s*e\b/i', ' ae ', $s);
    $s = preg_replace('/\b(fhd|uhd|hd|sd|h265|4k)\b/i', ' ', $s);
    $s = preg_replace('/\b(tv|canal|rede|grupo|ao vivo|brasil)\b/i', ' ', $s);
    $s = preg_replace('/[^a-z0-9]+/i', ' ', $s);
    $s = trim(preg_replace('/\s+/', ' ', $s));
    if ($s === '') {
        return [];
    }
    $parts = preg_split('/\s+/', $s);
    $out = [];
    foreach ($parts as $p) {
        $p = trim($p);
        if ($p === '') {
            continue;
        }
        if (strlen($p) <= 2 && $p !== 'ae') {
            continue;
        }
        $out[$p] = true;
    }
    return array_keys($out);
}

function score_by_tokens($name, $slug) {
    $a = tokenize_for_match($name);
    $b = tokenize_for_match($slug);
    if (count($a) === 0 || count($b) === 0) {
        return -1;
    }
    $aset = array_fill_keys($a, true);
    $common = 0;
    foreach ($b as $t) {
        if (isset($aset[$t])) {
            $common++;
        }
    }
    if ($common === 0) {
        return -1;
    }
    $score = (int)round((2 * $common / (count($a) + count($b))) * 100);
    return $score;
}

function common_token_count($name, $slug) {
    $a = tokenize_for_match($name);
    $b = tokenize_for_match($slug);
    if (count($a) === 0 || count($b) === 0) {
        return 0;
    }
    $aset = array_fill_keys($a, true);
    $common = 0;
    foreach ($b as $t) {
        if (isset($aset[$t])) {
            $common++;
        }
    }
    return $common;
}

function normalize_channel_name($name) {
    $s = html_entity_decode((string)$name, ENT_QUOTES | ENT_HTML5, 'UTF-8');
    $s = strtolower((string)$s);
    $s = preg_replace('/\ba\s*&\s*e\b/i', ' ae ', $s);
    $s = preg_replace('/\b(fhd|uhd|hd|sd|h265|4k)\b/i', ' ', $s);
    $s = preg_replace('/[^a-z0-9]+/i', ' ', $s);
    $s = trim(preg_replace('/\s+/', ' ', $s));
    return $s;
}

function score_name_similarity($name, $slug) {
    $a = normalize_channel_name($name);
    $b = normalize_channel_name($slug);
    if ($a === '' || $b === '') {
        return -1;
    }
    $a2 = preg_replace('/\s+/', '', $a);
    $b2 = preg_replace('/\s+/', '', $b);
    similar_text($a2, $b2, $pct);
    return (int)round($pct);
}

function pick_best_slug($tvgId, $name, $slugs, $slugSet, $aliases) {
    $best = null;
    $bestScore = -1;
    $secondBestScore = -1;
    $bestCommonTokens = 0;
    $bestNameSim = -1;

    $normalizedName = normalize_channel_name($name);
    $overrides = [
        'ae' => 'a-e',
        'canal brasil' => 'canal-brasil',
        'discovery turbo' => 'discovery-turbo',
        'discovery theater' => 'discovery-theater',
        'discovery world' => 'discovery-world',
        'discovery channel' => 'discovery',
        'telecine cult' => 'telecine-cult',
        'telecine action' => 'telecine-action',
        'telecine premium' => 'telecine-premium',
        'telecine pipoca' => 'telecine-pipoca',
        'telecine touch' => 'telecine-touch',
        'telecine fun' => 'telecine-fun',
    ];

    if (is_array($aliases) && count($aliases) > 0) {
        foreach ($aliases as $needle => $forcedSlug) {
            $needle = normalize_channel_name($needle);
            $forcedSlug = trim((string)$forcedSlug);
            if ($needle === '' || $forcedSlug === '') {
                continue;
            }
            if ($normalizedName !== '' && strpos($normalizedName, $needle) !== false) {
                if (isset($slugSet[$forcedSlug])) {
                    return [$forcedSlug, 999, -1, 999];
                }
            }
        }
    }

    foreach ($overrides as $needle => $forcedSlug) {
        if ($normalizedName !== '' && strpos($normalizedName, $needle) !== false) {
            if (isset($slugSet[$forcedSlug])) {
                return [$forcedSlug, 999, -1, 999];
            }
            if ($forcedSlug === 'a-e' && isset($slugSet['a-e-hd'])) {
                return ['a-e-hd', 999, -1, 999];
            }
            if ($forcedSlug === 'canal-brasil' && isset($slugSet['canal-brasil-hd'])) {
                return ['canal-brasil-hd', 999, -1, 999];
            }
        }
    }

    $useId = !preg_match('/^\d+$/', (string)$tvgId);
    foreach ($slugs as $slug) {
        $scoreId = $useId ? score_slug($tvgId, $slug) : -1;
        $scoreName = $name !== '' ? score_by_tokens($name, $slug) : -1;
        if ($scoreId < 0 && $scoreName < 0) {
            continue;
        }
        $score = max($scoreId, $scoreName);
        $common = ($scoreName >= 0) ? common_token_count($name, $slug) : 0;
        $nameSim = ($name !== '') ? score_name_similarity($name, $slug) : -1;
        if ($score > $bestScore) {
            $secondBestScore = $bestScore;
            $bestScore = $score;
            $best = $slug;
            $bestCommonTokens = $common;
            $bestNameSim = $nameSim;
        } elseif ($score > $secondBestScore) {
            $secondBestScore = $score;
        } elseif ($score === $bestScore && $best !== null) {
            if ($common > $bestCommonTokens) {
                $best = $slug;
                $bestCommonTokens = $common;
                $bestNameSim = $nameSim;
            } elseif ($common === $bestCommonTokens) {
                if ($nameSim > $bestNameSim) {
                    $best = $slug;
                    $bestNameSim = $nameSim;
                } elseif ($nameSim === $bestNameSim) {
                    if (strlen($slug) < strlen((string)$best)) {
                        $best = $slug;
                    }
                }
            }
        }
    }

    return [$best, $bestScore, $secondBestScore, $bestCommonTokens];
}

try {
    $m3uUrl = isset($_GET['m3u']) ? trim($_GET['m3u']) : '';
    if ($m3uUrl === '') {
        $m3uUrl = (isset($_SERVER['REQUEST_SCHEME']) ? $_SERVER['REQUEST_SCHEME'] : 'http') . '://' . $_SERVER['HTTP_HOST'] . '/get.php?type=m3u_plus&output=ts';
        if (!empty($_GET['username']) && !empty($_GET['password'])) {
            $m3uUrl .= '&username=' . rawurlencode($_GET['username']) . '&password=' . rawurlencode($_GET['password']);
        }
    }

    $sitemapUrl = isset($_GET['sitemap']) ? trim($_GET['sitemap']) : 'https://mi.tv/br/sitemap';
    $outFile = isset($_GET['out']) ? trim($_GET['out']) : (__DIR__ . '/mitv_channels_map.json');
    $minScore = isset($_GET['min_score']) ? (int)$_GET['min_score'] : 70;
    $minGap = isset($_GET['min_gap']) ? (int)$_GET['min_gap'] : 10;
    $aliasesFile = isset($_GET['aliases']) ? trim((string)$_GET['aliases']) : (__DIR__ . '/mitv_aliases.json');
    $maxUnmatched = isset($_GET['max_unmatched']) ? (int)$_GET['max_unmatched'] : 200;

    $m3u = fetch_url($m3uUrl);
    $entries = parse_m3u_entries($m3u);
    $tvgIds = array_map(function ($e) { return $e['tvg_id']; }, $entries);
    $tvgIdsNonEmpty = array_values(array_filter($tvgIds, function ($v) {
        return trim((string)$v) !== '';
    }));

    $sitemap = fetch_url($sitemapUrl);
    $slugs = extract_mitv_slugs_from_sitemap($sitemap);
    $slugSet = array_fill_keys($slugs, true);

    $aliases = [];
    if ($aliasesFile !== '' && is_file($aliasesFile)) {
        $aliasesJson = @file_get_contents($aliasesFile);
        $aliasesDecoded = json_decode((string)$aliasesJson, true);
        if (is_array($aliasesDecoded)) {
            $aliases = $aliasesDecoded;
        }
    }

    $map = [];
    $unmatched = [];

    foreach ($entries as $e) {
        $id = (string)$e['tvg_id'];
        $name = isset($e['name']) ? (string)$e['name'] : '';
        [$best, $bestScore, $secondBestScore, $bestCommonTokens] = pick_best_slug($id, $name, $slugs, $slugSet, $aliases);

        $gapOk = ($secondBestScore < 0) ? true : (($bestScore - $secondBestScore) >= $minGap);
        if ($bestScore >= 100) {
            $gapOk = true;
        }
        $tokenOk = ($bestCommonTokens >= 1) || ($bestScore >= 95);

        if ($best !== null && $bestScore >= $minScore && $gapOk && $tokenOk) {
            $map[$id] = $best;
        } else {
            if ($maxUnmatched <= 0 || count($unmatched) < $maxUnmatched) {
                $unmatched[] = [
                    'tvg_id' => $id,
                    'name' => $name,
                    'best_guess' => $best,
                    'score' => $bestScore,
                    'second_score' => $secondBestScore,
                    'token_common' => $bestCommonTokens,
                ];
            }
        }
    }

    ksort($map);

    $payload = [
        'ok' => true,
        'generated_at' => date('c'),
        'm3u_url' => $m3uUrl,
        'sitemap_url' => $sitemapUrl,
        'min_score' => $minScore,
        'min_gap' => $minGap,
        'aliases_file' => $aliasesFile,
        'max_unmatched' => $maxUnmatched,
        'with_tvg_id_count' => count($tvgIdsNonEmpty),
        'channels_found' => count($slugs),
        'count_mapped' => count($map),
        'count_unmatched' => max(0, count($tvgIdsNonEmpty) - count($map)),
        'map' => $map,
        'unmatched' => $unmatched,
    ];

    $jsonOut = json_encode($payload, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_PRETTY_PRINT);
    $bytesWritten = @file_put_contents($outFile, $jsonOut);
    $payload['out_file'] = $outFile;
    $payload['out_written'] = ($bytesWritten !== false);
    $payload['out_bytes'] = ($bytesWritten === false) ? 0 : (int)$bytesWritten;
    $payload['out_filesize'] = is_file($outFile) ? (int)@filesize($outFile) : 0;

    header('Content-Type: application/json; charset=utf-8');
    echo json_encode($payload, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_PRETTY_PRINT);
} catch (Throwable $e) {
    http_response_code(500);
    header('Content-Type: application/json; charset=utf-8');
    echo json_encode([
        'ok' => false,
        'error' => $e->getMessage(),
    ], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_PRETTY_PRINT);
}
