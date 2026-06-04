<?php
require_once('./api/controles/db.php');

// Conecta ao banco de dados
$conexao = conectar_bd();
if (!$conexao) {
    die("Não foi possível conectar ao banco de dados");
}

// ID do revendedor
$id_revendedor = 124057;

// 1. Verificar dados do revendedor
$query_revendedor = "SELECT id, usuario, admin_id, ativo, ultima_atividade FROM clientes WHERE id = :id";
$stmt = $conexao->prepare($query_revendedor);
$stmt->bindParam(':id', $id_revendedor, PDO::PARAM_INT);
$stmt->execute();
$revendedor = $stmt->fetch(PDO::FETCH_ASSOC);

// 2. Verificar clientes do revendedor
$query_clientes = "SELECT id, usuario, admin_id, ativo, ultima_atividade, is_trial 
                  FROM clientes 
                  WHERE admin_id = :admin_id 
                  ORDER BY ultima_atividade DESC";
$stmt = $conexao->prepare($query_clientes);
$stmt->bindParam(':admin_id', $id_revendedor, PDO::PARAM_INT);
$stmt->execute();
$clientes = $stmt->fetchAll(PDO::FETCH_ASSOC);

// 3. Verificar usuários online (últimos 5 minutos)
$query_online = "SELECT id, usuario, ultima_atividade, 
                TIMESTAMPDIFF(MINUTE, ultima_atividade, NOW()) as minutos_ultima_atividade
                FROM clientes 
                WHERE (admin_id = :admin_id OR id = :admin_id)
                AND ativo = 1 
                AND ultima_atividade >= DATE_SUB(NOW(), INTERVAL 5 MINUTE)
                ORDER BY ultima_atividade DESC";
$stmt = $conexao->prepare($query_online);
$stmt->bindParam(':admin_id', $id_revendedor, PDO::PARAM_INT);
$stmt->execute();
$usuarios_online = $stmt->fetchAll(PDO::FETCH_ASSOC);
?>

<!DOCTYPE html>
<html>
<head>
    <title>Verificação de Usuários</title>
    <style>
        body { font-family: Arial, sans-serif; margin: 20px; }
        .box { border: 1px solid #ccc; padding: 15px; margin-bottom: 20px; border-radius: 5px; }
        table { width: 100%; border-collapse: collapse; margin-top: 10px; }
        th, td { border: 1px solid #ddd; padding: 8px; text-align: left; }
        th { background-color: #f2f2f2; }
        .online { background-color: #d4edda; }
        .offline { background-color: #f8d7da; }
    </style>
</head>
<body>
    <h1>Verificação de Usuários</h1>
    
    <div class="box">
        <h2>Dados do Revendedor (ID: <?php echo $id_revendedor; ?>)</h2>
        <?php if ($revendedor): ?>
            <p>Usuário: <?php echo htmlspecialchars($revendedor['usuario']); ?></p>
            <p>Admin ID: <?php echo $revendedor['admin_id']; ?></p>
            <p>Status: <?php echo $revendedor['ativo'] == 1 ? 'Ativo' : 'Inativo'; ?></p>
            <p>Última atividade: <?php echo $revendedor['ultima_atividade']; ?></p>
        <?php else: ?>
            <p>Revendedor não encontrado.</p>
        <?php endif; ?>
    </div>

    <div class="box">
        <h2>Clientes Cadastrados (<?php echo count($clientes); ?>)</h2>
        <table>
            <tr>
                <th>ID</th>
                <th>Usuário</th>
                <th>Admin ID</th>
                <th>Tipo</th>
                <th>Status</th>
                <th>Última Atividade</th>
            </tr>
            <?php foreach ($clientes as $cliente): ?>
            <tr class="<?php echo (strtotime($cliente['ultima_atividade']) >= strtotime('-5 minutes')) ? 'online' : 'offline'; ?>">
                <td><?php echo $cliente['id']; ?></td>
                <td><?php echo htmlspecialchars($cliente['usuario']); ?></td>
                <td><?php echo $cliente['admin_id']; ?></td>
                <td><?php echo $cliente['is_trial'] == 1 ? 'Teste' : 'Normal'; ?></td>
                <td><?php echo $cliente['ativo'] == 1 ? 'Ativo' : 'Inativo'; ?></td>
                <td><?php echo $cliente['ultima_atividade']; ?></td>
            </tr>
            <?php endforeach; ?>
        </table>
    </div>

    <div class="box">
        <h2>Usuários Online (últimos 5 minutos)</h2>
        <p>Total: <?php echo count($usuarios_online); ?> usuário(s)</p>
        <table>
            <tr>
                <th>ID</th>
                <th>Usuário</th>
                <th>Última Atividade</th>
                <th>Minutos atrás</th>
            </tr>
            <?php foreach ($usuarios_online as $usuario): ?>
            <tr class="online">
                <td><?php echo $usuario['id']; ?></td>
                <td><?php echo htmlspecialchars($usuario['usuario']); ?></td>
                <td><?php echo $usuario['ultima_atividade']; ?></td>
                <td><?php echo $usuario['minutos_ultima_atividade']; ?> min</td>
            </tr>
            <?php endforeach; ?>
        </table>
    </div>
</body>
</html>
