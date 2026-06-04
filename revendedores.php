<?php
session_start();

require_once("menu.php"); // Seu menu.php é carregado aqui
?>

<link rel="stylesheet" href="css/style.css?v=<?php echo file_exists(__DIR__ . '/css/style.css') ? filemtime(__DIR__ . '/css/style.css') : time(); ?>">

<style>
    html, body {
        background-color: var(--futuristic-bg) !important;
        margin: 0;
    }

    /* Garantir que o container principal e o wrapper herdem as cores do tema */
    main.container-fluid {
        background-color: var(--futuristic-bg) !important;
        color: var(--futuristic-text) !important;
        min-height: calc(100vh - var(--header-height));
    }
    
    #main-content-wrapper {
        background-color: var(--futuristic-bg) !important;
        color: var(--futuristic-text) !important;
    }

    .container,
    .container-fluid,
    .row,
    .col,
    .col-12 {
        background-color: transparent;
    }

    /* Ajuste para o título não ficar apagado no tema escuro */
    [data-theme="dark"] .text-muted {
        color: var(--futuristic-text-muted) !important;
    }
</style>

<main class="container-fluid">
    <div id="main-content-wrapper">
        <h4 class="align-items-center d-flex justify-content-between mb-4 text-muted text-uppercase">
            LISTAR REVENDEDORES
            <div class="d-flex gap-2">
                <?php if (isset($_SESSION['nivel_admin']) && (int)$_SESSION['nivel_admin'] === 1) : ?>
                    <button type="button" class="btn btn-outline-danger" onclick="excluirTodosRevendedores()">Excluir em massa</button>
                <?php endif; ?>
                <button type="button" class="btn btn-outline-success fa-plus fas" onclick='modal_master("api/revendedores.php", "add_revendedor", "add")'></button>
            </div>
        </h4>
        
        <table id="data_table" class="display overflow-auto table" style="width: 100%;">
            <thead class="table-dark">
                <tr>
                    <th style="min-width: 75px;">#</th>
                    <th>Usuário</th>
                    <th>Créditos</th>
                    <th>Tipo</th>
                    <th>Status</th>
                    <th>Total Revendedores</th>
                    <th>Total Clientes</th>
                    <th>Ações</th>
                </tr>
            </thead>
            <tbody>
                </tbody>
        </table>
    </div>
</main>


<script src="./js/sweetalert2.js"></script>
<script src="./js/revendedores.js?v=<?php echo file_exists(__DIR__ . '/js/revendedores.js') ? filemtime(__DIR__ . '/js/revendedores.js') : time(); ?>"></script>
<script src="./js/custom.js?v=<?php echo file_exists(__DIR__ . '/js/custom.js') ? filemtime(__DIR__ . '/js/custom.js') : time(); ?>"></script>


<div class="modal fade" id="modal_master" tabindex="-1" aria-labelledby="modal_master" aria-hidden="true">
    <div class="modal-dialog" role="document">
        <div class="modal-content">
            <div class="d-block modal-header" id="modal_master-header">
                <h5 class="float-start modal-title" id="modal_master-titulo"></h5>
                <button type="button" class="fa btn text-white fa-close fs-6 float-end" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <form id="modal_master_form" onsubmit="event.preventDefault();" autocomplete="off">
                <div id="modal_master-body" class="modal-body overflow-auto" style="max-height: 421px;"></div>
                <div id="modal_master-footer" class="modal-footer"></div>
            </form>
        </div>
    </div>
</div>
<script>
/**
 * Função para copiar o texto de um elemento para a área de transferência.
 * Exibe uma notificação de sucesso usando SweetAlert3.
 * @param {string} elementId - O ID do elemento HTML cujo texto deve ser copiado.
 */
function copyText(elementId) {
    var preElement = document.getElementById(elementId);
    var range = document.createRange();
    range.selectNodeContents(preElement);
    var selection = window.getSelection();
    selection.removeAllRanges();
    selection.addRange(range);
    document.execCommand('copy'); // Comando para copiar o texto
    selection.removeAllRanges(); // Limpa a seleção
    // Exibe uma notificação de sucesso
    SweetAlert3('Texto copiado para a área de transferência!', 'success');
}

<?php if (isset($_SESSION['nivel_admin']) && (int)$_SESSION['nivel_admin'] === 1) : ?>
async function excluirTodosRevendedores() {
    const result = await Swal.fire({
        title: 'Excluir TODOS os revendedores?',
        html: 'Isso vai apagar <b>todos</b> os revendedores do seu painel e também os clientes deles.<br>Digite <b>EXCLUIR</b> para confirmar.',
        icon: 'warning',
        input: 'text',
        inputPlaceholder: 'Digite EXCLUIR',
        showCancelButton: true,
        confirmButtonText: 'Sim, excluir',
        cancelButtonText: 'Cancelar',
        confirmButtonColor: '#dc3545',
        preConfirm: (value) => {
            if ((value || '').trim().toUpperCase() !== 'EXCLUIR') {
                Swal.showValidationMessage('Digite EXCLUIR para confirmar');
            }
            return value;
        }
    });

    if (!result.isConfirmed) return;

    try {
        Swal.fire({
            title: 'Excluindo...',
            text: 'Aguarde...',
            allowOutsideClick: false,
            didOpen: () => Swal.showLoading()
        });

        const response = await $.ajax({
            type: 'POST',
            url: 'api/revendedores.php',
            dataType: 'json',
            data: { delete_all_revendedores: 1 }
        });

        Swal.fire(response.title || 'Concluído!', response.msg || 'Operação finalizada.', response.icon || 'success');
        const dt = $('#data_table').DataTable();
        dt.ajax.reload(null, false);
    } catch (e) {
        Swal.fire('Erro!', 'Falha ao excluir em massa.', 'error');
    }
}
<?php endif; ?>
</script>
