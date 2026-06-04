<?php
header('Content-Type: application/json');
header('Cache-Control: no-store, no-cache, must-revalidate, max-age=0');
header('Cache-Control: post-check=0, pre-check=0', false);
header('Pragma: no-cache');

require_once($_SERVER['DOCUMENT_ROOT'] . '/api/controles/db.php');
require_once($_SERVER['DOCUMENT_ROOT'] . '/api/controles/funcoes_conexao.php');
header('Content-Type: application/json; charset=utf-8');
header('Connection: close');
header('Access-Control-Allow-Credentials: *');
date_default_timezone_set('America/Sao_Paulo');

$userAgent = isset($_SERVER['HTTP_USER_AGENT']) ? $_SERVER['HTTP_USER_AGENT'] : '';

$url = $_SERVER['HTTP_HOST'];
$username = isset($_GET['username']) ? $_GET['username'] : null;
$password = isset($_GET['password']) ? $_GET['password'] : null;
$action = isset($_GET['action']) ? $_GET['action'] : null;
$series_id = isset($_GET['series_id']) ? $_GET['series_id'] : null;
$vod_id = isset($_GET['vod_id']) ? $_GET['vod_id'] : null;
$category_id = isset($_GET['category_id']) ? $_GET['category_id'] : null;
$type = isset($_GET['type']) ? $_GET['type'] : null;

if (isset($_GET['debug']) && (string)$_GET['debug'] === '1') {
    header('Content-Type: application/json; charset=utf-8');
    echo json_encode([
        'method' => $_SERVER['REQUEST_METHOD'] ?? '',
        'user_agent' => (string)($_SERVER['HTTP_USER_AGENT'] ?? ''),
        'get' => $_GET,
        'post' => $_POST,
        'raw_category_id' => $category_id,
        'raw_action' => $action,
    ], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    exit;
}

if ($category_id !== null) {
    $category_id = trim((string)$category_id);
    if ($category_id === '' || $category_id === '*' || $category_id === '0' || $category_id === '-1' || strtolower($category_id) === 'all') {
        $category_id = null;
    }
}

if (isset($_POST['username']) && isset($_POST['password']) && isset($_POST['action'])) {
  // Alguns apps enviam player_api via POST e NÃO seguem redirect 302.
  // Para compatibilidade total, mesclamos os parâmetros do POST em $_GET e seguimos o fluxo normal.
  $allowedKeys = [
    'username',
    'password',
    'action',
    'series_id',
    'vod_id',
    'category_id',
    'type',
    'limit',
    'offset',
  ];
  foreach ($allowedKeys as $k) {
    if (!isset($_GET[$k]) && isset($_POST[$k])) {
      $_GET[$k] = $_POST[$k];
    }
  }

  $username = $_GET['username'];
  $password = $_GET['password'];
  $action = $_GET['action'];
  $series_id = $_GET['series_id'] ?? $series_id;
  $vod_id = $_GET['vod_id'] ?? $vod_id;
  $category_id = $_GET['category_id'] ?? $category_id;
  $type = $_GET['type'] ?? $type;
}

//Autenticação /player_api.php?username=X&password=X
if (!$username || !$password) {
    http_response_code(401); // 401 Unauthorized
   $errorResponse['user_info'] = array();
   $errorResponse['user_info']['auth'] = 0;
   $errorResponse['user_info']['msg'] = "username e password necessario!";
    echo json_encode($errorResponse);
    exit();
}

$conexao = conectar_bd();
$query = "SELECT *
                    FROM clientes
                    WHERE usuario = :username AND senha = :password";
$statement = $conexao->prepare($query);
$statement->bindValue(':username', $username);
$statement->bindValue(':password', $password);
$statement->execute();
$result = $statement->fetch(PDO::FETCH_ASSOC);
if (!$result) {
    http_response_code(401); // 401 Unauthorized
    $errorResponse = json_encode(["user_info" => ["auth" => 0]]);
    echo $errorResponse;
    exit();
}


// ===== EPG FIX FOR ARENA =====
if ($action === 'get_short_epg' && isset($_GET['stream_id'])) {
    $stream_id = intval($_GET['stream_id']);
    $stmt = $conexao->prepare("SELECT epg_channel_id FROM streams WHERE id=:id LIMIT 1");
    $stmt->bindValue(':id',$stream_id);
    $stmt->execute();
    $stream = $stmt->fetch(PDO::FETCH_ASSOC);

    if(!$stream || empty($stream['epg_channel_id'])){
        echo json_encode(["epg_listings"=>[]]);
        exit();
    }

    $cid=$stream['epg_channel_id'];

    $q=$conexao->prepare("SELECT title,description,start_time,end_time 
                          FROM epg_data 
                          WHERE channel_id=:cid 
                          AND end_time>=NOW()
                          ORDER BY start_time ASC 
                          LIMIT 10");
    $q->bindValue(':cid',$cid);
    $q->execute();

    $epg=[];
    while($r=$q->fetch(PDO::FETCH_ASSOC)){
        $epg[]=[
    "title"=>base64_encode($r['title']),
    "description"=>base64_encode($r['description']),
    "start"=>date("Y-m-d H:i:s", strtotime($r['start_time'])),
    "end"=>date("Y-m-d H:i:s", strtotime($r['end_time'])),
    "start_timestamp"=>strtotime($r['start_time']),
    "stop_timestamp"=>strtotime($r['end_time'])
];
    }

    echo json_encode(["epg_listings"=>$epg]);
    exit();
}
// ===== END EPG FIX =====

// Base URL do painel (respeitando DNS personalizado)
$baseUrl = null;
$baseHost = $_SERVER['HTTP_HOST'] ?? '';
$basePort = (int)($_SERVER['SERVER_PORT'] ?? 80);
$baseScheme = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') ? 'https' : 'http';
if (!empty($result['admin_id']) && function_exists('buscar_dns_personalizado')) {
    $dnsBaseUrl = buscar_dns_personalizado((int)$result['admin_id']);
    if (is_string($dnsBaseUrl) && trim($dnsBaseUrl) !== '') {
        $baseUrl = rtrim(trim($dnsBaseUrl), '/');
        $parsed = @parse_url($baseUrl);
        if (is_array($parsed)) {
            if (!empty($parsed['host'])) {
                $baseHost = $parsed['host'];
            }
            if (!empty($parsed['scheme'])) {
                $baseScheme = strtolower((string)$parsed['scheme']);
            }
            if (!empty($parsed['port'])) {
                $basePort = (int)$parsed['port'];
            } else {
                if ($baseScheme === 'https') {
                    $basePort = 443;
                } elseif ($baseScheme === 'http') {
                    $basePort = 80;
                }
            }
        }
    }
}

//Autenticação /player_api.php?username=X&password=X
if (isset($_GET['username']) && isset($_GET['password']) && !isset($_GET['action'])) {

    $created_at = strtotime($result['Criado_em']);
    
    // Verificar se o vencimento está definido como NULL (Nunca expirar)
    if ($result['Vencimento'] === null) {
        // Se o vencimento for NULL, o usuário nunca expira
        $status = "Active";
        $auth = "1";
        // Define uma data muito no futuro (01-01-2038) para compatibilidade com a API
        $exp_date = strtotime("2038-01-01 23:59:59");
    } else {
        // Se houver uma data de vencimento, verifica se está expirada
        $exp_date = strtotime($result['Vencimento']);
        $current_date = strtotime(date("Y-m-d H:i:s"));
        
        if ($exp_date < $current_date) {
            $status = "Inactive";
            $auth = "0";
        } else {
            $status = "Active";
            $auth = "1";
        }
    }

    $response = array(
        'user_info' => array(
            'username' => $result['usuario'],
            'password' => $result['senha'],
            'message' => 'BEM-VINDOS AO FURIA XTREAM!',
            'auth' => $auth,
            'status' => $status,
            'exp_date' => "$exp_date",
            'is_trial' => "".$result['is_trial'],
            'active_cons' => 0,
            'created_at' => "$created_at",
            'max_connections' => "".$result['conexoes'],
            'allowed_output_formats' => array('m3u8', 'ts', 'rtmp')
        ),
        'server_info' => array(
            'painel' => 'FURIA XTREAM',
            'version' => '0.0.1',
            'revision' => 1,
            'url' => $baseHost,
            'port' => (string)$basePort,
            'https_port' => ($baseScheme === 'https') ? (string)$basePort : '443',
            'server_protocol' => $baseScheme,
            'rtmp_port' => '8880',
            'timestamp_now' => time(),
            'time_now' => date('Y-m-d H:i:s'),
            'timezone' => date_default_timezone_get()
        )
    );
    // retorna a resposta em JSON
    echo json_encode($response);
    exit();
}

//-----GET Categorias de transmissão ao vivo
//player_api.php?username=X&password=X&action=get_live_categories
if (isset($_GET['action']) && in_array($_GET['action'], ['get_live_categories', 'get_vod_categories', 'get_series_categories'])) {
    $action = $_GET['action'];
    $adulto = $result['adulto'];
    $type = '';
    $ua = (string)($_SERVER['HTTP_USER_AGENT'] ?? '');
    $stripEmoji = (stripos($ua, 'dream') !== false) || (stripos($ua, 'ibo') !== false);

    // Define o tipo de categoria baseado na ação
    switch ($action) {
        case 'get_live_categories':
            $type = 'live';
            break;
        case 'get_vod_categories':
            $type = 'movie';
            break;
        case 'get_series_categories':
            $type = 'series';
            break;
    }

    $pacote_id = $result['pacote_id'];

    // Se o cliente não tiver um pacote, retorna um array vazio.
    if (empty($pacote_id)) {
        echo json_encode([]);
        exit;
    }

    // Prepara a query para buscar categorias do pacote específico.
    // Inclui também subcategorias (parent_id) das categorias permitidas no pacote.
    $query_str = "SELECT DISTINCT c.id, c.nome, c.parent_id, COALESCE(pc.ordem, 999999) AS ordem
                  FROM categoria c
                  LEFT JOIN pacote_categorias pc
                    ON pc.categoria_id = c.id AND pc.pacote_id = :pacote_id
                  WHERE c.type = :type
                    AND (
                      c.id IN (SELECT categoria_id FROM pacote_categorias WHERE pacote_id = :pacote_id)
                      OR c.parent_id IN (SELECT categoria_id FROM pacote_categorias WHERE pacote_id = :pacote_id)
                    )";

    if ($adulto == 0) {
        $query_str .= " AND c.is_adult = '0'";
    }

    $query_str .= " ORDER BY ordem ASC, c.parent_id ASC, c.nome ASC";

    $query = $conexao->prepare($query_str);
    $query->bindValue(":pacote_id", $pacote_id, PDO::PARAM_INT);
    $query->bindValue(":type", $type);
    $query->execute();

    // Processa os resultados
    $results = [];
    while ($row = $query->fetch(PDO::FETCH_ASSOC)) {
        $categoryName = (string)($row["nome"] ?? '');
        if ($stripEmoji && $categoryName !== '') {
            $categoryName = preg_replace('/[\x{1F000}-\x{1FAFF}\x{2600}-\x{26FF}\x{2700}-\x{27BF}]/u', '', $categoryName);
            $categoryName = preg_replace('/\s{2,}/u', ' ', trim($categoryName));
        }
        $results[] = [
            "category_id" => (string)$row["id"], // Cast para string
            "category_name" => $categoryName,
            "parent_id" => $row["parent_id"],
        ];
    }

    // Caso não haja resultados, adiciona uma categoria padrão
    if (empty($results)) {
        if ($action === 'get_vod_categories' || $action === 'get_series_categories') {
            echo json_encode([]);
            exit;
        }
        $results[] = [
            "category_id" => "1",
            "category_name" => "Sem categorias",
            "parent_id" => 0,
        ];
    }

    // Retorna o JSON
    header('Content-Type: application/json');
    echo json_encode($results);
    exit;
} // Fechar corretamente o bloco de get_live_categories/get_vod_categories/get_series_categories

//-----GET EPG de canais (Curto)
//player_api.php?username=X&password=X&action=get_short_epg&stream_id=X
if (isset($_GET['action']) && $_GET['action'] === 'get_short_epg' && isset($_GET['stream_id'])) {
    $stream_id = (int)$_GET['stream_id'];
    $limit = isset($_GET['limit']) ? (int)$_GET['limit'] : 5;

    // Busca o epg_channel_id do canal
    $stmt = $conexao->prepare("SELECT epg_channel_id FROM streams WHERE id = :id AND stream_type = 'live'");
    $stmt->execute([':id' => $stream_id]);
    $epg_channel_id = $stmt->fetchColumn();

    $epg_data = [];
    if ($epg_channel_id) {
        $stmt = $conexao->prepare("SELECT title, description, start_time, end_time 
                                   FROM epg_data 
                                   WHERE channel_id = :cid AND end_time > NOW() 
                                   ORDER BY start_time ASC LIMIT :limit");
        $stmt->bindValue(':cid', $epg_channel_id);
        $stmt->bindValue(':limit', $limit, PDO::PARAM_INT);
        $stmt->execute();
        
        while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
            $epg_data[] = [
                'id' => md5($row['title'] . $row['start_time']),
                'title' => base64_encode($row['title']),
                'description' => base64_encode($row['description'] ?? ''),
                'start' => $row['start_time'],
                'end' => $row['end_time'],
                'start_timestamp' => strtotime($row['start_time']),
                'stop_timestamp' => strtotime($row['end_time'])
            ];
        }
    }

    echo json_encode(['epg_listings' => $epg_data]);
    exit;
}

//-----GET Tabela de Dados Simples (EPG)
//player_api.php?username=X&password=X&action=get_simple_data_table&stream_id=X
if (isset($_GET['action']) && $_GET['action'] === 'get_simple_data_table' && isset($_GET['stream_id'])) {
    $stream_id = (int)$_GET['stream_id'];

    // Busca o epg_channel_id do canal
    $stmt = $conexao->prepare("SELECT epg_channel_id FROM streams WHERE id = :id AND stream_type = 'live'");
    $stmt->execute([':id' => $stream_id]);
    $epg_channel_id = $stmt->fetchColumn();

    $epg_data = [];
    if ($epg_channel_id) {
        $stmt = $conexao->prepare("SELECT title, description, start_time, end_time 
                                   FROM epg_data 
                                   WHERE channel_id = :cid AND end_time > NOW() - INTERVAL 12 HOUR
                                   ORDER BY start_time ASC LIMIT 50");
        $stmt->execute([':cid' => $epg_channel_id]);
        
        while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
            $epg_data[] = [
                'id' => md5($row['title'] . $row['start_time']),
                'title' => base64_encode($row['title']),
                'description' => base64_encode($row['description'] ?? ''),
                'start' => $row['start_time'],
                'end' => $row['end_time'],
                'start_timestamp' => strtotime($row['start_time']),
                'stop_timestamp' => strtotime($row['end_time'])
            ];
        }
    }

    echo json_encode(['epg_listings' => $epg_data]);
    exit;
}

//-----GET streams de transmissão ao vivo
//player_api.php?username=X&password=X&action=get_live_streams
if (isset($_GET['action']) && in_array($_GET['action'], ['get_live_streams', 'get_vod_streams', 'get_series'])) {
    $action = $_GET['action'];
    $stream_type = '';
    $table = 'streams';
    $adulto = isset($result['adulto']) ? $result['adulto'] : 0;

    $limit = isset($_GET['limit']) ? (int)$_GET['limit'] : 0;
    $offset = isset($_GET['offset']) ? (int)$_GET['offset'] : 0;
    $ua = (string)($_SERVER['HTTP_USER_AGENT'] ?? '');
    $isOkhttp = stripos($ua, 'okhttp') !== false;
    $is9Xtream = stripos($ua, '9xtream') !== false;
    if ($limit === 0 && $isOkhttp && $is9Xtream) {
        $limit = 500;
        $offset = 0;
    }
    if ($limit < 0) {
        $limit = 0;
    }
    if ($offset < 0) {
        $offset = 0;
    }

    if ($limit > 5000) {
        $limit = 5000;
    }

    // Define o tipo de stream e a tabela correspondente
    switch ($action) {
        case 'get_live_streams':
            $stream_type = 'live';
            break;
        case 'get_vod_streams':
            $stream_type = 'movie';
            break;
        case 'get_series':
            $stream_type = 'series';
            $table = 'series'; // Usamos a tabela de séries.
            break;
    }

    // 1. Obter as categorias permitidas para o pacote do cliente.
    $pacote_id = $result['pacote_id'];
    $stmt_cats = $conexao->prepare("SELECT categoria_id FROM pacote_categorias WHERE pacote_id = :pacote_id");
    $stmt_cats->bindParam(':pacote_id', $pacote_id, PDO::PARAM_INT);
    $stmt_cats->execute();
    $allowed_category_ids = $stmt_cats->fetchAll(PDO::FETCH_COLUMN);

    // Expande as categorias permitidas para incluir subcategorias (parent_id).
    // Alguns apps listam categorias "pai", mas os streams ficam em categorias "filho".
    if (!empty($allowed_category_ids)) {
        $allowed_category_ids = array_values(array_unique(array_map('strval', $allowed_category_ids)));
        $childPlaceholders = implode(',', array_fill(0, count($allowed_category_ids), '?'));

        try {
            $stmt_child = $conexao->prepare(
                "SELECT id FROM categoria WHERE parent_id IN ($childPlaceholders) AND type = ?"
            );
            $childParams = $allowed_category_ids;
            $childParams[] = $stream_type;
            $stmt_child->execute($childParams);
            $childIds = $stmt_child->fetchAll(PDO::FETCH_COLUMN);

            if (!empty($childIds)) {
                $allowed_category_ids = array_values(array_unique(array_merge(
                    $allowed_category_ids,
                    array_map('strval', $childIds)
                )));
            }
        } catch (Throwable $e) {
            // Se a tabela/coluna não existir em algum ambiente, não quebra o endpoint.
        }
    }

    // 2. Se não houver categorias permitidas, retorna um array vazio e encerra.
    if (empty($allowed_category_ids)) {
        echo json_encode([]);
        exit;
    }

    // 3. Constrói a query para buscar apenas streams das categorias permitidas.
    $params = $allowed_category_ids;
    $placeholders = implode(',', array_fill(0, count($allowed_category_ids), '?'));
    $query_str = "SELECT * FROM $table WHERE category_id IN ($placeholders) AND stream_type = ?";
    $params[] = $stream_type;

    // Adiciona filtro de categoria específica, se o usuário clicou em uma.
    if (isset($category_id)) {
        $categoryIdStr = (string)$category_id;

        // Alguns apps enviam category_id como TEXTO (nome da categoria) em vez do ID.
        // Ex: category_id=Premiere (mas o ID real é 33, nome: "Canais | Premiere").
        if ($categoryIdStr !== '' && !ctype_digit($categoryIdStr)) {
            $needleRaw = trim($categoryIdStr);
            $needleRaw = preg_replace('/[\x{1F000}-\x{1FAFF}\x{2600}-\x{26FF}\x{2700}-\x{27BF}]/u', '', $needleRaw);
            $needleRaw = preg_replace('/\s{2,}/u', ' ', $needleRaw);
            $needleNoPrefix = preg_replace('/^\s*Canais\s*\|\s*/ui', '', $needleRaw);
            $needleNoPrefix = preg_replace('/\s{2,}/u', ' ', trim($needleNoPrefix));

            try {
                $allowedPlaceholders = implode(',', array_fill(0, count($allowed_category_ids), '?'));
                $sqlResolve =
                    "SELECT id
                     FROM categoria
                     WHERE type = ?
                       AND id IN ($allowedPlaceholders)
                       AND (
                         nome = ?
                         OR nome = ?
                         OR nome LIKE ?
                         OR nome LIKE ?
                       )
                     LIMIT 1";

                $stmtResolve = $conexao->prepare($sqlResolve);
                $paramsResolve = array_merge(
                    [$stream_type],
                    array_map('intval', $allowed_category_ids),
                    [$needleRaw, $needleNoPrefix, '%'.$needleRaw.'%', '%'.$needleNoPrefix.'%']
                );
                $stmtResolve->execute($paramsResolve);

                $resolvedId = $stmtResolve->fetchColumn();
                if ($resolvedId !== false && $resolvedId !== null && $resolvedId !== '') {
                    $categoryIdStr = (string)$resolvedId;
                }
            } catch (Throwable $e) {
            }
        }

        // Verifica se a categoria requisitada está entre as permitidas.
        // Se o pacote permite uma categoria pai, ele também deve permitir suas filhas.
        if (!in_array($categoryIdStr, $allowed_category_ids)) {
            echo json_encode([]); // Categoria não permitida, retorna vazio.
            exit;
        }

        // Se a categoria for permitida, busca ela e suas subcategorias.
        $childIds = [];
        try {
            $stmt_child2 = $conexao->prepare("SELECT id FROM categoria WHERE parent_id = ? AND type = ?");
            $stmt_child2->execute([$categoryIdStr, $stream_type]);
            $childIds = $stmt_child2->fetchAll(PDO::FETCH_COLUMN);
        } catch (Throwable $e) {
            $childIds = [];
        }

        $filterCategoryIds = array_values(array_unique(array_merge([$categoryIdStr], array_map('strval', $childIds))));
        $filterPlaceholders = implode(',', array_fill(0, count($filterCategoryIds), '?'));
        $query_str = "SELECT * FROM $table WHERE category_id IN ($filterPlaceholders) AND stream_type = ?";
        $params = $filterCategoryIds;
        $params[] = $stream_type;
    }

    // Adiciona filtro de conteúdo adulto.
    if ($adulto == 0) {
        $query_str .= " AND is_adult = '0'";
    }

    if ($limit > 0) {
        $query_str .= " LIMIT " . (int)$offset . ", " . (int)$limit;
    }

    $query = $conexao->prepare($query_str);
    $query->execute($params);

    // Processa os resultados
    $num = 0;
    $results = [];
    while ($row = $query->fetch(PDO::FETCH_ASSOC)) {
        $num++;
        // Monta os resultados com base no tipo de ação
        if ($action == 'get_live_streams') {
            $streamIdRaw = $row["id"];
            $streamIdNum = (int)$streamIdRaw;
            $streamIdOut = $isOkhttp ? (string)$streamIdRaw : (string)$streamIdRaw;
            $categoryIdRaw = $row["category_id"];
            $categoryIdOut = $isOkhttp ? (string)$categoryIdRaw : $categoryIdRaw;
            $results[] = [
                "num" => $num + (int)$offset,
                "name" => htmlspecialchars_decode($row["name"]),
                "stream_type" => $row["stream_type"],
                "stream_id" => $streamIdOut,
                "stream_icon" => $row["stream_icon"],
                "epg_channel_id" => $streamIdOut,
                "added" => $row["added"] ?? "",
                "is_adult" => 0,
                "custom_sid" => "",
                "direct_source" => "",
                "tv_archive" => 0,
                "direct_source" => "",
                "tv_archive_duration" => 0,
                "category_id" => $categoryIdOut,
                "category_ids" => [$categoryIdOut],
                "thumbnail" => "",
            ];
        } elseif ($action == 'get_vod_streams') {
            $results[] = [
                "num" => $num,
                "name" => htmlspecialchars_decode($row["name"]),
                "title" => htmlspecialchars_decode($row["name"]),
                "year" => $row["year"],
                "stream_type" => $row["stream_type"],
                "stream_id" => $row["id"],
                "stream_icon" => $row["stream_icon"],
                "rating" => $row["rating"],
                "rating_5based" => $row["rating_5based"],
                "added" => $row["added"],
                "is_adult" => $row["is_adult"],
                "category_id" => $row["category_id"],
                "container_extension" => "mp4",
                "custom_sid" => "",
                "direct_source" => "",
            ];
        }  // Ajusta os campos para corresponderem ao formato do JSON desejado
        if ($action == 'get_series') {
            $tmdb_id = "";
                $results[] = [
                    "num" => $num,
                    "name" => htmlspecialchars_decode($row["name"]) ?? "",
                    "title" => htmlspecialchars_decode($row["name"]) ?? "",
                    "year" => $row["year"] ?? "",
                    "stream_type" => $row["stream_type"],
                    "series_id" => $row["id"],
                    "cover" => $row["cover"] ?? "",
                    "plot" => $row["plot"] ?? "",
                    "cast" => !empty($row["cast"]) ? $row["cast"] : null,
                    "director" => !empty($row["director"]) ? $row["director"] : null,
                    "genre" => $row["genre"] ?? "",
                    "release_date" => $row["release_date"] ?? "",
                    "releaseDate" => $row["release_date"] ?? "",
                    "last_modified" => $row["last_modified"] ?? "",
                    "rating" => $row["rating"] ?? "0",
                    "rating_5based" => floatval($row["rating_5based"] ?? 0),
                    "backdrop_path" => !empty($row["backdrop_path"]) ? explode(",", $row["backdrop_path"]) : [],
                    "youtube_trailer" => !empty($row["youtube_trailer"]) ? $row["youtube_trailer"] : null,
                    "episode_run_time" => $row["episode_run_time"] ?? "",
                    "category_id" => $row["category_id"],
                    "category_ids" => [$row["category_id"]],
                ];            
        }
    }

    // O filtro por category_id agora é feito diretamente na consulta SQL, tornando o bloco abaixo desnecessário.

    // Retorna o JSON
    header('Content-Type: application/json');
    $jsonOut = json_encode($results, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    echo $jsonOut;
    exit;
}

//-----GET de informações de filmes
//player_api.php?username=X&password=X&action=get_vod_info&vod_id=X
if (isset($_GET['action']) && $_GET['action'] === 'get_vod_info' && isset($_GET['vod_id'])) {
    $vod_id = $_GET['vod_id'];

    $query = $conexao->prepare("SELECT * FROM streams WHERE id = :vod_id");
    $query->execute(array(":vod_id" => $vod_id));

    $info = [];
    $movie_data = [];

    if ($row = $query->fetch(PDO::FETCH_ASSOC)) {
        function timeToSeconds($timeStr) {
    $parts = explode(":", $timeStr);
    if (count($parts) === 3) {
        list($hours, $minutes, $seconds) = $parts;
    } elseif (count($parts) === 2) {
        list($hours, $minutes) = $parts;
        $seconds = 0;
    } else {
        return 0;
    }
    return ((int)$hours * 3600) + ((int)$minutes * 60) + (int)$seconds;
}
        $durationStr = $row["duration"] ?? "00:00:00";
        $durationSecs = timeToSeconds($durationStr);
        $info = [
            "kinopoisk_url" => $row["kinopoisk_url"] ?? "",
            "tmdb_id" => strval($row["tmdb_id"] ?? ""),
            "name" => htmlspecialchars_decode($row["name"] ?? ""),
            "o_name" => htmlspecialchars_decode($row["name"] ?? ""),
            "cover_big" => $row["stream_icon"] ?? "",
            "movie_image" => $row["stream_icon"] ?? "",
            "release_date" => $row["releasedate"] ?? "",
            "releasedate" => $row["releasedate"] ?? "",
            "episode_run_time" => $row["episode_run_time"] ?? "",
            "youtube_trailer" => $row["youtube_trailer"] ?? "",
            "director" => $row["director"] ?? "",
            "actors" => $row["actors"] ?? "",
            "cast" => $row["actors"] ?? "",
            "description" => $row["plot"] ?? "",
            "plot" => $row["plot"] ?? "",
            "age" => $row["age"] ?? "",
            "mpaa_rating" => "",
            "rating_count_kinopoisk" => intval($row["rating_count_kinopoisk"] ?? 0),
            "country" => $row["country"] ?? "",
            "genre" => $row["genre"] ?? "",
            "backdrop_path" => array_filter(explode(",", $row["backdrop_path"] ?? "")),
            "duration_secs" => $durationSecs,
            "duration" => $row["duration"] ?? "00:00:00",
            "runtime" => intval($row["duration"] ?? 0),
            "bitrate" => intval($row["bitrate"] ?? 0),
            "rating" => $row["rating"] ?? "",
            "subtitles" => array_filter(explode(",", $row["subtitles"] ?? "")),
            "video" => [],
            "audio" => []
        ];

        $movie_data = [
            "name" => htmlspecialchars_decode($row["name"] ?? ""),
            "title" => htmlspecialchars_decode($row["name"] ?? ""),
            "year" => intval($row["year"] ?? 0),
            "added" => $row["added"] ?? null,
            "stream_id" => intval($row["id"]),
            "category_id" => intval($row["category_id"]),
            "category_ids" => [intval($row["category_id"])],
            "container_extension" => $row["container_extension"] ?? "mp4",
            "custom_sid" => "",
            "direct_source" => ""
        ];
    }

    echo json_encode([
        "info" => $info,
        "movie_data" => $movie_data
    ]);
    exit;
}


//-----GET de informações de series
//player_api.php?username=X&password=X&action=get_series_info&series_id=X
if (isset($_GET['action'], $_GET['series_id']) && $_GET['action'] === 'get_series_info') {
    // Obtém e valida o ID da série
    $series_id = filter_input(INPUT_GET, 'series_id', FILTER_VALIDATE_INT);

    if (!$series_id) {
        http_response_code(400);
        echo json_encode(["error" => "ID da série inválido."]);
        exit;
    }

    // Busca informações da série
    $query = $conexao->prepare("SELECT * FROM series WHERE id = :series_id");
    $query->execute([":series_id" => $series_id]);
    $row = $query->fetch(PDO::FETCH_ASSOC);

    if (!$row) {
        http_response_code(404);
        echo json_encode(["error" => "Série não encontrada."]);
        exit;
    }

    $series = [
        "name" => htmlspecialchars_decode($row["name"]) ?? "",
        "title" => htmlspecialchars_decode($row["name"]) ?? "",
        "cover" => $row["cover"] ?? "",
        "year" => $row["year"] ?? "",
        "plot" => $row["plot"] ?? "",
        "cast" => $row["cast"] ?? "",
        "director" => $row["director"] ?? "",
        "genre" => $row["genre"] ?? "",
        "release_date" => $row["release_date"] ?? "",
        "last_modified" => !empty($row["last_modified"]) ? explode(",", $row["last_modified"]) : [],
        "rating" => $row["rating"] ?? "",
        "rating_5based" => $row["rating_5based"] ?? "",
        "backdrop_path" => !empty($row["backdrop_path"]) ? explode(",", $row["backdrop_path"]) : [],
        "youtube_trailer" => $row["youtube_trailer"] ?? "",
        "episode_run_time" => $row["episode_run_time"] ?? "",
        "category_id" => $row["category_id"] ?? "",
        "category_ids" => [$row["category_id"] ?? ""]
    ];

    // Busca temporadas da série
    $query = $conexao->prepare("SELECT * FROM series_seasons WHERE series_id = :series_id");
    $query->execute([":series_id" => $series_id]);
    $seasons = [];

    while ($row = $query->fetch(PDO::FETCH_ASSOC)) {
        $seasons[] = [
            "air_date" => $row["air_date"] ?? "",
            "episode_count" => $row["episode_count"] ?? "",
            "id" => $row["id"] ?? "",
            "name" => htmlspecialchars_decode($row["name"]) ?? "",
            "overview" => $row["overview"] ?? "",
            "season_number" => $row["season_number"] ?? "",
            "cover" => $row["cover"] ?? "",
            "cover_big" => $row["cover_big"] ?? ""
        ];
    }

    // Busca episódios organizados por temporada
    $query = $conexao->prepare("SELECT * FROM series_episodes WHERE series_id = :series_id ORDER BY season, episode_num");
    $query->execute([":series_id" => $series_id]);
    $episodes = [];

    while ($row = $query->fetch(PDO::FETCH_ASSOC)) {
        $season = $row['season'] ?? 0;
        if (!isset($episodes[$season])) {
            $episodes[$season] = [];
        }

        $episodes[$season][] = [
            "id" => $row["id"] ?? "",
            "episode_num" => $row["episode_num"] ?? "",
            "title" => htmlspecialchars_decode($row["title"]) ?? "",
            "container_extension" => "mp4",
            "info" => [
                "tmdb_id" => $row["tmdb_id"] ?? "",
                "duration_secs" => $row["duration_secs"] ?? "",
                "duration" => $row["duration"] ?? "",
                "bitrate" => $row["bitrate"] ?? "",
                "cover_big" => $row["cover_big"] ?? "",
                "movie_image" => $row["movie_image"] ?? "",
                "plot" => $row["plot"] ?? ""
            ],
            "subtitles" => !empty($row["subtitles"]) ? explode(",", $row["subtitles"]) : [],
            "custom_sid" => $row["custom_sid"] ?? "",
            "added" => $row["added"] ?? "",
            "season" => $season,
            "direct_source" => ""
        ];
    }

    // Retorno final
    header('Content-Type: application/json');
    echo json_encode([
        "seasons" => $seasons,
        "info" => $series,
        "episodes" => $episodes
    ]);
    exit;
}




http_response_code(401); // 401 Unauthorized
$errorResponse = json_encode(["user_info" => ["auth" => 0]]);
echo $errorResponse;
exit();