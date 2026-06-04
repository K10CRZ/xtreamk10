<?php
require_once('api/controles/auth_check.php');
require_once("menu.php");

$is_admin_visualizar_rede = ((int)($_SESSION['nivel_admin'] ?? 0) === 1);
?>

<link rel="stylesheet" href="css/style.css?v=20260105_1">

<style>
    html, body {
        background-color: var(--futuristic-bg) !important;
        margin: 0;
    }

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

    [data-theme="dark"] .text-muted {
        color: var(--futuristic-text-muted) !important;
    }

    :root {
        --conn-badge-bg: #ffffff;
        --conn-badge-text: #0f172a;
        --conn-badge-border: rgba(15, 23, 42, 0.18);
        --conn-subtext: rgba(100, 116, 139, 0.95);
    }

    [data-theme="dark"] {
        --conn-badge-bg: rgba(255, 255, 255, 0.08);
        --conn-badge-text: rgba(226, 232, 240, 0.95);
        --conn-badge-border: rgba(148, 163, 184, 0.28);
        --conn-subtext: rgba(148, 163, 184, 0.95);
    }

    .filter-section {
        background-color: var(--futuristic-sidebar-bg);
        border: 1px solid var(--futuristic-border);
        border-radius: 6px;
        padding: 20px;
        margin-bottom: 20px;
    }

    .filter-row {
        display: grid;
        grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
        gap: 15px;
        margin-bottom: 15px;
    }

    .filter-group {
        display: flex;
        flex-direction: column;
        gap: 5px;
    }

    .filter-group label {
        font-size: 0.9rem;
        font-weight: 500;
        color: var(--futuristic-text-muted);
    }

    .filter-group input,
    .filter-group select {
        background-color: rgba(255, 255, 255, 0.05);
        border: 1px solid var(--futuristic-border);
        color: var(--futuristic-text);
        padding: 8px 12px;
        border-radius: 4px;
        font-size: 0.9rem;
    }

    .filter-group input::placeholder {
        color: var(--futuristic-text-muted);
    }

    .filter-group input:focus,
    .filter-group select:focus {
        outline: none;
        border-color: var(--futuristic-accent);
        box-shadow: 0 0 0 3px rgba(0, 174, 255, 0.1);
    }

    .filter-actions {
        display: flex;
        gap: 10px;
        justify-content: flex-end;
    }

    .btn-filter {
        background-color: var(--futuristic-accent);
        color: white;
        border: none;
        padding: 8px 16px;
        border-radius: 4px;
        cursor: pointer;
        font-size: 0.9rem;
        font-weight: 500;
        transition: background-color 0.2s;
    }

    .btn-filter:hover {
        background-color: var(--futuristic-accent-hover);
    }

    .btn-filter-reset {
        background-color: transparent;
        color: var(--futuristic-text-muted);
        border: 1px solid var(--futuristic-border);
        padding: 8px 16px;
        border-radius: 4px;
        cursor: pointer;
        font-size: 0.9rem;
        font-weight: 500;
        transition: all 0.2s;
    }

    .btn-filter-reset:hover {
        background-color: rgba(255, 255, 255, 0.05);
        color: var(--futuristic-text);
    }

    .info-registros {
        display: flex;
        justify-content: space-between;
        align-items: center;
        margin-bottom: 15px;
        padding: 10px 0;
        border-bottom: 1px solid var(--futuristic-border);
    }

    .info-registros span {
        font-size: 0.9rem;
        color: var(--futuristic-text-muted);
    }

    .tabs-container {
        margin-bottom: 20px;
    }

    .nav-tabs {
        border-bottom: 1px solid var(--futuristic-border);
        display: flex;
        gap: 0;
    }

    .nav-tabs .nav-link {
        color: var(--futuristic-text-muted);
        border: none;
        border-bottom: 2px solid transparent;
        padding: 12px 20px;
        cursor: pointer;
        transition: all 0.2s;
        background: none;
    }

    .nav-tabs .nav-link:hover {
        color: var(--futuristic-accent);
    }

    .nav-tabs .nav-link.active {
        color: var(--futuristic-accent);
        border-bottom-color: var(--futuristic-accent);
        font-weight: 600;
    }

    .nav-tabs .nav-link:focus,
    .nav-tabs .nav-link:active {
        outline: none;
        box-shadow: none;
    }

    [data-theme="dark"] .nav-tabs .nav-link.active,
    [data-theme="dark"] .nav-tabs .nav-link:focus,
    [data-theme="dark"] .nav-tabs .nav-link:active {
        background-color: transparent !important;
    }

    [data-theme="light"] .nav-tabs .nav-link.active,
    [data-theme="light"] .nav-tabs .nav-link:focus,
    [data-theme="light"] .nav-tabs .nav-link:active {
        background-color: transparent !important;
    }

    .tab-content {
        display: none;
    }

    .tab-content.active {
        display: block;
    }

    .nota-input {
        width: 100%;
        min-width: 160px;
        background-color: rgba(255, 255, 255, 0.06) !important;
        border: 1px solid var(--futuristic-border) !important;
        color: var(--futuristic-text) !important;
    }

    .nota-input:focus {
        outline: none;
        border-color: var(--futuristic-accent) !important;
        box-shadow: 0 0 0 3px rgba(0, 174, 255, 0.12) !important;
    }

    [data-theme="light"] .nota-input {
        background-color: #ffffff !important;
        border-color: rgba(15, 23, 42, 0.12) !important;
        color: #0f172a !important;
    }

    .acoes-inline {
        display: inline-flex;
        align-items: center;
        justify-content: center;
        gap: 8px;
        flex-wrap: nowrap;
        width: 100%;
    }

    .acao-btn {
        width: 30px;
        height: 30px;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        border-radius: 6px;
        border: 1px solid rgba(0, 240, 255, 0.35);
        background-color: rgba(0, 240, 255, 0.08);
        color: #e5e7eb;
        padding: 0;
        cursor: pointer;
        transition: background-color 0.2s, border-color 0.2s, color 0.2s;
        box-shadow: none;
    }

    .acao-btn:hover,
    .acao-btn:focus {
        background-color: #00f0ff;
        border-color: #00f0ff;
        color: #1a1a2e;
        outline: none;
    }

    .acao-btn.acao-danger {
        border-color: rgba(239, 68, 68, 0.45);
        background-color: rgba(239, 68, 68, 0.12);
        color: rgba(254, 226, 226, 0.95);
    }

    .acao-btn.acao-danger:hover,
    .acao-btn.acao-danger:focus {
        background-color: rgba(239, 68, 68, 0.95);
        border-color: rgba(239, 68, 68, 0.95);
        color: #111827;
    }

    [data-theme="light"] .acao-btn {
        border-color: rgba(15, 23, 42, 0.12);
        background-color: #ffffff;
        color: #0f172a;
    }

    [data-theme="light"] .acao-btn:hover,
    [data-theme="light"] .acao-btn:focus {
        background-color: #0d6efd;
        border-color: #0d6efd;
        color: #ffffff;
    }

    [data-theme="light"] .acao-btn.acao-danger {
        border-color: rgba(239, 68, 68, 0.35);
        background-color: rgba(239, 68, 68, 0.08);
        color: rgba(185, 28, 28, 0.95);
    }

    [data-theme="light"] .acao-btn.acao-danger:hover,
    [data-theme="light"] .acao-btn.acao-danger:focus {
        background-color: rgba(239, 68, 68, 0.95);
        border-color: rgba(239, 68, 68, 0.95);
        color: #ffffff;
    }
</style>

<main class="container-fluid">
    <div id="main-content-wrapper">
        <h4 class="align-items-center d-flex justify-content-between mb-4 text-muted text-uppercase">
            Visualizar Rede Completa
        </h4>

        <!-- Seção de Filtros -->
        <div class="filter-section">
            <div class="filter-row">
                <div class="filter-group">
                    <label for="pesquisa">Pesquisa</label>
                    <input type="text" id="pesquisa" placeholder="Buscar por ID, Usuário, E-mail...">
                </div>
                <div class="filter-group">
                    <label for="status">Status</label>
                    <select id="status">
                        <option value="">Todos</option>
                        <option value="ativo">Ativo</option>
                        <option value="inativo">Inativo</option>
                        <option value="expirado">Expirado</option>
                        <option value="nunca_expira">Nunca Expira</option>
                    </select>
                </div>
            </div>
            <div class="filter-actions">
                <button class="btn-filter" onclick="aplicarFiltros()">Filtrar</button>
                <button class="btn-filter-reset" onclick="limparFiltros()">Limpar</button>
            </div>
        </div>

        <!-- Abas de Navegação -->
        <div class="tabs-container">
            <div class="nav-tabs">
                <button class="nav-link active">
                    <i class="fas fa-users me-2"></i>Clientes
                </button>
            </div>
        </div>

        <!-- Aba de Clientes -->
        <div id="clientes" class="tab-content active">
            <div class="info-registros">
                <span>Mostrando <strong id="registros-inicio-clientes">0</strong> a <strong id="registros-fim-clientes">0</strong> de <strong id="registros-total-clientes">0</strong> registros</span>
            </div>
            
            <table id="data_table_clientes" class="display overflow-auto table" style="width: 100%;">
                <thead class="table-dark">
                    <tr>
                        <th style="min-width: 50px;">Id</th>
                        <th>Criado por</th>
                        <th>Usuário</th>
                        <th>E-Mail</th>
                        <th>Adicionado</th>
                        <th>Vencimento</th>
                        <th style="min-width: 220px;">Observação</th>
                        <th>Conexões</th>
                        <th>Status</th>
                        <?php if ($is_admin_visualizar_rede) { ?>
                            <th style="min-width: 150px;">Ações</th>
                        <?php } ?>
                    </tr>
                </thead>
                <tbody>
                </tbody>
            </table>
        </div>
    </div>
</main>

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
let tabelaClientes = null;
let filtrosAtivos = {
    pesquisa: '',
    status: ''
};

const IS_ADMIN_VISUALIZAR_REDE = <?php echo $is_admin_visualizar_rede ? 'true' : 'false'; ?>;

$(document).ready(function() {
    $.fn.dataTable.ext.errMode = 'none';
    
    // Inicializar DataTable de Clientes
    tabelaClientes = $('#data_table_clientes').DataTable({
        ajax: {
            url: './api/visualizar_rede.php?listar_clientes&v=<?php echo time(); ?>',
            type: 'POST',
            data: function(d) {
                d.pesquisa = filtrosAtivos.pesquisa;
                d.status = filtrosAtivos.status;
            },
            dataSrc: function(json) {
                if (json.recordsFiltered > 0) {
                    const inicio = json.start + 1;
                    const fim = Math.min(json.start + json.length, json.recordsTotal);
                    document.getElementById('registros-inicio-clientes').textContent = inicio;
                    document.getElementById('registros-fim-clientes').textContent = fim;
                } else {
                    document.getElementById('registros-inicio-clientes').textContent = '0';
                    document.getElementById('registros-fim-clientes').textContent = '0';
                }
                document.getElementById('registros-total-clientes').textContent = json.recordsTotal;
                return json.data || [];
            }
        },
        processing: false,
        serverSide: true,
        searching: false,
        language: {
            url: './js/datatables/pt_br.json'
        },
        layout: {
            topStart: null,
            topEnd: null,
            bottom: 'paging',
            bottomStart: "info",
            bottomEnd: null
        },
        columnDefs: [
            { targets: "_all", defaultContent: "" }
        ],
        columns: (function() {
            const cols = [
            { data: "id", className: "text-center" },
            { data: "revendedor", className: "text-center" },
            { data: "usuario", className: "text-center" },
            { data: "email", className: "text-center" },
            { data: "criado_em", className: "text-center" },
            { data: "vencimento", className: "text-center" },
            { data: "notas", className: "text-center", orderable: false },
            { data: "conexoes_formatada", className: "text-center" },
            { data: "status", className: "text-center" }
            ];
            if (IS_ADMIN_VISUALIZAR_REDE) {
                cols.push({
                    data: null,
                    className: "text-center",
                    orderable: false,
                    render: function(data, type, row) {
                        const id = row && row.id ? row.id : '';
                        const usuario = row && row.usuario ? String(row.usuario) : '';
                        const usuarioJs = usuario.replace(/'/g, "\\'");
                        return (
                            '<div class="acoes-inline">'
                            + '<button type="button" class="acao-btn" title="Ver" onclick=\'modal_master("api/clientes.php", "info_cliente", "' + id + '")\'><i class="fa-solid fa-eye"></i></button>'
                            + '<button type="button" class="acao-btn" title="Editar" onclick=\'modal_master("api/clientes.php", "edite_cliente", "' + id + '")\'><i class="fa fa-edit"></i></button>'
                            + '<button type="button" class="acao-btn" title="Renovar" onclick=\'modal_master("api/clientes.php", "renovar_cliente", "' + id + '", "usuario", "' + usuarioJs + '")\'><i class="fas fa-retweet"></i></button>'
                            + '<button type="button" class="acao-btn" title="Ativar/Desativar" onclick=\'modal_master("api/clientes.php", "ativar_desativar_cliente", "' + id + '", "usuario", "' + usuarioJs + '")\'><i class="fas fa-toggle-on"></i></button>'
                            + '<button type="button" class="acao-btn acao-danger" title="Apagar" onclick=\'modal_master("api/clientes.php", "delete_cliente", "' + id + '", "usuario", "' + usuarioJs + '")\'><i class="far fa-trash-alt"></i></button>'
                            + '</div>'
                        );
                    }
                });
            }
            return cols;
        })(),
        order: [[0, 'asc']]
    });

    var debounceTimerPesquisa = null;
    var pesquisaEl = document.getElementById('pesquisa');
    if (pesquisaEl) {
        pesquisaEl.addEventListener('input', function() {
            if (debounceTimerPesquisa) {
                clearTimeout(debounceTimerPesquisa);
            }
            debounceTimerPesquisa = setTimeout(function() {
                aplicarFiltros();
            }, 300);
        });
        pesquisaEl.addEventListener('keypress', function(e) {
            if (e.key === 'Enter') {
                if (debounceTimerPesquisa) {
                    clearTimeout(debounceTimerPesquisa);
                }
                aplicarFiltros();
            }
        });
    }

    var statusEl = document.getElementById('status');
    if (statusEl) {
        statusEl.addEventListener('change', function() {
            aplicarFiltros();
        });
    }

    var notaTimers = {};
    $(document).on('input', '.nota-input', function() {
        var el = this;
        var clienteId = el.getAttribute('data-cliente-id');
        if (!clienteId) return;
        if (notaTimers[clienteId]) {
            clearTimeout(notaTimers[clienteId]);
        }
        notaTimers[clienteId] = setTimeout(function() {
            $.ajax({
                url: './api/visualizar_rede.php?salvar_nota',
                type: 'POST',
                dataType: 'json',
                data: {
                    cliente_id: clienteId,
                    nota: el.value
                }
            });
        }, 500);
    });

});

function aplicarFiltros() {
    filtrosAtivos.pesquisa = document.getElementById('pesquisa').value;
    filtrosAtivos.status = document.getElementById('status').value;
    
    if (tabelaClientes) {
        tabelaClientes.ajax.reload();
    }
}

function limparFiltros() {
    document.getElementById('pesquisa').value = '';
    document.getElementById('status').value = '';
    
    filtrosAtivos = {
        pesquisa: '',
        status: ''
    };
    
    if (tabelaClientes) {
        tabelaClientes.ajax.reload();
    }
}
</script>
