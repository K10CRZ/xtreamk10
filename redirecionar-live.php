<?php
header("Content-Type: text/html; charset=UTF-8");
header("Cache-Control: no-store, no-cache, must-revalidate");
header("Access-Control-Allow-Origin: *");

require_once "./api/controles/db.php";
require_once "./api/controles/funcoes_conexao.php";

$username = $_GET["usuario"] ?? null;
$password = $_GET["senha"] ?? null;
$arquivo_id = $_GET["arquivo"] ?? null;

if (!$username || !$password || !$arquivo_id) {
    header("Location: /video/block.mp4");
    exit;
}

$stream_id = pathinfo($arquivo_id, PATHINFO_FILENAME);

try {
    $conexao = conectar_bd();
    $stmt = $conexao->prepare("SELECT id, vencimento, ativo, conexoes FROM clientes WHERE usuario = :usuario AND senha = :senha");
    $stmt->execute([':usuario' => $username, ':senha' => $password]);
    $cliente = $stmt->fetch(PDO::FETCH_ASSOC);

    // Se o cliente for encontrado e válido, atualiza sua última atividade.
    if ($cliente) {
        $update_stmt = $conexao->prepare("UPDATE clientes SET ultima_atividade = NOW() WHERE id = :cliente_id");
        $update_stmt->bindParam(':cliente_id', $cliente['id']);
        $update_stmt->execute();
    }

    if (!$cliente || $cliente["ativo"] != 1 || ($cliente["vencimento"] !== null && new DateTime($cliente["vencimento"]) < new DateTime())) {
        header("Location: /video/block.mp4");
        exit;
    }

    $ip = $_SERVER['REMOTE_ADDR'];
    $ua = $_SERVER['HTTP_USER_AGENT'];

    $conexoes_ativas = get_conexoes_ativas($cliente['id'], $ip, $ua);

    // Se for uma reconexão do mesmo dispositivo, permite
    if ($conexoes_ativas === -1) {
        // Atualiza o timestamp da conexão existente
        $update_stmt = $conexao->prepare("UPDATE conexoes_ativas SET iniciada_em = NOW() WHERE cliente_id = :cliente_id AND ip = :ip AND user_agent = :ua");
        $update_stmt->execute([':cliente_id' => $cliente['id'], ':ip' => $ip, ':ua' => $ua]);
    }
    // Se o cliente tem conexões ilimitadas (conexoes = 0) ou está dentro do limite permitido
    elseif ($cliente["conexoes"] == 0 || $conexoes_ativas < $cliente["conexoes"]) {
        registrar_conexao($cliente["id"], $ip, $ua);
        // Remove conexões excedentes para garantir que não ultrapasse o limite
        desconectar_conexoes_excedentes($cliente["id"], $cliente["conexoes"]);
    }
    // Se excedeu o limite de conexões, remove as mais antigas e tenta novamente
    else {
        // Tenta liberar conexões antigas (mais de 15 segundos sem atividade)
        $stmt_clean = $conexao->prepare("DELETE FROM conexoes_ativas WHERE cliente_id = :cliente_id AND iniciada_em < NOW() - INTERVAL 15 SECOND");
        $stmt_clean->execute([':cliente_id' => $cliente['id']]);

        // Verifica novamente após limpar
        $conexoes_ativas = get_conexoes_ativas($cliente['id'], $ip, $ua);

        if ($conexoes_ativas === -1 || $cliente["conexoes"] == 0 || $conexoes_ativas < $cliente["conexoes"]) {
            if ($conexoes_ativas !== -1) {
                registrar_conexao($cliente["id"], $ip, $ua);
            }
            desconectar_conexoes_excedentes($cliente["id"], $cliente["conexoes"]);
        } else {
            header("Location: /video/max_connections.mp4");
            exit;
        }
    }

    // Buscar informações do stream incluindo nome e logo
    $stmt = $conexao->prepare("SELECT link, name as nome, stream_icon as logo FROM streams WHERE id = :id");
    $stmt->execute([':id' => $stream_id]);
    $stream = $stmt->fetch(PDO::FETCH_ASSOC);

    if (!$stream) {
        header("Location: /video/vod_nao_encontrado.mp4");
        exit;
    }

    // Registrar acesso na tabela ultimos_acessos
    try {
        // Primeiro, remover registros antigos do mesmo usuário para evitar duplicatas
        $delete_stmt = $conexao->prepare("DELETE FROM ultimos_acessos WHERE id_user = :id_user AND tipo = 'live'");
        $delete_stmt->execute([':id_user' => $cliente['id']]);

        // Preparar dados do canal
        $canal_nome = !empty($stream['nome']) ? $stream['nome'] : "Canal " . $stream_id;
        $canal_logo = !empty($stream['logo']) ? $stream['logo'] : null;
        
        // Se não há logo específica, usar uma logo padrão baseada no nome
        if (empty($canal_logo)) {
            $canal_logo = getDefaultChannelLogo($canal_nome);
        }

        // Inserir novo registro de acesso
        $insert_stmt = $conexao->prepare("
            INSERT INTO ultimos_acessos (id_user, usuario, tipo, nome, logo, status, data) 
            VALUES (:id_user, :usuario, 'live', :nome, :logo, 'ativo', :data)
        ");
        
        $insert_stmt->execute([
            ':id_user' => $cliente['id'],
            ':usuario' => $username,
            ':nome' => $canal_nome,
            ':logo' => $canal_logo,
            ':data' => date('Y-m-d H:i:s')
        ]);

    } catch (Exception $e) {
        // Log do erro, mas não interrompe o redirecionamento
        error_log("Erro ao registrar acesso: " . $e->getMessage());
    }

    header("Location: " . $stream['link']);
    exit;

} catch (Exception $e) {
    header("HTTP/1.1 500 Internal Server Error");
    exit;
}

// Função para obter logo padrão baseada no nome do canal
function getDefaultChannelLogo($canal_nome) {
    // Logos padrão para canais conhecidos
    $logos_padrao = [
        'globo' => 'https://logoeps.com/wp-content/uploads/2013/03/tv-globo-vector-logo.png',
        'sbt' => 'https://logoeps.com/wp-content/uploads/2013/03/sbt-vector-logo.png',
        'record' => 'https://logoeps.com/wp-content/uploads/2013/03/record-tv-vector-logo.png',
        'band' => 'https://logoeps.com/wp-content/uploads/2013/03/band-vector-logo.png',
        'cultura' => 'https://logoeps.com/wp-content/uploads/2013/03/tv-cultura-vector-logo.png',
        'espn' => 'https://logoeps.com/wp-content/uploads/2013/03/espn-vector-logo.png',
        'sportv' => 'https://logoeps.com/wp-content/uploads/2013/03/sportv-vector-logo.png',
        'discovery' => 'https://logoeps.com/wp-content/uploads/2013/03/discovery-channel-vector-logo.png',
        'cartoon' => 'https://logoeps.com/wp-content/uploads/2013/03/cartoon-network-vector-logo.png',
        'nickelodeon' => 'https://logoeps.com/wp-content/uploads/2013/03/nickelodeon-vector-logo.png',
        'animal' => 'https://iili.io/JGt1abR.png', // Exemplo baseado na estrutura que você mostrou
        'planet' => 'https://iili.io/JGt1abR.png'
    ];
    
    // Buscar logo baseada no nome do canal
    if (!empty($canal_nome)) {
        $nome_lower = strtolower($canal_nome);
        foreach ($logos_padrao as $palavra => $logo_url) {
            if (strpos($nome_lower, $palavra) !== false) {
                return $logo_url;
            }
        }
    }
    
    // Logo genérica usando CDN confiável
    return 'https://cdn.jsdelivr.net/gh/walkxcode/dashboard-icons/png/tv.png';
}
?>



<script>
    // Função para enviar um ping de atividade a cada 30 segundos
    setInterval(function() {
        var xhr = new XMLHttpRequest();
        xhr.open("GET", "./api/controles/update_activity.php?cliente_id=<?php echo $cliente["id"]; ?>", true);
        xhr.send();
    }, 5000); // 5 segundos
</script>


