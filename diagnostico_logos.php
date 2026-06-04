<?php
// Script de diagnóstico para verificar dados de logos
require_once "./api/controles/db.php";

echo "<h2>Diagnóstico de Logos - Painel de Acessos</h2>";

try {
    $conexao = conectar_bd();
    
    // 1. Verificar estrutura da tabela streams
    echo "<h3>1. Estrutura da tabela 'streams':</h3>";
    $stmt = $conexao->prepare("DESCRIBE streams");
    $stmt->execute();
    $columns = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    echo "<table border='1' style='border-collapse: collapse; margin: 10px 0;'>";
    echo "<tr><th>Campo</th><th>Tipo</th><th>Nulo</th><th>Chave</th><th>Padrão</th></tr>";
    foreach ($columns as $column) {
        echo "<tr>";
        echo "<td>" . $column['Field'] . "</td>";
        echo "<td>" . $column['Type'] . "</td>";
        echo "<td>" . $column['Null'] . "</td>";
        echo "<td>" . $column['Key'] . "</td>";
        echo "<td>" . $column['Default'] . "</td>";
        echo "</tr>";
    }
    echo "</table>";
    
    // 2. Verificar dados da tabela streams
    echo "<h3>2. Primeiros 10 registros da tabela 'streams':</h3>";
    $stmt = $conexao->prepare("SELECT id, nome, logo, link FROM streams LIMIT 10");
    $stmt->execute();
    $streams = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    if (empty($streams)) {
        echo "<p style='color: red;'>❌ Nenhum registro encontrado na tabela 'streams'</p>";
    } else {
        echo "<table border='1' style='border-collapse: collapse; margin: 10px 0;'>";
        echo "<tr><th>ID</th><th>Nome</th><th>Logo</th><th>Link</th></tr>";
        foreach ($streams as $stream) {
            echo "<tr>";
            echo "<td>" . ($stream['id'] ?? 'NULL') . "</td>";
            echo "<td>" . ($stream['nome'] ?? 'NULL') . "</td>";
            echo "<td>" . ($stream['logo'] ?? 'NULL') . "</td>";
            echo "<td>" . (isset($stream['link']) ? substr($stream['link'], 0, 50) . '...' : 'NULL') . "</td>";
            echo "</tr>";
        }
        echo "</table>";
    }
    
    // 3. Verificar estrutura da tabela ultimos_acessos
    echo "<h3>3. Estrutura da tabela 'ultimos_acessos':</h3>";
    $stmt = $conexao->prepare("DESCRIBE ultimos_acessos");
    $stmt->execute();
    $columns = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    echo "<table border='1' style='border-collapse: collapse; margin: 10px 0;'>";
    echo "<tr><th>Campo</th><th>Tipo</th><th>Nulo</th><th>Chave</th><th>Padrão</th></tr>";
    foreach ($columns as $column) {
        echo "<tr>";
        echo "<td>" . $column['Field'] . "</td>";
        echo "<td>" . $column['Type'] . "</td>";
        echo "<td>" . $column['Null'] . "</td>";
        echo "<td>" . $column['Key'] . "</td>";
        echo "<td>" . $column['Default'] . "</td>";
        echo "</tr>";
    }
    echo "</table>";
    
    // 4. Verificar dados recentes da tabela ultimos_acessos
    echo "<h3>4. Últimos 10 acessos registrados:</h3>";
    $stmt = $conexao->prepare("SELECT * FROM ultimos_acessos ORDER BY STR_TO_DATE(data, '%Y-%m-%d %H:%i:%s') DESC LIMIT 10");
    $stmt->execute();
    $acessos = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    if (empty($acessos)) {
        echo "<p style='color: red;'>❌ Nenhum acesso registrado na tabela 'ultimos_acessos'</p>";
    } else {
        echo "<table border='1' style='border-collapse: collapse; margin: 10px 0;'>";
        echo "<tr><th>ID</th><th>ID User</th><th>Usuário</th><th>Tipo</th><th>Nome</th><th>Logo</th><th>Data</th></tr>";
        foreach ($acessos as $acesso) {
            echo "<tr>";
            echo "<td>" . ($acesso['id'] ?? 'NULL') . "</td>";
            echo "<td>" . ($acesso['id_user'] ?? 'NULL') . "</td>";
            echo "<td>" . ($acesso['usuario'] ?? 'NULL') . "</td>";
            echo "<td>" . ($acesso['tipo'] ?? 'NULL') . "</td>";
            echo "<td>" . ($acesso['nome'] ?? 'NULL') . "</td>";
            echo "<td>" . ($acesso['logo'] ?? 'NULL') . "</td>";
            echo "<td>" . ($acesso['data'] ?? 'NULL') . "</td>";
            echo "</tr>";
        }
        echo "</table>";
    }
    
    // 5. Verificar usuários online com canais
    echo "<h3>5. Usuários online com seus canais atuais:</h3>";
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
            SELECT DISTINCT 
                ua1.id_user,
                ua1.nome,
                ua1.logo,
                ua1.tipo,
                ua1.data
            FROM ultimos_acessos ua1
            INNER JOIN (
                SELECT id_user, MAX(STR_TO_DATE(data, '%Y-%m-%d %H:%i:%s')) as max_data
                FROM ultimos_acessos 
                WHERE tipo = 'live'
                AND STR_TO_DATE(data, '%Y-%m-%d %H:%i:%s') >= DATE_SUB(NOW(), INTERVAL 10 MINUTE)
                GROUP BY id_user
            ) ua2 ON ua1.id_user = ua2.id_user 
            AND STR_TO_DATE(ua1.data, '%Y-%m-%d %H:%i:%s') = ua2.max_data
            WHERE ua1.tipo = 'live'
        ) ua ON c.id = ua.id_user
        WHERE c.ultima_atividade >= DATE_SUB(NOW(), INTERVAL 5 MINUTE)
        ORDER BY c.ultima_atividade DESC
        LIMIT 10
    ");
    $stmt->execute();
    $usuarios_online = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    if (empty($usuarios_online)) {
        echo "<p style='color: orange;'>⚠️ Nenhum usuário online no momento</p>";
    } else {
        echo "<table border='1' style='border-collapse: collapse; margin: 10px 0;'>";
        echo "<tr><th>ID</th><th>Usuário</th><th>Teste</th><th>Canal Atual</th><th>Logo Canal</th><th>Última Atividade</th></tr>";
        foreach ($usuarios_online as $usuario) {
            echo "<tr>";
            echo "<td>" . $usuario['id'] . "</td>";
            echo "<td>" . $usuario['usuario'] . "</td>";
            echo "<td>" . ($usuario['is_trial'] ? 'Sim' : 'Não') . "</td>";
            echo "<td>" . ($usuario['canal_atual'] ?? 'Nenhum') . "</td>";
            echo "<td>" . ($usuario['canal_logo'] ?? 'Nenhuma') . "</td>";
            echo "<td>" . $usuario['ultima_atividade'] . "</td>";
            echo "</tr>";
        }
        echo "</table>";
    }
    
    // 6. Recomendações
    echo "<h3>6. Recomendações:</h3>";
    echo "<ul>";
    
    // Verificar se campos nome e logo existem na tabela streams
    $has_nome = false;
    $has_logo = false;
    foreach ($columns as $column) {
        if ($column['Field'] == 'nome') $has_nome = true;
        if ($column['Field'] == 'logo') $has_logo = true;
    }
    
    if (!$has_nome) {
        echo "<li style='color: red;'>❌ Campo 'nome' não existe na tabela 'streams'. Execute o script SQL fornecido.</li>";
    } else {
        echo "<li style='color: green;'>✅ Campo 'nome' existe na tabela 'streams'.</li>";
    }
    
    if (!$has_logo) {
        echo "<li style='color: red;'>❌ Campo 'logo' não existe na tabela 'streams'. Execute o script SQL fornecido.</li>";
    } else {
        echo "<li style='color: green;'>✅ Campo 'logo' existe na tabela 'streams'.</li>";
    }
    
    // Verificar se há dados de logo preenchidos
    $stmt = $conexao->prepare("SELECT COUNT(*) as total, COUNT(logo) as com_logo FROM streams WHERE logo IS NOT NULL AND logo != ''");
    $stmt->execute();
    $logo_stats = $stmt->fetch(PDO::FETCH_ASSOC);
    
    if ($logo_stats['com_logo'] == 0) {
        echo "<li style='color: orange;'>⚠️ Nenhum canal tem logo cadastrada. Você precisa preencher os dados de logo na tabela 'streams'.</li>";
    } else {
        echo "<li style='color: green;'>✅ " . $logo_stats['com_logo'] . " de " . $logo_stats['total'] . " canais têm logo cadastrada.</li>";
    }
    
    echo "</ul>";
    
} catch (Exception $e) {
    echo "<p style='color: red;'>Erro: " . $e->getMessage() . "</p>";
}
?>

