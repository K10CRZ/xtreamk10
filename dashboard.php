<?php
session_start();
require_once('./api/controles/db.php');
require_once('./api/controles/dashboard.php');
require_once('./api/controles/contar_online.php');
require_once('./api/controles/contar_online_revendedor.php');
require_once("menu.php");

// Lógica para contar usuários online dependendo do nível (Admin ou Revendedor)
if ($_SESSION['nivel_admin'] == 1) {
    // Para o Admin, conta todos os usuários online.
    $onlineUsers = getOnlineUsersCount();
} else {
    // Para o Revendedor, conta apenas os seus próprios clientes online.
    $reseller_id = $_SESSION['admin_id']; // Pega o ID do revendedor logado
    $onlineUsers = getOnlineUsersCountForReseller($reseller_id);
}

$usuarios_online_normais = $onlineUsers['normais'];
$usuarios_online_testes = $onlineUsers['testes'];

$dadosAtivos = Dashboard();
$dadosTestes = testes();
$conteudos = conteudos();

$dashboardOwnerId = (int)($_SESSION['admin_id'] ?? 0);
$dashboardIsMaster = (int)($_SESSION['nivel_admin'] ?? 0) === 1;

function dashboard_contar($pdo, $sql, $params = [])
{
    $stmt = $pdo->prepare($sql);
    foreach ($params as $k => $v) {
        $stmt->bindValue($k, $v);
    }
    $stmt->execute();
    return (int)$stmt->fetchColumn();
}

$dashHoje = date('Y-m-d');
$dashAte7 = date('Y-m-d', strtotime('+7 days'));

$dash = [
    'clientes_proprios' => ['ativo' => 0, 'inativo' => 0, 'total' => 0, 'a_vencer' => 0],
    'clientes_subrevendas' => ['ativo' => 0, 'inativo' => 0, 'total' => 0, 'a_vencer' => 0],
    'clientes_total' => ['ativo' => 0, 'inativo' => 0, 'total' => 0, 'a_vencer' => 0],
    'revendas_proprias' => ['ativo' => 0, 'inativo' => 0, 'total' => 0, 'a_vencer' => 0],
    'revendas_subrevendas' => ['ativo' => 0, 'inativo' => 0, 'total' => 0, 'a_vencer' => 0],
    'revendas_total' => ['ativo' => 0, 'inativo' => 0, 'total' => 0, 'a_vencer' => 0],
];

try {
    $pdoDash = conectar_bd();
    $dash['clientes_proprios']['total'] = dashboard_contar(
        $pdoDash,
        'SELECT COUNT(*) FROM clientes WHERE is_trial = 0 AND admin_id = :id',
        [':id' => $dashboardOwnerId]
    );
    $dash['clientes_proprios']['ativo'] = dashboard_contar(
        $pdoDash,
        'SELECT COUNT(*) FROM clientes WHERE is_trial = 0 AND admin_id = :id AND Vencimento >= :hoje',
        [':id' => $dashboardOwnerId, ':hoje' => $dashHoje]
    );
    $dash['clientes_proprios']['inativo'] = dashboard_contar(
        $pdoDash,
        'SELECT COUNT(*) FROM clientes WHERE is_trial = 0 AND admin_id = :id AND Vencimento < :hoje',
        [':id' => $dashboardOwnerId, ':hoje' => $dashHoje]
    );
    $dash['clientes_proprios']['a_vencer'] = dashboard_contar(
        $pdoDash,
        'SELECT COUNT(*) FROM clientes WHERE is_trial = 0 AND admin_id = :id AND Vencimento >= :hoje AND Vencimento <= :ate7',
        [':id' => $dashboardOwnerId, ':hoje' => $dashHoje, ':ate7' => $dashAte7]
    );

    $dashDirectResellersSql = 'SELECT id FROM admin WHERE criado_por = :ownerId';
    $dashSubResellersSql = 'SELECT id FROM admin WHERE criado_por IN (' . $dashDirectResellersSql . ')';

    $dash['revendas_proprias']['total'] = dashboard_contar(
        $pdoDash,
        'SELECT COUNT(*) FROM admin WHERE criado_por = :ownerId',
        [':ownerId' => $dashboardOwnerId]
    );
    $dash['revendas_proprias']['ativo'] = dashboard_contar(
        $pdoDash,
        'SELECT COUNT(*) FROM admin WHERE criado_por = :ownerId AND ativo = 1 AND (Vencimento IS NULL OR Vencimento >= :hoje)',
        [':ownerId' => $dashboardOwnerId, ':hoje' => $dashHoje]
    );
    $dash['revendas_proprias']['inativo'] = dashboard_contar(
        $pdoDash,
        'SELECT COUNT(*) FROM admin WHERE criado_por = :ownerId AND (ativo = 0 OR (Vencimento IS NOT NULL AND Vencimento < :hoje))',
        [':ownerId' => $dashboardOwnerId, ':hoje' => $dashHoje]
    );
    $dash['revendas_proprias']['a_vencer'] = dashboard_contar(
        $pdoDash,
        'SELECT COUNT(*) FROM admin WHERE criado_por = :ownerId AND ativo = 1 AND Vencimento IS NOT NULL AND Vencimento >= :hoje AND Vencimento <= :ate7',
        [':ownerId' => $dashboardOwnerId, ':hoje' => $dashHoje, ':ate7' => $dashAte7]
    );

    $dash['revendas_subrevendas']['total'] = dashboard_contar(
        $pdoDash,
        'SELECT COUNT(*) FROM admin WHERE criado_por IN (' . $dashDirectResellersSql . ')',
        [':ownerId' => $dashboardOwnerId]
    );
    $dash['revendas_subrevendas']['ativo'] = dashboard_contar(
        $pdoDash,
        'SELECT COUNT(*) FROM admin WHERE criado_por IN (' . $dashDirectResellersSql . ') AND ativo = 1 AND (Vencimento IS NULL OR Vencimento >= :hoje)',
        [':ownerId' => $dashboardOwnerId, ':hoje' => $dashHoje]
    );
    $dash['revendas_subrevendas']['inativo'] = dashboard_contar(
        $pdoDash,
        'SELECT COUNT(*) FROM admin WHERE criado_por IN (' . $dashDirectResellersSql . ') AND (ativo = 0 OR (Vencimento IS NOT NULL AND Vencimento < :hoje))',
        [':ownerId' => $dashboardOwnerId, ':hoje' => $dashHoje]
    );
    $dash['revendas_subrevendas']['a_vencer'] = dashboard_contar(
        $pdoDash,
        'SELECT COUNT(*) FROM admin WHERE criado_por IN (' . $dashDirectResellersSql . ') AND ativo = 1 AND Vencimento IS NOT NULL AND Vencimento >= :hoje AND Vencimento <= :ate7',
        [':ownerId' => $dashboardOwnerId, ':hoje' => $dashHoje, ':ate7' => $dashAte7]
    );

    $dash['clientes_subrevendas']['total'] = dashboard_contar(
        $pdoDash,
        'SELECT COUNT(*) FROM clientes WHERE is_trial = 0 AND admin_id IN (' . $dashSubResellersSql . ')',
        [':ownerId' => $dashboardOwnerId]
    );
    $dash['clientes_subrevendas']['ativo'] = dashboard_contar(
        $pdoDash,
        'SELECT COUNT(*) FROM clientes WHERE is_trial = 0 AND admin_id IN (' . $dashSubResellersSql . ') AND Vencimento >= :hoje',
        [':ownerId' => $dashboardOwnerId, ':hoje' => $dashHoje]
    );
    $dash['clientes_subrevendas']['inativo'] = dashboard_contar(
        $pdoDash,
        'SELECT COUNT(*) FROM clientes WHERE is_trial = 0 AND admin_id IN (' . $dashSubResellersSql . ') AND Vencimento < :hoje',
        [':ownerId' => $dashboardOwnerId, ':hoje' => $dashHoje]
    );
    $dash['clientes_subrevendas']['a_vencer'] = dashboard_contar(
        $pdoDash,
        'SELECT COUNT(*) FROM clientes WHERE is_trial = 0 AND admin_id IN (' . $dashSubResellersSql . ') AND Vencimento >= :hoje AND Vencimento <= :ate7',
        [':ownerId' => $dashboardOwnerId, ':hoje' => $dashHoje, ':ate7' => $dashAte7]
    );

    $dash['clientes_total']['total'] = $dash['clientes_proprios']['total'] + $dash['clientes_subrevendas']['total'];
    $dash['clientes_total']['ativo'] = $dash['clientes_proprios']['ativo'] + $dash['clientes_subrevendas']['ativo'];
    $dash['clientes_total']['inativo'] = $dash['clientes_proprios']['inativo'] + $dash['clientes_subrevendas']['inativo'];
    $dash['clientes_total']['a_vencer'] = $dash['clientes_proprios']['a_vencer'] + $dash['clientes_subrevendas']['a_vencer'];

    $dash['revendas_total']['total'] = $dash['revendas_proprias']['total'] + $dash['revendas_subrevendas']['total'];
    $dash['revendas_total']['ativo'] = $dash['revendas_proprias']['ativo'] + $dash['revendas_subrevendas']['ativo'];
    $dash['revendas_total']['inativo'] = $dash['revendas_proprias']['inativo'] + $dash['revendas_subrevendas']['inativo'];
    $dash['revendas_total']['a_vencer'] = $dash['revendas_proprias']['a_vencer'] + $dash['revendas_subrevendas']['a_vencer'];
} catch (Throwable $e) {
}
?>

<style type="text/css">
/* Dashboard Futuristic Styles */
.dashboard-container {
    background: linear-gradient(135deg, var(--futuristic-bg) 0%, #0f1419 100%);
    min-height: calc(100vh - var(--header-height));
    padding: 2rem;
}

.section-header {
    background: #1a1f27;
    color: white;
    padding: 0.5rem 1rem;
    border-radius: 12px 12px 0 0;
    margin-bottom: 0;
    font-weight: 600;
    font-size: 1.1rem;
    letter-spacing: 0.5px;
    box-shadow: 0 4px 15px rgba(0, 0, 0, 0.25);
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
    padding: 1rem;
    color: var(--futuristic-text);
}

.metric-icon {
    width: 40px;
    height: 40px;
    border-radius: 12px;
    display: flex;
    align-items: center;
    justify-content: center;
    font-size: 1.2rem;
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
    font-size: 1.5rem;
    font-weight: 700;
    color: white;
    margin: 0.5rem 0;
    text-shadow: 0 2px 10px rgba(0, 174, 255, 0.3);
}

.metric-label {
    font-size: 0.7rem;
    color: var(--futuristic-text-muted);
    font-weight: 500;
    text-transform: uppercase;
    letter-spacing: 1px;
}

.metric-footer {
    background: rgba(0, 0, 0, 0.2);
    padding: 0.75rem 1.5rem;
    border-top: 1px solid var(--futuristic-border);
    display: flex;
    justify-content: space-between;
    align-items: center;
    font-size: 0.75rem;
}

.metric-total {
    color: var(--futuristic-text-muted);
}

.metric-currency {
    font-weight: 600;
    color: var(--futuristic-accent);
}

.data-table-container {
    background: linear-gradient(145deg, #151a21 0%, #1e232c 100%);
    border: 1px solid var(--futuristic-border);
    border-radius: 12px;
    overflow: hidden;
    box-shadow: 0 8px 32px rgba(0, 0, 0, 0.3);
}

.table-header {
    background: rgba(255, 255, 255, 0.04);
    padding: 0.5rem 1rem;
    border-bottom: 1px solid var(--futuristic-border);
}

.table-title {
    color: white;
    font-weight: 600;
    font-size: 1.1rem;
    margin: 0;
}

.scrollable-table {
    max-height: 200px;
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

/* Force dashboard table blocks to inherit the same background as cards */
.data-table-container .table,
.data-table-container .futuristic-table,
[data-theme="dark"] .data-table-container .table,
[data-theme="dark"] .data-table-container .futuristic-table {
    background-color: transparent !important;
    box-shadow: none !important;
}

[data-theme="dark"] .data-table-container .table tbody tr,
[data-theme="dark"] .data-table-container .futuristic-table tbody tr,
[data-theme="dark"] .data-table-container .table tbody tr:nth-child(even),
[data-theme="dark"] .data-table-container .futuristic-table tbody tr:nth-child(even) {
    background-color: transparent !important;
}

[data-theme="dark"] .data-table-container .table>:not(caption)>*>*,
[data-theme="dark"] .data-table-container .futuristic-table>:not(caption)>*>* {
    background-color: transparent !important;
}

.futuristic-table th {
    background: rgba(0, 174, 255, 0.1);
    color: var(--futuristic-accent);
    font-weight: 600;
    font-size: 0.75rem;
    text-transform: uppercase;
    letter-spacing: 0.5px;
    padding: 0.5rem 0.5rem;
    border: none;
    position: sticky;
    top: 0;
    z-index: 10;
}

.futuristic-table td {
    padding: 0.5rem 0.5rem;
    border: none;
    border-bottom: 1px solid rgba(255, 255, 255, 0.05);
    vertical-align: middle;
}

.futuristic-table tbody tr:hover {
    background: rgba(0, 174, 255, 0.05);
}

.action-btn {
    background: linear-gradient(135deg, var(--futuristic-accent) 0%, #0099d4 100%);
    border: none;
    color: white;
    padding: 0.4rem 0.8rem;
    border-radius: 6px;
    font-size: 0.75rem;
    font-weight: 600;
    transition: all 0.3s ease;
    text-transform: uppercase;
    letter-spacing: 0.5px;
}

.action-btn:hover {
    background: linear-gradient(135deg, #00c6ff 0%, #00aeff 100%);
    transform: translateY(-1px);
    box-shadow: 0 4px 15px rgba(0, 174, 255, 0.4);
}

.table-summary {
    background: rgba(255, 255, 255, 0.03);
    padding: 0.5rem 1rem;
    border-top: 1px solid var(--futuristic-border);
}

.summary-row {
    display: flex;
    justify-content: space-between;
    align-items: center;
    color: var(--futuristic-text);
    font-weight: 600;
}

.summary-label {
    color: var(--futuristic-text-muted);
    font-size: 0.7rem;
}

.summary-value {
    color: var(--futuristic-accent);
    font-weight: 700;
}

.online-users-card {
    text-align: center;
    position: relative;
}

.online-status {
    display: inline-block;
    padding: 0.5rem 1rem;
    background: rgba(255, 193, 7, 0.1);
    border: 1px solid rgba(255, 193, 7, 0.3);
    border-radius: 20px;
    color: #ffc107;
    font-weight: 600;
    font-size: 0.7rem;
}

.pulse-animation {
    animation: pulse 2s infinite;
}

@keyframes pulse {
    0% { opacity: 1; }
    50% { opacity: 0.7; }
    100% { opacity: 1; }
}

[data-theme="light"] .dashboard-container {
    background: linear-gradient(135deg, #f0f2f5 0%, #e2e8f0 100%);
}

[data-theme="light"] .futuristic-card {
    background: #ffffff;
    border-color: rgba(15, 23, 42, 0.12);
    box-shadow: 0 10px 25px rgba(0, 0, 0, 0.08);
}

[data-theme="light"] .card-content {
    color: #0f172a;
}

[data-theme="light"] .metric-value {
    color: #0f172a;
    text-shadow: none;
}

[data-theme="light"] .metric-footer {
    background: rgba(15, 23, 42, 0.04);
    border-top-color: rgba(15, 23, 42, 0.08);
}

[data-theme="light"] .data-table-container {
    background: #ffffff;
    border-color: rgba(15, 23, 42, 0.12);
    box-shadow: 0 10px 25px rgba(0, 0, 0, 0.08);
}

[data-theme="light"] .table-header {
    background: #f8fafc;
    border-bottom-color: rgba(15, 23, 42, 0.08);
}

[data-theme="light"] .table-title {
    color: #0f172a;
}

[data-theme="light"] .futuristic-table th {
    background: rgba(13, 110, 253, 0.08);
}

[data-theme="light"] .futuristic-table td {
    border-bottom-color: rgba(15, 23, 42, 0.08);
}

[data-theme="light"] .table-summary {
    background: rgba(15, 23, 42, 0.03);
    border-top-color: rgba(15, 23, 42, 0.08);
}

[data-theme="light"] .dash6-card {
    background: #ffffff;
    border-color: rgba(15, 23, 42, 0.12);
    box-shadow: 0 10px 25px rgba(0, 0, 0, 0.08);
}

[data-theme="light"] .dash6-title {
    color: #0f172a;
}

[data-theme="light"] .dash6-value {
    color: #0f172a;
}

[data-theme="light"] .dash6-label {
    color: rgba(51, 65, 85, 0.95);
}

[data-theme="light"] .dash6-foot {
    color: rgba(13, 110, 253, 0.95);
}

[data-theme="light"] .dash6-icon {
    background: rgba(15, 23, 42, 0.04);
    border-color: rgba(15, 23, 42, 0.10);
}

/* Color variants for different metrics */
.metric-primary { background: linear-gradient(135deg, rgba(0, 174, 255, 0.2), rgba(0, 174, 255, 0.1)); }
.metric-success { background: linear-gradient(135deg, rgba(40, 167, 69, 0.2), rgba(40, 167, 69, 0.1)); }
.metric-warning { background: linear-gradient(135deg, rgba(255, 193, 7, 0.2), rgba(255, 193, 7, 0.1)); }
.metric-info { background: linear-gradient(135deg, rgba(23, 162, 184, 0.2), rgba(23, 162, 184, 0.1)); }
.metric-danger { background: linear-gradient(135deg, rgba(220, 53, 69, 0.2), rgba(220, 53, 69, 0.1)); }

.icon-primary { color: #007bff; }
.icon-success { color: #28a745; }
.icon-warning { color: #ffc107; }
.icon-info { color: #17a2b8; }
.icon-danger { color: #dc3545; }

/* Responsive adjustments */
@media (max-width: 768px) {
    .dashboard-container {
        padding: 1rem;
    }
    
    .metric-value {
        font-size: 1.8rem;
    }
    
    .futuristic-table th,
    .futuristic-table td {
        padding: 0.75rem 0.5rem;
        font-size: 0.75rem;
    }
}

.dash6-grid {
    display: grid;
    grid-template-columns: 1fr 1fr;
    gap: 18px;
}

@media (max-width: 992px) {
    .dash6-grid {
        grid-template-columns: 1fr;
    }
}

.dash6-card {
    background: linear-gradient(145deg, #151a21 0%, #1e232c 100%);
    border: 1px solid var(--futuristic-border);
    border-radius: 12px;
    padding: 18px 18px 14px;
    box-shadow: 0 8px 32px rgba(0, 0, 0, 0.3);
    position: relative;
    overflow: hidden;
}

.dash6-title {
    display: flex;
    justify-content: space-between;
    align-items: center;
    gap: 10px;
    margin-bottom: 14px;
    color: #e5e7eb;
    font-weight: 700;
    font-size: 0.95rem;
}

.dash6-metrics {
    display: grid;
    grid-template-columns: repeat(4, 1fr);
    gap: 10px;
}

.dash6-metric {
    display: flex;
    align-items: center;
    gap: 8px;
    min-width: 0;
}

.dash6-icon {
    width: 26px;
    height: 26px;
    border-radius: 8px;
    display: inline-flex;
    align-items: center;
    justify-content: center;
    background: rgba(255,255,255,0.06);
    border: 1px solid rgba(255,255,255,0.12);
}

.dash6-value {
    color: #ffffff;
    font-weight: 800;
    font-size: 1.05rem;
    line-height: 1;
}

.dash6-label {
    color: rgba(148, 163, 184, 0.95);
    font-size: 0.72rem;
    line-height: 1;
    margin-top: 2px;
}

.dash6-foot {
    margin-top: 12px;
    color: rgba(59, 130, 246, 0.95);
    font-size: 0.78rem;
}
</style>

<div class="dashboard-container">
    <div class="dash6-grid mb-4">
        <div class="dash6-card">
            <div class="dash6-title">
                <span>Clientes - Subrevendas</span>
            </div>
            <div class="dash6-metrics">
                <div class="dash6-metric">
                    <span class="dash6-icon"><i class="fas fa-user-check" style="color:#22c55e;"></i></span>
                    <div>
                        <div class="dash6-value"><?php echo (int)$dash['clientes_subrevendas']['ativo']; ?></div>
                        <div class="dash6-label">Ativo</div>
                    </div>
                </div>
                <div class="dash6-metric">
                    <span class="dash6-icon"><i class="fas fa-user-times" style="color:#f43f5e;"></i></span>
                    <div>
                        <div class="dash6-value"><?php echo (int)$dash['clientes_subrevendas']['inativo']; ?></div>
                        <div class="dash6-label">Inativo</div>
                    </div>
                </div>
                <div class="dash6-metric">
                    <span class="dash6-icon"><i class="fas fa-users" style="color:#cbd5e1;"></i></span>
                    <div>
                        <div class="dash6-value"><?php echo (int)$dash['clientes_subrevendas']['total']; ?></div>
                        <div class="dash6-label">Total</div>
                    </div>
                </div>
                <div class="dash6-metric">
                    <span class="dash6-icon"><i class="fas fa-clock" style="color:#f59e0b;"></i></span>
                    <div>
                        <div class="dash6-value"><?php echo (int)$dash['clientes_subrevendas']['a_vencer']; ?></div>
                        <div class="dash6-label">A Vencer</div>
                    </div>
                </div>
            </div>
        </div>

        <div class="dash6-card">
            <div class="dash6-title">
                <span>Revendas - Subrevendas</span>
            </div>
            <div class="dash6-metrics">
                <div class="dash6-metric">
                    <span class="dash6-icon"><i class="fas fa-user-check" style="color:#22c55e;"></i></span>
                    <div>
                        <div class="dash6-value"><?php echo (int)$dash['revendas_subrevendas']['ativo']; ?></div>
                        <div class="dash6-label">Ativo</div>
                    </div>
                </div>
                <div class="dash6-metric">
                    <span class="dash6-icon"><i class="fas fa-user-times" style="color:#f43f5e;"></i></span>
                    <div>
                        <div class="dash6-value"><?php echo (int)$dash['revendas_subrevendas']['inativo']; ?></div>
                        <div class="dash6-label">Inativo</div>
                    </div>
                </div>
                <div class="dash6-metric">
                    <span class="dash6-icon"><i class="fas fa-users" style="color:#cbd5e1;"></i></span>
                    <div>
                        <div class="dash6-value"><?php echo (int)$dash['revendas_subrevendas']['total']; ?></div>
                        <div class="dash6-label">Total</div>
                    </div>
                </div>
                <div class="dash6-metric">
                    <span class="dash6-icon"><i class="fas fa-clock" style="color:#f59e0b;"></i></span>
                    <div>
                        <div class="dash6-value"><?php echo (int)$dash['revendas_subrevendas']['a_vencer']; ?></div>
                        <div class="dash6-label">A Vencer</div>
                    </div>
                </div>
            </div>
        </div>

        <div class="dash6-card">
            <div class="dash6-title">
                <span>Clientes - Próprios</span>
            </div>
            <div class="dash6-metrics">
                <div class="dash6-metric">
                    <span class="dash6-icon"><i class="fas fa-user-check" style="color:#22c55e;"></i></span>
                    <div>
                        <div class="dash6-value"><?php echo (int)$dash['clientes_proprios']['ativo']; ?></div>
                        <div class="dash6-label">Ativo</div>
                    </div>
                </div>
                <div class="dash6-metric">
                    <span class="dash6-icon"><i class="fas fa-user-times" style="color:#f43f5e;"></i></span>
                    <div>
                        <div class="dash6-value"><?php echo (int)$dash['clientes_proprios']['inativo']; ?></div>
                        <div class="dash6-label">Inativo</div>
                    </div>
                </div>
                <div class="dash6-metric">
                    <span class="dash6-icon"><i class="fas fa-users" style="color:#cbd5e1;"></i></span>
                    <div>
                        <div class="dash6-value"><?php echo (int)$dash['clientes_proprios']['total']; ?></div>
                        <div class="dash6-label">Total</div>
                    </div>
                </div>
                <div class="dash6-metric">
                    <span class="dash6-icon"><i class="fas fa-clock" style="color:#f59e0b;"></i></span>
                    <div>
                        <div class="dash6-value"><?php echo (int)$dash['clientes_proprios']['a_vencer']; ?></div>
                        <div class="dash6-label">A Vencer</div>
                    </div>
                </div>
            </div>
        </div>

        <div class="dash6-card">
            <div class="dash6-title">
                <span>Revendas - Próprias</span>
            </div>
            <div class="dash6-metrics">
                <div class="dash6-metric">
                    <span class="dash6-icon"><i class="fas fa-user-check" style="color:#22c55e;"></i></span>
                    <div>
                        <div class="dash6-value"><?php echo (int)$dash['revendas_proprias']['ativo']; ?></div>
                        <div class="dash6-label">Ativo</div>
                    </div>
                </div>
                <div class="dash6-metric">
                    <span class="dash6-icon"><i class="fas fa-user-times" style="color:#f43f5e;"></i></span>
                    <div>
                        <div class="dash6-value"><?php echo (int)$dash['revendas_proprias']['inativo']; ?></div>
                        <div class="dash6-label">Inativo</div>
                    </div>
                </div>
                <div class="dash6-metric">
                    <span class="dash6-icon"><i class="fas fa-users" style="color:#cbd5e1;"></i></span>
                    <div>
                        <div class="dash6-value"><?php echo (int)$dash['revendas_proprias']['total']; ?></div>
                        <div class="dash6-label">Total</div>
                    </div>
                </div>
                <div class="dash6-metric">
                    <span class="dash6-icon"><i class="fas fa-clock" style="color:#f59e0b;"></i></span>
                    <div>
                        <div class="dash6-value"><?php echo (int)$dash['revendas_proprias']['a_vencer']; ?></div>
                        <div class="dash6-label">A Vencer</div>
                    </div>
                </div>
            </div>
        </div>

        <div class="dash6-card">
            <div class="dash6-title">
                <span>Clientes - Total</span>
            </div>
            <div class="dash6-metrics">
                <div class="dash6-metric">
                    <span class="dash6-icon"><i class="fas fa-user-check" style="color:#22c55e;"></i></span>
                    <div>
                        <div class="dash6-value"><?php echo (int)$dash['clientes_total']['ativo']; ?></div>
                        <div class="dash6-label">Ativo</div>
                    </div>
                </div>
                <div class="dash6-metric">
                    <span class="dash6-icon"><i class="fas fa-user-times" style="color:#f43f5e;"></i></span>
                    <div>
                        <div class="dash6-value"><?php echo (int)$dash['clientes_total']['inativo']; ?></div>
                        <div class="dash6-label">Inativo</div>
                    </div>
                </div>
                <div class="dash6-metric">
                    <span class="dash6-icon"><i class="fas fa-users" style="color:#cbd5e1;"></i></span>
                    <div>
                        <div class="dash6-value"><?php echo (int)$dash['clientes_total']['total']; ?></div>
                        <div class="dash6-label">Total</div>
                    </div>
                </div>
                <div class="dash6-metric">
                    <span class="dash6-icon"><i class="fas fa-clock" style="color:#f59e0b;"></i></span>
                    <div>
                        <div class="dash6-value"><?php echo (int)$dash['clientes_total']['a_vencer']; ?></div>
                        <div class="dash6-label">A Vencer</div>
                    </div>
                </div>
            </div>
        </div>

        <div class="dash6-card">
            <div class="dash6-title">
                <span>Revendas - Total</span>
            </div>
            <div class="dash6-metrics">
                <div class="dash6-metric">
                    <span class="dash6-icon"><i class="fas fa-user-check" style="color:#22c55e;"></i></span>
                    <div>
                        <div class="dash6-value"><?php echo (int)$dash['revendas_total']['ativo']; ?></div>
                        <div class="dash6-label">Ativo</div>
                    </div>
                </div>
                <div class="dash6-metric">
                    <span class="dash6-icon"><i class="fas fa-user-times" style="color:#f43f5e;"></i></span>
                    <div>
                        <div class="dash6-value"><?php echo (int)$dash['revendas_total']['inativo']; ?></div>
                        <div class="dash6-label">Inativo</div>
                    </div>
                </div>
                <div class="dash6-metric">
                    <span class="dash6-icon"><i class="fas fa-users" style="color:#cbd5e1;"></i></span>
                    <div>
                        <div class="dash6-value"><?php echo (int)$dash['revendas_total']['total']; ?></div>
                        <div class="dash6-label">Total</div>
                    </div>
                </div>
                <div class="dash6-metric">
                    <span class="dash6-icon"><i class="fas fa-clock" style="color:#f59e0b;"></i></span>
                    <div>
                        <div class="dash6-value"><?php echo (int)$dash['revendas_total']['a_vencer']; ?></div>
                        <div class="dash6-label">A Vencer</div>
                    </div>
                </div>
            </div>
        </div>
    </div>
    <?php if ($_SESSION['nivel_admin'] == 1): ?>
    <!-- Content Information Section -->
    <div class="row mb-4">
        <div class="col-12">
            <h4 class="section-header">
                <i class="fas fa-chart-bar me-2"></i>
                Informações De Conteúdos
            </h4>
        </div>
        <div class="col-12 mb-4">
            <div class="dash6-card">
                <div class="dash6-title">
                    <span>Conteúdos</span>
                </div>
                <div class="dash6-metrics">
                    <div class="dash6-metric">
                        <span class="dash6-icon"><i class="fas fa-tv" style="color:#0ea5e9;"></i></span>
                        <div>
                            <div class="dash6-value"><?php echo (int)$conteudos['TotalLiveStreams']; ?></div>
                            <div class="dash6-label">Canais</div>
                        </div>
                    </div>
                    <div class="dash6-metric">
                        <span class="dash6-icon"><i class="fas fa-film" style="color:#22c55e;"></i></span>
                        <div>
                            <div class="dash6-value"><?php echo (int)$conteudos['TotalMovieStreams']; ?></div>
                            <div class="dash6-label">Filmes</div>
                        </div>
                    </div>
                    <div class="dash6-metric">
                        <span class="dash6-icon"><i class="fas fa-clapperboard" style="color:#f59e0b;"></i></span>
                        <div>
                            <div class="dash6-value"><?php echo (int)$conteudos['TotalSeries']; ?></div>
                            <div class="dash6-label">Séries</div>
                        </div>
                    </div>
                    <div class="dash6-metric">
                        <span class="dash6-icon"><i class="fas fa-photo-film" style="color:#38bdf8;"></i></span>
                        <div>
                            <div class="dash6-value"><?php echo (int)$conteudos['TotalEpisodes']; ?></div>
                            <div class="dash6-label">Episódios</div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
    <?php endif ?>
    
    <!-- Financial Information Section -->
    <div class="row mb-4">
        <div class="col-12">
            <h4 class="section-header">
                <i class="fas fa-chart-line me-2"></i>
                Informações Financeiras
            </h4>
        </div>
        <div class="col-12">
            <div class="dash6-grid">
                <div class="dash6-card">
                    <div class="dash6-title">
                        <span>Online</span>
                    </div>
                    <div class="dash6-metrics">
                        <div class="dash6-metric">
                            <span class="dash6-icon"><i class="fas fa-eye" style="color:#0ea5e9;"></i></span>
                            <div>
                                <div class="dash6-value"><?php echo (int)$usuarios_online_normais; ?></div>
                                <div class="dash6-label">Usuários Online</div>
                            </div>
                        </div>
                        <div class="dash6-metric">
                            <span class="dash6-icon"><i class="fas fa-eye" style="color:#f59e0b;"></i></span>
                            <div>
                                <div class="dash6-value"><?php echo (int)$usuarios_online_testes; ?></div>
                                <div class="dash6-label">Testes Online</div>
                            </div>
                        </div>
                        <div class="dash6-metric">
                            <span class="dash6-icon"><i class="fas fa-user-check" style="color:#22c55e;"></i></span>
                            <div>
                                <div class="dash6-value"><?php echo (int)$dadosAtivos['clientesAtivos']; ?></div>
                                <div class="dash6-label">Clientes Ativos</div>
                            </div>
                        </div>
                        <div class="dash6-metric">
                            <span class="dash6-icon"><i class="fas fa-flask" style="color:#22c55e;"></i></span>
                            <div>
                                <div class="dash6-value"><?php echo (int)$dadosTestes['TestesAtivos']; ?></div>
                                <div class="dash6-label">Testes Ativos</div>
                            </div>
                        </div>
                    </div>
                </div>

                <div class="dash6-card">
                    <div class="dash6-title">
                        <span>Clientes</span>
                    </div>
                    <div class="dash6-metrics">
                        <div class="dash6-metric">
                            <span class="dash6-icon"><i class="fas fa-users" style="color:#cbd5e1;"></i></span>
                            <div>
                                <div class="dash6-value"><?php echo (int)$dadosAtivos['Totaldeclientes']; ?></div>
                                <div class="dash6-label">Total</div>
                            </div>
                        </div>
                        <div class="dash6-metric">
                            <span class="dash6-icon"><i class="fas fa-users-slash" style="color:#f43f5e;"></i></span>
                            <div>
                                <div class="dash6-value"><?php echo (int)$dadosAtivos['clientesvencidostotal']; ?></div>
                                <div class="dash6-label">Vencidos</div>
                            </div>
                        </div>
                        <div class="dash6-metric">
                            <span class="dash6-icon"><i class="fas fa-sync-alt" style="color:#22c55e;"></i></span>
                            <div>
                                <div class="dash6-value"><?php echo (int)$dadosAtivos['clientesrenovados']; ?></div>
                                <div class="dash6-label">Renovados</div>
                            </div>
                        </div>
                        <div class="dash6-metric">
                            <span class="dash6-icon"><i class="fas fa-clock" style="color:#f59e0b;"></i></span>
                            <div>
                                <div class="dash6-value"><?php echo (int)$dadosAtivos['clientesarenovar']; ?></div>
                                <div class="dash6-label">A Renovar</div>
                            </div>
                        </div>
                    </div>
                    <div class="dash6-foot">Total: R$ <?php echo $dadosAtivos['Totaldeclientes_valor']; ?> | P/unitário: R$ <?php echo $dadosAtivos['Totaldeclientes_valor_unidade']; ?></div>
                </div>

                <div class="dash6-card">
                    <div class="dash6-title">
                        <span>Testes</span>
                    </div>
                    <div class="dash6-metrics">
                        <div class="dash6-metric">
                            <span class="dash6-icon"><i class="fas fa-vial" style="color:#f59e0b;"></i></span>
                            <div>
                                <div class="dash6-value"><?php echo (int)$dadosTestes['Totaldetestes']; ?></div>
                                <div class="dash6-label">Total</div>
                            </div>
                        </div>
                        <div class="dash6-metric">
                            <span class="dash6-icon"><i class="fas fa-flask" style="color:#22c55e;"></i></span>
                            <div>
                                <div class="dash6-value"><?php echo (int)$dadosTestes['TestesAtivos']; ?></div>
                                <div class="dash6-label">Ativos</div>
                            </div>
                        </div>
                        <div class="dash6-metric">
                            <span class="dash6-icon"><i class="fas fa-ban" style="color:#f43f5e;"></i></span>
                            <div>
                                <div class="dash6-value"><?php echo (int)$dadosTestes['Testesvencidostotal']; ?></div>
                                <div class="dash6-label">Vencidos</div>
                            </div>
                        </div>
                        <div class="dash6-metric">
                            <span class="dash6-icon"><i class="fas fa-eye" style="color:#f59e0b;"></i></span>
                            <div>
                                <div class="dash6-value"><?php echo (int)$usuarios_online_testes; ?></div>
                                <div class="dash6-label">Online</div>
                            </div>
                        </div>
                    </div>
                    <div class="dash6-foot">Total: R$ <?php echo $dadosTestes['Totaldetestes_valor']; ?> | P/unitário: R$ <?php echo $dadosTestes['Totaldetestes_valor_unidade']; ?></div>
                </div>

                <div class="data-table-container">
                    <div class="table-header">
                        <h5 class="table-title">
                            <i class="fas fa-calendar-week me-2"></i>
                            Próximos 7 Dias
                        </h5>
                    </div>
                    <div class="scrollable-table">
                        <table class="table futuristic-table mb-0">
                            <thead>
                                <tr>
                                    <th style="width: 22%;">Ações</th>
                                    <th style="width: 10%;">ID</th>
                                    <th>Usuário</th>
                                    <th style="width: 20%;">Vencimento</th>
                                    <th style="width: 15%;">Lucro</th>
                                    <th style="width: 15%;">Valor</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php if (empty($dadosAtivos['clientesvencidos_proximos'])): ?>
                                    <tr>
                                        <td colspan="6" class="text-center" style="background-color: transparent; padding: 20px;">
                                            <i class="fas fa-info-circle me-2"></i>
                                            Não há clientes com vencimento nos próximos 7 dias
                                        </td>
                                    </tr>
                                <?php else: ?>
                                    <?php foreach ($dadosAtivos['clientesvencidos_proximos'] as $cliente): ?>
                                        <tr>
                                            <td>
                                                <button type="button" class="action-btn" 
                                                        onclick='modal_master("api/clientes.php", "renovar_cliente", "<?php echo $cliente['id']; ?>", "usuario", "<?php echo $cliente['usuario']; ?>")'>
                                                    <i class="fas fa-sync-alt me-1"></i>Renovar
                                                </button>
                                            </td>
                                            <td><?php echo $cliente['id']; ?></td>
                                            <td><?php echo $cliente['usuario']; ?></td>
                                            <td><?php echo $cliente['data']; ?></td>
                                            <td>R$ <?php echo $cliente['lucro']; ?></td>
                                            <td>R$ <?php echo $cliente['total']; ?></td>
                                        </tr>
                                    <?php endforeach; ?>
                                <?php endif; ?>
                            </tbody>
                        </table>
                    </div>
                    <div class="table-summary">
                        <div class="summary-row">
                            <span class="summary-label">Total Lucro:</span>
                            <span class="summary-value">R$ <?php echo $dadosAtivos['clientesvencidos_proximos_lucro']; ?></span>
                        </div>
                        <div class="summary-row mt-2">
                            <span class="summary-label">Faturamento:</span>
                            <span class="summary-value">R$ <?php echo $dadosAtivos['clientesvencidos_proximos_valor_total']; ?></span>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
    
    <!-- Data Tables Section -->
    <div class="row">
        <!-- Vencimento Hoje -->
        <div class="col-lg-6 mb-4">
            <div class="data-table-container">
                <div class="table-header">
                    <h5 class="table-title">
                        <i class="fas fa-exclamation-triangle me-2"></i>
                        Vencimento Hoje
                    </h5>
                </div>
                <div class="scrollable-table">
                    <table class="table futuristic-table mb-0">
                        <thead>
                            <tr>
                                <th style="width: 22%;">Ações</th>
                                <th style="width: 10%;">ID</th>
                                <th>Usuário</th>
                                <th style="width: 20%;">Vencimento</th>
                                <th style="width: 15%;">Lucro</th>
                                <th style="width: 15%;">Valor</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if (empty($dadosAtivos['clientesvencidos_amanha_lista'])): ?>
                                <tr>
                                    <td colspan="6" class="text-center" style="background-color: transparent; padding: 20px;">
                                        <i class="fas fa-info-circle me-2"></i>
                                        Não há clientes com vencimento amanhã
                                    </td>
                                </tr>
                            <?php else: ?>
                                <?php foreach ($dadosAtivos['clientesvencidos_amanha_lista'] as $cliente): ?>
                                    <tr>
                                        <td>
                                            <button type="button" class="action-btn" 
                                                    onclick='modal_master("api/clientes.php", "renovar_cliente", "<?php echo $cliente['id']; ?>", "usuario", "<?php echo $cliente['usuario']; ?>")'>
                                                <i class="fas fa-sync-alt me-1"></i>Renovar
                                            </button>
                                        </td>
                                        <td><?php echo $cliente['id']; ?></td>
                                        <td><?php echo $cliente['usuario']; ?></td>
                                        <td><?php echo $cliente['data']; ?></td>
                                        <td>R$ <?php echo $cliente['lucro']; ?></td>
                                        <td>R$ <?php echo $cliente['total']; ?></td>
                                    </tr>
                                <?php endforeach; ?>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
                <div class="table-summary">
                    <div class="summary-row">
                        <span class="summary-label">Total Lucro:</span>
                        <span class="summary-value">R$ <?php echo $dadosAtivos['clientesvencidos_amanha_lucro']; ?></span>
                    </div>
                    <div class="summary-row mt-2">
                        <span class="summary-label">Faturamento:</span>
                        <span class="summary-value">R$ <?php echo $dadosAtivos['clientesvencidos_amanha_valor_total']; ?></span>
                    </div>
                </div>
            </div>
        </div>
        
        <!-- Renovados Este Mês -->
        <div class="col-lg-6 mb-4">
            <div class="data-table-container">
                <div class="table-header">
                    <h5 class="table-title">
                        <i class="fas fa-check-circle me-2 text-success"></i>
                        Renovados Este Mês
                    </h5>
                </div>
                <div class="scrollable-table">
                    <table class="table futuristic-table mb-0">
                        <thead>
                            <tr>
                                <th style="width: 10%;">ID</th>
                                <th>Usuário</th>
                                <th style="width: 20%;">Vencimento</th>
                                <th style="width: 20%;">Lucro</th>
                                <th style="width: 20%;">Valor</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if (empty($dadosAtivos['clientesrenovados_lista'])): ?>
                                <tr>
                                    <td colspan="5" class="text-center" style="background-color: transparent; padding: 20px;">
                                        <i class="fas fa-info-circle me-2"></i>
                                        Não há clientes renovados este mês
                                    </td>
                                </tr>
                            <?php else: ?>
                                <?php foreach ($dadosAtivos['clientesrenovados_lista'] as $cliente): ?>
                                    <tr>
                                        <td><?php echo $cliente['id']; ?></td>
                                        <td><?php echo $cliente['usuario']; ?></td>
                                        <td><?php echo $cliente['data']; ?></td>
                                        <td>R$ <?php echo $cliente['lucro']; ?></td>
                                        <td>R$ <?php echo $cliente['total']; ?></td>
                                    </tr>
                                <?php endforeach; ?>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
                <div class="table-summary">
                    <div class="summary-row">
                        <span class="summary-label">Total Lucro:</span>
                        <span class="summary-value">R$ <?php echo $dadosAtivos['clientesrenovados_lista_valor']; ?></span>
                    </div>
                    <div class="summary-row mt-2">
                        <span class="summary-label">Faturamento:</span>
                        <span class="summary-value">R$ <?php echo $dadosAtivos['clientesrenovados_lista_valor_total']; ?></span>
                    </div>
                </div>
            </div>
        </div>
        <!-- Vencidos Este Mês -->
        <div class="col-lg-6 mb-4">
            <div class="data-table-container">
                <div class="table-header">
                    <h5 class="table-title">
                        <i class="fas fa-times-circle me-2 text-danger"></i>
                        Vencidos Este Mês
                    </h5>
                </div>
                <div class="scrollable-table">
                    <table class="table futuristic-table mb-0">
                        <thead>
                            <tr>
                                <th style="width: 22%;">Ações</th>
                                <th style="width: 10%;">ID</th>
                                <th>Usuário</th>
                                <th style="width: 20%;">Vencimento</th>
                                <th style="width: 15%;">Lucro</th>
                                <th style="width: 15%;">Valor</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if (empty($dadosAtivos['clientesvencidos_este_mes_lista'])): ?>
                                <tr>
                                    <td colspan="6" class="text-center" style="background-color: transparent; padding: 20px;">
                                        <i class="fas fa-info-circle me-2"></i>
                                        Não há clientes vencidos este mês
                                    </td>
                                </tr>
                            <?php else: ?>
                                <?php foreach ($dadosAtivos['clientesvencidos_este_mes_lista'] as $cliente): ?>
                                    <tr>
                                        <td>
                                            <button type="button" class="action-btn" 
                                                    onclick='modal_master("api/clientes.php", "renovar_cliente", "<?php echo $cliente['id']; ?>", "usuario", "<?php echo $cliente['usuario']; ?>")'>
                                                <i class="fas fa-sync-alt me-1"></i>Renovar
                                            </button>
                                        </td>
                                        <td><?php echo $cliente['id']; ?></td>
                                        <td><?php echo $cliente['usuario']; ?></td>
                                        <td><?php echo $cliente['data']; ?></td>
                                        <td>R$ <?php echo $cliente['lucro']; ?></td>
                                        <td>R$ <?php echo $cliente['total']; ?></td>
                                    </tr>
                                <?php endforeach; ?>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Modal Master -->
<div class="modal fade" id="modal_master" tabindex="-1" aria-labelledby="modal_master" aria-hidden="true">
    <div class="modal-dialog" role="document">
        <div class="modal-content" style="background: var(--futuristic-sidebar-bg); border: 1px solid var(--futuristic-border); border-radius: 12px;">
            <div class="modal-header" id="modal_master-header" style="background: var(--futuristic-header-bg); border-bottom: 1px solid var(--futuristic-border);">
                <h5 class="modal-title" id="modal_master-titulo" style="color: var(--futuristic-text);"></h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <form id="modal_master_form" onsubmit="event.preventDefault();" autocomplete="off">
                <div id="modal_master-body" class="modal-body overflow-auto" style="max-height: 421px; color: var(--futuristic-text);"></div>
                <div id="modal_master-footer" class="modal-footer" style="border-top: 1px solid var(--futuristic-border);"></div>
            </form>
        </div>
    </div>
</div>

<script>
// Add some futuristic interactions
document.addEventListener('DOMContentLoaded', function() {
    // Add hover effects to cards
    const cards = document.querySelectorAll('.futuristic-card');
    cards.forEach(card => {
        card.addEventListener('mouseenter', function() {
            this.style.transform = 'translateY(-5px) scale(1.02)';
        });
        
        card.addEventListener('mouseleave', function() {
            this.style.transform = 'translateY(0) scale(1)';
        });
    });
    
    // Add click animation to action buttons
    const actionBtns = document.querySelectorAll('.action-btn');
    actionBtns.forEach(btn => {
        btn.addEventListener('click', function() {
            this.style.transform = 'scale(0.95)';
            setTimeout(() => {
                this.style.transform = 'scale(1)';
            }, 150);
        });
    });
    
    // Add loading animation for online status
    const onlineStatus = document.querySelectorAll('.online-status');
    onlineStatus.forEach(status => {
        status.addEventListener('click', function() {
            const originalText = this.textContent;
            this.textContent = 'Verificando...';
            this.style.opacity = '0.7';
            
            setTimeout(() => {
                this.textContent = originalText;
                this.style.opacity = '1';
            }, 2000);
        });
    });
    
    // Animate metric values on page load
    const metricValues = document.querySelectorAll('.metric-value');
    metricValues.forEach(value => {
        const finalValue = parseInt(value.textContent);
        if (!isNaN(finalValue)) {
            let currentValue = 0;
            const increment = finalValue / 50;
            const timer = setInterval(() => {
                currentValue += increment;
                if (currentValue >= finalValue) {
                    currentValue = finalValue;
                    clearInterval(timer);
                }
                value.textContent = Math.floor(currentValue);
            }, 30);
        }
    });
    
    // Add real-time clock to header if needed
    function updateClock() {
        const now = new Date();
        const timeString = now.toLocaleTimeString('pt-BR');
        const clockElement = document.getElementById('real-time-clock');
        if (clockElement) {
            clockElement.textContent = timeString;
        }
    }
    
    // Update clock every second
    setInterval(updateClock, 1000);
    updateClock(); // Initial call
    
    // Add particles effect to background (optional)
    function createParticle() {
        const particle = document.createElement('div');
        particle.style.position = 'fixed';
        particle.style.width = '2px';
        particle.style.height = '2px';
        particle.style.background = 'var(--futuristic-accent)';
        particle.style.borderRadius = '50%';
        particle.style.opacity = '0.3';
        particle.style.pointerEvents = 'none';
        particle.style.zIndex = '1';
        particle.style.left = Math.random() * window.innerWidth + 'px';
        particle.style.top = '-10px';
        document.body.appendChild(particle);
        
        let position = -10;
        const speed = Math.random() * 2 + 1;
        
        function animateParticle() {
            position += speed;
            particle.style.top = position + 'px';
            
            if (position > window.innerHeight) {
                document.body.removeChild(particle);
            } else {
                requestAnimationFrame(animateParticle);
            }
        }
        
        animateParticle();
    }
    
    // Create particles occasionally (uncomment to enable)
    // setInterval(createParticle, 5000);
});

// Function to refresh dashboard data via AJAX (optional)
function refreshDashboard() {
    // This can be used to refresh dashboard data without page reload
    const refreshBtn = document.getElementById('refresh-dashboard');
    if (refreshBtn) {
        refreshBtn.addEventListener('click', function() {
            this.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Atualizando...';
            this.disabled = true;
            
            // Simulate AJAX call
            setTimeout(() => {
                this.innerHTML = '<i class="fas fa-sync-alt"></i> Atualizar';
                this.disabled = false;
                // Here you would typically make an AJAX call to refresh data
                location.reload(); // For now, just reload the page
            }, 2000);
        });
    }
}

// Initialize refresh functionality
refreshDashboard();

// Add keyboard shortcuts
document.addEventListener('keydown', function(e) {
    // Ctrl + R to refresh dashboard
    if (e.ctrlKey && e.key === 'r') {
        e.preventDefault();
        const refreshBtn = document.getElementById('refresh-dashboard');
        if (refreshBtn) {
            refreshBtn.click();
        }
    }
    
    // Escape to close modals
    if (e.key === 'Escape') {
        const activeModal = document.querySelector('.modal.show');
        if (activeModal) {
            const modal = bootstrap.Modal.getInstance(activeModal);
            if (modal) {
                modal.hide();
            }
        }
    }
});

// Add smooth scrolling for internal links
document.querySelectorAll('a[href^="#"]').forEach(anchor => {
    anchor.addEventListener('click', function (e) {
        e.preventDefault();
        const target = document.querySelector(this.getAttribute('href'));
        if (target) {
            target.scrollIntoView({
                behavior: 'smooth',
                block: 'start'
            });
        }
    });
});
</script>

</body>
</html>