<?php
require_once('./api/controles/db.php');

echo "<h2>Verificação de URLs das Logos</h2>";

try {
    $conexao = conectar_bd();
    
    // Verificar dados na tabela ultimos_acessos
    echo "<h3>1. Dados na tabela ultimos_acessos (últimos 10 registros)</h3>";
    $stmt = $conexao->prepare("
        SELECT id_user, usuario, nome, logo, data 
        FROM ultimos_acessos 
        WHERE tipo = 'live' 
        ORDER BY STR_TO_DATE(data, '%Y-%m-%d %H:%i:%s') DESC 
        LIMIT 10
    ");
    $stmt->execute();
    $acessos = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    if (empty($acessos)) {
        echo "<p style='color: red;'>❌ Nenhum registro encontrado na tabela ultimos_acessos</p>";
    } else {
        echo "<table border='1' style='border-collapse: collapse; width: 100%;'>";
        echo "<tr><th>ID User</th><th>Usuário</th><th>Nome Canal</th><th>Logo URL</th><th>Data</th><th>Status Logo</th></tr>";
        
        foreach ($acessos as $acesso) {
            $logo_status = empty($acesso['logo']) ? "❌ Vazia" : "✅ Presente";
            echo "<tr>";
            echo "<td>" . htmlspecialchars($acesso['id_user']) . "</td>";
            echo "<td>" . htmlspecialchars($acesso['usuario']) . "</td>";
            echo "<td>" . htmlspecialchars($acesso['nome']) . "</td>";
            echo "<td>" . htmlspecialchars($acesso['logo']) . "</td>";
            echo "<td>" . htmlspecialchars($acesso['data']) . "</td>";
            echo "<td>" . $logo_status . "</td>";
            echo "</tr>";
        }
        echo "</table>";
    }
    
    // Verificar dados na tabela streams
    echo "<h3>2. Dados na tabela streams (primeiros 10 registros)</h3>";
    $stmt = $conexao->prepare("SELECT id, nome, logo FROM streams LIMIT 10");
    $stmt->execute();
    $streams = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    if (empty($streams)) {
        echo "<p style='color: red;'>❌ Nenhum registro encontrado na tabela streams</p>";
    } else {
        echo "<table border='1' style='border-collapse: collapse; width: 100%;'>";
        echo "<tr><th>ID</th><th>Nome</th><th>Logo URL</th><th>Status Logo</th><th>Teste URL</th></tr>";
        
        foreach ($streams as $stream) {
            $logo_status = empty($stream['logo']) ? "❌ Vazia" : "✅ Presente";
            $teste_url = "";
            
            if (!empty($stream['logo'])) {
                // Testar se a URL é acessível
                $headers = @get_headers($stream['logo']);
                if ($headers && strpos($headers[0], '200') !== false) {
                    $teste_url = "✅ Acessível";
                } else {
                    $teste_url = "❌ Inacessível";
                }
            }
            
            echo "<tr>";
            echo "<td>" . htmlspecialchars($stream['id']) . "</td>";
            echo "<td>" . htmlspecialchars($stream['nome']) . "</td>";
            echo "<td>" . htmlspecialchars($stream['logo']) . "</td>";
            echo "<td>" . $logo_status . "</td>";
            echo "<td>" . $teste_url . "</td>";
            echo "</tr>";
        }
        echo "</table>";
    }
    
    // Verificar usuários online com canais
    echo "<h3>3. Usuários online com canais (últimos 5 minutos)</h3>";
    $stmt = $conexao->prepare("
        SELECT 
            c.id, 
            c.usuario, 
            c.ultima_atividade,
            ua.nome as canal_atual,
            ua.logo as canal_logo
        FROM clientes c
        LEFT JOIN (
            SELECT 
                id_user,
                nome,
                logo,
                data
            FROM ultimos_acessos 
            WHERE tipo = 'live'
            AND STR_TO_DATE(data, '%Y-%m-%d %H:%i:%s') >= DATE_SUB(NOW(), INTERVAL 10 MINUTE)
        ) ua ON c.id = ua.id_user
        WHERE c.ultima_atividade >= DATE_SUB(NOW(), INTERVAL 5 MINUTE)
        ORDER BY c.ultima_atividade DESC
    ");
    $stmt->execute();
    $usuarios_online = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    if (empty($usuarios_online)) {
        echo "<p style='color: orange;'>⚠️ Nenhum usuário online no momento</p>";
    } else {
        echo "<table border='1' style='border-collapse: collapse; width: 100%;'>";
        echo "<tr><th>ID</th><th>Usuário</th><th>Última Atividade</th><th>Canal</th><th>Logo URL</th><th>Status Logo</th></tr>";
        
        foreach ($usuarios_online as $usuario) {
            $logo_status = empty($usuario['canal_logo']) ? "❌ Vazia" : "✅ Presente";
            
            echo "<tr>";
            echo "<td>" . htmlspecialchars($usuario['id']) . "</td>";
            echo "<td>" . htmlspecialchars($usuario['usuario']) . "</td>";
            echo "<td>" . htmlspecialchars($usuario['ultima_atividade']) . "</td>";
            echo "<td>" . htmlspecialchars($usuario['canal_atual'] ?? 'Nenhum') . "</td>";
            echo "<td>" . htmlspecialchars($usuario['canal_logo'] ?? '') . "</td>";
            echo "<td>" . $logo_status . "</td>";
            echo "</tr>";
        }
        echo "</table>";
    }
    
    // Verificar estrutura das tabelas
    echo "<h3>4. Estrutura da tabela ultimos_acessos</h3>";
    $stmt = $conexao->prepare("DESCRIBE ultimos_acessos");
    $stmt->execute();
    $estrutura = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    echo "<table border='1' style='border-collapse: collapse; width: 100%;'>";
    echo "<tr><th>Campo</th><th>Tipo</th><th>Nulo</th><th>Chave</th><th>Padrão</th></tr>";
    foreach ($estrutura as $campo) {
        echo "<tr>";
        echo "<td>" . htmlspecialchars($campo['Field']) . "</td>";
        echo "<td>" . htmlspecialchars($campo['Type']) . "</td>";
        echo "<td>" . htmlspecialchars($campo['Null']) . "</td>";
        echo "<td>" . htmlspecialchars($campo['Key']) . "</td>";
        echo "<td>" . htmlspecialchars($campo['Default'] ?? '') . "</td>";
        echo "</tr>";
    }
    echo "</table>";
    
    echo "<h3>5. Estrutura da tabela streams</h3>";
    $stmt = $conexao->prepare("DESCRIBE streams");
    $stmt->execute();
    $estrutura = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    echo "<table border='1' style='border-collapse: collapse; width: 100%;'>";
    echo "<tr><th>Campo</th><th>Tipo</th><th>Nulo</th><th>Chave</th><th>Padrão</th></tr>";
    foreach ($estrutura as $campo) {
        echo "<tr>";
        echo "<td>" . htmlspecialchars($campo['Field']) . "</td>";
        echo "<td>" . htmlspecialchars($campo['Type']) . "</td>";
        echo "<td>" . htmlspecialchars($campo['Null']) . "</td>";
        echo "<td>" . htmlspecialchars($campo['Key']) . "</td>";
        echo "<td>" . htmlspecialchars($campo['Default'] ?? '') . "</td>";
        echo "</tr>";
    }
    echo "</table>";
    
} catch (Exception $e) {
    echo "<p style='color: red;'>Erro: " . htmlspecialchars($e->getMessage()) . "</p>";
}
?>

<style>
body { font-family: Arial, sans-serif; margin: 20px; }
table { margin: 10px 0; }
th { background-color: #f0f0f0; padding: 8px; }
td { padding: 8px; }
h2, h3 { color: #333; }
</style>

