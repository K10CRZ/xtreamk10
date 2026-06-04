<?php
/**
 * Funções de segurança para proteção do login
 * - Rate limiting (bloqueio após tentativas falhas)
 * - Verificação de reCAPTCHA
 */

require_once 'db.php';

/**
 * Verifica se o IP está bloqueado por muitas tentativas falhas
 * @param string $ip Endereço IP do usuário
 * @return array ['bloqueado' => bool, 'tempo_restante' => int (segundos)]
 */
function verificarRateLimit($ip) {
    $conexao = conectar_bd();
    
    // Limpa tentativas antigas (mais de 15 minutos)
    $stmt = $conexao->prepare("DELETE FROM login_tentativas WHERE tempo < NOW() - INTERVAL 15 MINUTE");
    $stmt->execute();
    
    // Conta tentativas falhas do IP nos últimos 15 minutos
    $stmt = $conexao->prepare("SELECT COUNT(*) as total FROM login_tentativas WHERE ip = :ip AND sucesso = 0");
    $stmt->bindParam(':ip', $ip, PDO::PARAM_STR);
    $stmt->execute();
    $result = $stmt->fetch(PDO::FETCH_ASSOC);
    
    $maxTentativas = 5;
    $tempoBloqueio = 900; // 15 minutos em segundos
    
    if ($result['total'] >= $maxTentativas) {
        // Busca o tempo da última tentativa falha
        $stmt = $conexao->prepare("SELECT tempo FROM login_tentativas WHERE ip = :ip AND sucesso = 0 ORDER BY tempo DESC LIMIT 1");
        $stmt->bindParam(':ip', $ip, PDO::PARAM_STR);
        $stmt->execute();
        $ultimaTentativa = $stmt->fetch(PDO::FETCH_ASSOC);
        
        if ($ultimaTentativa) {
            $tempoRestante = strtotime($ultimaTentativa['tempo']) + $tempoBloqueio - time();
            if ($tempoRestante > 0) {
                return ['bloqueado' => true, 'tempo_restante' => $tempoRestante];
            }
        }
    }
    
    return ['bloqueado' => false, 'tempo_restante' => 0];
}

/**
 * Registra uma tentativa de login
 * @param string $ip Endereço IP
 * @param string $usuario Nome de usuário tentado
 * @param bool $sucesso Se o login foi bem sucedido
 */
function registrarTentativaLogin($ip, $usuario, $sucesso) {
    $conexao = conectar_bd();
    
    // Cria a tabela se não existir
    $conexao->exec("CREATE TABLE IF NOT EXISTS login_tentativas (
        id INT AUTO_INCREMENT PRIMARY KEY,
        ip VARCHAR(45) NOT NULL,
        usuario VARCHAR(255) NOT NULL,
        sucesso TINYINT(1) NOT NULL DEFAULT 0,
        tempo TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        INDEX idx_ip (ip),
        INDEX idx_tempo (tempo)
    )");
    
    $stmt = $conexao->prepare("INSERT INTO login_tentativas (ip, usuario, sucesso) VALUES (:ip, :usuario, :sucesso)");
    $stmt->bindParam(':ip', $ip, PDO::PARAM_STR);
    $stmt->bindParam(':usuario', $usuario, PDO::PARAM_STR);
    $stmt->bindParam(':sucesso', $sucesso, PDO::PARAM_INT);
    $stmt->execute();
}

/**
 * Limpa tentativas bem sucedidas do IP (reset após login válido)
 * @param string $ip Endereço IP
 */
function limparTentativasSucesso($ip) {
    $conexao = conectar_bd();
    $stmt = $conexao->prepare("DELETE FROM login_tentativas WHERE ip = :ip");
    $stmt->bindParam(':ip', $ip, PDO::PARAM_STR);
    $stmt->execute();
}

/**
 * Valida o token do reCAPTCHA v2
 * @param string $token Token do reCAPTCHA
 * @param string $secretKey Secret key do reCAPTCHA
 * @return bool True se válido, False se inválido
 */
function validarReCaptcha($token, $secretKey) {
    if (empty($token) || empty($secretKey)) {
        return false;
    }
    
    $url = 'https://www.google.com/recaptcha/api/siteverify';
    $data = [
        'secret' => $secretKey,
        'response' => $token,
        'remoteip' => $_SERVER['REMOTE_ADDR'] ?? ''
    ];
    
    $options = [
        'http' => [
            'header' => "Content-type: application/x-www-form-urlencoded\r\n",
            'method' => 'POST',
            'content' => http_build_query($data),
            'timeout' => 10
        ]
    ];
    
    $context = stream_context_create($options);
    $response = @file_get_contents($url, false, $context);
    
    if ($response === false) {
        return false;
    }
    
    $result = json_decode($response, true);
    return isset($result['success']) && $result['success'] === true;
}

/**
 * Sanitiza input para prevenir XSS e injection
 * @param string $input Input a ser sanitizado
 * @return string Input sanitizado
 */
function sanitizarInput($input) {
    $input = trim($input);
    $input = stripslashes($input);
    $input = htmlspecialchars($input, ENT_QUOTES, 'UTF-8');
    return $input;
}

/**
 * Gera token CSRF para proteção de formulários
 * @return string Token gerado
 */
function gerarTokenCSRF() {
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf_token'];
}

/**
 * Valida token CSRF
 * @param string $token Token recebido do formulário
 * @return bool True se válido
 */
function validarTokenCSRF($token) {
    return isset($_SESSION['csrf_token']) && hash_equals($_SESSION['csrf_token'], $token);
}
