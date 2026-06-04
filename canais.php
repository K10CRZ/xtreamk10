<?php
session_start();
if (isset($_SESSION['nivel_admin']) && $_SESSION['nivel_admin'] == 0) {
    header("Location: ./clientes.php");
    exit();
}
require_once("menu.php");
?>
<style>
        :root {
            --primary-color: #6366f1;
            --primary-hover: #4f46e5;
            --success-color: #10b981;
            --success-hover: #059669;
            --danger-color: #ef4444;
            --danger-hover: #dc2626;
            --warning-color: #f59e0b;
            --warning-hover: #d97706;
            --info-color: #06b6d4;
            --info-hover: #0891b2;

            /* Tema claro (padrão) */
            --bg-primary: #f0f2f5;
            --bg-secondary: #ffffff;
            --bg-tertiary: #f8fafc;
            --bg-card: #ffffff;
            --bg-hover: #f1f5f9;

            --text-primary: #0f172a;
            --text-secondary: #334155;
            --text-muted: #64748b;

            --border-color: #e2e8f0;
            --border-hover: #cbd5e1;
            
            --shadow-sm: 0 1px 2px 0 rgb(0 0 0 / 0.05);
            --shadow-md: 0 4px 6px -1px rgb(0 0 0 / 0.1), 0 2px 4px -2px rgb(0 0 0 / 0.1);
            --shadow-lg: 0 10px 15px -3px rgb(0 0 0 / 0.1), 0 4px 6px -4px rgb(0 0 0 / 0.1);
            --shadow-xl: 0 20px 25px -5px rgb(0 0 0 / 0.1), 0 8px 10px -6px rgb(0 0 0 / 0.1);
        }

        [data-theme="dark"] {
            --bg-primary: #0f172a;
            --bg-secondary: #1e293b;
            --bg-tertiary: #334155;
            --bg-card: #1e293b;
            --bg-hover: #475569;

            --text-primary: #f8fafc;
            --text-secondary: #cbd5e1;
            --text-muted: #94a3b8;

            --border-color: #334155;
            --border-hover: #475569;
        }

        /* Base styles */
        * {
            box-sizing: border-box;
        }

        body {
            background-color: var(--bg-primary);
            color: var(--text-primary);
            font-family: 'Inter', -apple-system, BlinkMacSystemFont, sans-serif;
            line-height: 1.6;
            margin: 0;
            padding: 0;
            min-height: 100vh;
        }

        /* Main container */
        main {
            padding: 1.5rem;
            max-width: 100%;
            margin-top: 3rem;
        }

        .content-container {
            background-color: var(--bg-card);
            border-radius: 12px;
            box-shadow: var(--shadow-xl);
            border: 1px solid var(--border-color);
            padding: 2rem;
            margin: 0 auto;
        }

        /* Header section */
        .page-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 2rem;
            padding-bottom: 1rem;
            border-bottom: 1px solid var(--border-color);
        }

        .page-title {
            font-size: 1.875rem;
            font-weight: 700;
            color: var(--text-primary);
            margin: 0;
            letter-spacing: -0.025em;
        }

        .page-subtitle {
            font-size: 0.875rem;
            color: var(--text-muted);
            margin-top: 0.25rem;
        }

        /* Add button */
        .btn-add {
            background-color: var(--success-color);
            color: white;
            border: none;
            border-radius: 8px;
            padding: 0.75rem 1.5rem;
            font-weight: 500;
            font-size: 0.875rem;
            display: flex;
            align-items: center;
            gap: 0.5rem;
            transition: all 0.2s ease-in-out;
            box-shadow: var(--shadow-sm);
        }

        .btn-add:hover {
            background-color: var(--success-hover);
            transform: translateY(-1px);
            box-shadow: var(--shadow-md);
            color: white;
        }

        .btn-add:active {
            transform: translateY(0);
        }

        /* Table container */
        .table-container {
            background-color: var(--bg-secondary);
            border-radius: 8px;
            overflow: hidden;
            border: 1px solid var(--border-color);
        }

        /* Table styles */
        #data_table {
            width: 100%;
            margin: 0;
            background-color: transparent;
            border-collapse: separate;
            border-spacing: 0;
        }

        #data_table thead {
            background-color: var(--bg-tertiary);
        }

        #data_table thead th {
            padding: 1rem;
            font-weight: 600;
            font-size: 0.75rem;
            text-transform: uppercase;
            letter-spacing: 0.05em;
            color: var(--text-secondary);
            border-bottom: 1px solid var(--border-color);
            border-right: 1px solid var(--border-color);
            white-space: nowrap;
        }

        #data_table thead th:last-child {
            border-right: none;
        }

        #data_table tbody td {
            padding: 1rem;
            border-bottom: 1px solid var(--border-color);
            border-right: 1px solid var(--border-color);
            color: var(--text-primary);
            vertical-align: middle;
        }

        #data_table tbody td:last-child {
            border-right: none;
        }

        #data_table tbody tr {
            transition: background-color 0.15s ease-in-out;
        }

        #data_table tbody tr:hover {
            background-color: var(--bg-hover);
        }

        #data_table tbody tr:last-child td {
            border-bottom: none;
        }

        /* Action buttons */
        .action-buttons {
            display: flex;
            gap: 0.5rem;
        }

        .btn-action {
            padding: 0.5rem;
            border-radius: 6px;
            border: none;
            font-size: 0.875rem;
            cursor: pointer;
            transition: all 0.2s ease-in-out;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            min-width: 36px;
            height: 36px;
        }

        .btn-edit {
            background-color: var(--primary-color);
            color: white;
        }

        .btn-edit:hover {
            background-color: var(--primary-hover);
            transform: translateY(-1px);
        }

        .btn-delete {
            background-color: var(--danger-color);
            color: white;
        }

        .btn-delete:hover {
            background-color: var(--danger-hover);
            transform: translateY(-1px);
        }

        /* Badge styles */
        .badge {
            font-size: 0.75rem;
            font-weight: 500;
            padding: 0.25rem 0.75rem;
            border-radius: 9999px;
            text-transform: uppercase;
            letter-spacing: 0.025em;
        }

        .badge-success {
            background-color: rgba(16, 185, 129, 0.1);
            color: var(--success-color);
            border: 1px solid rgba(16, 185, 129, 0.2);
        }

        .badge-warning {
            background-color: rgba(245, 158, 11, 0.1);
            color: var(--warning-color);
            border: 1px solid rgba(245, 158, 11, 0.2);
        }

        .badge-live {
            background-color: rgba(6, 182, 212, 0.1);
            color: var(--info-color);
            border: 1px solid rgba(6, 182, 212, 0.2);
        }

        .badge-hd {
            background-color: rgba(6, 182, 212, 0.1);
            color: var(--info-color);
            border: 1px solid rgba(6, 182, 212, 0.2);
        }

        .badge-4k {
            background-color: rgba(99, 102, 241, 0.1);
            color: var(--primary-color);
            border: 1px solid rgba(99, 102, 241, 0.2);
        }

        .badge-adult {
            background-color: rgba(239, 68, 68, 0.1);
            color: var(--danger-color);
            border: 1px solid rgba(239, 68, 68, 0.2);
        }

        .badge-normal {
            background-color: rgba(148, 163, 184, 0.1);
            color: var(--text-muted);
            border: 1px solid rgba(148, 163, 184, 0.2);
        }

        /* Channel icon */
        .channel-icon {
            width: 48px;
            height: 48px;
            border-radius: 8px;
            object-fit: cover;
            border: 1px solid var(--border-color);
        }

        /* Modal styles corrigidas */
        .modal-content {
            background-color: #2c3e50 !important;
            border: 1px solid #34495e !important;
            border-radius: 12px;
            box-shadow: var(--shadow-xl);
            color: #ffffff !important;
        }

        .modal-header {
            background-color: #1abc9c !important;
            border-bottom: 1px solid #16a085 !important;
            border-radius: 12px 12px 0 0;
            padding: 1.5rem;
            color: #ffffff !important;
        }

        .modal-title {
            color: #ffffff !important;
            font-weight: 600;
            font-size: 1.125rem;
            margin: 0;
        }

        .modal-body {
            background-color: #34495e !important;
            padding: 1.5rem;
            color: #ffffff !important;
        }

        .modal-footer {
            background-color: #2c3e50 !important;
            border-top: 1px solid #34495e !important;
            border-radius: 0 0 12px 12px;
            padding: 1.5rem;
        }

        /* Estilos dos campos de formulário no modal */
        .modal-body .form-label {
            color: #ffffff !important;
            font-weight: 500;
            margin-bottom: 0.5rem;
        }

        .modal-body .form-control,
        .modal-body .form-select {
            background-color: #4a5f7a !important;
            border: 1px solid #5a6c7d !important;
            border-radius: 6px;
            color: #ffffff !important;
            padding: 0.75rem;
            transition: all 0.2s ease-in-out;
        }

        .modal-body .form-control:focus,
        .modal-body .form-select:focus {
            outline: none;
            border-color: #1abc9c !important;
            box-shadow: 0 0 0 3px rgba(26, 188, 156, 0.2) !important;
            background-color: #4a5f7a !important;
        }

        .modal-body .form-control::placeholder {
            color: #bdc3c7 !important;
        }

        /* Botões do modal */
        .modal-footer .btn {
            padding: 0.75rem 1.5rem;
            border-radius: 6px;
            font-weight: 500;
            transition: all 0.2s ease-in-out;
        }

        .modal-footer .btn-primary {
            background-color: #1abc9c !important;
            border-color: #1abc9c !important;
            color: #ffffff !important;
        }

        .modal-footer .btn-primary:hover {
            background-color: #16a085 !important;
            border-color: #16a085 !important;
        }

        .modal-footer .btn-secondary {
            background-color: #e74c3c !important;
            border-color: #e74c3c !important;
            color: #ffffff !important;
        }

        .modal-footer .btn-secondary:hover {
            background-color: #c0392b !important;
            border-color: #c0392b !important;
        }

        /* Botão de fechar */
        .btn-close {
            background: none !important;
            border: none !important;
            color: #ffffff !important;
            font-size: 1.25rem;
            cursor: pointer;
            transition: color 0.2s ease-in-out;
            opacity: 1 !important;
        }

        .btn-close:hover {
            color: #f8f9fa !important;
            transform: scale(1.1);
        }

        /* Textareas específicos */
        .modal-body textarea.form-control {
            background-color: #4a5f7a !important;
            border: 1px solid #5a6c7d !important;
            color: #ffffff !important;
            min-height: 120px;
            resize: vertical;
        }

        /* Select específicos */
        .modal-body select.form-select option {
            background-color: #4a5f7a !important;
            color: #ffffff !important;
        }

        /* Input de data */
        .modal-body input[type="date"].form-control {
            background-color: #4a5f7a !important;
            border: 1px solid #5a6c7d !important;
            color: #ffffff !important;
        }

        .modal-body input[type="date"].form-control::-webkit-calendar-picker-indicator {
            filter: invert(1);
        }

        /* Input de número */
        .modal-body input[type="number"].form-control {
            background-color: #4a5f7a !important;
            border: 1px solid #5a6c7d !important;
            color: #ffffff !important;
        }

        /* Grupos de input */
        .modal-body .input-group .form-control {
            background-color: #4a5f7a !important;
            border: 1px solid #5a6c7d !important;
            color: #ffffff !important;
        }

        .modal-body .input-group-text {
            background-color: #5a6c7d !important;
            border: 1px solid #5a6c7d !important;
            color: #ffffff !important;
        }

        /* DataTables custom styling */
        .dataTables_wrapper {
            font-family: 'Inter', sans-serif;
        }

        .dataTables_wrapper .dataTables_length,
        .dataTables_wrapper .dataTables_filter,
        .dataTables_wrapper .dataTables_info,
        .dataTables_wrapper .dataTables_paginate {
            color: var(--text-secondary);
            margin-bottom: 1rem;
        }

        .user-agent-bar {
            background-color: var(--bg-tertiary);
            padding: 10px;
            border-radius: 8px;
            margin-bottom: 15px;
            border: 1px solid var(--border-color);
        }

        [data-theme="dark"] .user-agent-bar {
            background-color: var(--bg-secondary);
            border-color: var(--border-color);
        }

        .user-agent-bar,
        .user-agent-bar .form-label {
            color: var(--text-primary);
        }

        .dataTables_wrapper .dataTables_filter input {
            background-color: var(--bg-tertiary);
            border: 1px solid var(--border-color);
            border-radius: 6px;
            color: var(--text-primary);
            padding: 0.5rem 0.75rem;
            margin-left: 0.5rem;
        }

        .dataTables_wrapper .dataTables_filter input:focus {
            outline: none;
            border-color: var(--primary-color);
            box-shadow: 0 0 0 3px rgba(99, 102, 241, 0.1);
        }

        .dataTables_wrapper .dataTables_length select {
            background-color: var(--bg-tertiary);
            border: 1px solid var(--border-color);
            border-radius: 6px;
            color: var(--text-primary);
            padding: 0.5rem;
            margin: 0 0.5rem;
        }

        .dataTables_wrapper .dataTables_paginate .paginate_button {
            background-color: var(--bg-tertiary);
            border: 1px solid var(--border-color);
            color: var(--text-secondary);
            padding: 0.5rem 0.75rem;
            margin: 0 0.125rem;
            border-radius: 6px;
            transition: all 0.2s ease-in-out;
        }

        .dataTables_wrapper .dataTables_paginate .paginate_button:hover {
            background-color: var(--bg-hover);
            color: var(--text-primary);
            border-color: var(--border-hover);
        }

        .dataTables_wrapper .dataTables_paginate .paginate_button.current {
            background-color: var(--primary-color);
            color: white;
            border-color: var(--primary-color);
        }

        .dataTables_wrapper .dataTables_paginate .paginate_button.disabled {
            opacity: 0.5;
            cursor: not-allowed;
        }

        .dt-paging {
            display: flex;
            justify-content: center;
            margin-top: 0.75rem;
        }

        .dt-paging .dt-paging-button {
            background-color: var(--bg-tertiary) !important;
            border: 1px solid var(--border-color) !important;
            color: var(--text-secondary) !important;
            padding: 0.5rem 0.75rem !important;
            margin: 0 0.125rem !important;
            border-radius: 6px !important;
            transition: all 0.2s ease-in-out;
        }

        .dt-paging .dt-paging-button:hover {
            background-color: var(--bg-hover) !important;
            color: var(--text-primary) !important;
            border-color: var(--border-hover) !important;
        }

        .dt-paging .dt-paging-button.current {
            background-color: var(--primary-color) !important;
            color: #ffffff !important;
            border-color: var(--primary-color) !important;
        }

        .dt-paging .dt-paging-button.disabled {
            opacity: 0.5;
            cursor: not-allowed;
        }

        [data-theme="dark"] .dataTables_wrapper .dataTables_paginate button,
        [data-theme="dark"] .dt-paging-button {
            color: #ffffff !important;
        }

        [data-theme="dark"] .dt-paging .dt-paging-button *,
        [data-theme="dark"] .dt-paging .dt-paging-button.disabled * {
            color: #ffffff !important;
            opacity: 1 !important;
        }

        [data-theme="dark"] .dt-paging .dt-paging-button:disabled,
        [data-theme="dark"] .dt-paging .dt-paging-button[disabled],
        [data-theme="dark"] .dataTables_wrapper .dataTables_paginate button:disabled,
        [data-theme="dark"] .dataTables_wrapper .dataTables_paginate button[disabled] {
            color: #ffffff !important;
            opacity: 1 !important;
            -webkit-text-fill-color: #ffffff !important;
        }

        [data-theme="dark"] .dt-paging,
        [data-theme="dark"] .dataTables_wrapper .dataTables_paginate {
            color: #ffffff !important;
            opacity: 1 !important;
        }

        [data-theme="dark"] .dt-paging button.dt-paging-button,
        [data-theme="dark"] .dt-paging button.dt-paging-button:disabled,
        [data-theme="dark"] .dt-paging button.dt-paging-button[disabled] {
            color: #ffffff !important;
            opacity: 1 !important;
            -webkit-text-fill-color: #ffffff !important;
            filter: none !important;
        }

        /* Responsive design */
        @media (max-width: 768px) {
            main {
                padding: 1rem;
                margin-top: 1.5rem;
                margin-top: 3rem;
            }

            .content-container {
                padding: 1rem;
                border-radius: 8px;
            }

            .page-header {
                flex-direction: column;
                gap: 1rem;
                align-items: stretch;
            }

            .page-title {
                font-size: 1.5rem;
                text-align: center;
            }

            .btn-add {
                justify-content: center;
            }

            #data_table thead th,
            #data_table tbody td {
                padding: 0.75rem 0.5rem;
                font-size: 0.875rem;
            }

            .action-buttons {
                flex-direction: column;
                gap: 0.25rem;
            }

            .btn-action {
                min-width: 32px;
                height: 32px;
                font-size: 0.75rem;
            }
        }

        /* Loading states */
        .loading {
            opacity: 0.6;
            pointer-events: none;
        }

        .spinner {
            display: inline-block;
            width: 1rem;
            height: 1rem;
            border: 2px solid transparent;
            border-top: 2px solid currentColor;
            border-radius: 50%;
            animation: spin 1s linear infinite;
        }

        @keyframes spin {
            to {
                transform: rotate(360deg);
            }
        }
    </style>

<main class="container-fluid">
    <div class="content-container">
        <div class="page-header">
            <div>
                <h1 class="page-title">Canais</h1>
                <p class="page-subtitle">Gerencie todos os canais do sistema</p>
            </div>
            <div class="d-flex align-items-center gap-2 user-agent-bar">
                <div style="display: flex; align-items: center; gap: 10px;">
                    <div style="font-weight: bold; white-space: nowrap;">User-Agent Global:</div>
                    <div class="d-flex align-items-center gap-2" style="flex: 1;">
                        <input type="text" id="globalUserAgent" class="form-control form-control-sm" placeholder="User-Agent para todos os canais" style="flex: 3;">
                        <button type="button" class="btn btn-sm btn-primary" onclick="aplicarUserAgentATodos()" style="flex: 1; white-space: nowrap;">Aplicar a Todos</button>
                        <button type="button" class="btn btn-sm btn-danger" onclick="limparUserAgentDeTodos()" style="flex: 1; white-space: nowrap;">
                            <i class="fas fa-trash-alt"></i> Remover Todos
                        </button>
                    </div>
                </div>
                <button type="button" class="btn-add" onclick='modal_master("api/canais.php", "adicionar_canal", "add")'>
                    <i class="fas fa-plus"></i>
                    Adicionar Canal
                </button>
            </div>
        </div>

        <div class="table-container">
            <table id="data_table" class="display" style="width: 100%;">
                <thead>
                    <tr>
                        <th style="min-width: 75px;">#</th>
                        <th>Nome</th>
                        <th>Icon</th>
                        <th>Categoria</th>
                        <th>Tipo</th>
                        <th style="font-size: small;">Adulto</th>
                        <th style="min-width: 120px;">Ações</th>
                    </tr>
                </thead>
            </table>
        </div>
    </div>
</main>

<script src="https://code.jquery.com/jquery-3.7.1.min.js"></script>
<script src="//cdn.datatables.net/2.0.7/js/dataTables.js"></script>

<script src="./js/sweetalert2.js"></script>
<script src="./js/datatablecanais.js?sfd"></script>
<script src="./js/custom.js"></script>
<script>
function limparUserAgentDeTodos() {
    Swal.fire({
        title: 'Tem certeza?',
        text: 'Isso irá remover o User-Agent de TODOS os canais do sistema. Deseja continuar?',
        icon: 'warning',
        showCancelButton: true,
        confirmButtonText: 'Sim, remover',
        cancelButtonText: 'Cancelar',
        confirmButtonColor: '#d33',
        cancelButtonColor: '#3085d6'
    }).then((result) => {
        if (result.isConfirmed) {
            Swal.fire({
                title: 'Removendo...',
                text: 'Aguarde enquanto removemos os User-Agents.',
                allowOutsideClick: false,
                didOpen: () => { Swal.showLoading(); }
            });

            $.ajax({
                url: 'api/canais.php',
                type: 'POST',
                data: {
                    acao: 'limpar_todos_user_agent'
                },
                dataType: 'json',
                success: function(response) {
                    if (response.success) {
                        Swal.fire({
                            title: 'Sucesso!',
                            text: response.message || 'User-Agent removido com sucesso de todos os canais!',
                            icon: 'success',
                            confirmButtonText: 'OK'
                        }).then(() => {
                            $('#data_table').DataTable().ajax.reload();
                        });
                    } else {
                        Swal.fire({
                            title: 'Erro!',
                            text: response.message || 'Ocorreu um erro ao remover os User-Agents.',
                            icon: 'error',
                            confirmButtonText: 'OK'
                        });
                    }
                },
                error: function() {
                    Swal.fire({
                        title: 'Erro!',
                        text: 'Erro ao se comunicar com o servidor.',
                        icon: 'error',
                        confirmButtonText: 'OK'
                    });
                }
            });
        }
    });
}

function aplicarUserAgentATodos() {
    const userAgent = $('#globalUserAgent').val().trim();
    
    if (!userAgent) {
        Swal.fire({
            title: 'Atenção!',
            text: 'Por favor, insira um User-Agent válido.',
            icon: 'warning',
            confirmButtonText: 'OK'
        });
        return;
    }

    Swal.fire({
        title: 'Aplicar User-Agent a todos os canais?',
        text: 'Isso irá atualizar o User-Agent de TODOS os canais do sistema. Deseja continuar?',
        icon: 'question',
        showCancelButton: true,
        confirmButtonText: 'Sim, aplicar',
        cancelButtonText: 'Cancelar',
        confirmButtonColor: '#3085d6',
        cancelButtonColor: '#d33'
    }).then((result) => {
        if (result.isConfirmed) {
            // Mostrar loading
            Swal.fire({
                title: 'Atualizando...',
                text: 'Aguarde enquanto atualizamos os canais.',
                allowOutsideClick: false,
                didOpen: () => {
                    Swal.showLoading();
                }
            });

            // Enviar requisição para atualizar todos os canais
            $.ajax({
                url: 'api/canais.php',
                type: 'POST',
                data: {
                    acao: 'atualizar_todos_user_agent',
                    user_agent: userAgent
                },
                dataType: 'json',
                success: function(response) {
                    if (response.success) {
                        Swal.fire({
                            title: 'Sucesso!',
                            text: response.message || 'User-Agent atualizado com sucesso em todos os canais!',
                            icon: 'success',
                            confirmButtonText: 'OK'
                        }).then(() => {
                            // Recarregar a tabela
                            $('#data_table').DataTable().ajax.reload();
                        });
                    } else {
                        Swal.fire({
                            title: 'Erro!',
                            text: response.message || 'Ocorreu um erro ao atualizar os canais.',
                            icon: 'error',
                            confirmButtonText: 'OK'
                        });
                    }
                },
                error: function() {
                    Swal.fire({
                        title: 'Erro!',
                        text: 'Erro ao se comunicar com o servidor.',
                        icon: 'error',
                        confirmButtonText: 'OK'
                    });
                }
            });
        }
    });
}
</script>

<div class="modal fade" id="modal_master" tabindex="-1" aria-labelledby="modal_master" aria-hidden="true">
    <div class="modal-dialog" role="document">
        <div class="modal-content">
            <div class="modal-header" id="modal_master-header">
                <h5 class="float-start modal-title" id="modal_master-titulo"></h5>
                <button type="button" class="fa btn text-white fa-close fs-6 float-end" data-bs-dismiss="modal" aria-label="Close">
                    <i class="fas fa-times"></i>
                </button>
            </div>
            <form id="modal_master_form" onsubmit="event.preventDefault();" autocomplete="off">
                <div id="modal_master-body" class="modal-body overflow-auto" style="max-height: 421px;"></div>
                <div id="modal_master-footer" class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancelar</button>
                    <button type="submit" class="btn btn-primary">Salvar</button>
                </div>
            </form>
        </div>
    </div>
</div>