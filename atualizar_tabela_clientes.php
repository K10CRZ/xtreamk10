<?php
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);

echo '<!DOCTYPE html>';
echo '<html lang="pt-br">';
echo '<head>';
echo '    <meta charset="UTF-8">';
echo '    <title>Atualização da Tabela de Clientes</title>';
echo '    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/css/bootstrap.min.css" rel="stylesheet">';
echo '    <style>';
echo '        body { background-color: #2c3e50; color: #ecf0f1; padding: 20px; }';
echo '        .container { background-color: #34495e; padding: 30px; border-radius: 10px; }';
echo '        h1 { border-bottom: 2px solid #1abc9c; padding-bottom: 10px; }';
echo '        .alert { margin-top: 20px; }';
echo '    </style>';
echo '</head>';
echo '<body>';
echo '<div class="container">';
echo '    <h1>Assistente de Atualização do Banco de Dados</h1>';

// Inclui o arquivo de conexão
if (file_exists('api/controles/db.php')) {
    require_once 'api/controles/db.php';
} else {
    die('<div class="alert alert-danger"><b>Erro Crítico:</b> O arquivo de conexão (api/controles/db.php) não foi encontrado. Verifique o caminho e tente novamente.</div>');
}

try {
    $conexao = conectar_bd();
    echo '<div class="alert alert-info">Conexão com o banco de dados estabelecida com sucesso.</div>';

    // 1. VERIFICAR SE A COLUNA 'bouquet_id' JÁ EXISTE NA TABELA 'clientes'
    $sql_check_column = "SHOW COLUMNS FROM `clientes` LIKE 'bouquet_id'";
    $stmt_check = $conexao->prepare($sql_check_column);
    $stmt_check->execute();

    if ($stmt_check->rowCount() > 0) {
        echo '<div class="alert alert-warning">A coluna `bouquet_id` já existe na tabela `clientes`. Nenhuma alteração foi feita.</div>';
    } else {
        // 2. ADICIONAR A COLUNA 'bouquet_id'
        echo '<p>A coluna `bouquet_id` não existe. Tentando adicioná-la...</p>';
        $sql_add_column = "ALTER TABLE `clientes` ADD `bouquet_id` INT NULL DEFAULT NULL AFTER `plano`";
        $conexao->exec($sql_add_column);
        echo '<div class="alert alert-success"><b>Sucesso!</b> A coluna `bouquet_id` foi adicionada à tabela `clientes`.</div>';

        // 3. ADICIONAR A CHAVE ESTRANGEIRA
        echo '<p>Tentando adicionar a chave estrangeira para `bouquet_id`...</p>';
        // Primeiro, vamos garantir que o nome da constraint não exista
        $sql_drop_fk = "ALTER TABLE `clientes` DROP FOREIGN KEY `fk_clientes_bouquets`";
        try { $conexao->exec($sql_drop_fk); } catch (PDOException $e) { /* Ignora o erro se a FK não existir */ }

        $sql_add_fk = "ALTER TABLE `clientes` ADD CONSTRAINT `fk_clientes_bouquets` FOREIGN KEY (`bouquet_id`) REFERENCES `bouquets`(`id`) ON DELETE SET NULL ON UPDATE CASCADE";
        $conexao->exec($sql_add_fk);
        echo '<div class="alert alert-success"><b>Sucesso!</b> A chave estrangeira para `bouquet_id` foi adicionada com sucesso.</div>';
    }

    echo '<hr>';
    echo '<div class="alert alert-primary"><b>Atualização Concluída.</b> O banco de dados está pronto para a nova funcionalidade de bouquets. Você já pode apagar este arquivo (`atualizar_tabela_clientes.php`) do seu servidor.</div>';

} catch (PDOException $e) {
    echo '<div class="alert alert-danger"><b>Erro na Atualização:</b> Não foi possível atualizar a tabela `clientes`.<br><b>Detalhes do Erro:</b> ' . $e->getMessage() . '</div>';
}

echo '</div>';
echo '</body>';
echo '</html>';

?>
