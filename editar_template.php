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

// Apenas o administrador principal pode editar o template global
if (!$is_admin) {
    echo '<div class="container-fluid py-4"><div class="alert alert-danger">Acesso negado. Apenas o administrador principal pode editar o template de mensagem.</div></div>';
    exit;
}

$template_file = 'template_mensagem.txt';
$feedback = '';

// Lógica para salvar o novo template
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['template_content'])) {
    if (file_put_contents($template_file, $_POST['template_content']) !== false) {
        $feedback = '<div class="alert alert-success mt-3">Template salvo com sucesso!</div>';
    } else {
        $feedback = '<div class="alert alert-danger mt-3">Erro ao salvar o template. Verifique as permissões de escrita do arquivo.</div>';
    }
}

// Carrega o conteúdo atual do template, ou um padrão se não existir
$template_content = file_exists($template_file) ? file_get_contents($template_file) : "Seu Acesso foi criado com sucesso!\n\n✅ *Usuário:* #username#\n✅ *Senha:* #password#\n🟠 *URL/Port:* #url#\n� *Conexões:* #conexoes#\n�🗓 *Valido até:* #exp_date#\n\n--------------------------------------\n\n🟢 *Link M3U:* #m3u_link#\n";
?>

<style>
    .variable-table td {
        padding: 8px;
        border: 1px solid var(--futuristic-border);
    }
    .variable {
        font-family: monospace;
        background-color: rgba(0, 174, 255, 0.1);
        color: var(--futuristic-accent);
        padding: 2px 5px;
        border-radius: 4px;
        cursor: pointer;
        user-select: all;
        display: inline-block;
        margin: 2px;
    }
    .variable:hover {
        background-color: rgba(0, 174, 255, 0.2);
    }
    
    /* Estilo para combinar com a NOVA ATUALIZAÇÃO */
    .card {
        background-color: var(--futuristic-sidebar-bg);
        border: 1px solid var(--futuristic-border);
        color: var(--futuristic-text);
    }
    .form-control {
        background-color: #1f2327;
        border: 1px solid var(--futuristic-border);
        color: #e4e6eb;
    }
    .form-control:focus {
        background-color: #1f2327;
        color: #e4e6eb;
        border-color: var(--futuristic-accent);
        box-shadow: 0 0 0 0.25rem rgba(0, 174, 255, 0.25);
    }
    .table {
        color: var(--futuristic-text);
    }
    .text-muted {
        color: var(--futuristic-text-muted) !important;
    }
</style>

<div class="container-fluid py-4">
    <h4 class="mb-4 text-uppercase fw-bold text-primary"><i class="fas fa-edit me-2"></i>Editor de Template de Mensagem Rápida</h4>
    <?php echo $feedback; ?>
    
    <div class="card shadow-lg">
        <div class="card-body p-4">
            <form method="POST" action="editar_template.php">
                <div class="row">
                    <div class="col-md-7">
                        <h5 class="fw-bold mb-3">Template mensagem rápida IPTV</h5>
                        <p class="text-muted small">Edite o texto abaixo. Clique nas variáveis à direita para inseri-las facilmente no template.</p>
                        <textarea name="template_content" id="template_content" class="form-control" rows="18"><?php echo htmlspecialchars($template_content); ?></textarea>
                    </div>
                    <div class="col-md-5">
                        <h5 class="fw-bold mb-3">Variáveis para Substituição <i class="fas fa-question-circle text-primary" title="Clique em uma variável para inseri-la no cursor do texto"></i></h5>
                        <p class="text-muted small">Use as variáveis abaixo para inserir as informações do cliente automaticamente.</p>
                        <div class="table-responsive">
                            <table class="table table-sm">
                                <thead>
                                    <tr>
                                        <th>Variável</th>
                                        <th>Informação Inserida</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <tr><td><span class="variable">#username#</span></td><td class="small">Usuário do cliente</td></tr>
                                    <tr><td><span class="variable">#password#</span></td><td class="small">Senha do cliente</td></tr>
                                    <tr><td><span class="variable">#url#</span></td><td class="small">URL do portal (DNS)</td></tr>
                                    <tr><td><span class="variable">#conexoes#</span></td><td class="small">Quantidade de conexões (ou Ilimitado)</td></tr>
                                    <tr><td><span class="variable">#exp_date#</span></td><td class="small">Data de validade (dd-mm-aaaa)</td></tr>
                                    <tr><td><span class="variable">#m3u_link#</span></td><td class="small">Link M3U completo (TS)</td></tr>
                                    <tr><td><span class="variable">#m3u_link_hls#</span></td><td class="small">Link M3U completo (HLS)</td></tr>
                                    <tr><td><span class="variable">#m3u_encurtado#</span></td><td class="small">Link M3U encurtado (TS)</td></tr>
                                    <tr><td><span class="variable">#m3u_hls_encurtado#</span></td><td class="small">Link M3U encurtado (HLS)</td></tr>
                                    <tr><td><span class="variable">#ssiptv_encurtado#</span></td><td class="small">Link SSIPTV encurtado</td></tr>
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>
                <div class="mt-4 text-center">
                    <button type="submit" class="btn btn-primary btn-lg px-5 fw-bold"><i class="fas fa-save me-2"></i>Salvar Template</button>
                </div>
            </form>
        </div>
    </div>
</div>

<script src="//code.jquery.com/jquery-3.6.0.min.js"></script>
<script>
$(document).ready(function() {
    $('.variable').on('click', function() {
        const variableText = $(this).text();
        const textarea = $('#template_content');
        const cursorPos = textarea.prop('selectionStart');
        const text = textarea.val();
        const textBefore = text.substring(0, cursorPos);
        const textAfter = text.substring(cursorPos, text.length);
        
        textarea.val(textBefore + variableText + textAfter);
        textarea.focus();
        textarea.prop('selectionEnd', cursorPos + variableText.length);
    });
});
</script>
</body>
</html>
