function confirme_adicionar_clientes($name, $usuario, $senha, $adulto, $plano, $pacote_id, $Dispositivo, $App, $Forma_de_pagamento, $nome_do_pagador, $Whatsapp, $indicacao, $mac, $key, $conexoes)
{
    $conexao = conectar_bd();

    if (!$conexao) {
        return [
            'title' => 'Erro!',
            'msg' => 'Erro de conexão com o banco de dados.',
            'icon' => 'error'
        ];
    }

    $token = isset($_SESSION['token']) ? $_SESSION['token'] : "0";
    $admin_id = isset($_SESSION['admin_id']) ? $_SESSION['admin_id'] : null;

    // Validação básica
    if (!$admin_id || !$token) {
        return [
            'title' => 'Erro!',
            'msg' => 'Sessão inválida. Faça login novamente.',
            'icon' => 'error'
        ];
    }

    // Sanitização dos dados
    $name = preg_replace("/[^a-zA-Z0-9 ]/", "", $name);
    $usuario = preg_replace("/[^a-zA-Z0-9]/", "", $usuario);
    $senha = preg_replace("/[^a-zA-Z0-9]/", "", $senha);
    $adulto = preg_replace("/[^0-9]/", "", $adulto);
    $plano = preg_replace("/[^0-9]/", "", $plano);
    $pacote_id = empty($pacote_id) ? null : preg_replace("/[^0-9]/", "", $pacote_id);
    $Dispositivo = preg_replace("/[^a-zA-Z0-9 ]/", "", $Dispositivo);
    $App = preg_replace("/[^a-zA-Z0-9 ]/", "", $App);
    $Forma_de_pagamento = preg_replace("/[^a-zA-Z0-9]/", "", $Forma_de_pagamento);
    $nome_do_pagador = preg_replace("/[^a-zA-Z0-9 ]/", "", $nome_do_pagador);

    // Tratamento do MAC
    if ($mac == 'não está presente') {
        $mac = null;
    } elseif ($mac == 'vazio') {
        $mac = null;
    } else {
        $mac = preg_replace("/[^a-zA-Z0-9:]/", "", $mac);
        $mac_formatado = preg_replace('/[^a-fA-F0-9]/', '', $mac);
        $mac = strtoupper(implode(':', str_split($mac_formatado, 2)));
    }

    // Tratamento da chave do dispositivo
    if ($key == 'não está presente') {
        $key = null;
    } elseif ($key == 'vazio') {
        $key = null;
    } else {
        $key = preg_replace("/[^0-9]/", "", $key);
        $key = is_numeric($key) ? $key : null; 
    }

    // Tratamento do WhatsApp
    if (!empty($Whatsapp)) {
        $Whatsapp = preg_replace("/[^0-9+]/", "", $Whatsapp); 
        $Whatsapp = is_numeric($Whatsapp) ? $Whatsapp : null; 
    } else {
        $Whatsapp = null; 
    }

    // Tratamento da indicação
    if (!empty($indicacao)) {
        $indicacao = preg_replace("/[^0-9]/", "", $indicacao); 
        $indicacao = is_numeric($indicacao) ? $indicacao : null; 
    } else {
        $indicacao = null; 
    }

    // Garantir que conexoes seja um número válido
    $conexoes = max(1, intval($conexoes));

    try {
        // Buscar informações do admin e plano
        $sql = "SELECT a.id as admin_id, a.admin as admin, a.creditos as creditos,
                    p.valor as valor
                FROM admin a 
                LEFT JOIN planos p ON p.id = :plano
                WHERE a.id = :admin_id AND a.token = :token";
        $stmt = $conexao->prepare($sql);
        $stmt->bindParam(':admin_id', $admin_id, PDO::PARAM_INT);
        $stmt->bindParam(':token', $token);
        $stmt->bindParam(':plano', $plano, PDO::PARAM_INT);
        $stmt->execute();

        if (!($row = $stmt->fetch(PDO::FETCH_ASSOC))) {
            return [
                'title' => 'Erro!',
                'msg' => 'Admin não encontrado ou token inválido.',
                'icon' => 'error'
            ];
        }

        extract($row);

        // Verificar se o usuário já existe
        $sql_check = "SELECT id FROM clientes WHERE usuario = :usuario";
        $stmt_check = $conexao->prepare($sql_check);
        $stmt_check->bindParam(':usuario', $usuario, PDO::PARAM_STR);
        $stmt_check->execute();

        if ($stmt_check->fetch(PDO::FETCH_ASSOC)) {
            return [
                'title' => 'Erro!',
                'msg' => 'Cliente já cadastrado',
                'icon' => 'error'
            ];
        }

        // Preparar dados para inserção
        $dataAtual = date("Y-m-d H:i:s"); 
        $vencimento = date("Y-m-d", strtotime("+1 month")) . " 23:59:59";

        // Preparar SQL de inserção
        $sql_insert = "INSERT INTO clientes (name, usuario, senha, Criado_em, Ultimo_pagamento, vencimento, admin_id, adulto, plano, pacote_id, V_total, Dispositivo, App, Forma_de_pagamento, nome_do_pagador, Whatsapp, indicado_por, device_mac, device_key, conexoes) 
                        VALUES (:name, :usuario, :senha, :Criado_em, :Ultimo_pagamento, :vencimento, :admin_id, :adulto, :plano, :pacote_id, :V_total, :Dispositivo, :App, :Forma_de_pagamento, :nome_do_pagador, :Whatsapp, :indicacao, :mac, :chavekay, :conexoes)";
        $stmt_insert = $conexao->prepare($sql_insert);

        // Bind dos parâmetros
        $stmt_insert->bindParam(':name', $name, PDO::PARAM_STR);
        $stmt_insert->bindParam(':usuario', $usuario, PDO::PARAM_STR);
        $stmt_insert->bindParam(':senha', $senha, PDO::PARAM_STR);
        $stmt_insert->bindValue(':Criado_em', $dataAtual, PDO::PARAM_STR);
        $stmt_insert->bindValue(':Ultimo_pagamento', $dataAtual, PDO::PARAM_STR);
        $stmt_insert->bindParam(':vencimento', $vencimento, PDO::PARAM_STR);
        $stmt_insert->bindParam(':admin_id', $admin_id, PDO::PARAM_INT);
        $stmt_insert->bindParam(':adulto', $adulto, PDO::PARAM_INT);
        $stmt_insert->bindParam(':plano', $plano, PDO::PARAM_INT);
        
        // Tratamento especial para pacote_id (pode ser NULL)
        if ($pacote_id === null) {
            $stmt_insert->bindValue(':pacote_id', null, PDO::PARAM_NULL);
        } else {
            $stmt_insert->bindParam(':pacote_id', $pacote_id, PDO::PARAM_INT);
        }
        
        $stmt_insert->bindParam(':V_total', $valor);
        $stmt_insert->bindParam(':Dispositivo', $Dispositivo, PDO::PARAM_STR);
        $stmt_insert->bindParam(':App', $App, PDO::PARAM_STR);
        $stmt_insert->bindParam(':Forma_de_pagamento', $Forma_de_pagamento, PDO::PARAM_STR);
        $stmt_insert->bindParam(':nome_do_pagador', $nome_do_pagador, PDO::PARAM_STR);
        
        // Tratamento para campos que podem ser NULL
        if ($Whatsapp === null) {
            $stmt_insert->bindValue(':Whatsapp', null, PDO::PARAM_NULL);
        } else {
            $stmt_insert->bindParam(':Whatsapp', $Whatsapp, PDO::PARAM_STR);
        }
        
        if ($indicacao === null) {
            $stmt_insert->bindValue(':indicacao', null, PDO::PARAM_NULL);
        } else {
            $stmt_insert->bindParam(':indicacao', $indicacao, PDO::PARAM_INT);
        }
        
        if ($mac === null) {
            $stmt_insert->bindValue(':mac', null, PDO::PARAM_NULL);
        } else {
            $stmt_insert->bindParam(':mac', $mac, PDO::PARAM_STR);
        }
        
        if ($key === null) {
            $stmt_insert->bindValue(':chavekay', null, PDO::PARAM_NULL);
        } else {
            $stmt_insert->bindParam(':chavekay', $key, PDO::PARAM_STR);
        }
        
        $stmt_insert->bindParam(':conexoes', $conexoes, PDO::PARAM_INT);

        // Verificar se é admin principal ou revendedor
        if ($admin == 1) {
            // Admin principal - pode adicionar sem restrições
            if ($stmt_insert->execute()) {
                return [
                    'title' => 'Concluído!',
                    'msg' => 'Cliente inserido com sucesso',
                    'icon' => 'success'
                ];
            } else {
                return [
                    'title' => 'Erro!',
                    'msg' => 'Erro ao inserir cliente no banco de dados',
                    'icon' => 'error'
                ];
            }
        } elseif ($admin != 1 && $creditos >= $conexoes) {
            // Revendedor com créditos suficientes
            if ($stmt_insert->execute()) {
                // Debitar créditos do revendedor
                $sql_update = "UPDATE admin SET creditos = creditos - :conexoes WHERE id = :admin_id";
                $stmt_update = $conexao->prepare($sql_update);
                $stmt_update->bindParam(':conexoes', $conexoes, PDO::PARAM_INT);
                $stmt_update->bindParam(':admin_id', $admin_id, PDO::PARAM_INT);
                
                if ($stmt_update->execute()) {
                    return [
                        'title' => 'Concluído!',
                        'msg' => 'Cliente inserido com sucesso. Foram debitados ' . $conexoes . ' créditos.',
                        'icon' => 'success'
                    ];
                } else {
                    return [
                        'title' => 'Aviso!',
                        'msg' => 'Cliente inserido, mas houve erro ao debitar créditos.',
                        'icon' => 'warning'
                    ];
                }
            } else {
                return [
                    'title' => 'Erro!',
                    'msg' => 'Erro ao inserir cliente no banco de dados',
                    'icon' => 'error'
                ];
            }
        } else {
            return [
                'title' => 'Erro!',
                'msg' => 'Você não tem créditos suficientes. Necessário: ' . $conexoes . ', Disponível: ' . $creditos,
                'icon' => 'error'
            ];
        }

    } catch (PDOException $e) {
        error_log("Erro ao adicionar cliente: " . $e->getMessage());
        return [
            'title' => 'Erro!',
            'msg' => 'Erro interno do servidor. Tente novamente.',
            'icon' => 'error'
        ];
    } catch (Exception $e) {
        error_log("Erro geral ao adicionar cliente: " . $e->getMessage());
        return [
            'title' => 'Erro!',
            'msg' => 'Erro inesperado. Tente novamente.',
            'icon' => 'error'
        ];
    }
}

