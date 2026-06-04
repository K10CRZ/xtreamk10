<?php
// Start session if not already started
if (session_status() == PHP_SESSION_NONE) {
    session_start();
}

// Ensure checkLogout.php is correctly included.
if (file_exists('./api/controles/checkLogout.php')) {
    require_once('./api/controles/checkLogout.php');
    checkLogout(); // This should handle session validation
} else {
    // error_log("Warning: checkLogout.php not found. Session/logout functionality may be affected.");
}

// Include the online counting functions
require_once('./api/controles/contar_online.php');
require_once('./api/controles/contar_online_revendedor.php');
require_once('./api/controles/db.php');

// Initialize session variables with defaults if not set
$username = $_SESSION['username'] ?? 'Usuário';
$nivel_admin = (int)($_SESSION['nivel_admin'] ?? 0);
$plano_admin = (int)($_SESSION['plano_admin'] ?? 1);
$admin_id = $_SESSION['id'] ?? 0;

if ($nivel_admin === 1) {
    $creditos = '∞'; // Infinity symbol for admin
} else {
    $creditos = $_SESSION['creditos'] ?? 0;
}

// Get online users count
if ($nivel_admin === 1) {
    // Admin sees all users
    $online_counts = getOnlineUsersCount();
} else {
    // Reseller sees only their users
    $online_counts = getOnlineUsersCountForReseller($admin_id);
}

$clientes_online = $online_counts['normais'];
$testes_online = $online_counts['testes'];

// Function to get channel logo with fallback
function getChannelLogo($canal_nome, $canal_logo = null) {
    // Se há logo específica, usar ela
    if (!empty($canal_logo)) {
        return $canal_logo;
    }
    
    // Logos padrão baseadas no nome do canal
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
        'nickelodeon' => 'https://logoeps.com/wp-content/uploads/2013/03/nickelodeon-vector-logo.png'
    ];
    
    // Buscar logo baseada no nome do canal
    $nome_lower = strtolower($canal_nome);
    foreach ($logos_padrao as $palavra => $logo_url) {
        if (strpos($nome_lower, $palavra) !== false) {
            return $logo_url;
        }
    }
    
    // Logo genérica para canais desconhecidos
    return 'data:image/svg+xml;base64,PHN2ZyB3aWR0aD0iMjAiIGhlaWdodD0iMjAiIHZpZXdCb3g9IjAgMCAyNCAyNCIgZmlsbD0ibm9uZSIgeG1sbnM9Imh0dHA6Ly93d3cudzMub3JnLzIwMDAvc3ZnIj4KPHJlY3QgeD0iMiIgeT0iMyIgd2lkdGg9IjIwIiBoZWlnaHQ9IjE0IiByeD0iMiIgZmlsbD0iIzAwYWVmZiIvPgo8cGF0aCBkPSJNMTAgOEwxNiAxMkwxMCAxNlY4WiIgZmlsbD0id2hpdGUiLz4KPC9zdmc+';
}

// Function to get online users details with current channel
function getOnlineUsersDetailsWithChannel($admin_id = null, $nivel_admin = 1) {
    try {
        $conexao = conectar_bd();
        
        // Define o intervalo de tempo para considerar um usuário como "online" (ex: 5 minutos)
        $intervalo_online = 5;
        $limite_tempo = new DateTime();
        $limite_tempo->sub(new DateInterval('PT' . $intervalo_online . 'M'));
        $limite_tempo_formatado = $limite_tempo->format('Y-m-d H:i:s');

        if ($nivel_admin === 1) {
            // Admin sees all users with their current channel
            $stmt = $conexao->prepare("
                SELECT 
                    c.id, 
                    c.usuario, 
                    c.is_trial, 
                    c.ultima_atividade,
                    ua.nome as canal_atual,
                    ua.logo as canal_logo,
                    ua.tipo as tipo_conteudo,
                    ua.data as ultimo_acesso
                FROM clientes c
                LEFT JOIN (
                    SELECT 
                        id_user,
                        nome,
                        logo,
                        tipo,
                        data
                    FROM ultimos_acessos 
                    WHERE tipo = 'live'
                    AND STR_TO_DATE(data, '%Y-%m-%d %H:%i:%s') >= DATE_SUB(NOW(), INTERVAL 10 MINUTE)
                ) ua ON c.id = ua.id_user
                WHERE c.ultima_atividade >= :limite_tempo 
                ORDER BY c.ultima_atividade DESC
            ");
            $stmt->bindParam(':limite_tempo', $limite_tempo_formatado);
        } else {
            // Reseller sees only their users with their current channel
            $stmt = $conexao->prepare("
                SELECT 
                    c.id, 
                    c.usuario, 
                    c.is_trial, 
                    c.ultima_atividade,
                    ua.nome as canal_atual,
                    ua.logo as canal_logo,
                    ua.tipo as tipo_conteudo,
                    ua.data as ultimo_acesso
                FROM clientes c
                LEFT JOIN (
                    SELECT 
                        id_user,
                        nome,
                        logo,
                        tipo,
                        data
                    FROM ultimos_acessos 
                    WHERE tipo = 'live'
                    AND STR_TO_DATE(data, '%Y-%m-%d %H:%i:%s') >= DATE_SUB(NOW(), INTERVAL 10 MINUTE)
                ) ua ON c.id = ua.id_user
                WHERE c.admin_id = :admin_id 
                AND c.ultima_atividade >= :limite_tempo 
                ORDER BY c.ultima_atividade DESC
            ");
            $stmt->bindParam(':admin_id', $admin_id, PDO::PARAM_INT);
            $stmt->bindParam(':limite_tempo', $limite_tempo_formatado);
        }
        
        $stmt->execute();
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
        
    } catch (Exception $e) {
        error_log("Erro ao buscar usuários online: " . $e->getMessage());
        return [];
    }
}

// Function to get most viewed channels
function getMostViewedChannels($admin_id = null, $nivel_admin = 1, $period = 'today') {
    try {
        $conexao = conectar_bd();
        
        // Define date range based on period
        if ($period === 'today') {
            $date_condition = "DATE(STR_TO_DATE(data, '%Y-%m-%d %H:%i:%s')) = CURDATE()";
        } else {
            // Use BETWEEN to ensure we get all of yesterday's data
            $date_condition = "DATE(STR_TO_DATE(data, '%Y-%m-%d %H:%i:%s')) 
                             BETWEEN DATE_SUB(CURDATE(), INTERVAL 1 DAY) 
                             AND DATE_SUB(CURDATE(), INTERVAL 1 DAY)";
        }
        
        if ($nivel_admin === 1) {
            // Admin sees all channels
            $stmt = $conexao->prepare("
                SELECT 
                    nome, 
                    logo, 
                    COUNT(*) as visualizacoes 
                FROM ultimos_acessos 
                WHERE $date_condition AND tipo = 'live' 
                GROUP BY nome, logo
                ORDER BY visualizacoes DESC 
                LIMIT 10
            ");
        } else {
            // Reseller sees only their channels (assuming there's a way to filter by admin_id)
            $stmt = $conexao->prepare("
                SELECT 
                    nome, 
                    logo, 
                    COUNT(*) as visualizacoes 
                FROM ultimos_acessos 
                WHERE $date_condition AND tipo = 'live' 
                GROUP BY nome, logo
                ORDER BY visualizacoes DESC 
                LIMIT 10
            ");
        }
        
        $stmt->execute();
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
        
    } catch (Exception $e) {
        error_log("Erro ao buscar canais mais vistos: " . $e->getMessage());
        return [];
    }
}

// Get online users details with current channel
$usuarios_online = getOnlineUsersDetailsWithChannel($admin_id, $nivel_admin);
$usuarios_normais = array_filter($usuarios_online, function($user) { return $user['is_trial'] == 0; });
$usuarios_teste = array_filter($usuarios_online, function($user) { return $user['is_trial'] == 1; });

// Get most viewed channels
$canais_hoje = getMostViewedChannels($admin_id, $nivel_admin, 'today');
$canais_ontem = getMostViewedChannels($admin_id, $nivel_admin, 'yesterday');

include 'menu.php';
?>

<!DOCTYPE html>
<html lang="pt-BR" data-theme="dark">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Painel de Acessos - Sistema IPTV</title>
    <script>
        (function () {
            try {
                var theme = localStorage.getItem('theme');
                if (theme !== 'light' && theme !== 'dark') theme = 'dark';
                document.documentElement.setAttribute('data-theme', theme);
            } catch (e) {}
        })();
    </script>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    
    <style>
        :root {
            --primary-gradient: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            --secondary-gradient: linear-gradient(135deg, #f093fb 0%, #f5576c 100%);
            --success-gradient: linear-gradient(135deg, #4facfe 0%, #00f2fe 100%);
            --warning-gradient: linear-gradient(135deg, #43e97b 0%, #38f9d7 100%);
            --dark-bg: #0f1419;
            --card-bg: #1a1f2e;
            --card-border: #2d3748;
            --text-primary: #ffffff;
            --text-secondary: #a0aec0;
            --accent-blue: #4299e1;
            --accent-purple: #9f7aea;
            --accent-green: #48bb78;
            --accent-orange: #ed8936;
            --shadow-lg: 0 20px 25px -5px rgba(0, 0, 0, 0.1), 0 10px 10px -5px rgba(0, 0, 0, 0.04);
            --shadow-xl: 0 25px 50px -12px rgba(0, 0, 0, 0.25);
            --page-bg-1: #0f1419;
            --page-bg-2: #1a1f2e;
            --page-bg-3: #2d3748;
            --overlay-1: rgba(120, 119, 198, 0.3);
            --overlay-2: rgba(255, 119, 198, 0.3);
            --overlay-3: rgba(120, 219, 255, 0.2);
        }

        [data-theme="light"] {
            --dark-bg: #f0f2f5;
            --card-bg: #ffffff;
            --card-border: rgba(15, 23, 42, 0.12);
            --text-primary: #0f172a;
            --text-secondary: #475569;
            --page-bg-1: #f0f2f5;
            --page-bg-2: #ffffff;
            --page-bg-3: #e2e8f0;
            --overlay-1: rgba(102, 126, 234, 0.10);
            --overlay-2: rgba(245, 87, 108, 0.08);
            --overlay-3: rgba(66, 153, 225, 0.08);
        }

        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        body {
            font-family: 'Inter', sans-serif;
            background: var(--dark-bg);
            color: var(--text-primary);
            line-height: 1.6;
            overflow-x: hidden;
        }

        .page-content {
            min-height: 100vh;
            background: linear-gradient(135deg, var(--page-bg-1) 0%, var(--page-bg-2) 50%, var(--page-bg-3) 100%);
            position: relative;
        }

        .page-content::before {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            right: 0;
            bottom: 0;
            background: 
                radial-gradient(circle at 20% 80%, var(--overlay-1) 0%, transparent 50%),
                radial-gradient(circle at 80% 20%, var(--overlay-2) 0%, transparent 50%),
                radial-gradient(circle at 40% 40%, var(--overlay-3) 0%, transparent 50%);
            pointer-events: none;
        }

        .access-panel-container {
            position: relative;
            z-index: 1;
            padding: 2rem;
            max-width: 1400px;
            margin: 0 auto;
        }

        .section-header {
            font-size: 2.5rem;
            font-weight: 700;
            background: var(--primary-gradient);
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
            background-clip: text;
            margin-bottom: 2rem;
            text-align: center;
            position: relative;
        }

        .section-header::after {
            content: '';
            position: absolute;
            bottom: -10px;
            left: 50%;
            transform: translateX(-50%);
            width: 100px;
            height: 4px;
            background: var(--primary-gradient);
            border-radius: 2px;
        }

        .premium-card {
            background: var(--card-bg);
            border: 1px solid var(--card-border);
            border-radius: 20px;
            padding: 2rem;
            box-shadow: var(--shadow-xl);
            position: relative;
            overflow: hidden;
            transition: all 0.4s cubic-bezier(0.4, 0, 0.2, 1);
            backdrop-filter: blur(10px);
        }

        .premium-card::before {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            right: 0;
            height: 4px;
            background: var(--primary-gradient);
            border-radius: 20px 20px 0 0;
        }

        .premium-card:hover {
            transform: translateY(-8px);
            box-shadow: 0 32px 64px -12px rgba(0, 0, 0, 0.4);
            border-color: rgba(102, 126, 234, 0.5);
        }

        .metric-header {
            display: flex;
            align-items: center;
            margin-bottom: 1.5rem;
            padding-bottom: 1rem;
            border-bottom: 1px solid var(--card-border);
        }

        .metric-icon {
            width: 60px;
            height: 60px;
            border-radius: 16px;
            display: flex;
            align-items: center;
            justify-content: center;
            margin-right: 1rem;
            position: relative;
            overflow: hidden;
        }

        .metric-icon::before {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            right: 0;
            bottom: 0;
            background: inherit;
            opacity: 0.1;
            border-radius: inherit;
        }

        .metric-primary {
            background: var(--success-gradient);
        }

        .metric-warning {
            background: var(--warning-gradient);
        }

        .metric-info {
            background: var(--secondary-gradient);
        }

        .metric-icon i {
            font-size: 1.5rem;
            color: white;
            z-index: 1;
            position: relative;
        }

        .metric-details h3 {
            font-size: 1.1rem;
            font-weight: 500;
            color: var(--text-secondary);
            margin-bottom: 0.25rem;
        }

        .metric-value {
            font-size: 2.5rem;
            font-weight: 700;
            color: var(--text-primary);
            line-height: 1;
        }

        .data-table-container {
            background: color-mix(in srgb, var(--card-border) 18%, transparent);
            border-radius: 12px;
            padding: 1rem;
            border: 1px solid var(--card-border);
        }

        .scrollable-table {
            max-height: 400px;
            overflow-y: auto;
            border-radius: 8px;
        }

        .scrollable-table::-webkit-scrollbar {
            width: 6px;
        }

        .scrollable-table::-webkit-scrollbar-track {
            background: rgba(45, 55, 72, 0.3);
            border-radius: 3px;
        }

        .scrollable-table::-webkit-scrollbar-thumb {
            background: var(--accent-blue);
            border-radius: 3px;
        }

        .premium-table {
            margin: 0;
            background: transparent;
        }

        .premium-table thead th {
            background: rgba(102, 126, 234, 0.1);
            color: var(--text-primary);
            font-weight: 600;
            font-size: 0.875rem;
            text-transform: uppercase;
            letter-spacing: 0.5px;
            padding: 1rem 0.75rem;
            border: none;
            position: sticky;
            top: 0;
            z-index: 10;
        }

        .premium-table tbody tr {
            border-bottom: 1px solid rgba(45, 55, 72, 0.5);
            transition: all 0.3s ease;
            background: #1a1f2e !important; /* Fundo fornecido pelo usuário para as linhas */
        }

        .premium-table tbody tr:hover {
            background: #2a2f3e !important; /* Fundo fornecido pelo usuário mais claro no hover */
            transform: scale(1.01);
        }

        /* Força o fundo escuro nas células da tabela */
        .premium-table tbody td {
            padding: 1rem 0.75rem;
            border: none;
            color: var(--text-secondary);
            font-size: 0.875rem;
            background: inherit !important; /* Herda o fundo escuro da linha */
        }

        .online-status {
            display: flex;
            align-items: center;
            font-weight: 500;
        }

        .online-status i {
            animation: pulse 2s infinite;
        }

        @keyframes pulse {
            0%, 100% { opacity: 1; }
            50% { opacity: 0.5; }
        }

        .channel-display {
            display: flex;
            align-items: center;
            gap: 0.75rem;
        }

        .channel-logo {
            width: 40px;
            height: 40px;
            border-radius: 8px;
            object-fit: cover;
            border: 2px solid var(--card-border);
            transition: all 0.3s ease;
        }

        .channel-logo:hover {
            transform: scale(1.1);
            border-color: var(--accent-blue);
        }

        /* CORREÇÃO PRINCIPAL: Melhor visibilidade do nome do canal */
        .channel-name {
            font-weight: 600 !important; /* Aumenta o peso da fonte */
            color: #ffffff !important; /* Força cor branca */
            font-size: 0.95rem !important; /* Aumenta ligeiramente o tamanho */
            text-shadow: 0 1px 2px rgba(0, 0, 0, 0.5) !important; /* Adiciona sombra para contraste */
            background: rgba(0, 0, 0, 0.2) !important; /* Fundo semi-transparente */
            padding: 0.25rem 0.5rem !important; /* Padding interno */
            border-radius: 6px !important; /* Bordas arredondadas */
            backdrop-filter: blur(5px) !important; /* Efeito de blur no fundo */
            border: 1px solid rgba(255, 255, 255, 0.1) !important; /* Borda sutil */
            white-space: nowrap !important; /* Evita quebra de linha */
            max-width: 200px !important; /* Largura máxima */
            overflow: hidden !important; /* Oculta overflow */
            text-overflow: ellipsis !important; /* Adiciona ... se o texto for muito longo */
        }

        /* CORREÇÃO ADICIONAL: Melhor visibilidade dos nomes dos usuários */
        .online-status {
            display: flex;
            align-items: center;
            font-weight: 600 !important; /* Aumenta o peso da fonte */
            color: #ffffff !important; /* Força cor branca */
            font-size: 0.95rem !important; /* Aumenta ligeiramente o tamanho */
            text-shadow: 0 1px 2px rgba(0, 0, 0, 0.5) !important; /* Adiciona sombra para contraste */
            background: rgba(0, 0, 0, 0.2) !important; /* Fundo semi-transparente */
            padding: 0.25rem 0.5rem !important; /* Padding interno */
            border-radius: 6px !important; /* Bordas arredondadas */
            backdrop-filter: blur(5px) !important; /* Efeito de blur no fundo */
            border: 1px solid rgba(255, 255, 255, 0.1) !important; /* Borda sutil */
            white-space: nowrap !important; /* Evita quebra de linha */
            max-width: 180px !important; /* Largura máxima */
            overflow: hidden !important; /* Oculta overflow */
            text-overflow: ellipsis !important; /* Adiciona ... se o texto for muito longo */
        }

        .stats-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(300px, 1fr));
            gap: 2rem;
            margin-bottom: 3rem;
        }

        .channels-section {
            margin-top: 3rem;
        }

        .channels-tabs {
            display: flex;
            gap: 1rem;
            margin-bottom: 2rem;
            justify-content: center;
        }

        .tab-button {
            padding: 0.75rem 1.5rem;
            background: rgba(45, 55, 72, 0.5);
            border: 1px solid var(--card-border);
            border-radius: 12px;
            color: var(--text-secondary);
            font-weight: 500;
            cursor: pointer;
            transition: all 0.3s ease;
            text-decoration: none;
        }

        .tab-button:hover,
        .tab-button.active {
            background: var(--primary-gradient);
            color: white;
            transform: translateY(-2px);
            box-shadow: var(--shadow-lg);
        }

        .channels-grid {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(280px, 1fr));
            gap: 1.5rem;
        }

        .channel-card {
            background: var(--card-bg);
            border: 1px solid var(--card-border);
            border-radius: 16px;
            padding: 1.5rem;
            display: flex;
            align-items: center;
            gap: 1rem;
            transition: all 0.3s ease;
            position: relative;
            overflow: hidden;
        }

        .channel-card::before {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            width: 4px;
            height: 100%;
            background: var(--accent-blue);
            transform: scaleY(0);
            transition: transform 0.3s ease;
        }

        .channel-card:hover {
            transform: translateX(8px);
            border-color: var(--accent-blue);
        }

        .channel-card:hover::before {
            transform: scaleY(1);
        }

        .channel-card-logo {
            width: 50px;
            height: 50px;
            border-radius: 12px;
            object-fit: cover;
            border: 2px solid var(--card-border);
        }

        .channel-info h4 {
            font-size: 1rem;
            font-weight: 600;
            color: var(--text-primary);
            margin-bottom: 0.25rem;
        }

        .channel-views {
            font-size: 0.875rem;
            color: var(--text-secondary);
            display: flex;
            align-items: center;
            gap: 0.5rem;
        }

        .empty-state {
            text-align: center;
            padding: 3rem 1rem;
            color: var(--text-secondary);
            background-color: #0f1419; /* Cor de fundo ainda mais escura */
            border-radius: 12px;
            margin-top: 1rem;
        }

        .empty-state i {
            font-size: 3rem;
            margin-bottom: 1rem;
            opacity: 0.5;
        }

        .loading-spinner {
            display: inline-block;
            width: 20px;
            height: 20px;
            border: 2px solid var(--card-border);
            border-radius: 50%;
            border-top-color: var(--accent-blue);
            animation: spin 1s ease-in-out infinite;
        }

        @keyframes spin {
            to { transform: rotate(360deg); }
        }

        .refresh-button {
            position: fixed;
            bottom: 2rem;
            right: 2rem;
            width: 60px;
            height: 60px;
            background: var(--primary-gradient);
            border: none;
            border-radius: 50%;
            color: white;
            font-size: 1.25rem;
            cursor: pointer;
            box-shadow: var(--shadow-xl);
            transition: all 0.3s ease;
            z-index: 1000;
        }

        .refresh-button:hover {
            transform: scale(1.1) rotate(180deg);
        }

        @media (max-width: 768px) {
            .access-panel-container {
                padding: 1rem;
            }

            .section-header {
                font-size: 2rem;
            }

            .stats-grid {
                grid-template-columns: 1fr;
                gap: 1rem;
            }

            .channels-tabs {
                flex-direction: column;
                align-items: center;
            }

            .channels-grid {
                grid-template-columns: 1fr;
            }

            .premium-card {
                padding: 1.5rem;
            }

            .metric-value {
                font-size: 2rem;
            }

            /* Ajustes para mobile na visualização do canal e usuários */
            .channel-name {
                max-width: 150px !important;
                font-size: 0.85rem !important;
            }
            
            .online-status {
                max-width: 130px !important;
                font-size: 0.85rem !important;
            }
        }

        .fade-in {
            animation: fadeIn 0.6s ease-out;
        }

        @keyframes fadeIn {
            from {
                opacity: 0;
                transform: translateY(20px);
            }
            to {
                opacity: 1;
                transform: translateY(0);
            }
        }
    </style>
</head>

<main class="page-content">
    <div class="access-panel-container fade-in">
        <div class="row">
            <div class="col-12">
                <h1 class="section-header">
                    <i class="fas fa-tv me-3"></i>
                    Painel de Acessos em Tempo Real
                </h1>
            </div>
        </div>

        <div class="stats-grid">
            <!-- Clientes Online Card -->
            <div class="premium-card">
                <div class="metric-header">
                    <div class="metric-icon metric-primary">
                        <i class="fas fa-users"></i>
                    </div>
                    <div class="metric-details">
                        <h3>Clientes Online</h3>
                        <div class="metric-value"><?php echo $clientes_online; ?></div>
                    </div>
                </div>
                
                <div class="data-table-container">
                    <div class="scrollable-table">
                        <table class="table premium-table">
                            <thead>
                                <tr>
                                    <th><i class="fas fa-hashtag me-2"></i>ID</th>
                                    <th><i class="fas fa-user me-2"></i>Usuário</th>
                                    <th><i class="fas fa-tv me-2"></i>Canal Atual</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php if (empty($usuarios_normais)): ?>
                                    <tr>
                                        <td colspan="3" class="empty-state">
                                            <i class="fas fa-user-slash"></i>
                                            <div>Nenhum cliente online no momento</div>
                                        </td>
                                    </tr>
                                <?php else: ?>
                                    <?php foreach ($usuarios_normais as $usuario): ?>
                                        <tr>
                                            <td>
                                                <span class="badge bg-primary"><?php echo htmlspecialchars($usuario['id']); ?></span>
                                            </td>
                                            <td>
                                                <span class="online-status">
                                                    <i class="fas fa-circle text-success me-2"></i>
                                                    <?php echo htmlspecialchars($usuario['usuario']); ?>
                                                </span>
                                            </td>
                                            <td>
                                                <?php if (!empty($usuario['canal_atual'])): ?>
                                                    <div class="channel-display">
                                                        <?php 
                                                        $logo_url = getChannelLogo($usuario['canal_atual'], $usuario['canal_logo']);
                                                        ?>
                                                        <img src="<?php echo htmlspecialchars($logo_url); ?>" 
                                                             alt="<?php echo htmlspecialchars($usuario['canal_atual']); ?>" 
                                                             class="channel-logo"
                                                             onerror="this.src='data:image/svg+xml;base64,PHN2ZyB3aWR0aD0iMjAiIGhlaWdodD0iMjAiIHZpZXdCb3g9IjAgMCAyNCAyNCIgZmlsbD0ibm9uZSIgeG1sbnM9Imh0dHA6Ly93d3cudzMub3JnLzIwMDAvc3ZnIj4KPHJlY3QgeD0iMiIgeT0iMyIgd2lkdGg9IjIwIiBoZWlnaHQ9IjE0IiByeD0iMiIgZmlsbD0iIzAwYWVmZiIvPgo8cGF0aCBkPSJNMTAgOEwxNiAxMkwxMCAxNlY4WiIgZmlsbD0id2hpdGUiLz4KPC9zdmc+';">
                                                        <span class="channel-name"><?php echo htmlspecialchars($usuario['canal_atual']); ?></span>
                                                    </div>
                                                <?php else: ?>
                                                    <span class="text-muted">
                                                        <i class="fas fa-minus-circle me-1"></i>
                                                        Nenhum canal
                                                    </span>
                                                <?php endif; ?>
                                            </td>
                                        </tr>
                                    <?php endforeach; ?>
                                <?php endif; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>

            <!-- Testes Online Card -->
            <div class="premium-card">
                <div class="metric-header">
                    <div class="metric-icon metric-warning">
                        <i class="fas fa-flask"></i>
                    </div>
                    <div class="metric-details">
                        <h3>Testes Online</h3>
                        <div class="metric-value"><?php echo $testes_online; ?></div>
                    </div>
                </div>
                
                <div class="data-table-container">
                    <div class="scrollable-table">
                        <table class="table premium-table">
                            <thead>
                                <tr>
                                    <th><i class="fas fa-hashtag me-2"></i>ID</th>
                                    <th><i class="fas fa-user me-2"></i>Usuário</th>
                                    <th><i class="fas fa-tv me-2"></i>Canal Atual</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php if (empty($usuarios_teste)): ?>
                                    <tr>
                                        <td colspan="3" class="empty-state">
                                            <i class="fas fa-flask"></i>
                                            <div>Nenhum teste online no momento</div>
                                        </td>
                                    </tr>
                                <?php else: ?>
                                    <?php foreach ($usuarios_teste as $usuario): ?>
                                        <tr>
                                            <td>
                                                <span class="badge bg-warning"><?php echo htmlspecialchars($usuario['id']); ?></span>
                                            </td>
                                            <td>
                                                <span class="online-status">
                                                    <i class="fas fa-circle text-warning me-2"></i>
                                                    <?php echo htmlspecialchars($usuario['usuario']); ?>
                                                </span>
                                            </td>
                                            <td>
                                                <?php if (!empty($usuario['canal_atual'])): ?>
                                                    <div class="channel-display">
                                                        <?php 
                                                        $logo_url = getChannelLogo($usuario['canal_atual'], $usuario['canal_logo']);
                                                        ?>
                                                        <img src="<?php echo htmlspecialchars($logo_url); ?>" 
                                                             alt="<?php echo htmlspecialchars($usuario['canal_atual']); ?>" 
                                                             class="channel-logo"
                                                             onerror="this.src='data:image/svg+xml;base64,PHN2ZyB3aWR0aD0iMjAiIGhlaWdodD0iMjAiIHZpZXdCb3g9IjAgMCAyNCAyNCIgZmlsbD0ibm9uZSIgeG1sbnM9Imh0dHA6Ly93d3cudzMub3JnLzIwMDAvc3ZnIj4KPHJlY3QgeD0iMiIgeT0iMyIgd2lkdGg9IjIwIiBoZWlnaHQ9IjE0IiByeD0iMiIgZmlsbD0iIzAwYWVmZiIvPgo8cGF0aCBkPSJNMTAgOEwxNiAxMkwxMCAxNlY4WiIgZmlsbD0id2hpdGUiLz4KPC9zdmc+';">
                                                        <span class="channel-name"><?php echo htmlspecialchars($usuario['canal_atual']); ?></span>
                                                    </div>
                                                <?php else: ?>
                                                    <span class="text-muted">
                                                        <i class="fas fa-minus-circle me-1"></i>
                                                        Nenhum canal
                                                    </span>
                                                <?php endif; ?>
                                            </td>
                                        </tr>
                                    <?php endforeach; ?>
                                <?php endif; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>

        <!-- Canais Mais Vistos Section -->
        <div class="channels-section">
            <div class="row">
                <div class="col-12">
                    <h2 class="section-header">
                        <i class="fas fa-chart-line me-3"></i>
                        Canais Mais Assistidos
                    </h2>
                </div>
            </div>

            <div class="channels-tabs">
                <button class="tab-button active" onclick="showChannels('hoje')">
                    <i class="fas fa-calendar-day me-2"></i>Hoje
                </button>
                <button class="tab-button" onclick="showChannels('ontem')">
                    <i class="fas fa-calendar-minus me-2"></i>Ontem
                </button>
            </div>

            <div id="channels-hoje" class="channels-content">
                <div class="premium-card">
                    <div class="channels-grid">
                        <?php if (empty($canais_hoje)): ?>
                            <div class="empty-state" style="grid-column: 1 / -1;">
                                <i class="fas fa-tv"></i>
                                <div>Nenhum canal assistido hoje</div>
                            </div>
                        <?php else: ?>
                            <?php foreach ($canais_hoje as $canal): ?>
                                <div class="channel-card">
                                    <?php 
                                    $logo_url = getChannelLogo($canal['nome'], $canal['logo']);
                                    ?>
                                    <img src="<?php echo htmlspecialchars($logo_url); ?>" 
                                         alt="<?php echo htmlspecialchars($canal['nome']); ?>" 
                                         class="channel-card-logo"
                                         onerror="this.src='data:image/svg+xml;base64,PHN2ZyB3aWR0aD0iMjAiIGhlaWdodD0iMjAiIHZpZXdCb3g9IjAgMCAyNCAyNCIgZmlsbD0ibm9uZSIgeG1sbnM9Imh0dHA6Ly93d3cudzMub3JnLzIwMDAvc3ZnIj4KPHJlY3QgeD0iMiIgeT0iMyIgd2lkdGg9IjIwIiBoZWlnaHQ9IjE0IiByeD0iMiIgZmlsbD0iIzAwYWVmZiIvPgo8cGF0aCBkPSJNMTAgOEwxNiAxMkwxMCAxNlY4WiIgZmlsbD0id2hpdGUiLz4KPC9zdmc+';">
                                    <div class="channel-info">
                                        <h4><?php echo htmlspecialchars($canal['nome']); ?></h4>
                                        <div class="channel-views">
                                            <i class="fas fa-eye"></i>
                                            <?php echo $canal['visualizacoes']; ?> visualizações
                                        </div>
                                    </div>
                                </div>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </div>
                </div>
            </div>

            <div id="channels-ontem" class="channels-content" style="display: none;">
                <div class="premium-card">
                    <div class="channels-grid">
                        <?php if (empty($canais_ontem)): ?>
                            <div class="empty-state" style="grid-column: 1 / -1;">
                                <i class="fas fa-tv"></i>
                                <div>Nenhum canal assistido ontem</div>
                            </div>
                        <?php else: ?>
                            <?php foreach ($canais_ontem as $canal): ?>
                                <div class="channel-card">
                                    <?php 
                                    $logo_url = getChannelLogo($canal['nome'], $canal['logo']);
                                    ?>
                                    <img src="<?php echo htmlspecialchars($logo_url); ?>" 
                                         alt="<?php echo htmlspecialchars($canal['nome']); ?>" 
                                         class="channel-card-logo"
                                         onerror="this.src='data:image/svg+xml;base64,PHN2ZyB3aWR0aD0iMjAiIGhlaWdodD0iMjAiIHZpZXdCb3g9IjAgMCAyNCAyNCIgZmlsbD0ibm9uZSIgeG1sbnM9Imh0dHA6Ly93d3cudzMub3JnLzIwMDAvc3ZnIj4KPHJlY3QgeD0iMiIgeT0iMyIgd2lkdGg9IjIwIiBoZWlnaHQ9IjE0IiByeD0iMiIgZmlsbD0iIzAwYWVmZiIvPgo8cGF0aCBkPSJNMTAgOEwxNiAxMkwxMCAxNlY4WiIgZmlsbD0id2hpdGUiLz4KPC9zdmc+';">
                                    <div class="channel-info">
                                        <h4><?php echo htmlspecialchars($canal['nome']); ?></h4>
                                        <div class="channel-views">
                                            <i class="fas fa-eye"></i>
                                            <?php echo $canal['visualizacoes']; ?> visualizações
                                        </div>
                                    </div>
                                </div>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Refresh Button -->
    <button class="refresh-button" onclick="location.reload();" title="Atualizar dados">
        <i class="fas fa-sync-alt"></i>
    </button>
</main>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
<script>
    function showChannels(period) {
        // Hide all channel contents
        document.querySelectorAll('.channels-content').forEach(content => {
            content.style.display = 'none';
        });
        
        // Remove active class from all tabs
        document.querySelectorAll('.tab-button').forEach(tab => {
            tab.classList.remove('active');
        });
        
        // Show selected content and activate tab
        document.getElementById('channels-' + period).style.display = 'block';
        event.target.classList.add('active');
    }

    // Auto refresh every 30 seconds
    setInterval(function() {
        location.reload();
    }, 30000);

    // Add loading state to refresh button
    document.querySelector('.refresh-button').addEventListener('click', function() {
        this.innerHTML = '<div class="loading-spinner"></div>';
    });
</script>

</body>
</html>

