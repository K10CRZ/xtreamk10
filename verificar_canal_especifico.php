<?php
require_once('./api/controles/db.php');

// ID do canal que você está testando (ajuste conforme necessário)
$canal_id = 28; // Baseado na imagem que você enviou

echo "<h2>Verificação do Canal ID: $canal_id</h2>";

try {
    $conexao = conectar_bd();
    
    // 1. Verificar dados na tabela streams
    echo "<h3>1. Dados na tabela streams para ID $canal_id</h3>";
    $stmt = $conexao->prepare("SELECT id, nome, logo, link FROM streams WHERE id = :id");
    $stmt->execute([':id' => $canal_id]);
    $stream = $stmt->fetch(PDO::FETCH_ASSOC);
    
    if ($stream) {
        echo "<table border='1' style='border-collapse: collapse; width: 100%;'>";
        echo "<tr><th>Campo</th><th>Valor</th><th>Status</th></tr>";
        
        echo "<tr><td>ID</td><td>" . htmlspecialchars($stream['id']) . "</td><td>✅</td></tr>";
        echo "<tr><td>Nome</td><td>" . htmlspecialchars($stream['nome'] ?? 'NULL') . "</td><td>" . 
             (empty($stream['nome']) ? "❌ Vazio" : "✅ Presente") . "</td></tr>";
        echo "<tr><td>Logo</td><td>" . htmlspecialchars($stream['logo'] ?? 'NULL') . "</td><td>" . 
             (empty($stream['logo']) ? "❌ Vazio" : "✅ Presente") . "</td></tr>";
        echo "<tr><td>Link</td><td>" . htmlspecialchars(substr($stream['link'] ?? 'NULL', 0, 50)) . "...</td><td>" . 
             (empty($stream['link']) ? "❌ Vazio" : "✅ Presente") . "</td></tr>";
        
        echo "</table>";
        
        // Testar se a logo é acessível
        if (!empty($stream['logo'])) {
            echo "<h4>Teste de acessibilidade da logo:</h4>";
            $headers = @get_headers($stream['logo']);
            if ($headers && strpos($headers[0], '200') !== false) {
                echo "<p style='color: green;'>✅ Logo acessível: " . htmlspecialchars($stream['logo']) . "</p>";
                echo "<img src='" . htmlspecialchars($stream['logo']) . "' width='50' height='50' style='border: 1px solid #ccc;'>";
            } else {
                echo "<p style='color: red;'>❌ Logo inacessível: " . htmlspecialchars($stream['logo']) . "</p>";
            }
        }
    } else {
        echo "<p style='color: red;'>❌ Canal ID $canal_id não encontrado na tabela streams</p>";
    }
    
    // 2. Verificar registros recentes na ultimos_acessos
    echo "<h3>2. Registros recentes na ultimos_acessos</h3>";
    $stmt = $conexao->prepare("
        SELECT id_user, usuario, nome, logo, data 
        FROM ultimos_acessos 
        WHERE tipo = 'live' 
        ORDER BY STR_TO_DATE(data, '%Y-%m-%d %H:%i:%s') DESC 
        LIMIT 5
    ");
    $stmt->execute();
    $acessos = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    if ($acessos) {
        echo "<table border='1' style='border-collapse: collapse; width: 100%;'>";
        echo "<tr><th>ID User</th><th>Usuário</th><th>Nome Canal</th><th>Logo</th><th>Data</th></tr>";
        
        foreach ($acessos as $acesso) {
            echo "<tr>";
            echo "<td>" . htmlspecialchars($acesso['id_user']) . "</td>";
            echo "<td>" . htmlspecialchars($acesso['usuario']) . "</td>";
            echo "<td>" . htmlspecialchars($acesso['nome']) . "</td>";
            echo "<td>" . htmlspecialchars(substr($acesso['logo'] ?? '', 0, 30)) . "...</td>";
            echo "<td>" . htmlspecialchars($acesso['data']) . "</td>";
            echo "</tr>";
        }
        echo "</table>";
    } else {
        echo "<p style='color: orange;'>⚠️ Nenhum registro recente na ultimos_acessos</p>";
    }
    
    // 3. Simular o que o redirecionar-live.php faria
    echo "<h3>3. Simulação do redirecionar-live.php</h3>";
    if ($stream) {
        $canal_nome = !empty($stream['nome']) ? $stream['nome'] : "Canal " . $canal_id;
        $canal_logo = !empty($stream['logo']) ? $stream['logo'] : 'https://cdn.jsdelivr.net/gh/walkxcode/dashboard-icons/png/tv.png';
        
        echo "<p><strong>Nome que seria salvo:</strong> " . htmlspecialchars($canal_nome) . "</p>";
        echo "<p><strong>Logo que seria salva:</strong> " . htmlspecialchars($canal_logo) . "</p>";
        
        if (!empty($stream['logo'])) {
            echo "<p><strong>Preview da logo:</strong></p>";
            echo "<img src='" . htmlspecialchars($canal_logo) . "' width='100' height='100' style='border: 1px solid #ccc; background: white; padding: 5px;' onerror='this.src=\"https://cdn.jsdelivr.net/gh/walkxcode/dashboard-icons/png/tv.png\"'>";
        }
    }
    
    // 4. Script para atualizar este canal específico
    echo "<h3>4. Script SQL para atualizar este canal</h3>";
    echo "<textarea style='width: 100%; height: 100px;'>";
    echo "-- Atualizar canal ID $canal_id\n";
    echo "UPDATE streams SET \n";
    echo "    nome = 'H&H', -- Substitua pelo nome correto\n";
    echo "    logo = 'https://upload.wikimedia.org/wikipedia/commons/thumb/6/6a/H%26H_logo.svg/200px-H%26H_logo.svg.png' -- Substitua pela URL correta\n";
    echo "WHERE id = $canal_id;\n\n";
    echo "-- Limpar registros antigos para forçar novo registro\n";
    echo "DELETE FROM ultimos_acessos WHERE tipo = 'live';\n\n";
    echo "-- Verificar resultado\n";
    echo "SELECT id, nome, logo FROM streams WHERE id = $canal_id;";
    echo "</textarea>";
    
} catch (Exception $e) {
    echo "<p style='color: red;'>Erro: " . htmlspecialchars($e->getMessage()) . "</p>";
}
?>

<style>
body { font-family: Arial, sans-serif; margin: 20px; }
table { margin: 10px 0; }
th { background-color: #f0f0f0; padding: 8px; }
td { padding: 8px; }
h2, h3, h4 { color: #333; }
textarea { font-family: monospace; }
</style>

