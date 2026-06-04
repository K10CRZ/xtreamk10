<?php
session_start();
if (isset($_SESSION['nivel_admin']) && $_SESSION['nivel_admin'] == 0) {
    header("Location: ./clientes.php");
    exit();
}
require_once("menu.php");
?>
<link rel="stylesheet" href="//cdn.datatables.net/2.0.7/css/dataTables.dataTables.min.css">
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
            --purple-color: #8b5cf6;
            --purple-hover: #7c3aed;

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

        #btn_puxar_tmdb_series,
        #btn_puxar_info_series,
        #btn_puxar_episodios_series {
            transition: all 0.2s ease-in-out;
            box-shadow: var(--shadow-sm);
        }

        #btn_puxar_tmdb_series:hover,
        #btn_puxar_info_series:hover,
        #btn_puxar_episodios_series:hover {
            transform: translateY(-1px);
            box-shadow: 0 0 18px rgba(16, 185, 129, 0.45), var(--shadow-md);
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

        .badge-series {
            background-color: rgba(139, 92, 246, 0.1);
            color: var(--purple-color);
            border: 1px solid rgba(139, 92, 246, 0.2);
        }

        .badge-season {
            background-color: rgba(245, 158, 11, 0.1);
            color: var(--warning-color);
            border: 1px solid rgba(245, 158, 11, 0.2);
        }

        .badge-episode {
            background-color: rgba(6, 182, 212, 0.1);
            color: var(--info-color);
            border: 1px solid rgba(6, 182, 212, 0.2);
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

        /* Series icon - igual aos canais */
        .series-icon {
            width: 120px;
            height: 140px;
            border-radius: 8px;
            object-fit: cover;
            border: 1px solid var(--border-color);
        }

        /* Modal styles corrigidas */
        .modal-content {
            background-color: #2c3e50 !important; /* Azul escuro mais claro */
            border: 1px solid #34495e !important;
            border-radius: 12px;
            box-shadow: var(--shadow-xl);
            color: #ffffff !important; /* Texto branco */
        }

        .modal-header {
            background-color: #1abc9c !important; /* Azul claro como na imagem */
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
            background-color: #34495e !important; /* Cinza azulado */
            padding: 1.5rem;
            color: #ffffff !important;
            max-height: 421px;
            overflow-y: auto;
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
            background-color: #4a5f7a !important; /* Azul acinzentado mais claro */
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

        [data-theme="dark"] .dataTables_wrapper .dataTables_paginate .paginate_button,
        [data-theme="dark"] .dataTables_wrapper .dataTables_paginate .paginate_button:hover,
        [data-theme="dark"] .dataTables_wrapper .dataTables_paginate .paginate_button:focus {
            color: #ffffff !important;
        }

        [data-theme="dark"] .dataTables_wrapper .dataTables_paginate .paginate_button.disabled,
        [data-theme="dark"] .dataTables_wrapper .dataTables_paginate .paginate_button.disabled:hover,
        [data-theme="dark"] .dataTables_wrapper .dataTables_paginate .paginate_button.disabled:focus {
            color: #ffffff !important;
            opacity: 1 !important;
        }

        [data-theme="dark"] .dt-paging .dt-paging-button,
        [data-theme="dark"] .dt-paging .dt-paging-button:hover,
        [data-theme="dark"] .dt-paging .dt-paging-button:focus {
            color: #ffffff !important;
            opacity: 1 !important;
        }

        [data-theme="dark"] .dt-paging .dt-paging-button.disabled,
        [data-theme="dark"] .dt-paging .dt-paging-button.disabled:hover,
        [data-theme="dark"] .dt-paging .dt-paging-button.disabled:focus {
            color: #ffffff !important;
            opacity: 1 !important;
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

        /* Form styles for modal */
        .form-label {
            color: var(--text-secondary);
            font-weight: 500;
            margin-bottom: 0.5rem;
        }

        .form-control {
            background-color: var(--bg-tertiary);
            border: 1px solid var(--border-color);
            border-radius: 6px;
            color: var(--text-primary);
            padding: 0.75rem;
            transition: all 0.2s ease-in-out;
        }

        .form-control:focus {
            outline: none;
            border-color: var(--primary-color);
            box-shadow: 0 0 0 3px rgba(99, 102, 241, 0.1);
            background-color: var(--bg-secondary);
        }

        .form-select {
            background-color: var(--bg-tertiary);
            border: 1px solid var(--border-color);
            border-radius: 6px;
            color: var(--text-primary);
            padding: 0.75rem;
        }

        .form-select:focus {
            outline: none;
            border-color: var(--primary-color);
            box-shadow: 0 0 0 3px rgba(99, 102, 241, 0.1);
        }

        :root {
            --progress-overlay-bg: rgba(0,0,0,0.45);
            --progress-panel-bg: #ffffff;
            --progress-panel-border: rgba(15, 23, 42, 0.12);
            --progress-close: #0f172a;
            --progress-title: #0f172a;
            --progress-track-bg: rgba(15, 23, 42, 0.08);
            --progress-list-bg: rgba(15, 23, 42, 0.03);
            --progress-list-border: rgba(15, 23, 42, 0.12);
            --progress-list-text: #0f172a;
            --progress-info-text: #92400e;
            --progress-danger-bg: #dc2626;
            --progress-danger-text: #ffffff;
            --progress-bar-text: #052e16;
        }

        [data-theme="dark"] {
            --progress-overlay-bg: rgba(0,0,0,0.75);
            --progress-panel-bg: #111827;
            --progress-panel-border: rgba(148,163,184,0.25);
            --progress-close: #e5e7eb;
            --progress-title: #e5e7eb;
            --progress-track-bg: rgba(255,255,255,0.08);
            --progress-list-bg: rgba(0,0,0,0.25);
            --progress-list-border: rgba(148,163,184,0.25);
            --progress-list-text: #e5e7eb;
            --progress-info-text: #fbbf24;
            --progress-danger-bg: #dc2626;
            --progress-danger-text: #ffffff;
            --progress-bar-text: #052e16;
        }
    </style>

<main class="container-fluid">
    <div class="content-container">
        <div class="page-header">
            <div>
                <h1 class="page-title">Séries</h1>
                <p class="page-subtitle">Gerencie todas as séries do sistema</p>
            </div>
            <button id="btn_puxar_tmdb_series" type="button" onclick="buscarTMDBPeloNomeDaSerie()" class="btn btn-outline-success">Puxar TMDB</button>
            <button id="btn_puxar_info_series" type="button" onclick="atualizarDetalhesTMDB()" class="btn btn-outline-success">Puxar Info</button>
            <button id="btn_puxar_episodios_series" type="button" onclick="puxarEpisodiosTMDBGlobal()" class="btn btn-outline-success">Puxar Episódios</button>
            <button type="button" class="btn-add" onclick='modal_master("api/series.php", "adicionar_series", "add")'>
                <i class="fas fa-plus"></i>
                Adicionar Série
            </button>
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
                <tbody>
                    <!-- DataTable will populate this -->
                </tbody>
            </table>
        </div>
    </div>
</main>

<script src="https://code.jquery.com/jquery-3.7.1.min.js"></script>
<script src="//cdn.datatables.net/2.0.7/js/dataTables.js"></script>

<script src="./js/sweetalert2.js"></script>
<script src="./js/custom.js"></script>
<script src="./js/datatableseries.js?sfd"></script>

<!-- Modal Master -->
<div class="modal fade" id="modal_master" tabindex="-1" aria-labelledby="modal_master" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered modal-lg" role="document">
        <div class="modal-content">
            <div class="d-block modal-header" id="modal_master-header">
                <h5 class="float-start modal-title" id="modal_master-titulo"></h5>
                <button type="button" class="fa btn text-white fa-close fs-6 float-end" data-bs-dismiss="modal" aria-label="Close">
                    <i class="fas fa-times"></i>
                </button>
            </div>
            <form id="modal_master_form" onsubmit="event.preventDefault();" autocomplete="off">
                <div id="modal_master-body" class="modal-body overflow-auto" style="max-height: 60vh;"></div>
                <div id="modal_master-footer" class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancelar</button>
                    <button type="submit" class="btn btn-primary">Salvar</button>
                </div>
            </form>
        </div>
    </div>
</div>

<div id="modalProgresso"
     style="display: none; position: fixed; top: 0; left: 0; right: 0; bottom: 0;
     background: var(--progress-overlay-bg); z-index: 9999; justify-content: center; align-items: center;">

    <div style="background:var(--progress-panel-bg); padding:26px 20px 18px; border-radius:12px; width:520px; max-width:92%;
        box-shadow:0 8px 30px rgba(0,0,0,0.55); position:relative; font-family: Arial, sans-serif; border: 1px solid var(--progress-panel-border); text-align:center;">

        <button onclick="fecharModalProgresso()"
                style="position: absolute; top: 10px; right: 10px; background: transparent; border: none;
                font-size: 20px; cursor: pointer; color:var(--progress-close);">✖
        </button>

        <h3 style="margin: 0 0 20px; text-align: center; font-size: 20px; color: var(--progress-title); font-weight: 700;">
            Atualizando Series
        </h3>

        <div style="background: var(--progress-track-bg); border-radius: 6px; height: 25px; margin-bottom: 15px; overflow: hidden; box-shadow:inset 0 1px 3px rgba(0,0,0,0.25);">
            <div id="barraProgresso"
                 style="height: 100%; width: 0%; background: linear-gradient(to right, #28a745, #43d77d);
                 text-align: center; color: var(--progress-bar-text); line-height: 25px; font-weight: bold; transition: width 0.4s;">
                0 / 0
            </div>
        </div>

        <div id="progressoLista"
             style="max-height: 200px; overflow-y: auto; font-size: 14px; border: 1px solid var(--progress-list-border); padding: 10px;
             border-radius: 8px; background: var(--progress-list-bg); color: var(--progress-list-text); text-align:left;">
        </div>

        <button onclick="cancelModalProgresso()"
                style="margin-top: 20px; width: 100%; padding: 12px 16px; background: var(--progress-danger-bg); color: var(--progress-danger-text);
                border: none; border-radius: 8px; cursor: pointer; font-size: 15px; font-weight:700;">
            Cancelar Atualização
        </button>
    </div>
</div>


<div id="tmdbProgressModal"
     style="display:none; position:fixed; top:0; left:0; width:100vw; height:100vh; background-color:var(--progress-overlay-bg); z-index:9999;">
    <div style="position:absolute; top:50%; left:50%; transform:translate(-50%, -50%); background:var(--progress-panel-bg); padding:26px 20px 18px; border-radius:12px; box-shadow:0 8px 30px rgba(0,0,0,0.55); width:520px; max-width:92%; text-align:center; position:relative; border: 1px solid var(--progress-panel-border);">
        <button onclick="fecharTMDBModal()"
                style="position:absolute; top:10px; right:10px; background:transparent; border:none; font-size:18px; cursor:pointer; color:var(--progress-close);">
            ✖
        </button>
        <h3 id="tmdbStatus" style="margin: 0 0 14px; color: var(--progress-title); font-size: 22px; font-weight: 700;">Iniciando atualização...</h3>
        <div style="height:18px; background:var(--progress-track-bg); border-radius:6px; overflow:hidden; box-shadow:inset 0 1px 3px rgba(0,0,0,0.25);">
            <div id="tmdbProgressBar"
                 style="height:100%; width:0%; background:linear-gradient(to right, #0ea5e9, #38bdf8); transition:width 0.2s ease; text-align:center; line-height:18px; font-weight:700; color:#052e16; font-size:12px;">0%</div>
        </div>
        <div id="tmdbInfoText" style="margin-top:10px; color:var(--progress-info-text); font-size:14px;">Por favor, aguarde enquanto atualizamos as informações das séries.</div>
        <button onclick="fecharTMDBModal()"
                style="margin-top:16px; width:100%; background:var(--progress-danger-bg); color:var(--progress-danger-text); border:none; padding:12px 16px; border-radius:8px; cursor:pointer; font-weight: 700;">
            Cancelar
        </button>
    </div>
</div>


<script>

    function fecharModalProgresso() {
        document.getElementById('modalProgresso').style.display = 'none';
        cancelarAtualizacao = true;
    }

    function cancelModalProgresso() {
        document.getElementById('modalProgresso').style.display = 'none';
        cancelarAtualizacao = true;
    }


    let cancelarAtualizacao = false;

    function fecharTMDBModal() {
        document.getElementById('tmdbProgressModal').style.display = 'none';
        cancelarAtualizacao = true;
    }

   async function atualizarDetalhesTMDB() {
    cancelarAtualizacao = false;
    document.getElementById('tmdbProgressModal').style.display = 'block';
    document.getElementById('tmdbProgressBar').style.width = '0%';
    document.getElementById('tmdbProgressBar').innerText = '0%';
    document.getElementById('tmdbStatus').innerText = 'Atualizando 0 de 0';

    let series;
    try {
        const response = await fetch('api/tmdb_series.php?action=atualizar_infos&pendentes=1');
        if (!response.ok) throw new Error('Falha ao buscar séries');
        series = await response.json();
    } catch (e) {
        if (typeof Swal !== 'undefined') {
            Swal.fire({ title: 'Erro', text: 'Falha ao buscar lista de séries para atualizar.', icon: 'error' });
        }
        console.error(e);
        fecharTMDBModal();
        return;
    }

    if (!Array.isArray(series)) {
        const msg = (series && (series.msg || series.error)) ? (series.msg || series.error) : 'Resposta inválida do servidor.';
        if (typeof Swal !== 'undefined') {
            Swal.fire({ title: 'Erro', text: msg, icon: 'error' }).then(() => {
                if (series && series.url) window.location.href = series.url;
            });
        }
        console.error('Resposta inesperada:', series);
        fecharTMDBModal();
        return;
    }
    const total = series.length;
    let atual = 0;
    const blocoTamanho = 50;

    if (total === 0) {
        // Mesmo comportamento do "Puxar TMDB" quando não há nada:
        // mantém o modal aberto em 0 de 0.
        document.getElementById('tmdbProgressBar').style.width = '0%';
        document.getElementById('tmdbProgressBar').innerText = '0%';
        document.getElementById('tmdbStatus').innerText = 'Atualizando 0 de 0';
        return;
    }

    document.getElementById('tmdbStatus').innerText = `Atualizando 0 de ${total}`;

    async function processarBloco(inicio) {
        const fim = Math.min(inicio + blocoTamanho, total);
        const bloco = series.slice(inicio, fim);

        for (const serie of bloco) {
            if (cancelarAtualizacao) {
                document.getElementById('tmdbStatus').innerText = 'Atualização cancelada';
                return;
            }

            const tmdbId = serie.tmdb_id;
            const localId = serie.id;

            const data = await fetch(`api/tmdb_series.php?get_series=${tmdbId}`);
            const info = await data.json();

            await fetch('api/tmdb_series.php?action=salvar_detalhes', {
                method: 'POST',
                headers: {'Content-Type': 'application/x-www-form-urlencoded'},
                body: new URLSearchParams({
                    id: localId,
                    titulo: info.nome,
                    plot: info.plot,
                    cover: info.logo,
                    backdrop_path: info.backdrop_path,
                    release_date: info.releasedate,
                    rating: info.rating,
                    rating_5based: info.rating_5based,
                    year: info.year ? info.year : 'Livre',
                    cast: info.cast,
                    genre: info.genre,
                    director: info.director,
                    youtube_trailer: ''
                })
            });

            atual++;
            const percent = ((atual / total) * 100).toFixed(1);
            document.getElementById('tmdbStatus').innerText = `Atualizando ${atual} de ${total}`;
            document.getElementById('tmdbProgressBar').style.width = percent + '%';
            document.getElementById('tmdbProgressBar').innerText = `${percent}%`;
        }

        // Processar próximo bloco
        if (fim < total && !cancelarAtualizacao) {
            await new Promise(resolve => setTimeout(resolve, 200)); // pequena pausa entre blocos
            await processarBloco(fim);
        }
    }

    await processarBloco(0);

    if (!cancelarAtualizacao) {
        document.getElementById('tmdbStatus').innerText = `Finalizado: ${total} séries`;
        document.getElementById('tmdbProgressBar').style.width = '100%';
        document.getElementById('tmdbProgressBar').innerText = '100%';
        document.getElementById('tmdbInfoText').innerText = total > 0 ? 'Informações atualizadas.' : 'Nenhuma série pendente para atualizar.';
    }
}

    async function buscarTMDBPeloNomeDaSerie() {
        const modal = document.getElementById('modalProgresso');
        const barra = document.getElementById('barraProgresso');
        const lista = document.getElementById('progressoLista');

        modal.style.display = 'flex';
        lista.innerHTML = '';
        barra.style.width = '0%';
        barra.innerText = '0%';

        try {
            const res = await fetch('api/tmdb_series.php?action=listar');
            if (!res.ok) throw new Error('Falha ao buscar lista');
            const series = await res.json();

            if (!Array.isArray(series)) {
                const msg = (series && (series.msg || series.error)) ? (series.msg || series.error) : 'Resposta inválida do servidor.';
                barra.innerText = msg;
                if (typeof Swal !== 'undefined') {
                    Swal.fire({ title: 'Erro', text: msg, icon: 'error' }).then(() => {
                        if (series && series.url) window.location.href = series.url;
                    });
                }
                console.error('Resposta inesperada:', series);
                return;
            }

            const total = series.length;
            let atual = 0;

            for (const serie of series) {
                const linha = document.createElement('div');
                linha.textContent = `🔄 ${serie.name}`;
                lista.appendChild(linha);

                try {
                    const tmdb_id = await buscarTMDBId(serie.name);
                    if (tmdb_id) {
                        await fetch('api/tmdb_series.php?action=atualizar', {
                            method: 'POST',
                            headers: {'Content-Type': 'application/x-www-form-urlencoded'},
                            body: `id=${serie.id}&tmdb_id=${tmdb_id}`
                        });
                        linha.textContent = `✅ ${serie.name} → TMDB ID: ${tmdb_id}`;
                        linha.style.color = 'green';
                    } else {
                        linha.textContent = `❌ ${serie.name} não encontrado`;
                        linha.style.color = 'red';
                    }
                } catch (e) {
                    linha.textContent = `⚠️ Erro ao buscar ${serie.name}`;
                    linha.style.color = 'orange';
                }

                atual++;
                const perc = total ? ((atual / total) * 100).toFixed(1) : '0.0';
                barra.style.width = perc + '%';
                barra.innerText = `${perc}%`;
            }

            const final = document.createElement('div');
            final.innerHTML = `<strong>🎉 Processamento concluído: ${total} series</strong>`;
            lista.appendChild(final);
        } catch (erro) {
            lista.innerHTML = '<div style="color: red;">Erro ao buscar lista de series.</div>';
        }
    }

    async function puxarEpisodiosTMDBGlobal() {
        cancelarAtualizacao = false;
        document.getElementById('tmdbProgressModal').style.display = 'block';
        document.getElementById('tmdbProgressBar').style.width = '0%';
        document.getElementById('tmdbProgressBar').innerText = '0%';
        document.getElementById('tmdbStatus').innerText = 'Preparando...';
        document.getElementById('tmdbInfoText').innerText = 'Sincronizando episódios (TMDB → Banco).';

        let series;
        try {
            const response = await fetch('api/tmdb_series.php?action=series_pendentes_episodios');
            if (!response.ok) throw new Error('Falha ao buscar séries');
            series = await response.json();
        } catch (e) {
            if (typeof Swal !== 'undefined') {
                Swal.fire({ title: 'Erro', text: 'Falha ao buscar lista de séries para sincronizar episódios.', icon: 'error' });
            }
            console.error(e);
            fecharTMDBModal();
            return;
        }

        if (!Array.isArray(series)) {
            const msg = (series && (series.msg || series.error)) ? (series.msg || series.error) : 'Resposta inválida do servidor.';
            if (typeof Swal !== 'undefined') {
                Swal.fire({ title: 'Erro', text: msg, icon: 'error' }).then(() => {
                    if (series && series.url) window.location.href = series.url;
                });
            }
            console.error('Resposta inesperada:', series);
            fecharTMDBModal();
            return;
        }

        const total = series.length;
        let atual = 0;
        document.getElementById('tmdbStatus').innerText = `Sincronizando 0 de ${total}`;

        for (const serie of series) {
            if (cancelarAtualizacao) {
                document.getElementById('tmdbStatus').innerText = 'Sincronização cancelada';
                return;
            }

            const localId = serie.id;

            try {
                await fetch('api/tmdb_series.php?action=sincronizar_serie_episodios', {
                    method: 'POST',
                    headers: {'Content-Type': 'application/x-www-form-urlencoded'},
                    body: new URLSearchParams({ series_id: localId })
                });
            } catch (e) {
                console.error('Falha ao sincronizar episódios da série', localId, e);
            }

            atual++;
            const percent = total > 0 ? ((atual / total) * 100).toFixed(1) : '100.0';
            document.getElementById('tmdbStatus').innerText = `Sincronizando ${atual} de ${total}`;
            document.getElementById('tmdbProgressBar').style.width = percent + '%';
            document.getElementById('tmdbProgressBar').innerText = percent + '%';

            await new Promise(resolve => setTimeout(resolve, 100));
        }

        if (!cancelarAtualizacao) {
            document.getElementById('tmdbStatus').innerText = `Finalizado: ${total} séries`;
            document.getElementById('tmdbInfoText').innerText = total > 0 ? 'Episódios sincronizados. Abra uma temporada para ver os nomes.' : 'Nenhuma série pendente para sincronizar episódios.';
        }
    }

    window.buscarTMDBPeloNomeDaSerie = buscarTMDBPeloNomeDaSerie;
    window.atualizarDetalhesTMDB = atualizarDetalhesTMDB;
    window.puxarEpisodiosTMDBGlobal = puxarEpisodiosTMDBGlobal;


    function limparNome(nome) {
nome = nome.replace(/\(.*?\)/g, '');
nome = nome.replace(/\[.*?\]/g, '');
nome = nome.replace(/\b(19|20)\d{2}\b/g, '');
nome = nome.normalize('NFD').replace(/[\u0300-\u036f]/g, '');
nome = nome.replace(/[^a-zA-Z0-9\s]/g, '');
nome = nome.replace(/\s+/g, ' ').trim();
return nome.toLowerCase();
}

async function buscarTMDBId(nomeOriginal) {
const chave = '66d600a2e10bb528752724cddadf6f8c';
const nomeFiltrado = limparNome(nomeOriginal);

const url = `https://api.themoviedb.org/3/search/tv?api_key=${chave}&query=${encodeURIComponent(nomeFiltrado)}&language=pt-BR&include_adult=true`;

const res = await fetch(url);
const json = await res.json();
const resultados = json.results || [];

const exato = resultados.find(r =>
 limparNome(r.name || '') === nomeFiltrado ||
 limparNome(r.original_name || '') === nomeFiltrado
 );
if (exato) return exato.id;

 const parcial = resultados.find(r =>
 limparNome(r.name || '').includes(nomeFiltrado) ||
 limparNome(r.original_name || '').includes(nomeFiltrado)
);
if (parcial) return parcial.id;

return resultados[0]?.id ?? null;
}

document.addEventListener('DOMContentLoaded', function() {
    if (typeof window.$ === 'undefined' || !window.$.fn || !window.$.fn.DataTable) {
        return;
    }

    // Wait for datatableseries.js to fully load and initialize
    setTimeout(function() {
        enhanceExistingTable();
    }, 1000);
    
    function enhanceExistingTable() {
        // Only enhance visual aspects, don't touch functionality
        enhanceTableVisuals();
        
        // Re-apply enhancements after DataTable redraws
        if ($.fn.DataTable.isDataTable('#data_table')) {
            $('#data_table').on('draw.dt', function() {
                setTimeout(enhanceTableVisuals, 100);
            });
        }
    }
    
    function enhanceTableVisuals() {
        // Enhance type column with badges
        $('#data_table tbody td:nth-child(5)').each(function() {
            const text = $(this).text().toLowerCase().trim();
            if (!$(this).find('.badge').length) {
                if (text.includes('series') || text.includes('série')) {
                    $(this).html('<span class="badge badge-series">SÉRIE</span>');
                } else if (text.includes('season') || text.includes('temporada')) {
                    $(this).html('<span class="badge badge-season">TEMPORADA</span>');
                } else if (text.includes('episode') || text.includes('episódio')) {
                    $(this).html('<span class="badge badge-episode">EPISÓDIO</span>');
                } else if (text.includes('hd')) {
                    $(this).html('<span class="badge badge-hd">HD</span>');
                } else if (text.includes('4k')) {
                    $(this).html('<span class="badge badge-4k">4K</span>');
                } else if (text) {
                    $(this).html('<span class="badge badge-normal">' + text.toUpperCase() + '</span>');
                }
            }
        });
        
        // Enhance adult column with badges
        $('#data_table tbody td:nth-child(6)').each(function() {
            const text = $(this).text().trim();
            if (!$(this).find('.badge').length) {
                if (text == '1' || text.toLowerCase() == 'sim' || text.toLowerCase() == 'yes') {
                    $(this).html('<span class="badge badge-adult">ADULTO</span>');
                } else {
                    $(this).html('<span class="badge badge-normal">NORMAL</span>');
                }
            }
        });

        // Enhance icon column
        $('#data_table tbody td:nth-child(3)').each(function() {
            const $cell = $(this);
            const imgSrc = $cell.find('img').attr('src');
            if (imgSrc && !$cell.find('.series-icon').length) {
                $cell.html(`<img src="${imgSrc}" alt="Icon" class="series-icon">`);
            }
        });
        
        // Enhance existing action buttons (don't recreate them)
        $('#data_table tbody td:nth-child(7) button').each(function() {
            const $btn = $(this);
            if (!$btn.hasClass('btn-action')) {
                // Identify button type and apply appropriate class
                const text = $btn.text().toLowerCase();
                const classes = $btn.attr('class') || '';
                
                if (text.includes('edit') || text.includes('editar') || classes.includes('edit')) {
                    $btn.addClass('btn-action btn-edit');
                    if (!$btn.find('i').length) {
                        $btn.html('<i class="fas fa-edit"></i>');
                    }
                } else if (text.includes('delete') || text.includes('excluir') || text.includes('apagar') || classes.includes('delete')) {
                    $btn.addClass('btn-action btn-delete');
                    if (!$btn.find('i').length) {
                        $btn.html('<i class="fas fa-trash"></i>');
                    }
                }
            }
        });
        
        // Wrap action buttons in container if not already wrapped
        $('#data_table tbody td:nth-child(7)').each(function() {
            if (!$(this).find('.action-buttons').length) {
                const buttons = $(this).find('button');
                if (buttons.length > 0) {
                    buttons.wrapAll('<div class="action-buttons"></div>');
                }
            }
        });
    }
    
    // Enhanced button loading animation (don't interfere with original onclick)
    $(document).on('click', '#data_table .btn-action', function(e) {
        const btn = $(this);
        const originalHTML = btn.html();
        
        // Add loading state
        btn.html('<i class="fas fa-spinner fa-spin"></i>');
        btn.prop('disabled', true);
        
        // Restore button after action completes
        setTimeout(() => {
            btn.html(originalHTML);
            btn.prop('disabled', false);
        }, 2000);
    });
    
    console.log('');
});
</script>