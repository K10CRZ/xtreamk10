<?php
require_once("menu.php");
require_once("api/controles/db.php");

$conexao = conectar_bd();

// Verifica a estrutura da tabela pacotes
echo "=== ESTRUTURA DA TABELA pacotes ===\n";
$stmt = $conexao->query('DESCRIBE pacotes');
print_r($stmt->fetchAll(PDO::FETCH_ASSOC));

// Verifica alguns registros de exemplo
echo "\n=== REGISTROS NA TABELA pacotes ===\n";
$stmt = $conexao->query('SELECT * FROM pacotes LIMIT 5');
print_r($stmt->fetchAll(PDO::FETCH_ASSOC));

// Verifica a estrutura da tabela admin
echo "\n=== ESTRUTURA DA TABELA admin ===\n";
$stmt = $conexao->query('DESCRIBE admin');
print_r($stmt->fetchAll(PDO::FETCH_ASSOC));

// Verifica o usuário atual
echo "\n=== USUÁRIO ATUAL ===\n";
$admin_id = $_SESSION["admin_id"];
echo "ID do admin logado: " . $admin_id . "\n";

$stmt = $conexao->prepare("SELECT * FROM admin WHERE id = :admin_id");
$stmt->bindParam(":admin_id", $admin_id, PDO::PARAM_INT);
$stmt->execute();
print_r($stmt->fetch(PDO::FETCH_ASSOC));
?>
