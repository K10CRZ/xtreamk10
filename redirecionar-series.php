<?php
// Conecta-se ao banco de dados de usuários
require_once('./api/controles/db.php');
require_once('./api/controles/funcoes_conexao.php');

function processarUrl($url) {
    // Analisa a URL usando parse_url
    $parsedUrl = parse_url($url);
    
    // Divide a URL para obter o caminho
    $path = $parsedUrl['path'];
    
    // Divide o caminho em partes
    $pathParts = explode('/', trim($path, '/'));
    
    // Verifica se há pelo menos 5 partes na URL
    if (count($pathParts) >= 4) {
        $domain = $parsedUrl['host'];
        $usuario = $pathParts[1];
        $senha = $pathParts[2];
        $arquivo = pathinfo($pathParts[3], PATHINFO_FILENAME);
    } elseif (count($pathParts) <= 3) {
        $domain = $parsedUrl['host'];
        $usuario = $pathParts[0];
        $senha = $pathParts[1];
        $arquivo = pathinfo($pathParts[2], PATHINFO_FILENAME);
    } else {
        return false; // Caso a URL não tenha a estrutura esperada
    }

     // Se $arquivo for vazio ou não for um número, retorna false
    if (empty($arquivo) || !is_numeric($arquivo)) {
        return false;
    }

    return [
        'dominio' => $domain,
        'usuario' => $usuario,
        'senha' => $senha,
        'arquivo' => $arquivo,
    ];
}

function getHeadersAsJson($url) {
    // Configuração do cabeçalho User-Agent
    $options = [
        'http' => [
            'method' => 'GET',
            'header' => "User-Agent: XCIPTV\r\n"
        ]
    ];

    // Criação do contexto de transmissão
    $context = stream_context_create($options);

    // Obtendo os cabeçalhos da URL usando o contexto de transmissão
    $headers = @get_headers($url, 1, $context);

    // Verifica se foi possível obter os cabeçalhos
    if ($headers === false) {
        return json_encode(["error" => "Não foi possível obter os cabeçalhos"], JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES);
    }

    // Verifica se existe o cabeçalho Location
    if (isset($headers['Location'])) {
        $locations = is_array($headers['Location']) ? $headers['Location'] : [$headers['Location']];

        // Filtra URLs que contêm "token="
        $urlsComToken = array_filter($locations, function($location) {
            return strpos($location, 'token=') !== false;
        });

        // Se encontrou URLs com "token=", retorna essas URLs
        if (!empty($urlsComToken)) {
            return json_encode(["URLsComToken" => array_values($urlsComToken)], JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES);
        } 
        
        // Caso contrário, retorna o valor de Location original
        return json_encode(["Location" => $locations], JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES);
    }

    // Caso não tenha o cabeçalho Location, retorna todos os cabeçalhos
    return json_encode($headers, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES);
}

function getLocationFromURL($url) {
    $visitedUrls = []; // Array para evitar loops de redirecionamento
    $maxRedirects = 10; // Limite de redirecionamentos para evitar loops infinitos
    $redirectCount = 0;

    while ($redirectCount < $maxRedirects) {
        // Configuração do cabeçalho User-Agent
        $options = [
            'http' => [
                'method' => 'GET',
                'header' => "User-Agent: XCIPTV\r\n"
            ]
        ];

        // Criação do contexto de transmissão
        $context = stream_context_create($options);

        // Obtendo os cabeçalhos da URL usando o contexto de transmissão
        $headers = @get_headers($url, 1, $context);

        // Se não conseguiu obter os cabeçalhos, retorna erro
        if (!$headers) {
            return false;
        }

        // Verificar status HTTP para erros comuns
        if (isset($headers[0])) {
            if (strpos($headers[0], "401 Unauthorized") !== false || 
                strpos($headers[0], "404 Not Found") !== false) {
                return false;
            }
        }

        // Verifica se há um cabeçalho de redirecionamento (Location)
        if (isset($headers["Location"])) {
            $location = is_array($headers["Location"]) ? end($headers["Location"]) : $headers["Location"];

            // Evitar redirecionamento infinito
            if (in_array($location, $visitedUrls)) {
                return false;
            }

            // Salvar URL visitada
            $visitedUrls[] = $location;

            // Se a URL contém "token", retornamos essa URL
            if (strpos($location, "token") !== false) {
                return trim($location);
            }

            // Atualiza a URL para seguir o redirecionamento
            $url = $location;
            $redirectCount++;
        } else {
            // Se não houver mais redirecionamentos e ainda não encontramos um token, retorna falso
            return false;
        }
    }

    // Se atingir o limite de redirecionamentos sem encontrar "token", retorna falso
    return false;
}

// Obter o agente do usuário
$userAgent = $_SERVER['HTTP_USER_AGENT'];

$type_url = 'series';
$username = $_GET['usuario'] ?? null;
$password = $_GET['senha'] ?? null;
$arquivo = $_GET['arquivo'] ?? null;

if (!$username || !$password || !$arquivo) {
    header("Location: /video/block.mp4");
    exit();
}

$arquivo_sem_extensao = pathinfo($arquivo, PATHINFO_FILENAME);
$extensao = pathinfo($arquivo, PATHINFO_EXTENSION);

$conexao = conectar_bd();
$query = "SELECT * FROM clientes WHERE usuario = :username AND senha = :password";
$statement = $conexao->prepare($query);
$statement->bindValue(':username', $username);
$statement->bindValue(':password', $password);
$statement->execute();
$result = $statement->fetch(PDO::FETCH_ASSOC);

if (!$result) {
    http_response_code(401); 
    $errorResponse = json_encode(["user_info" => ["auth" => 0]]);
    echo $errorResponse;
    exit();
}

// Verifica se a data de vencimento é maior do que a data atual
$dataAtual = new DateTime();
if (new DateTime($result['vencimento']) < $dataAtual) {
    $vencido = "http://" . $_SERVER['HTTP_HOST'] . "/video/block.mp4";
    header("Location: $vencido");
    exit();
}

// Atualiza a última atividade do cliente
$update_stmt = $conexao->prepare("UPDATE clientes SET ultima_atividade = NOW() WHERE id = :cliente_id");
$update_stmt->execute([':cliente_id' => $result['id']]);

// Verificação de limites de conexão
$ip = $_SERVER['REMOTE_ADDR'];
$ua = $_SERVER['HTTP_USER_AGENT'];

$conexoes_ativas = get_conexoes_ativas($result['id'], $ip, $ua);

// Se for uma reconexão do mesmo dispositivo, permite
if ($conexoes_ativas === -1) {
    // Atualiza o timestamp da conexão existente
    $update_stmt = $conexao->prepare("UPDATE conexoes_ativas SET iniciada_em = NOW() WHERE cliente_id = :cliente_id AND ip = :ip AND user_agent = :ua");
    $update_stmt->execute([':cliente_id' => $result['id'], ':ip' => $ip, ':ua' => $ua]);
}
// Se o cliente tem conexões ilimitadas (conexoes = 0) ou está dentro do limite permitido
elseif ($result["conexoes"] == 0 || $conexoes_ativas < $result["conexoes"]) {
    registrar_conexao($result["id"], $ip, $ua);
    // Remove conexões excedentes para garantir que não ultrapasse o limite
    desconectar_conexoes_excedentes($result["id"], $result["conexoes"]);
}
// Se excedeu o limite de conexões, remove as mais antigas e tenta novamente
else {
    // Tenta liberar conexões antigas (mais de 15 segundos sem atividade)
    $stmt_clean = $conexao->prepare("DELETE FROM conexoes_ativas WHERE cliente_id = :cliente_id AND iniciada_em < NOW() - INTERVAL 15 SECOND");
    $stmt_clean->execute([':cliente_id' => $result['id']]);

    // Verifica novamente após limpar
    $conexoes_ativas = get_conexoes_ativas($result['id'], $ip, $ua);

    if ($conexoes_ativas === -1 || $result["conexoes"] == 0 || $conexoes_ativas < $result["conexoes"]) {
        if ($conexoes_ativas !== -1) {
            registrar_conexao($result["id"], $ip, $ua);
        }
        desconectar_conexoes_excedentes($result["id"], $result["conexoes"]);
    } else {
        header("Location: http://" . $_SERVER['HTTP_HOST'] . "/video/max_connections.mp4");
        exit();
    }
}

$query_streams = "SELECT * FROM series_episodes WHERE id = :id";
$stmt_streams = $conexao->prepare($query_streams);
$stmt_streams->bindParam(':id', $arquivo_sem_extensao, PDO::PARAM_STR);
$stmt_streams->execute();
$resultado_streams = $stmt_streams->fetch(PDO::FETCH_ASSOC);

if (empty($resultado_streams)) {
    $vod_nao_encontrado = "http://" . $_SERVER['HTTP_HOST'] . "/video/vod_nao_encontrado.mp4";
    header("Location: $vod_nao_encontrado");
    exit();
}

$location = $resultado_streams['link'];
$tipo_link = $resultado_streams['tipo_link'];

if ($tipo_link == 'link_direto') {
    header("Location: ".$location);
    exit;
}

$dados = @processarUrl($location);

if ($location && $dados && $tipo_link !== 'link_direto2') {
    $url = "http://{$dados['dominio']}/{$type_url}/{$dados['usuario']}/{$dados['senha']}/{$dados['arquivo']}.$extensao";
    
    if ($tipo_link == 'padrao2') {
        header("Location: ".$location);
        exit;
    }
    
    $location2 = json_decode(getHeadersAsJson($url), true);
    
    if ($location2) {
        if (isset($location2['location'])) {
            if (is_array($location2['location'])) {
                header("Location: ".$location2['location'][0]);
            } else {
                header("Location: ".$location2['location']);
            }
            exit;
        }
        
        if (isset($location2['URLsComToken'])) {
            if (is_array($location2['URLsComToken'])) {
                header("Location: ".$location2['URLsComToken'][0]);
            } else {
                header("Location: ".$location2['URLsComToken']);
            }
            exit;
        }
    }
    
    header("Location: $url");
    exit;
}

// Se chegou até aqui, tenta obter a localização diretamente da URL original
$location3 = json_decode(getHeadersAsJson($location), true);
    
if ($location3) {
    if (isset($location3['location'])) {
        if (is_array($location3['location'])) {
            header("Location: ".$location3['location'][0]);
        } else {
            header("Location: ".$location3['location']);
        }
        exit;
    }
    
    if (isset($location3['URLsComToken'])) {
        if (is_array($location3['URLsComToken'])) {
            header("Location: ".$location3['URLsComToken'][0]);
            exit;
        } else {
            header("Location: ".$location3['URLsComToken']);
        }
    }
}

// Se tudo mais falhar, redireciona para a URL original
header("Location: $location");
exit;
