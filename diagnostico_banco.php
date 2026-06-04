<?php
// Arquivo de diagnóstico para verificar conexão e tabelas

echo "<h2>Diagnóstico do Banco de Dados</h2>";

// 1. Verificar se o arquivo de conexão existe
if (!file_exists('./api/controles/db.php')) {
    die("ERRO: Arquivo de conexão (db.php) não encontrado!");
}

// 2. Incluir e testar conexão
require_once('./api/controles/db.php');
$conexao = conectar_bd();

if (!$conexao) {
    die("ERRO: Não foi possível conectar ao banco de dados. Verifique as credenciais em db.php");
}

echo "✅ Conexão com o banco de dados estabelecida com sucesso!<br><br>";

// 3. Verificar se a tabela clientes existe
try {
    $tabela_existe = $conexao->query("SHOW TABLES LIKE 'clientes'");
    if ($tabela_existe->rowCount() === 0) {
        die("ERRO: A tabela 'clientes' não foi encontrada no banco de dados!");
    }
    echo "✅ Tabela 'clientes' encontrada!<br><br>";
    
    // 4. Contar registros na tabela clientes
    $total_clientes = $conexao->query("SELECT COUNT(*) as total FROM clientes")->fetch(PDO::FETCH_ASSOC);
    echo "📊 Total de clientes no banco de dados: <strong>" . $total_clientes['total'] . "</strong><br><br>";
    
    // 5. Verificar se o usuário 124057 existe
    $usuario = $conexao->query("SELECT * FROM clientes WHERE id = 124057")->fetch(PDO::FETCH_ASSOC);
    
    if ($usuario) {
        echo "✅ Usuário encontrado!<br>";
        echo "ID: " . $usuario['id'] . "<br>";
        echo "Usuário: " . htmlspecialchars($usuario['usuario']) . "<br>";
        echo "Admin ID: " . $usuario['admin_id'] . "<br>";
        echo "Ativo: " . ($usuario['ativo'] == 1 ? 'Sim' : 'Não') . "<br>";
        echo "Última Atividade: " . $usuario['ultima_atividade'] . "<br><br>";
    } else {
        echo "⚠️ Usuário com ID 124057 não encontrado!<br><br>";
    }
    
    // 6. Mostrar primeiros 5 clientes
    echo "<h3>Primeiros 5 clientes cadastrados:</h3>";
    $clientes = $conexao->query("SELECT id, usuario, admin_id, ativo, ultima_atividade FROM clientes LIMIT 5");
    
    echo "<table border='1' cellpadding='5' cellspacing='0'>";
    echo "<tr><th>ID</th><th>Usuário</th><th>Admin ID</th><th>Ativo</th><th>Última Atividade</th></tr>";
    
    foreach ($clientes as $cliente) {
        echo "<tr>";
        echo "<td>" . $cliente['id'] . "</td>";
        echo "<td>" . htmlspecialchars($cliente['usuario']) . "</td>";
        echo "<td>" . $cliente['admin_id'] . "</td>";
        echo "<td>" . ($cliente['ativo'] == 1 ? 'Sim' : 'Não') . "</td>";
        echo "<td>" . $cliente['ultima_atividade'] . "</td>";
        echo "</tr>";
    }
    echo "</table>";
    
} catch (PDOException $e) {
    die("ERRO ao consultar o banco de dados: " . $e->getMessage());
}

echo "<br><br>✅ Diagnóstico concluído!";
?>
