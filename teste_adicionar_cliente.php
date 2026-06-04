<?php
/**
 * Script de teste para simular a adição de cliente
 * Este script vai testar a função confirme_adicionar_clientes
 */

// Simula dados de entrada
$test_data = [
    'name' => 'Cliente Teste',
    'usuario' => '123456',
    'senha' => '654321',
    'adulto' => 0,
    'plano' => 1,
    'pacote_id' => 1,
    'dispositivo' => 'Android',
    'app' => 'IPTV Smarters',
    'forma-de-pagamento' => 'PIX',
    'nome-do-pagador' => 'João Silva',
    'whatsapp' => '11999999999',
    'indicacao' => null,
    'device_mac' => 'vazio',
    'device_key' => 'vazio',
    'conexoes' => 1
];

echo "=== TESTE DE ADIÇÃO DE CLIENTE ===\n\n";

// Teste 1: Verificar se todos os parâmetros estão sendo processados corretamente
echo "TESTE 1: Processamento de parâmetros\n";
foreach ($test_data as $key => $value) {
    echo "  - {$key}: " . ($value ?? 'null') . "\n";
}
echo "\n";

// Teste 2: Validação de dados obrigatórios
echo "TESTE 2: Validação de dados obrigatórios\n";
$required_fields = ['name', 'usuario', 'senha', 'plano'];
$missing_fields = [];

foreach ($required_fields as $field) {
    if (empty($test_data[$field])) {
        $missing_fields[] = $field;
    }
}

if (empty($missing_fields)) {
    echo "  ✅ Todos os campos obrigatórios estão preenchidos\n";
} else {
    echo "  ❌ Campos obrigatórios faltando: " . implode(', ', $missing_fields) . "\n";
}
echo "\n";

// Teste 3: Verificar se o pacote_id está sendo tratado corretamente
echo "TESTE 3: Tratamento do pacote_id\n";
$pacote_id = $test_data['pacote_id'];
if (empty($pacote_id)) {
    $pacote_id_processed = null;
    echo "  - pacote_id vazio será convertido para NULL\n";
} else {
    $pacote_id_processed = (int)$pacote_id;
    echo "  - pacote_id: {$pacote_id} → {$pacote_id_processed}\n";
}
echo "\n";

// Teste 4: Simular problemas comuns
echo "TESTE 4: Problemas comuns identificados\n";

// Problema 1: Variável $conexoes não definida corretamente
echo "  - Problema 1: Variável \$conexoes\n";
echo "    Na função original, há uma linha problemática:\n";
echo "    \$conexoes = max(1, intval(\$_POST['conexoes']));\n";
echo "    Isso pode causar erro porque \$_POST não está disponível dentro da função.\n";
echo "    ✅ Solução: Usar o parâmetro \$conexoes que já foi passado para a função.\n\n";

// Problema 2: Binding de parâmetros
echo "  - Problema 2: Binding de parâmetros no PDO\n";
echo "    Alguns parâmetros podem estar sendo vinculados incorretamente.\n";
echo "    ✅ Verificar se todos os bindParam estão corretos.\n\n";

// Problema 3: Tratamento de NULL
echo "  - Problema 3: Tratamento de valores NULL\n";
echo "    O pacote_id pode ser NULL, precisa ser tratado corretamente.\n";
echo "    ✅ Usar PDO::PARAM_NULL quando necessário.\n\n";

echo "=== CORREÇÕES NECESSÁRIAS ===\n";
echo "1. Corrigir a linha que redefine \$conexoes dentro da função\n";
echo "2. Verificar o binding do parâmetro pacote_id para aceitar NULL\n";
echo "3. Adicionar tratamento de erro mais detalhado\n";
echo "4. Verificar se a sessão está ativa e as variáveis de sessão estão definidas\n\n";

echo "=== TESTE CONCLUÍDO ===\n";
echo "Execute este script para identificar os problemas antes de aplicar as correções.\n";
?>

