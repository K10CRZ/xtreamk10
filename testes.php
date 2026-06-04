<?php
session_start();
require_once("menu.php"); // Seu menu.php é carregado aqui
?>

<link rel="stylesheet" href="css/style.css?v=<?php echo file_exists(__DIR__ . '/css/style.css') ? filemtime(__DIR__ . '/css/style.css') : time(); ?>">

<style>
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

    /* Ajuste para o título não ficar apagado no tema escuro */
    [data-theme="dark"] .text-muted {
        color: var(--futuristic-text-muted) !important;
    }
</style>

<div class="container-fluid">
    <div id="main-content-wrapper">
        <h4 class="align-items-center d-flex justify-content-between mb-4 text-muted text-uppercase">
            LISTAR Clientes em Teste
            <div class="d-flex gap-2">
                <button type="button" class="btn btn-outline-danger" onclick="excluirTodosTestes()">Excluir em massa</button>
                <button type="button" class="btn btn-outline-success" onclick='modal_master("api/testes.php", "adicionar_testes", "add")'>
                    <i class="fas fa-plus"></i> Adicionar
                </button>
            </div>
        </h4>
        
        <table id="data_table" class="display overflow-auto table" style="width: 100%;">
            <thead class="table-dark">
                <tr>
                    <th>#</th>
                    <th>Nome</th>
                    <th>Usuario</th>
                    <th>Conexões</th>
                    <th>Status</th>
                    <th>Vencimento</th>
                    <th style="min-width: 191px;">Ações</th>
                </tr>
            </thead>
            <tbody>
                </tbody>
        </table>
    </div>
</div>

<script src="./js/sweetalert2.js"></script>
<script src="./js/datatabletestes.js?v=<?php echo file_exists(__DIR__ . '/js/datatabletestes.js') ? filemtime(__DIR__ . '/js/datatabletestes.js') : time(); ?>"></script> <script src="./js/custom.js?v=<?php echo file_exists(__DIR__ . '/js/custom.js') ? filemtime(__DIR__ . '/js/custom.js') : time(); ?>"></script>


<div class="modal fade" id="modal_master" tabindex="-1" aria-labelledby="modal_master" aria-hidden="true">
    <div class="modal-dialog modal-lg" role="document">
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
function copyText(elementId) {
    var preElement = document.getElementById(elementId);
    var range = document.createRange();
    range.selectNodeContents(preElement);
    var selection = window.getSelection();
    selection.removeAllRanges();
    selection.addRange(range);
    document.execCommand('copy');
    selection.removeAllRanges();
    //alert('Texto copiado para a área de transferência!'); // Comentado, SweetAlert é usado
    SweetAlert3('Texto copiado para a área de transferência!', 'success');
}

async function excluirTodosTestes() {
    const result = await Swal.fire({
        title: 'Excluir TODOS os testes?',
        html: 'Isso vai apagar <b>todos</b> os clientes em teste do seu painel.<br>Digite <b>EXCLUIR</b> para confirmar.',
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
            url: 'api/testes.php',
            dataType: 'json',
            data: { delete_all_testes: 1 }
        });

        Swal.fire(response.title || 'Concluído!', response.msg || 'Operação finalizada.', response.icon || 'success');
        const dt = $('#data_table').DataTable();
        dt.ajax.reload(null, false);
    } catch (e) {
        Swal.fire('Erro!', 'Falha ao excluir em massa.', 'error');
    }
}
</script>
