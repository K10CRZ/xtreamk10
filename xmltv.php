<?php

header("Access-Control-Allow-Origin: *");
// Permite métodos específicos (GET, POST, etc.)
header("Access-Control-Allow-Methods: GET, POST, OPTIONS");
// Permite cabeçalhos personalizados (se necessário)
header("Access-Control-Allow-Headers: Content-Type, Authorization");

require_once($_SERVER['DOCUMENT_ROOT'] . '/api/controles/db.php');

date_default_timezone_set('America/Sao_Paulo');

function mitv_has_local_epg($conexao) {
    try {
        $conexao->query('SELECT 1 FROM epg_data LIMIT 1');
        return true;
    } catch (Throwable $e) {
        return false;
    }
}

function mitv_emit_local_xmltv($conexao) {
    $useGzip = !empty($_GET['gzip']) && (string)$_GET['gzip'] === '1';
    if ($useGzip && !headers_sent()) {
        ob_start('ob_gzhandler');
    }
    header("Content-type: application/xml; charset=utf-8");
    echo '<?xml version="1.0" encoding="UTF-8"?>' . "\n";
    echo '<tv generator-info-name="SeuPainelIPTV">' . "\n";

    $idMode = isset($_GET['idmode']) ? strtolower(trim((string)$_GET['idmode'])) : '';
    $filterCid = isset($_GET['cid']) ? trim((string)$_GET['cid']) : '';
    $limitProgrammes = isset($_GET['limit']) ? (int)$_GET['limit'] : 0;
    if ($limitProgrammes < 0) {
        $limitProgrammes = 0;
    }

    try {
        $params = [];
        $whereCid = '';
        if ($filterCid !== '') {
            if ($idMode === 'epg') {
                $whereCid = ' AND s.epg_channel_id = :cid ';
                $params[':cid'] = $filterCid;
            } else {
                $whereCid = ' AND s.id = :sid ';
                $params[':sid'] = $filterCid;
            }
        }

        if ($idMode === 'epg') {
            // Emite 1 canal por epg_channel_id para evitar IDs duplicados no XMLTV
            $stmt_channels = $conexao->prepare(
                "SELECT s.epg_channel_id AS cid,
                        MAX(s.name) AS name,
                        MAX(s.stream_icon) AS stream_icon
                 FROM streams s
                 WHERE s.stream_type = 'live'
                   AND s.epg_channel_id IS NOT NULL AND s.epg_channel_id <> ''
                   $whereCid
                 GROUP BY s.epg_channel_id
                 ORDER BY MAX(s.name)"
            );
            $stmt_channels->execute($params);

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
                echo '  </channel>' . "\n";
            }
        } else {
            $stmt_channels = $conexao->prepare(
                "SELECT s.id, s.name, s.stream_icon
                 FROM streams s
                 WHERE s.stream_type = 'live'
                   AND s.epg_channel_id IS NOT NULL AND s.epg_channel_id <> ''
                   $whereCid
                 ORDER BY s.name"
            );
            $stmt_channels->execute($params);

            while ($s = $stmt_channels->fetch(PDO::FETCH_ASSOC)) {
                $sid = (string)$s['id'];
                $name = (string)($s['name'] ?? $sid);
                $icon = (string)($s['stream_icon'] ?? '');

                echo '  <channel id="' . htmlspecialchars($sid) . '">' . "\n";
                echo '    <display-name>' . htmlspecialchars($name) . '</display-name>' . "\n";
                if ($icon !== '') {
                    echo '    <icon src="' . htmlspecialchars($icon) . '" />' . "\n";
                }
                echo '  </channel>' . "\n";
            }
        }

        if ($idMode === 'epg') {
            $sqlProg =
                "SELECT e.channel_id AS channel_id, e.start_time, e.end_time, e.title, e.description
                 FROM epg_data e
                 WHERE e.start_time BETWEEN NOW() - INTERVAL 2 DAY AND NOW() + INTERVAL 7 DAY
                   AND EXISTS (
                     SELECT 1 FROM streams s
                     WHERE s.stream_type = 'live'
                       AND s.epg_channel_id = e.channel_id
                   )";
            if ($filterCid !== '') {
                $sqlProg .= " AND e.channel_id = :cid";
            }
            $sqlProg .= " ORDER BY e.start_time ASC";
        } else {
            $sqlProg =
                "SELECT s.id AS stream_id, e.start_time, e.end_time, e.title, e.description
                 FROM epg_data e
                 INNER JOIN streams s ON s.stream_type = 'live' AND s.epg_channel_id = e.channel_id
                 WHERE e.start_time BETWEEN NOW() - INTERVAL 2 DAY AND NOW() + INTERVAL 7 DAY";
            if ($filterCid !== '') {
                $sqlProg .= " AND s.id = :sid";
            }
            $sqlProg .= " ORDER BY e.start_time ASC";
        }
        if ($limitProgrammes > 0) {
            $sqlProg .= " LIMIT " . (int)$limitProgrammes;
        }

        $stmt_programmes = $conexao->prepare($sqlProg);
        $stmt_programmes->execute($params);

        while ($prog = $stmt_programmes->fetch(PDO::FETCH_ASSOC)) {
            $start_formatted = date('YmdHis O', strtotime($prog['start_time']));
            $end_formatted = date('YmdHis O', strtotime($prog['end_time']));

            $progChannel = ($idMode === 'epg')
                ? (string)$prog['channel_id']
                : (string)$prog['stream_id'];

            echo '  <programme start="' . $start_formatted . '" stop="' . $end_formatted . '" channel="' . htmlspecialchars($progChannel) . '">' . "\n";
            echo '    <title lang="pt">' . htmlspecialchars($prog['title']) . '</title>' . "\n";
            if (!empty($prog['description'])) {
                echo '    <desc lang="pt">' . htmlspecialchars($prog['description']) . '</desc>' . "\n";
            }
            echo '  </programme>' . "\n";
        }
    } catch (Throwable $e) {
        error_log('Erro ao gerar XMLTV local: ' . $e->getMessage());
    }

    echo '</tv>';
}

if (!empty($_GET['only_epg'])) {
    $conexao = conectar_bd();
    if (!$conexao) {
        http_response_code(500);
        header('Content-Type: text/plain; charset=utf-8');
        echo 'Erro de conexão com o banco de dados.';
        exit;
    }

    if (!mitv_has_local_epg($conexao)) {
        http_response_code(404);
        header('Content-Type: text/plain; charset=utf-8');
        echo 'EPG local não encontrado (tabela epg_data inexistente). Rode o mitv_run_all.php primeiro.';
        exit;
    }

    mitv_emit_local_xmltv($conexao);
    exit;
}

function processarUrl($url) {
    // Analisa a URL usando parse_url
    $parsedUrl = parse_url($url);
    
    // Divide a URL para obter o caminho
    $path = $parsedUrl['path'];
    
    // Divide o caminho em partes
    $pathParts = explode('/', trim($path, '/'));
    
    // Verifica se há pelo menos 4 partes na URL
    if (count($pathParts) >= 4) {
        $domain = $parsedUrl['host'] ?? '';
        $scheme = $parsedUrl['scheme'] ?? 'http';
        $port = isset($parsedUrl['port']) ? (int)$parsedUrl['port'] : null;
        $type = $pathParts[0]; // Tipo fixo "live" conforme o que foi solicitado
        $usuario = $pathParts[1];
        $senha = $pathParts[2];
        $arquivo = pathinfo($pathParts[3], PATHINFO_FILENAME);
        $extensao = pathinfo($pathParts[3], PATHINFO_EXTENSION);
        
        return [
            'dominio' => $domain,
            'scheme' => $scheme,
            'port' => $port,
            'type' => $type,
            'usuario' => $usuario,
            'senha' => $senha,
            'arquivo' => $arquivo,
            'extensao' => $extensao
        ];
    }
    if (count($pathParts) <= 3) {
        $domain = $parsedUrl['host'] ?? '';
        $scheme = $parsedUrl['scheme'] ?? 'http';
        $port = isset($parsedUrl['port']) ? (int)$parsedUrl['port'] : null;
        $type = 'live'; // Tipo fixo "live" conforme o que foi solicitado
        $usuario = $pathParts[0];
        $senha = $pathParts[1];
        $arquivo = pathinfo($pathParts[2], PATHINFO_FILENAME);
        $extensao = "ts";
        
        return [
            'dominio' => $domain,
            'scheme' => $scheme,
            'port' => $port,
            'type' => $type,
            'usuario' => $usuario,
            'senha' => $senha,
            'arquivo' => $arquivo,
            'extensao' => $extensao
        ];
    } else {
        return false; // Caso a URL não tenha a estrutura esperada
    }
}
// Função para realizar a requisição com múltiplas tentativas
function baixarEPG($url, $maxTentativas = 5, $tempoEspera = 2) {
    $tentativas = 0;
    $response = "";
    $http_code = 0;

    do {
        $ch = curl_init();

        // Configuração do cURL
        curl_setopt_array($ch, [
            CURLOPT_URL => $url,
            CURLOPT_RETURNTRANSFER => true, // Retorna a resposta como string
            CURLOPT_FOLLOWLOCATION => true,
            CURLOPT_USERAGENT => "XCIPTV",
            CURLOPT_HEADER => false,
            CURLOPT_TIMEOUT => 20,
        ]);

        $response = curl_exec($ch); // Executa e captura a resposta
        $http_code = curl_getinfo($ch, CURLINFO_HTTP_CODE);
        curl_close($ch);

        if ($http_code == 200) {
            return $response; // Retorna a string diretamente
        }

        sleep($tempoEspera);
        $tentativas++;
    } while ($tentativas < $maxTentativas);

    return false;
}


if (isset($_GET['epg'])) {
    $conexao = conectar_bd();
    // Consulta SQL para buscar streams
    $query_streams = "SELECT link FROM streams WHERE stream_type = 'live' AND link IS NOT NULL AND link <> '' LIMIT 5";
    $stmt_streams = $conexao->prepare($query_streams);
    $stmt_streams->execute();
    $resultado_streams = $stmt_streams->fetchAll(PDO::FETCH_ASSOC);

    $ultimaUrl = ""; // Armazena a última URL processada

    foreach ($resultado_streams as $streams) {
        $dados = processarUrl($streams['link']);
        if (!$dados || empty($dados['dominio']) || empty($dados['usuario']) || empty($dados['senha'])) {
            continue;
        }
        $base = $dados['scheme'] . '://' . $dados['dominio'];
        if (!empty($dados['port'])) {
            $base .= ':' . $dados['port'];
        }
        $url = $base . "/xmltv.php?username={$dados['usuario']}&password={$dados['senha']}";

        // Atualiza a última URL processada
        $ultimaUrl = $url;

        // Faz a solicitação usando a função baixarEPG()
        $response = baixarEPG($url, '5', '2');

        // Se conseguiu obter o XML, força o download
        if ($response !== false) {
            header("Content-Type: application/xml; charset=utf-8");
            header('Content-Disposition: attachment; filename="epg.xml"');
            echo $response;
            exit();
        }
    }
    http_response_code(502);
    header('Content-Type: text/plain; charset=utf-8');
    echo "Não foi possível obter o EPG de nenhum stream de teste. Última URL tentada: {$ultimaUrl}";
    exit;
}
date_default_timezone_set('America/Sao_Paulo');
$username = isset($_GET['username']) ? $_GET['username'] : null;
$password = isset($_GET['password']) ? $_GET['password'] : null;

//Autenticação /player_api.php?username=X&password=X
if (!$username || !$password) {
    http_response_code(401); // 401 Unauthorized
   $errorResponse['user_info'] = array();
   $errorResponse['user_info']['auth'] = 0;
   $errorResponse['user_info']['msg'] = "username e password necessario!";
    echo json_encode($errorResponse);
    exit();
}

// Conexão com o banco de dados
$conexao = conectar_bd();

// Busca os dados do usuário
$query = "SELECT * FROM clientes WHERE usuario = :username AND senha = :password";
$statement = $conexao->prepare($query);
$statement->bindValue(':username', $username);
$statement->bindValue(':password', $password);
$statement->execute();
$result = $statement->fetch(PDO::FETCH_ASSOC);

if (!$result) {
    http_response_code(401); // 401 Unauthorized
    echo json_encode([["auth" => 0]]);
    exit();
}

if (mitv_has_local_epg($conexao) || !empty($_GET['local'])) {
    mitv_emit_local_xmltv($conexao);
    exit;
}



// Consulta SQL para buscar streams
$query_streams = "SELECT * FROM streams LIMIT 5";
$stmt_streams = $conexao->prepare($query_streams);
$stmt_streams->execute();
$resultado_streams = $stmt_streams->fetchAll(PDO::FETCH_ASSOC);

$ultimaUrl = ""; 

foreach ($resultado_streams as $streams) {
    $dados = processarUrl($streams['link']);
    $url = "http://{$dados['dominio']}/xmltv.php?username={$dados['usuario']}&password={$dados['senha']}";


    $ultimaUrl = $url;


    $response = @baixarEPG($url);


    if ($response !== false) {
        header("Content-Type: application/xml; charset=utf-8");
        header('Content-Disposition: attachment; filename="epg.xml"');
        echo $response;
        exit();
        break; // Garante que o loop pare (opcional, pois o exit já encerra o script)
    }
}

header("Location: $ultimaUrl");
/*/ Se nenhuma tentativa conseguiu baixar o EPG, retorna erro em JSON
header("Content-Type: application/json");
echo json_encode([
    "error" => "Conteúdo EPG não encontrado após múltiplas tentativas.",
    "last_url" => $ultimaUrl
], JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES);*/
exit();

