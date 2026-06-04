<!DOCTYPE html>
<html lang="pt-BR">

<head>
    <meta charset="utf-8">
    <meta http-equiv="X-UA-Compatible" content="IE=edge">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>CYBER PLAYER - Painel de Acessos</title>
    <link rel="shortcut icon" href="https://i.postimg.cc/HLjhBHH4/icon.png">

    <link href="//cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet" integrity="sha384-QWTKZyjpPEjISv5WaRU9OFeRpok6YctnYmDr5pNlyT2bRjXh0JMhjY6hW+ALEwIH" crossorigin="anonymous">
    <link rel="stylesheet" href="//cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.2/css/all.min.css">

    <style>
        :root {
            --futuristic-bg: #101217;
            --futuristic-sidebar-bg: #1a1d24;
            --futuristic-header-bg: #1a1d24;
            --futuristic-text: #c0c0d0;
            --futuristic-text-muted: #707080;
            --futuristic-accent: #00aeff;
            --futuristic-accent-hover: #00c6ff;
            --futuristic-border: rgba(0, 174, 255, 0.15);
            --futuristic-active-bg: rgba(0, 174, 255, 0.1);
            --futuristic-font: 'Inter', 'Segoe UI', Roboto, sans-serif;
            --border-radius: 6px;
        }

        @import url('https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&display=swap');

        body {
            font-family: var(--futuristic-font);
            background-color: var(--futuristic-bg);
            color: var(--futuristic-text);
            margin: 0;
            padding: 2rem;
            font-weight: 400;
        }

        /* Estilos do Painel de Acessos */
        .access-panel-container {
            background: linear-gradient(135deg, var(--futuristic-bg) 0%, #0f1419 100%);
            min-height: calc(100vh - 4rem);
            padding: 2rem;
        }

        .section-header {
            background: linear-gradient(135deg, #00aeff 0%, #0099d4 100%);
            color: white;
            padding: 1rem 1.5rem;
            border-radius: 12px 12px 0 0;
            margin-bottom: 0;
            font-weight: 600;
            font-size: 1.1rem;
            letter-spacing: 0.5px;
            box-shadow: 0 4px 15px rgba(0, 174, 255, 0.3);
            position: relative;
            overflow: hidden;
        }

        .section-header::before {
            content: '';
            position: absolute;
            top: 0;
            left: -100%;
            width: 100%;
            height: 100%;
            background: linear-gradient(90deg, transparent, rgba(255,255,255,0.2), transparent);
            animation: shimmer 3s infinite;
        }

        @keyframes shimmer {
            0% { left: -100%; }
            100% { left: 100%; }
        }

        .futuristic-card {
            background: linear-gradient(145deg, #1a1d24 0%, #232730 100%);
            border: 1px solid var(--futuristic-border);
            border-radius: 12px;
            box-shadow: 0 8px 32px rgba(0, 0, 0, 0.3);
            transition: all 0.3s cubic-bezier(0.4, 0, 0.2, 1);
            overflow: hidden;
            position: relative;
            backdrop-filter: blur(10px);
        }

        .futuristic-card:hover {
            transform: translateY(-5px);
            box-shadow: 0 12px 40px rgba(0, 174, 255, 0.2);
            border-color: var(--futuristic-accent);
        }

        .futuristic-card::before {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            right: 0;
            height: 3px;
            background: linear-gradient(90deg, var(--futuristic-accent), #00c6ff, var(--futuristic-accent));
            opacity: 0;
            transition: opacity 0.3s ease;
        }

        .futuristic-card:hover::before {
            opacity: 1;
        }

        .card-content {
            padding: 1.5rem;
            color: var(--futuristic-text);
        }

        .metric-icon {
            width: 60px;
            height: 60px;
            border-radius: 12px;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 1.8rem;
            margin-bottom: 1rem;
            position: relative;
            overflow: hidden;
        }

        .metric-icon::before {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            right: 0;
            bottom: 0;
            background: inherit;
            opacity: 0.1;
            border-radius: inherit;
        }

        .metric-value {
            font-size: 2.2rem;
            font-weight: 700;
            color: white;
            margin: 0.5rem 0;
            text-shadow: 0 2px 10px rgba(0, 174, 255, 0.3);
        }

        .metric-label {
            font-size: 0.9rem;
            color: var(--futuristic-text-muted);
            font-weight: 500;
            text-transform: uppercase;
            letter-spacing: 1px;
        }

        .data-table-container {
            background: var(--futuristic-sidebar-bg);
            border: 1px solid var(--futuristic-border);
            border-radius: 12px;
            overflow: hidden;
            box-shadow: 0 8px 32px rgba(0, 0, 0, 0.2);
        }

        .scrollable-table {
            max-height: 320px;
            overflow-y: auto;
            scrollbar-width: thin;
            scrollbar-color: var(--futuristic-accent) transparent;
        }

        .scrollable-table::-webkit-scrollbar {
            width: 6px;
        }

        .scrollable-table::-webkit-scrollbar-thumb {
            background: var(--futuristic-accent);
            border-radius: 3px;
        }

        .futuristic-table {
            margin: 0;
            color: var(--futuristic-text);
        }

        .futuristic-table th {
            background: rgba(0, 174, 255, 0.1);
            color: var(--futuristic-accent);
            font-weight: 600;
            font-size: 0.85rem;
            text-transform: uppercase;
            letter-spacing: 0.5px;
            padding: 1rem 0.75rem;
            border: none;
            position: sticky;
            top: 0;
            z-index: 10;
        }

        .futuristic-table td {
            padding: 1rem 0.75rem;
            border: none;
            border-bottom: 1px solid rgba(255, 255, 255, 0.05);
            vertical-align: middle;
        }

        .futuristic-table tbody tr:hover {
            background: rgba(0, 174, 255, 0.05);
        }

        .online-status {
            display: inline-block;
            padding: 0.5rem 1rem;
            background: rgba(255, 193, 7, 0.1);
            border: 1px solid rgba(255, 193, 7, 0.3);
            border-radius: 20px;
            color: #ffc107;
            font-weight: 600;
            font-size: 0.9rem;
        }

        /* Color variants for different metrics */
        .metric-primary { background: linear-gradient(135deg, rgba(0, 174, 255, 0.2), rgba(0, 174, 255, 0.1)); }
        .metric-success { background: linear-gradient(135deg, rgba(40, 167, 69, 0.2), rgba(40, 167, 69, 0.1)); }
        .metric-warning { background: linear-gradient(135deg, rgba(255, 193, 7, 0.2), rgba(255, 193, 7, 0.1)); }
        .metric-info { background: linear-gradient(135deg, rgba(23, 162, 184, 0.2), rgba(23, 162, 184, 0.1)); }

        .icon-primary { color: #007bff; }
        .icon-success { color: #28a745; }
        .icon-warning { color: #ffc107; }
        .icon-info { color: #17a2b8; }

        /* Responsive adjustments */
        @media (max-width: 768px) {
            .access-panel-container {
                padding: 1rem;
            }
            
            .metric-value {
                font-size: 1.8rem;
            }
            
            .futuristic-table th,
            .futuristic-table td {
                padding: 0.75rem 0.5rem;
                font-size: 0.85rem;
            }
        }
    </style>
</head>

<body>
    <div class="access-panel-container">
        <div class="row mb-4">
            <div class="col-12">
                <h4 class="section-header">
                    <i class="fas fa-users me-2"></i>
                    Painel de Acessos
                </h4>
            </div>

            <div class="col-md-6 mb-4">
                <div class="futuristic-card h-100">
                    <div class="card-content">
                        <div class="d-flex align-items-center mb-3">
                            <div class="metric-icon metric-primary me-3">
                                <i class="fas fa-users icon-primary"></i>
                            </div>
                            <div>
                                <div class="metric-label">Clientes Online</div>
                                <div class="metric-value">1</div>
                            </div>
                        </div>
                        <div class="data-table-container">
                            <div class="scrollable-table">
                                <table class="table futuristic-table">
                                    <thead>
                                        <tr>
                                            <th>ID</th>
                                            <th>Usuário</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <tr>
                                            <td>25</td>
                                            <td><span class="online-status"><i class="fas fa-circle text-success me-1"></i>208916</span></td>
                                        </tr>
                                    </tbody>
                                </table>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <div class="col-md-6 mb-4">
                <div class="futuristic-card h-100">
                    <div class="card-content">
                        <div class="d-flex align-items-center mb-3">
                            <div class="metric-icon metric-warning me-3">
                                <i class="fas fa-pencil-alt icon-warning"></i>
                            </div>
                            <div>
                                <div class="metric-label">Testes Online</div>
                                <div class="metric-value">0</div>
                            </div>
                        </div>
                        <div class="data-table-container">
                            <div class="scrollable-table">
                                <table class="table futuristic-table">
                                    <thead>
                                        <tr>
                                            <th>ID</th>
                                            <th>Usuário</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <tr>
                                            <td colspan="2" class="text-center text-muted">Nenhum teste online no momento</td>
                                        </tr>
                                    </tbody>
                                </table>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <div class="row mb-4">
            <div class="col-12">
                <h4 class="section-header">
                    <i class="fas fa-chart-pie me-2"></i>
                    Canais Mais Vistos
                </h4>
            </div>

            <div class="col-md-6 mb-4">
                <div class="futuristic-card h-100">
                    <div class="card-content">
                        <div class="d-flex align-items-center mb-3">
                            <div class="metric-icon metric-info me-3">
                                <i class="fas fa-calendar-day icon-info"></i>
                            </div>
                            <div>
                                <div class="metric-label">Hoje</div>
                                <div class="metric-value">1</div>
                            </div>
                        </div>
                        <div class="data-table-container">
                            <div class="scrollable-table">
                                <table class="table futuristic-table">
                                    <thead>
                                        <tr>
                                            <th>Canal</th>
                                            <th>Visualizações</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <tr>
                                            <td><img src="https://i.postimg.cc/Pq030617/Agro-Mais-4-K-FHDR.png" alt="AgroMais" width="20" height="20" class="me-2">AgroMais 4K FHDR</td>
                                            <td>1</td>
                                        </tr>
                                    </tbody>
                                </table>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <div class="col-md-6 mb-4">
                <div class="futuristic-card h-100">
                    <div class="card-content">
                        <div class="d-flex align-items-center mb-3">
                            <div class="metric-icon metric-info me-3">
                                <i class="fas fa-calendar-week icon-info"></i>
                            </div>
                            <div>
                                <div class="metric-label">Ontem</div>
                                <div class="metric-value">1</div>
                            </div>
                        </div>
                        <div class="data-table-container">
                            <div class="scrollable-table">
                                <table class="table futuristic-table">
                                    <thead>
                                        <tr>
                                            <th>Canal</th>
                                            <th>Visualizações</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <tr>
                                            <td><img src="https://i.postimg.cc/Pq030617/Agro-Mais-4-K-FHDR.png" alt="A&E" width="20" height="20" class="me-2">A&E 4K FHDR</td>
                                            <td>2</td>
                                        </tr>
                                    </tbody>
                                </table>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Bootstrap JS -->
    <script src="//cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js" integrity="sha384-YvpcrYf0tY3lHB60NNkmXc5s9fDVZLESaAA55NDzOxhy9GkcIdslK1eN7N6jIeHz" crossorigin="anonymous"></script>
</body>
</html>

