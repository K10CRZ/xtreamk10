<?php
session_start();
?>
<!DOCTYPE html>
<html>
<head>
    <title>Debug Session</title>
    <link href="//cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
</head>
<body class="bg-dark text-light">
    <div class="container mt-5">
        <h1 class="mb-4">Informações da Sessão</h1>
        <div class="card bg-dark border-secondary mb-4">
            <div class="card-header">
                <h5 class="mb-0">Variáveis de Sessão</h5>
            </div>
            <div class="card-body">
                <pre class="text-light"><?php 
                    echo "<strong>nivel_admin:</strong> " . ($_SESSION['nivel_admin'] ?? 'não definido') . "\n";
                    echo "<strong>plano_admin:</strong> " . ($_SESSION['plano_admin'] ?? 'não definido') . "\n";
                    echo "<strong>username:</strong> " . ($_SESSION['username'] ?? 'não definido') . "\n";
                    echo "<strong>admin_id:</strong> " . ($_SESSION['admin_id'] ?? 'não definido') . "\n";
                    echo "<strong>logged_in_fxtream:</strong> " . (isset($_SESSION['logged_in_fxtream']) ? 'sim' : 'não') . "\n";
                    
                    // Verificar se é um revendedor master
                    $is_revendedor_master = (isset($_SESSION['plano_admin']) && $_SESSION['plano_admin'] == 4);
                    echo "<strong>É revendedor master (plano_admin == 4)?</strong> " . ($is_revendedor_master ? 'SIM' : 'NÃO') . "\n";
                    
                    // Verificar condições do menu
                    $mostrar_revendedores = (isset($_SESSION['nivel_admin']) && $_SESSION['nivel_admin'] === 1) || 
                                          (isset($_SESSION['plano_admin']) && $_SESSION['plano_admin'] === 4);
                    echo "<strong>Menu Revendedores deve aparecer?</strong> " . ($mostrar_revendedores ? 'SIM' : 'NÃO') . "\n";
                    
                    // Mostrar todas as variáveis de sessão (com cuidado para não expor dados sensíveis)
                    echo "\n<strong>Todas as variáveis de sessão:</strong>\n";
                    foreach ($_SESSION as $key => $value) {
                        if (!in_array($key, ['password', 'token', 'pass'])) { // Não mostrar senhas ou tokens
                            echo "$key: " . (is_array($value) ? print_r($value, true) : $value) . "\n";
                        } else {
                            echo "$key: [PROTECTED]\n";
                        }
                    }
                ?></pre>
            </div>
        </div>
        
        <div class="card bg-dark border-secondary mb-4">
            <div class="card-header">
                <h5 class="mb-0">Teste de Condições</h5>
            </div>
            <div class="card-body">
                <p class="mb-2">Verificando condições para exibição do menu de revendedores:</p>
                <ul class="list-unstyled">
                    <li class="mb-2">
                        <strong>nivel_admin === 1:</strong> 
                        <?php echo (isset($_SESSION['nivel_admin']) && $_SESSION['nivel_admin'] === 1) ? '✅ Verdadeiro' : '❌ Falso'; ?>
                    </li>
                    <li class="mb-2">
                        <strong>plano_admin === 4:</strong> 
                        <?php echo (isset($_SESSION['plano_admin']) && $_SESSION['plano_admin'] === 4) ? '✅ Verdadeiro' : '❌ Falso'; ?>
                    </li>
                    <li class="mb-2">
                        <strong>nivel_admin === 1 || plano_admin === 4:</strong> 
                        <?php 
                        $condicao = (isset($_SESSION['nivel_admin']) && $_SESSION['nivel_admin'] === 1) || 
                                   (isset($_SESSION['plano_admin']) && $_SESSION['plano_admin'] === 4);
                        echo $condicao ? '✅ Verdadeiro' : '❌ Falso'; 
                        ?>
                    </li>
                </ul>
            </div>
        </div>
        
        <div class="card bg-dark border-secondary">
            <div class="card-header">
                <h5 class="mb-0">Ações</h5>
            </div>
            <div class="card-body">
                <a href="menu.php" class="btn btn-primary me-2">Voltar para o Menu</a>
                <a href="revendedores.php" class="btn btn-secondary">Ir para Revendedores</a>
            </div>
        </div>
    </div>
</body>
</html>
