<?php
// Carrega o menu e as dependências
require_once("menu.php");

// Tentar encontrar o arquivo de conexão com o banco de dados
require_once("api/controles/db.php");

// Tentar conectar ao banco
try {
    $conexao = conectar_bd();
    if (!$conexao) {
        throw new Exception("Falha na conexão com o banco de dados.");
    }
} catch (Exception $e) {
    die("❌ Erro de Conexão: " . $e->getMessage());
}

$nivel_admin  = $_SESSION['nivel_admin'] ?? -1;
$admin_id     = $_SESSION['admin_id']    ?? 0;
$is_admin     = ((int)$nivel_admin === 1);

// Se for revendedor, busca o admin principal (criado_por) para obter o DNS dele
if (!$is_admin) {
    $stmt_owner = $conexao->prepare("SELECT criado_por FROM admin WHERE id = ?");
    $stmt_owner->execute([$admin_id]);
    $owner_id = (int)($stmt_owner->fetchColumn() ?: 0);
} else {
    $owner_id = $admin_id;
}

// Processar o salvamento do DNS (somente admin principal pode salvar)
if ($is_admin && $_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['dns_personalizado'])) {
    $dns = trim($_POST['dns_personalizado']);

    try {
        // Verifica se já existe registro para este admin_id
        $stmt_check = $conexao->prepare("SELECT id FROM revendedor_configuracoes WHERE admin_id = ?");
        $stmt_check->execute([$admin_id]);

        if ($stmt_check->fetch()) {
            $stmt_update = $conexao->prepare("UPDATE revendedor_configuracoes SET dns_personalizado = ? WHERE admin_id = ?");
            $stmt_update->execute([$dns, $admin_id]);
        } else {
            $stmt_insert = $conexao->prepare("INSERT INTO revendedor_configuracoes (admin_id, dns_personalizado) VALUES (?, ?)");
            $stmt_insert->execute([$admin_id, $dns]);
        }
        $mensagem_sucesso = "✅ DNS atualizado com sucesso!";
    } catch (Exception $e) {
        $erro_sql = "❌ Erro ao salvar no banco: " . $e->getMessage();
    }
}

// Buscar DNS atual do admin principal
try {
    $stmt_get = $conexao->prepare("SELECT dns_personalizado FROM revendedor_configuracoes WHERE admin_id = ?");
    $stmt_get->execute([$owner_id]);
    $dns_atual = $stmt_get->fetchColumn() ?: '';
} catch (Exception $e) {
    $dns_atual = '';
}

// Se não encontrou pelo admin_id, tenta pelo HTTP_HOST como fallback
$dns_exibir = !empty($dns_atual) ? $dns_atual : ('http://' . ($_SERVER['HTTP_HOST'] ?? 'seu-servidor.com'));
?>

<div class="page-content active">
    <div class="dns-wrapper">
        <div class="row w-100 justify-content-center m-0">
            <div class="col-md-10 col-lg-8 col-xl-6">
                <div class="card shadow-lg border-0" style="border-radius: 15px; overflow: hidden;">
                    <div class="card-header bg-primary text-white p-4 text-center border-0">
                        <h4 class="mb-1 fw-bold"><i class="fas fa-globe me-2"></i> Configuração de DNS</h4>
                        <?php if ($is_admin): ?>
                            <p class="mb-0 small opacity-75">Personalize o endereço de conexão para seus clientes e revendedores</p>
                        <?php else: ?>
                            <p class="mb-0 small opacity-75">DNS configurado pelo administrador do sistema</p>
                        <?php endif; ?>
                    </div>
                    <div class="card-body p-4 p-md-5">

                        <?php if (isset($mensagem_sucesso)): ?>
                            <div class="alert alert-success alert-dismissible fade show border-0 shadow-sm mb-4" role="alert">
                                <i class="fas fa-check-circle me-2"></i> <?php echo $mensagem_sucesso; ?>
                                <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
                            </div>
                        <?php endif; ?>

                        <?php if (isset($erro_sql)): ?>
                            <div class="alert alert-danger alert-dismissible fade show border-0 shadow-sm mb-4" role="alert">
                                <i class="fas fa-exclamation-circle me-2"></i> <?php echo $erro_sql; ?>
                                <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
                            </div>
                        <?php endif; ?>

                        <?php if ($is_admin): ?>
                        <!-- ADMIN: formulário de edição -->
                        <form method="POST">
                            <div class="mb-4">
                                <label for="dns_personalizado" class="form-label fw-bold mb-2">DNS Personalizado</label>
                                <div class="input-group input-group-lg">
                                    <span class="input-group-text bg-light border-end-0"><i class="fas fa-link text-primary"></i></span>
                                    <input type="text" class="form-control bg-light border-start-0 ps-0" id="dns_personalizado" name="dns_personalizado"
                                           placeholder="ex: http://meudns.com:8080"
                                           value="<?php echo htmlspecialchars($dns_atual); ?>" required>
                                </div>
                                <div class="form-text mt-3 text-muted">
                                    <i class="fas fa-info-circle me-1"></i> Insira o endereço completo (incluindo http:// ou https:// e a porta, se houver).
                                </div>
                            </div>
                            <div class="d-grid mt-5">
                                <button type="submit" class="btn btn-primary btn-lg fw-bold py-3 shadow-sm">
                                    <i class="fas fa-save me-2"></i> Salvar Configuração
                                </button>
                            </div>
                        </form>

                        <?php else: ?>
                        <!-- REVENDEDOR: apenas visualização do DNS do admin -->
                        <div class="mb-4">
                            <label class="form-label fw-bold mb-2">DNS Ativo (configurado pelo administrador)</label>
                            <div class="input-group input-group-lg">
                                <span class="input-group-text bg-light border-end-0"><i class="fas fa-link text-primary"></i></span>
                                <input type="text" class="form-control bg-light border-start-0 ps-0"
                                       value="<?php echo htmlspecialchars($dns_exibir); ?>" readonly>
                                <button class="btn btn-outline-secondary" type="button"
                                        onclick="navigator.clipboard.writeText('<?php echo htmlspecialchars($dns_exibir, ENT_QUOTES); ?>').then(() => alert('DNS copiado!'))">
                                    <i class="fas fa-copy"></i>
                                </button>
                            </div>
                            <div class="form-text mt-3 text-muted">
                                <i class="fas fa-info-circle me-1"></i>
                                Este é o endereço que aparece nos links dos seus clientes.
                                Apenas o administrador pode alterar este endereço.
                            </div>
                        </div>

                        <div class="alert alert-info border-0 shadow-sm mt-4" role="alert">
                            <i class="fas fa-shield-alt me-2"></i>
                            <strong>Informação:</strong> O DNS é gerenciado pelo administrador do sistema e aplicado automaticamente a todos os seus links gerados.
                        </div>
                        <?php endif; ?>

                    </div>
                    <div class="card-footer bg-light p-4 text-center border-0">
                        <p class="mb-0 text-muted small">
                            <i class="fas fa-shield-alt me-1"></i>
                            Esta configuração é aplicada a todos os links gerados de forma segura.
                        </p>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<style>
    /* Ajustes para o tema escuro */
    [data-theme="dark"] .card {
        background-color: #2a2e33 !important;
        box-shadow: 0 1rem 3rem rgba(0,0,0,.5) !important;
    }
    [data-theme="dark"] .card-footer {
        background-color: rgba(255,255,255,0.03) !important;
    }
    [data-theme="dark"] .input-group-text,
    [data-theme="dark"] .form-control {
        background-color: #1f2327 !important;
        border-color: #3a3f44 !important;
        color: #e4e6eb !important;
    }
    [data-theme="dark"] .form-text {
        color: #b0b3b8 !important;
    }
    [data-theme="dark"] .form-label {
        color: #e4e6eb !important;
    }
    [data-theme="dark"] .text-muted {
        color: #b0b3b8 !important;
    }

    /* Reset total de margens e paddings da page-content */
    .page-content {
        margin: 0 !important;
        padding: 0 !important;
        width: 100% !important;
        min-height: 100vh;
        display: flex;
        flex-direction: column;
    }

    /* Wrapper para centralização absoluta */
    .dns-wrapper {
        flex: 1;
        display: flex;
        align-items: center;
        justify-content: center;
        width: 100%;
        box-sizing: border-box;
        padding-top: 60px;
    }

    @media (max-width: 767px) {
        .dns-wrapper {
            padding-left: 15px;
            padding-right: 15px;
            padding-top: 80px;
        }
    }
</style>

</body>
</html>
