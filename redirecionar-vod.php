<?php
header("Content-Type: text/html; charset=UTF-8");
header("Cache-Control: no-store, no-cache, must-revalidate, max-age=0");
header("Pragma: no-cache");
header("Access-Control-Allow-Origin: *");

require_once "./api/controles/db.php";
require_once "./api/controles/funcoes_conexao.php";

$username = $_GET["usuario"] ?? null;
$password = $_GET["senha"] ?? null;
$arquivo_id = $_GET["arquivo"] ?? null;

if (!$username || !$password || !$arquivo_id) {
    header("Location: http://" . $_SERVER['HTTP_HOST'] . "/video/block.mp4");
    exit;
}

$stream_id = pathinfo($arquivo_id, PATHINFO_FILENAME);

try {
    $conexao = conectar_bd();
    $query_cliente = "SELECT id, vencimento, ativo, conexoes FROM clientes WHERE usuario = :usuario AND senha = :senha";
    $stmt_cliente = $conexao->prepare($query_cliente);
    $stmt_cliente->execute([':usuario' => $username, ':senha' => $password]);
    $cliente = $stmt_cliente->fetch(PDO::FETCH_ASSOC);

    // Se o cliente for encontrado e válido, atualiza sua última atividade.
    if ($cliente) {
        $update_stmt = $conexao->prepare("UPDATE clientes SET ultima_atividade = NOW() WHERE id = :cliente_id");
        $update_stmt->bindParam(':cliente_id', $cliente['id']);
        $update_stmt->execute();
    }

    if (!$cliente || $cliente["ativo"] != 1 || ($cliente["vencimento"] !== null && new DateTime($cliente["vencimento"]) < new DateTime())) {
        header("Location: http://" . $_SERVER['HTTP_HOST'] . "/video/block.mp4");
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
            header("Location: http://" . $_SERVER['HTTP_HOST'] . "/video/max_connections.mp4");
            exit;
        }
    }

    $query_stream = "SELECT link, name as nome, stream_icon as logo FROM streams WHERE id = :id";
    $stmt_stream = $conexao->prepare($query_stream);
    $stmt_stream->execute([':id' => $stream_id]);
    $stream = $stmt_stream->fetch(PDO::FETCH_ASSOC);

    if (!$stream) {
        header("Location: http://" . $_SERVER['HTTP_HOST'] . "/video/vod_nao_encontrado.mp4");
        exit;
    }

    header("Location: " . $stream['link']);
    exit;

} catch (PDOException $e) {
    header("HTTP/1.1 500 Internal Server Error");
    exit;
}
