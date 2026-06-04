<?php
require_once(__DIR__ . '/api/controles/auth_check.php');

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    header('Content-Type: application/json; charset=utf-8');
    
    try {
        require_once(__DIR__ . '/api/controles/db.php');
        $pdo = conectar_bd();
        if (!$pdo) throw new Exception('Falha ao conectar ao banco');

        $epg_normalize_name = function ($value) {
            if (!is_string($value)) return '';
            $value = trim($value);
            if ($value === '') return '';
            $value = mb_strtolower($value, 'UTF-8');
            $trans = @iconv('UTF-8', 'ASCII//TRANSLIT//IGNORE', $value);
            if ($trans !== false && is_string($trans) && $trans !== '') {
                $value = $trans;
            }
            $value = preg_replace('/\[[^\]]*\]|\([^\)]*\)/', ' ', $value);
            $value = preg_replace('/\b(uhd|fhd|hd|sd|4k|hevc|h265|h264|aac|mp3)\b/i', ' ', $value);
            $value = preg_replace('/\b\d{3,4}p\b/i', ' ', $value);
            $value = preg_replace('/[^a-z0-9\s]/', ' ', $value);
            $value = preg_replace('/\s+/', ' ', $value);
            return trim($value);
        };
        
        $action = $_POST['action'] ?? '';
        
        switch ($action) {
            case 'get_counts':
                $streams = $pdo->query("SELECT COUNT(*) FROM streams WHERE epg_channel_id IS NULL OR epg_channel_id = ''")->fetchColumn();
                $assigned = $pdo->query("SELECT COUNT(*) FROM streams WHERE epg_channel_id IS NOT NULL AND epg_channel_id != ''")->fetchColumn();
                $epg = $pdo->query("SELECT COUNT(*) FROM epg_channels")->fetchColumn();
                echo json_encode(['success' => true, 'counts' => ['streams' => (int)$streams, 'assigned' => (int)$assigned, 'epg' => (int)$epg]]);
                exit;
                
            case 'get_streams_without_epg':
                $page = max(1, (int)($_POST['page'] ?? 1));
                $search = trim($_POST['search'] ?? '');
                $limit = 20;
                $offset = ($page - 1) * $limit;
                
                $where = "WHERE (s.epg_channel_id IS NULL OR s.epg_channel_id = '')";
                $params = [];
                if ($search) {
                    $where .= " AND s.name LIKE ?";
                    $params[] = "%$search%";
                }
                
                $countStmt = $pdo->prepare("SELECT COUNT(*) FROM streams s $where");
                $countStmt->execute($params);
                $total = (int)$countStmt->fetchColumn();
                $totalPages = ceil($total / $limit);
                
                $stmt = $pdo->prepare("SELECT s.id, s.name, s.epg_channel_id FROM streams s $where ORDER BY s.name LIMIT $limit OFFSET $offset");
                $stmt->execute($params);
                $streams = $stmt->fetchAll(PDO::FETCH_ASSOC);
                
                // Mapear sugestões de EPG
                $epgMap = [];
                if ($streams) {
                    $epgStmt = $pdo->query("SELECT id, name, display_name FROM epg_channels");
                    $epgChannels = $epgStmt->fetchAll(PDO::FETCH_ASSOC);
                    foreach ($epgChannels as $epg) {
                        $n1 = $epg_normalize_name($epg['name'] ?? '');
                        if ($n1 !== '') $epgMap[$n1] = $epg;
                        $n2 = $epg_normalize_name($epg['display_name'] ?? '');
                        if ($n2 !== '') $epgMap[$n2] = $epg;
                    }
                }
                
                echo json_encode([
                    'success' => true,
                    'streams' => $streams,
                    'epgMap' => $epgMap,
                    'pagination' => ['page' => $page, 'total_pages' => $totalPages, 'total' => $total]
                ]);
                exit;
                
            case 'get_assigned_streams':
                $page = max(1, (int)($_POST['page'] ?? 1));
                $search = trim($_POST['search'] ?? '');
                $limit = 20;
                $offset = ($page - 1) * $limit;
                
                $where = "WHERE s.epg_channel_id IS NOT NULL AND s.epg_channel_id != ''";
                $params = [];
                if ($search) {
                    $where .= " AND (s.name LIKE ? OR ec.name LIKE ?)";
                    $params[] = "%$search%";
                    $params[] = "%$search%";
                }
                
                $countStmt = $pdo->prepare("SELECT COUNT(*) FROM streams s LEFT JOIN epg_channels ec ON s.epg_channel_id = ec.id $where");
                $countStmt->execute($params);
                $total = (int)$countStmt->fetchColumn();
                $totalPages = ceil($total / $limit);
                
                $stmt = $pdo->prepare("
                    SELECT s.id, s.name, s.epg_channel_id, ec.name as epg_channel_name 
                    FROM streams s 
                    LEFT JOIN epg_channels ec ON s.epg_channel_id = ec.id 
                    $where 
                    ORDER BY s.name 
                    LIMIT $limit OFFSET $offset
                ");
                $stmt->execute($params);
                $streams = $stmt->fetchAll(PDO::FETCH_ASSOC);
                
                echo json_encode([
                    'success' => true,
                    'streams' => $streams,
                    'pagination' => ['page' => $page, 'total_pages' => $totalPages, 'total' => $total]
                ]);
                exit;
                
            case 'get_epg_channels':
                $page = max(1, (int)($_POST['page'] ?? 1));
                $search = trim($_POST['search'] ?? '');
                $limit = 50;
                $offset = ($page - 1) * $limit;
                
                $where = "WHERE 1=1";
                $params = [];
                if ($search) {
                    $where .= " AND (name LIKE ? OR display_name LIKE ?)";
                    $params[] = "%$search%";
                    $params[] = "%$search%";
                }
                
                $countStmt = $pdo->prepare("SELECT COUNT(*) FROM epg_channels $where");
                $countStmt->execute($params);
                $total = (int)$countStmt->fetchColumn();
                $totalPages = ceil($total / $limit);
                
                $stmt = $pdo->prepare("SELECT id, name, display_name FROM epg_channels $where ORDER BY name LIMIT $limit OFFSET $offset");
                $stmt->execute($params);
                $channels = $stmt->fetchAll(PDO::FETCH_ASSOC);
                
                echo json_encode([
                    'success' => true,
                    'channels' => $channels,
                    'pagination' => ['page' => $page, 'total_pages' => $totalPages, 'total' => $total]
                ]);
                exit;
                
            case 'auto_associate':
                $pdo->beginTransaction();
                
                // Buscar streams sem EPG
                $stmt = $pdo->query("SELECT id, name FROM streams WHERE epg_channel_id IS NULL OR epg_channel_id = ''");
                $streams = $stmt->fetchAll(PDO::FETCH_ASSOC);
                
                // Buscar canais EPG
                $epgStmt = $pdo->query("SELECT id, name, display_name FROM epg_channels");
                $epgChannels = $epgStmt->fetchAll(PDO::FETCH_ASSOC);
                
                // Criar mapa de normalização
                $epgMap = [];
                foreach ($epgChannels as $epg) {
                    $n1 = $epg_normalize_name($epg['name'] ?? '');
                    if ($n1 !== '') $epgMap[$n1] = $epg['id'];
                    $n2 = $epg_normalize_name($epg['display_name'] ?? '');
                    if ($n2 !== '') $epgMap[$n2] = $epg['id'];
                }

                $epgKeys = array_keys($epgMap);
                usort($epgKeys, function ($a, $b) {
                    return strlen($b) <=> strlen($a);
                });
                
                $updated = 0;
                $messages = [];
                
                foreach ($streams as $stream) {
                    $normalizedName = $epg_normalize_name($stream['name'] ?? '');
                    if ($normalizedName === '') continue;

                    $matchedId = null;

                    if (isset($epgMap[$normalizedName])) {
                        $matchedId = $epgMap[$normalizedName];
                    } else {
                        foreach ($epgKeys as $key) {
                            if (strlen($key) < 4) continue;
                            if (strpos($normalizedName, $key) !== false || strpos($key, $normalizedName) !== false) {
                                $matchedId = $epgMap[$key];
                                break;
                            }
                        }
                    }

                    if ($matchedId !== null) {
                        $stmt = $pdo->prepare("UPDATE streams SET epg_channel_id = ? WHERE id = ?");
                        if ($stmt->execute([$matchedId, $stream['id']])) {
                            $updated++;
                            $messages[] = "✅ Associado: {$stream['name']} → EPG ID: {$matchedId}";
                        }
                    }
                }
                
                $pdo->commit();
                
                echo json_encode([
                    'success' => true,
                    'updated' => $updated,
                    'messages' => $messages
                ]);
                exit;
                
            case 'save_associations':
                $associations = json_decode($_POST['associations'] ?? '[]', true);
                if (!is_array($associations)) throw new Exception('Dados inválidos');
                
                $pdo->beginTransaction();
                $saved = 0;
                
                foreach ($associations as $assoc) {
                    $streamId = (int)($assoc['streamId'] ?? 0);
                    $epgId = trim($assoc['epgId'] ?? '');
                    
                    if ($streamId > 0) {
                        $stmt = $pdo->prepare("UPDATE streams SET epg_channel_id = ? WHERE id = ?");
                        if ($stmt->execute([$epgId, $streamId])) {
                            $saved++;
                        }
                    }
                }
                
                $pdo->commit();
                
                echo json_encode(['success' => true, 'saved' => $saved]);
                exit;
                
            case 'clear_associations':
                $pdo->beginTransaction();
                $cleared = $pdo->exec("UPDATE streams SET epg_channel_id = NULL");
                $pdo->commit();
                
                echo json_encode(['success' => true, 'message' => "$cleared associações limpas"]);
                exit;
                
            default:
                throw new Exception('Ação inválida');
        }
    } catch (Exception $e) {
        if (isset($pdo) && $pdo->inTransaction()) $pdo->rollBack();
        http_response_code(500);
        echo json_encode(['success' => false, 'message' => $e->getMessage()]);
    }
    exit;
}
?>
<?php require_once(__DIR__ . '/menu.php'); ?>

<main class="active overflow-auto overflow-x-hidden page-content w-100" style="min-height: 100vh;">
  <div class="container-fluid px-0">

    <script src="//cdn.tailwindcss.com"></script>
    <script defer src="//cdn.jsdelivr.net/npm/alpinejs@3.x.x/dist/cdn.min.js"></script>
    <script src="//cdn.jsdelivr.net/npm/sweetalert2@11"></script>

    <style>
      :root {
        --primary: #6366f1;
        --secondary: #a855f7;
        --success: #22c55e;
        --warning: #f59e0b;
        --danger: #ef4444;
        --dark: #1e293b;
        --light: #f8fafc;
      }

      html, body {
        background-color: var(--futuristic-bg) !important;
        font-family: 'Inter', system-ui, -apple-system, sans-serif;
        overflow-x: hidden;
      }

      [data-theme="light"] html,
      [data-theme="light"] body {
        background-color: #f1f5f9 !important;
      }

      [data-theme="dark"] main.page-content,
      [data-theme="dark"] main.container-fluid,
      [data-theme="dark"] #main-content-wrapper {
        background-color: var(--futuristic-bg) !important;
      }

      [data-theme="dark"] footer {
        background-color: var(--futuristic-bg) !important;
        border-top-color: rgba(148, 163, 184, 0.18) !important;
        color: rgba(148, 163, 184, 0.95) !important;
      }

      [data-theme="dark"] .bg-white,
      [data-theme="dark"] .bg-slate-50,
      [data-theme="dark"] .bg-gray-50,
      [data-theme="dark"] .bg-zinc-50,
      [data-theme="dark"] .bg-slate-100,
      [data-theme="dark"] .bg-gray-100,
      [data-theme="dark"] .bg-zinc-100,
      [data-theme="dark"] .bg-slate-200,
      [data-theme="dark"] .bg-gray-200,
      [data-theme="dark"] .bg-zinc-200,
      [data-theme="dark"] .bg-blue-50,
      [data-theme="dark"] .bg-indigo-50,
      [data-theme="dark"] .bg-purple-50,
      [data-theme="dark"] .bg-sky-50 {
        background-color: rgba(255, 255, 255, 0.06) !important;
      }

      [data-theme="dark"] [class*="bg-gray-50/"],
      [data-theme="dark"] [class*="bg-slate-50/"],
      [data-theme="dark"] [class*="bg-white/"],
      [data-theme="dark"] [class*="bg-gray-100/"],
      [data-theme="dark"] [class*="bg-slate-100/"],
      [data-theme="dark"] [class*="bg-gray-200/"],
      [data-theme="dark"] [class*="bg-slate-200/"],
      [data-theme="dark"] [class*="bg-zinc-200/"],
      [data-theme="dark"] [class*="bg-gray-300/"],
      [data-theme="dark"] [class*="bg-slate-300/"] {
        background-color: rgba(255, 255, 255, 0.06) !important;
      }

      [data-theme="dark"] .text-slate-800,
      [data-theme="dark"] .text-slate-900,
      [data-theme="dark"] .text-gray-800,
      [data-theme="dark"] .text-gray-900 {
        color: rgba(226, 232, 240, 0.95) !important;
      }

      [data-theme="dark"] .text-slate-500,
      [data-theme="dark"] .text-slate-600,
      [data-theme="dark"] .text-gray-500,
      [data-theme="dark"] .text-gray-600,
      [data-theme="dark"] .text-gray-700 {
        color: rgba(148, 163, 184, 0.95) !important;
      }

      [data-theme="dark"] .border-slate-100,
      [data-theme="dark"] .border-slate-200,
      [data-theme="dark"] .border-gray-100,
      [data-theme="dark"] .border-gray-200,
      [data-theme="dark"] .border-gray-300 {
        border-color: rgba(148, 163, 184, 0.18) !important;
      }

      [data-theme="dark"] [class*="border-white"],
      [data-theme="dark"] .border-white,
      [data-theme="dark"] .border-white\/50,
      [data-theme="dark"] .border-white\/40,
      [data-theme="dark"] .border-white\/30,
      [data-theme="dark"] .border-white\/20,
      [data-theme="dark"] .border-white\/10 {
        border-color: rgba(148, 163, 184, 0.18) !important;
      }

      html {
        overflow-x: hidden;
      }

      .glass {
        background: rgba(255, 255, 255, 0.8);
        backdrop-filter: blur(12px);
        -webkit-backdrop-filter: blur(12px);
        border: 1px solid rgba(255, 255, 255, 0.3);
      }

      [data-theme="dark"] .glass {
        background: rgba(255, 255, 255, 0.06) !important;
        border: 1px solid rgba(148, 163, 184, 0.18) !important;
        box-shadow: none !important;
      }

      .tab-content {
        display: none;
      }

      .tab-content.active {
        display: block;
        animation: fadeIn 0.3s ease-out;
      }

      @keyframes fadeIn {
        from { opacity: 0; transform: translateY(5px); }
        to { opacity: 1; transform: translateY(0); }
      }

      .loading-spinner {
        border: 3px solid #f3f3f3;
        border-top: 3px solid var(--primary);
        border-radius: 50%;
        width: 30px;
        height: 30px;
        animation: spin 1s linear infinite;
      }

      @keyframes spin {
        0% { transform: rotate(0deg); }
        100% { transform: rotate(360deg); }
      }

      .custom-scrollbar::-webkit-scrollbar { width: 6px; }
      .custom-scrollbar::-webkit-scrollbar-track { background: transparent; }
      .custom-scrollbar::-webkit-scrollbar-thumb { background: #cbd5e1; border-radius: 10px; }
      .custom-scrollbar::-webkit-scrollbar-thumb:hover { background: #94a3b8; }

      .card-stat {
        transition: transform 0.2s, box-shadow 0.2s;
      }

      .card-stat:hover {
        transform: translateY(-2px);
        box-shadow: 0 10px 15px -3px rgba(0, 0, 0, 0.1);
      }
    </style>

    <div class="container mx-auto p-4 lg:p-6 max-w-7xl">

      <!-- Header -->
      <header class="mb-8 p-6 rounded-2xl glass shadow-sm border border-white/50 relative overflow-hidden">
        <div class="absolute top-0 right-0 -mt-8 -mr-8 w-32 h-32 bg-indigo-500/10 rounded-full blur-3xl"></div>
        <div class="absolute bottom-0 left-0 -mb-8 -ml-8 w-32 h-32 bg-purple-500/10 rounded-full blur-3xl"></div>
        <div class="flex flex-col md:flex-row md:items-center justify-between gap-4 relative z-10">
          <div class="flex items-center space-x-4">
            <div class="p-3 bg-gradient-to-br from-indigo-600 to-purple-600 rounded-xl shadow-lg shadow-indigo-200">
              <i class="fas fa-link text-white text-xl"></i>
            </div>
            <div>
              <h1 class="text-2xl font-bold text-slate-800 tracking-tight">Associação de EPG</h1>
              <p class="text-slate-500 text-sm font-medium">Sincronize transmissões com guias de programação</p>
            </div>
          </div>
          <div class="flex items-center bg-slate-100/50 px-4 py-2 rounded-full border border-slate-200 shadow-inner">
            <i class="far fa-clock text-slate-400 mr-2"></i>
            <span class="text-xs font-bold text-slate-600" id="currentDateTime">--/--/-- --:--:--</span>
          </div>
        </div>
      </header>

      <!-- Cartões de Estatísticas -->
      <div class="grid grid-cols-1 md:grid-cols-3 gap-6 mb-8" id="statsCards">
        <div class="col-span-full py-12 flex flex-col items-center justify-center bg-white/50 rounded-2xl border-2 border-dashed border-slate-200">
          <div class="loading-spinner mb-4"></div>
          <p class="text-slate-500 font-medium">Carregando painel de controle...</p>
        </div>
      </div>

      <!-- Painel de Ações Rápidas -->
      <div class="mb-8 grid grid-cols-1 lg:grid-cols-4 gap-6">

        <!-- Ferramentas -->
        <div class="lg:col-span-1 bg-white p-6 rounded-2xl shadow-sm border border-slate-200">
          <h2 class="text-sm font-bold text-slate-800 uppercase tracking-wider mb-4 flex items-center">
            <i class="fas fa-tools mr-2 text-indigo-500"></i> Ferramentas
          </h2>
          <div class="space-y-3">
            <button id="autoAssociateBtn"
              class="w-full px-4 py-2 bg-slate-100 text-slate-600 rounded-xl font-bold text-sm hover:bg-slate-200 transition-all flex items-center justify-center group">
              <i class="fas fa-magic mr-2 group-hover:rotate-12 transition-transform"></i> Auto-Associar
            </button>

            <button id="clearAssociationsBtn"
              class="w-full px-4 py-2 bg-white text-slate-600 border border-slate-200 rounded-xl font-bold text-sm hover:bg-slate-50 hover:text-rose-600 hover:border-rose-200 transition-all flex items-center justify-center">
              <i class="fas fa-trash-alt mr-2"></i> Limpar Tudo
            </button>

            <button id="saveAllBtn"
              class="hidden w-full px-4 py-2 bg-indigo-600 text-white rounded-xl font-bold text-sm hover:bg-indigo-700 transition-all shadow-md shadow-indigo-100 flex items-center justify-center">
              <i class="fas fa-save mr-2"></i> Salvar (0)
            </button>

            <button onclick="refreshPage()"
              class="w-full px-4 py-2 bg-slate-100 text-slate-600 rounded-xl font-bold text-sm hover:bg-slate-200 transition-all flex items-center justify-center">
              <i class="fas fa-sync-alt mr-2"></i> Atualizar
            </button>
          </div>
        </div>

        <!-- Seção Principal de Abas -->
        <div class="lg:col-span-3 bg-white rounded-2xl shadow-sm border border-slate-200 overflow-hidden flex flex-col">
          <div class="px-6 py-4 bg-slate-50/50 border-b border-slate-200 flex flex-col sm:flex-row sm:items-center justify-between gap-4">
            <div class="flex items-center space-x-2" id="tabButtons">
              <div class="flex space-x-1 p-1 bg-slate-200/50 rounded-xl">
                <div class="h-8 w-64 bg-slate-300 animate-pulse rounded-lg"></div>
              </div>
            </div>
          </div>

          <div class="flex-1 min-h-[450px] relative">
            <!-- Tab: Streams sem EPG -->
            <div id="tab-streams" class="tab-content h-full p-6">
              <div class="flex flex-col items-center justify-center h-full text-slate-400">
                <div class="loading-spinner mb-4"></div>
                <p class="font-medium">Carregando transmissões pendentes...</p>
              </div>
            </div>

            <!-- Tab: Streams com EPG -->
            <div id="tab-assigned" class="tab-content h-full p-6">
              <div class="flex flex-col items-center justify-center h-full text-slate-400">
                <div class="loading-spinner mb-4"></div>
                <p class="font-medium">Carregando lista de associados...</p>
              </div>
            </div>

            <!-- Tab: Canais EPG -->
            <div id="tab-epg" class="tab-content h-full p-6">
              <div class="flex flex-col items-center justify-center h-full text-slate-400">
                <div class="loading-spinner mb-4"></div>
                <p class="font-medium">Carregando banco de canais EPG...</p>
              </div>
            </div>

            <!-- Tab: Logs -->
            <div id="tab-logs" class="tab-content h-full p-6 active">
              <div id="logContainer"
                class="h-full overflow-y-auto custom-scrollbar bg-slate-900 rounded-xl p-4 font-mono text-sm">
                <div class="flex flex-col items-center justify-center h-full text-slate-500">
                  <i class="fas fa-terminal text-3xl mb-4 opacity-20"></i>
                  <p>Aguardando execução de tarefas...</p>
                </div>
              </div>
            </div>
          </div>
        </div>
      </div>

    </div>

    <!-- Modal para associação manual -->
    <div id="assignmentModal" class="fixed inset-0 z-50 hidden overflow-y-auto bg-slate-900/60 backdrop-blur-sm">
      <div class="flex items-center justify-center min-h-screen p-4">
        <div class="bg-white rounded-3xl shadow-2xl w-full max-w-xl overflow-hidden border border-slate-200">
          <div class="bg-gradient-to-r from-indigo-600 to-purple-600 px-6 py-6 border-b border-indigo-500">
            <div class="flex items-center justify-between">
              <div class="flex items-center space-x-3">
                <div class="w-10 h-10 bg-white/20 rounded-xl flex items-center justify-center">
                  <i class="fas fa-edit text-white"></i>
                </div>
                <h5 class="text-white text-xl font-bold">Editar Associação</h5>
              </div>
              <button type="button"
                class="text-white/80 hover:text-white transition-colors p-2 hover:bg-white/10 rounded-lg"
                onclick="closeModal()">
                <i class="fas fa-times text-xl"></i>
              </button>
            </div>
          </div>

          <div class="p-6">
            <!-- Canal Selecionado -->
            <div class="mb-6 p-4 bg-slate-50 rounded-2xl border border-slate-100">
              <div class="text-xs font-bold text-slate-400 uppercase tracking-widest mb-1">Transmissão Selecionada</div>
              <div id="selectedStreamName" class="text-lg font-bold text-slate-800"></div>
              <div class="text-xs text-slate-500 mt-1 flex items-center">
                <i class="fas fa-fingerprint mr-1"></i> ID: <span id="selectedStreamId" class="font-mono ml-1"></span>
              </div>
            </div>

            <div class="mb-6">
              <label class="block text-sm font-bold text-slate-700 mb-2">
                <i class="fas fa-satellite mr-1 text-indigo-500"></i> Buscar Canal no EPG
              </label>
              <div class="relative group mb-4">
                <input type="text" id="epgSearchInput" placeholder="Ex: Globo HD, HBO..."
                  class="w-full pl-10 pr-4 py-3 bg-slate-100 border-none rounded-xl focus:ring-2 focus:ring-indigo-500 transition-all font-medium text-slate-700"
                  onkeyup="searchEPG(this.value)">
                <div class="absolute left-3 top-3.5 text-slate-400 group-focus-within:text-indigo-500 transition-colors">
                  <i class="fas fa-search"></i>
                </div>
              </div>
              <div class="max-h-64 overflow-y-auto custom-scrollbar border border-slate-100 rounded-2xl bg-slate-50/50" id="epgList">
                <!-- Lista injetada via JS -->
              </div>
            </div>

            <div>
              <label class="block text-sm font-bold text-slate-700 mb-2">
                <i class="fas fa-keyboard mr-1 text-slate-400"></i> ID do EPG (Manual)
              </label>
              <div class="flex gap-2">
                <input type="text" id="manualEPGId" placeholder="Ex: Globo.br"
                  class="flex-1 px-4 py-3 bg-slate-100 border-none rounded-xl focus:ring-2 focus:ring-indigo-500 transition-all font-mono text-sm">
                <button onclick="useManualId()"
                  class="px-6 py-3 bg-slate-800 text-white rounded-xl font-bold hover:bg-slate-900 transition-all shadow-lg shadow-slate-200">
                  Aplicar
                </button>
              </div>
            </div>
          </div>

          <div class="px-6 py-5 bg-slate-50 border-t border-slate-100 flex justify-between items-center">
            <button onclick="clearAssociation()"
              class="text-rose-600 font-bold hover:bg-rose-50 px-4 py-2 rounded-xl transition-all flex items-center">
              <i class="fas fa-unlink mr-2"></i>Remover
            </button>
            <div class="flex gap-3">
              <button onclick="closeModal()"
                class="px-6 py-2 text-slate-500 font-bold hover:text-slate-700">Cancelar</button>
              <button onclick="saveAssociation()"
                class="px-8 py-2 bg-gradient-to-r from-indigo-600 to-purple-600 text-white rounded-xl font-bold hover:shadow-lg hover:shadow-indigo-200 transition-all flex items-center">
                <i class="fas fa-check mr-2"></i>Confirmar
              </button>
            </div>
          </div>
        </div>
      </div>
    </div>

    <script src="//cdn.jsdelivr.net/npm/sweetalert2@11"></script>
    <script>
      // Variáveis globais
      let pendingAssociations = new Map();
      let currentStreamId = null;
      let currentStreamName = null;
      let currentEPGId = null;

      // Estado das abas
      const tabState = {
        'streams': { page: 1, totalPages: 1, total: 0, search: '' },
        'assigned': { page: 1, totalPages: 1, total: 0, search: '' },
        'epg': { page: 1, totalPages: 1, total: 0, search: '' }
      };

      function updateDateTime() {
        const now = new Date();
        document.getElementById('currentDateTime').textContent = now.toLocaleDateString('pt-BR') + ' ' + now.toLocaleTimeString('pt-BR');
      }

      async function loadCounts() {
        try {
          const formData = new FormData();
          formData.append('action', 'get_counts');
          const response = await fetch('', { method: 'POST', body: formData });
          const data = await response.json();
          if (data.success) {
            updateStatsCards(data.counts);
            createTabButtons(data.counts);
          }
        } catch (error) {
          console.error('Erro ao carregar estatísticas:', error);
          showError('Erro ao carregar estatísticas: ' + error.message);
        }
      }

      function updateStatsCards(counts) {
        const statsHTML = `
          <div class="card-stat bg-white p-6 rounded-2xl shadow-sm border border-slate-200 flex items-center space-x-4">
            <div class="w-14 h-14 bg-rose-50 rounded-2xl flex items-center justify-center text-rose-500 text-xl shadow-inner border border-rose-100/50">
              <i class="fas fa-unlink"></i>
            </div>
            <div>
              <div class="text-3xl font-black text-slate-800 tabular-nums">${counts.streams}</div>
              <div class="text-[10px] font-bold text-slate-400 uppercase tracking-widest leading-none">Canais Pendentes</div>
            </div>
          </div>
          <div class="card-stat bg-white p-6 rounded-2xl shadow-sm border border-slate-200 flex items-center space-x-4">
            <div class="w-14 h-14 bg-emerald-50 rounded-2xl flex items-center justify-center text-emerald-500 text-xl shadow-inner border border-emerald-100/50">
              <i class="fas fa-link"></i>
            </div>
            <div>
              <div class="text-3xl font-black text-slate-800 tabular-nums">${counts.assigned}</div>
              <div class="text-[10px] font-bold text-slate-400 uppercase tracking-widest leading-none">Canais Associados</div>
            </div>
          </div>
          <div class="card-stat bg-white p-6 rounded-2xl shadow-sm border border-slate-200 flex items-center space-x-4">
            <div class="w-14 h-14 bg-indigo-50 rounded-2xl flex items-center justify-center text-indigo-500 text-xl shadow-inner border border-indigo-100/50">
              <i class="fas fa-database"></i>
            </div>
            <div>
              <div class="text-3xl font-black text-slate-800 tabular-nums">${counts.epg}</div>
              <div class="text-[10px] font-bold text-slate-400 uppercase tracking-widest leading-none">Banco de Dados EPG</div>
            </div>
          </div>
        `;
        document.getElementById('statsCards').innerHTML = statsHTML;
      }

      function createTabButtons(counts) {
        const tabs = [
          { id: 'streams', label: 'Pendentes', count: counts.streams, icon: 'fa-unlink' },
          { id: 'assigned', label: 'Associados', count: counts.assigned, icon: 'fa-link' },
          { id: 'epg', label: 'Banco EPG', count: counts.epg, icon: 'fa-tv' },
          { id: 'logs', label: 'Console', count: null, icon: 'fa-terminal' }
        ];

        const tabButtonsHTML = `
          <div class="flex p-1 bg-slate-200/50 rounded-xl">
            ${tabs.map(tab => `
              <button class="tab-btn px-4 py-2 rounded-lg text-xs font-bold transition-all flex items-center space-x-2 ${tab.id === currentActiveTab ? 'text-indigo-600' : 'text-slate-500 hover:text-slate-700'}"
                      data-tab="${tab.id}" onclick="showTab('${tab.id}')">
                <i class="fas ${tab.icon}"></i>
                <span class="hidden sm:inline">${tab.label}</span>
                ${tab.count !== null ? `<span class="bg-slate-200/50 px-1.5 py-0.5 rounded text-[10px] ml-1">${tab.count}</span>` : ''}
              </button>
            `).join('')}
          </div>
        `;
        document.getElementById('tabButtons').innerHTML = tabButtonsHTML;
      }

      let currentActiveTab = 'streams';

      function showTab(tabName) {
        currentActiveTab = tabName;
        document.querySelectorAll('.tab-content').forEach(tab => tab.classList.remove('active'));
        const selectedTab = document.getElementById(`tab-${tabName}`);
        if (selectedTab) selectedTab.classList.add('active');
        document.querySelectorAll('.tab-btn').forEach(btn => {
          if (btn.getAttribute('data-tab') === tabName) {
            btn.classList.add('text-indigo-600');
            btn.classList.remove('text-slate-500', 'hover:text-slate-700');
          } else {
            btn.classList.remove('text-indigo-600');
            btn.classList.add('text-slate-500', 'hover:text-slate-700');
          }
        });
        switch (tabName) {
          case 'streams': loadStreamsWithoutEPG(); break;
          case 'assigned': loadAssignedStreams(); break;
          case 'epg': loadEPGChannels(); break;
        }
      }

      async function loadStreamsWithoutEPG(page = tabState.streams.page, search = tabState.streams.search) {
        const tabContent = document.getElementById('tab-streams');
        tabContent.innerHTML = `<div class="text-center py-8 text-gray-400"><div class="loading-spinner mx-auto mb-2"></div><p class="text-gray-500">Carregando streams sem EPG...</p></div>`;
        try {
          const formData = new FormData();
          formData.append('action', 'get_streams_without_epg');
          formData.append('page', page);
          formData.append('search', search);
          const response = await fetch('', { method: 'POST', body: formData });
          const data = await response.json();
          if (data.success) {
            tabState.streams.page = data.pagination.page;
            tabState.streams.totalPages = data.pagination.total_pages;
            tabState.streams.total = data.pagination.total;
            renderStreamsWithoutEPG(data.streams, data.epgMap, search);
          } else {
            tabContent.innerHTML = '<div class="text-center py-8 text-red-500">Erro ao carregar streams.</div>';
          }
        } catch (error) {
          console.error('Erro ao carregar streams:', error);
          tabContent.innerHTML = '<div class="text-center py-8 text-red-500">Erro ao carregar streams.</div>';
        }
      }

      function renderStreamsWithoutEPG(streams, epgMap, search = '') {
        let streamsHTML = `
          <div class="mb-6 flex flex-col sm:flex-row gap-4 items-center justify-between">
            <div class="relative w-full sm:w-80 group">
              <input type="text" id="streamsTabSearch" placeholder="Buscar nos pendentes..." value="${search}"
                     class="w-full pl-10 pr-4 py-2 bg-slate-100 border-none rounded-xl focus:ring-2 focus:ring-indigo-500 transition-all text-sm font-medium"
                     onkeyup="if(event.key === 'Enter') searchStreamsTab()">
              <div class="absolute left-3 top-2.5 text-slate-400 group-focus-within:text-indigo-500 transition-colors">
                <i class="fas fa-search text-xs"></i>
              </div>
            </div>
            <div class="text-[10px] font-bold text-slate-400 uppercase tracking-widest">
              Total: <span class="text-slate-700">${tabState.streams.total}</span> itens
            </div>
          </div>
        `;

        if (tabState.streams.total === 0 && !search) {
          document.getElementById('tab-streams').innerHTML = `
            <div class="flex flex-col items-center justify-center h-full text-center py-12">
              <div class="w-20 h-20 bg-emerald-50 text-emerald-500 rounded-full flex items-center justify-center text-3xl mb-4">
                <i class="fas fa-check-double"></i>
              </div>
              <h3 class="text-xl font-bold text-slate-800 mb-1">Tudo em ordem!</h3>
              <p class="text-slate-500 max-w-xs mx-auto">Todas as transmissões já possuem um guia de programação associado.</p>
            </div>
          `;
          return;
        }

        if (streams.length === 0) {
          streamsHTML += `
            <div class="flex flex-col items-center justify-center h-48 text-slate-400">
              <i class="fas fa-search text-3xl mb-3 opacity-20"></i>
              <p class="font-medium">Nenhum stream encontrado para "${search}"</p>
              <button onclick="tabState.streams.search=''; loadStreamsWithoutEPG(1, '')" class="mt-4 text-indigo-500 font-bold hover:underline">Limpar busca</button>
            </div>
          `;
          document.getElementById('tab-streams').innerHTML = streamsHTML;
          return;
        }

        streamsHTML += `<div class="grid grid-cols-1 md:grid-cols-2 gap-4 h-full content-start overflow-y-auto pr-2 custom-scrollbar" style="max-height: 380px;">`;

        streams.forEach(stream => {
          const pendingEPGId = pendingAssociations.get(stream.id);
          const currentEPGIdVal = pendingEPGId !== undefined ? pendingEPGId : stream.epg_channel_id;
          const streamNormalizedName = normalizeChannelName(stream.name);
          let matchInfo = '';
          let cardClass = 'border-slate-100 hover:border-indigo-200 hover:shadow-md';

          if (epgMap && epgMap[streamNormalizedName]) {
            const epg = epgMap[streamNormalizedName];
            matchInfo = `
              <div class="mt-2 flex items-center text-[10px] font-bold text-emerald-600 bg-emerald-50 px-2 py-1 rounded-lg w-fit">
                <i class="fas fa-magic mr-1"></i> Sugestão: ${epg.name}
              </div>
            `;
            cardClass = 'border-emerald-100 bg-emerald-50/20 hover:border-emerald-200';
          }

          if (pendingEPGId !== undefined) cardClass = 'border-amber-200 bg-amber-50/30';

          streamsHTML += `
            <div class="group p-3 rounded-2xl border ${cardClass} transition-all cursor-pointer bg-white relative"
                 onclick="openAssignmentModal(${stream.id}, '${escapeHtml(stream.name).replace(/'/g, "\\'")}', '${currentEPGIdVal || ''}')">
              ${pendingEPGId !== undefined ? '<div class="absolute top-0 right-0 bg-amber-400 text-white text-[9px] font-black px-2 py-0.5 rounded-bl-lg uppercase tracking-widest">Pendente</div>' : ''}
              <div class="flex items-start justify-between">
                <div class="flex items-center space-x-2">
                  <div class="w-8 h-8 bg-slate-100 rounded-lg group-hover:bg-indigo-50 transition-colors flex items-center justify-center">
                    <i class="fas fa-broadcast-tower text-slate-400 group-hover:text-indigo-500 transition-colors text-xs"></i>
                  </div>
                  <h4 class="font-bold text-slate-800" title="${escapeHtml(stream.name)}">${escapeHtml(stream.name || 'Canal sem nome')}</h4>
                </div>
                <span class="text-[10px] font-mono text-slate-400">#${stream.id}</span>
              </div>
              ${matchInfo}
              <div class="mt-2 flex items-center justify-between border-t border-slate-50">
                <div class="text-[10px] font-bold text-indigo-500 uppercase tracking-widest flex items-center">
                  <i class="fas fa-plus-circle mr-1"></i> Associar
                </div>
                ${currentEPGIdVal ? `<code class="text-[10px] text-slate-400 bg-slate-50 px-1.5 py-0.5 rounded">${currentEPGIdVal}</code>` : ''}
              </div>
            </div>
          `;
        });

        streamsHTML += '</div>';
        streamsHTML += `<div class="mt-4 pt-2 border-t border-slate-100">${createPagination('streams', tabState.streams.page, tabState.streams.totalPages)}</div>`;
        document.getElementById('tab-streams').innerHTML = streamsHTML;
      }

      function searchStreamsTab() {
        const searchInput = document.getElementById('streamsTabSearch');
        if (searchInput) {
          tabState.streams.search = searchInput.value;
          tabState.streams.page = 1;
          loadStreamsWithoutEPG(1, searchInput.value);
        }
      }

      async function loadAssignedStreams(page = tabState.assigned.page, search = tabState.assigned.search) {
        const tabContent = document.getElementById('tab-assigned');
        tabContent.innerHTML = `<div class="text-center py-8 text-gray-400"><div class="loading-spinner mx-auto mb-2"></div><p class="text-gray-500">Carregando streams com EPG...</p></div>`;
        try {
          const formData = new FormData();
          formData.append('action', 'get_assigned_streams');
          formData.append('page', page);
          formData.append('search', search);
          const response = await fetch('', { method: 'POST', body: formData });
          const data = await response.json();
          if (data.success) {
            tabState.assigned.page = data.pagination.page;
            tabState.assigned.totalPages = data.pagination.total_pages;
            tabState.assigned.total = data.pagination.total;
            renderAssignedStreams(data.streams, search);
          } else {
            tabContent.innerHTML = '<div class="text-center py-8 text-red-500">Erro ao carregar streams.</div>';
          }
        } catch (error) {
          tabContent.innerHTML = '<div class="text-center py-8 text-red-500">Erro ao carregar streams.</div>';
        }
      }

      function renderAssignedStreams(streams, search = '') {
        let assignedHTML = `
          <div class="mb-6 flex flex-col sm:flex-row gap-4 items-center justify-between">
            <div class="relative w-full sm:w-80 group">
              <input type="text" id="assignedTabSearch" placeholder="Buscar nos associados..." value="${search}"
                     class="w-full pl-10 pr-4 py-2 bg-slate-100 border-none rounded-xl focus:ring-2 focus:ring-indigo-500 transition-all text-sm font-medium"
                     onkeyup="if(event.key === 'Enter') searchAssignedTab()">
              <div class="absolute left-3 top-2.5 text-slate-400 group-focus-within:text-indigo-500 transition-colors">
                <i class="fas fa-search text-xs"></i>
              </div>
            </div>
            <div class="text-[10px] font-bold text-slate-400 uppercase tracking-widest">
              Total: <span class="text-slate-700">${tabState.assigned.total}</span> itens
            </div>
          </div>
        `;

        if (tabState.assigned.total === 0 && !search) {
          document.getElementById('tab-assigned').innerHTML = `
            <div class="flex flex-col items-center justify-center h-full text-center py-12 text-slate-400">
              <i class="fas fa-link-slash text-4xl mb-4 opacity-20"></i>
              <p class="font-medium">Nenhuma associação encontrada.</p>
            </div>
          `;
          return;
        }

        if (streams.length === 0) {
          assignedHTML += `
            <div class="flex flex-col items-center justify-center h-48 text-slate-400">
              <i class="fas fa-search text-3xl mb-3 opacity-20"></i>
              <p class="font-medium">Nenhum associado encontrado para "${search}"</p>
              <button onclick="tabState.assigned.search=''; loadAssignedStreams(1, '')" class="mt-4 text-indigo-500 font-bold hover:underline">Limpar busca</button>
            </div>
          `;
          document.getElementById('tab-assigned').innerHTML = assignedHTML;
          return;
        }

        assignedHTML += '<div class="grid grid-cols-1 md:grid-cols-2 gap-4 h-full content-start overflow-y-auto pr-2 custom-scrollbar" style="max-height: 380px;">';

        streams.forEach(stream => {
          const pendingEPGId = pendingAssociations.get(stream.id);
          const epgId = pendingEPGId !== undefined ? pendingEPGId : stream.epg_channel_id;

          assignedHTML += `
            <div class="group p-4 rounded-2xl border border-slate-100 bg-white hover:border-indigo-200 hover:shadow-md transition-all cursor-pointer"
                 onclick="openAssignmentModal(${stream.id}, '${escapeHtml(stream.name).replace(/'/g, "\\'")}', '${epgId}')">
              <div class="flex items-start justify-between mb-2">
                <div class="flex items-center space-x-2">
                  <div class="w-8 h-8 bg-emerald-50 text-emerald-500 rounded-lg flex items-center justify-center text-sm">
                    <i class="fas fa-link"></i>
                  </div>
                  <h4 class="font-bold text-slate-800 truncate" title="${escapeHtml(stream.name)}">${escapeHtml(stream.name || 'Canal sem nome')}</h4>
                </div>
                <span class="text-[10px] font-mono text-slate-400">#${stream.id}</span>
              </div>
              <div class="bg-indigo-50/30 p-2 rounded-xl border border-indigo-100/50 mt-3">
                <div class="flex items-center justify-between">
                  <span class="text-[10px] font-bold text-indigo-400 uppercase tracking-widest">Canal EPG</span>
                  <code class="text-[10px] bg-indigo-100/50 text-indigo-600 px-1.5 py-0.5 rounded">${epgId}</code>
                </div>
                <div class="text-xs font-bold text-indigo-900 mt-1 truncate">${escapeHtml(stream.epg_channel_name)}</div>
              </div>
              <div class="mt-3 flex justify-end">
                <div class="text-[10px] font-bold text-indigo-500 group-hover:underline underline-offset-4 flex items-center">
                  <i class="fas fa-edit mr-1"></i> Alterar
                </div>
              </div>
            </div>
          `;
        });

        assignedHTML += '</div>';
        assignedHTML += `<div class="mt-4 pt-2 border-t border-slate-100">${createPagination('assigned', tabState.assigned.page, tabState.assigned.totalPages)}</div>`;
        document.getElementById('tab-assigned').innerHTML = assignedHTML;
      }

      function searchAssignedTab() {
        const searchInput = document.getElementById('assignedTabSearch');
        if (searchInput) {
          tabState.assigned.search = searchInput.value;
          tabState.assigned.page = 1;
          loadAssignedStreams(1, searchInput.value);
        }
      }

      async function loadEPGChannels(page = tabState.epg.page, search = tabState.epg.search) {
        const tabContent = document.getElementById('tab-epg');
        tabContent.innerHTML = `<div class="text-center py-8 text-gray-400"><div class="loading-spinner mx-auto mb-2"></div><p class="text-gray-500">Carregando canais EPG...</p></div>`;
        try {
          const formData = new FormData();
          formData.append('action', 'get_epg_channels');
          formData.append('page', page);
          formData.append('search', search);
          const response = await fetch('', { method: 'POST', body: formData });
          const data = await response.json();
          if (data.success) {
            tabState.epg.page = data.pagination.page;
            tabState.epg.totalPages = data.pagination.total_pages;
            tabState.epg.total = data.pagination.total;
            renderEPGChannels(data.channels, search);
          } else {
            tabContent.innerHTML = '<div class="text-center py-8 text-red-500">Erro ao carregar canais EPG.</div>';
          }
        } catch (error) {
          tabContent.innerHTML = '<div class="text-center py-8 text-red-500">Erro ao carregar canais EPG.</div>';
        }
      }

      function renderEPGChannels(channels, search = '') {
        let epgHTML = `
          <div class="mb-6 flex flex-col sm:flex-row gap-4 items-center justify-between">
            <div class="relative w-full sm:w-80 group">
              <input type="text" id="epgTabSearch" placeholder="Filtrar banco de dados..." value="${search}"
                     class="w-full pl-10 pr-4 py-2 bg-slate-100 border-none rounded-xl focus:ring-2 focus:ring-indigo-500 transition-all text-sm font-medium"
                     onkeyup="if(event.key === 'Enter') searchEPGTab()">
              <div class="absolute left-3 top-2.5 text-slate-400 group-focus-within:text-indigo-500 transition-colors">
                <i class="fas fa-search text-xs"></i>
              </div>
            </div>
            <div class="text-[10px] font-bold text-slate-400 uppercase tracking-widest">
              Total: <span class="text-slate-700">${tabState.epg.total}</span> canais
            </div>
          </div>
        `;

        if (channels.length === 0) {
          epgHTML += `
            <div class="flex flex-col items-center justify-center h-48 text-slate-400">
              <i class="fas fa-search text-3xl mb-3 opacity-20"></i>
              <p class="font-medium">Nenhum canal EPG encontrado para "${search}"</p>
              <button onclick="tabState.epg.search=''; loadEPGChannels(1, '')" class="mt-4 text-indigo-500 font-bold hover:underline">Limpar busca</button>
            </div>
          `;
          document.getElementById('tab-epg').innerHTML = epgHTML;
          return;
        }

        epgHTML += '<div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-4 h-full content-start overflow-y-auto pr-2 custom-scrollbar" style="max-height: 380px;">';

        channels.forEach(channel => {
          epgHTML += `
            <div class="p-4 rounded-2xl border border-slate-100 bg-white hover:border-indigo-200 hover:shadow-md transition-all cursor-pointer group"
                 onclick="copyToClipboard('${channel.id}')">
              <div class="flex items-start justify-between mb-3">
                <div class="flex items-center space-x-3">
                  <div class="w-10 h-10 bg-indigo-50 text-indigo-500 rounded-xl flex items-center justify-center">
                    <i class="fas fa-tv text-sm"></i>
                  </div>
                  <div>
                    <h4 class="font-bold text-slate-800 truncate" title="${escapeHtml(channel.name)}">${escapeHtml(channel.name || 'Canal sem nome')}</h4>
                    ${channel.display_name ? `<p class="text-xs text-slate-500 truncate">${escapeHtml(channel.display_name)}</p>` : ''}
                  </div>
                </div>
              </div>
              <div class="bg-slate-50 p-2 rounded-xl border border-slate-100">
                <code class="text-[10px] text-slate-600 break-all">${channel.id}</code>
              </div>
              <div class="mt-3 flex justify-end">
                <div class="text-[10px] font-bold text-indigo-500 group-hover:underline underline-offset-4 flex items-center">
                  <i class="fas fa-copy mr-1"></i> Copiar ID
                </div>
              </div>
            </div>
          `;
        });

        epgHTML += '</div>';
        epgHTML += `<div class="mt-4 pt-2 border-t border-slate-100">${createPagination('epg', tabState.epg.page, tabState.epg.totalPages)}</div>`;
        document.getElementById('tab-epg').innerHTML = epgHTML;
      }

      function searchEPGTab() {
        const searchInput = document.getElementById('epgTabSearch');
        if (searchInput) {
          tabState.epg.search = searchInput.value;
          tabState.epg.page = 1;
          loadEPGChannels(1, searchInput.value);
        }
      }

      function createPagination(tab, currentPage, totalPages) {
        if (totalPages <= 1) return '';
        let html = '<div class="flex justify-center items-center space-x-1">';
        
        if (currentPage > 1) {
          html += `<button onclick="changePage('${tab}', ${currentPage - 1})" class="px-3 py-1 text-xs bg-white border border-slate-200 rounded-lg hover:bg-slate-50">‹</button>`;
        }
        
        const start = Math.max(1, currentPage - 2);
        const end = Math.min(totalPages, currentPage + 2);
        
        for (let i = start; i <= end; i++) {
          const isActive = i === currentPage;
          html += `<button onclick="changePage('${tab}', ${i})" class="px-3 py-1 text-xs ${isActive ? 'bg-indigo-500 text-white' : 'bg-white border border-slate-200 hover:bg-slate-50'} rounded-lg">${i}</button>`;
        }
        
        if (currentPage < totalPages) {
          html += `<button onclick="changePage('${tab}', ${currentPage + 1})" class="px-3 py-1 text-xs bg-white border border-slate-200 rounded-lg hover:bg-slate-50">›</button>`;
        }
        
        html += '</div>';
        return html;
      }

      function changePage(tab, page) {
        tabState[tab].page = page;
        switch (tab) {
          case 'streams': loadStreamsWithoutEPG(page, tabState.streams.search); break;
          case 'assigned': loadAssignedStreams(page, tabState.assigned.search); break;
          case 'epg': loadEPGChannels(page, tabState.epg.search); break;
        }
      }

      function openAssignmentModal(streamId, streamName, currentEPGId) {
        currentStreamId = streamId;
        currentStreamName = streamName;
        currentEPGId = currentEPGId;
        
        document.getElementById('selectedStreamName').textContent = streamName;
        document.getElementById('selectedStreamId').textContent = streamId;
        document.getElementById('manualEPGId').value = currentEPGId || '';
        document.getElementById('epgSearchInput').value = '';
        document.getElementById('epgList').innerHTML = '';
        
        document.getElementById('assignmentModal').classList.remove('hidden');
        document.getElementById('epgSearchInput').focus();
      }

      function closeModal() {
        document.getElementById('assignmentModal').classList.add('hidden');
        currentStreamId = null;
        currentStreamName = null;
        currentEPGId = null;
      }

      async function searchEPG(query) {
        if (!query) {
          document.getElementById('epgList').innerHTML = '';
          return;
        }
        
        try {
          const formData = new FormData();
          formData.append('action', 'get_epg_channels');
          formData.append('page', 1);
          formData.append('search', query);
          const response = await fetch('', { method: 'POST', body: formData });
          const data = await response.json();
          if (data.success && data.channels.length > 0) {
            let listHTML = '';
            data.channels.slice(0, 10).forEach(channel => {
              listHTML += `
                <div class="p-3 hover:bg-indigo-50 cursor-pointer rounded-lg transition-colors" onclick="selectEPGChannel('${channel.id}', '${escapeHtml(channel.name)}')">
                  <div class="flex items-center justify-between">
                    <div>
                      <div class="font-medium text-slate-800">${escapeHtml(channel.name)}</div>
                      ${channel.display_name ? `<div class="text-xs text-slate-500">${escapeHtml(channel.display_name)}</div>` : ''}
                    </div>
                    <code class="text-xs text-slate-500 bg-slate-100 px-2 py-1 rounded">${channel.id}</code>
                  </div>
                </div>
              `;
            });
            document.getElementById('epgList').innerHTML = listHTML;
          } else {
            document.getElementById('epgList').innerHTML = '<div class="p-4 text-center text-slate-500 text-sm">Nenhum canal encontrado</div>';
          }
        } catch (error) {
          console.error('Erro ao buscar canais EPG:', error);
        }
      }

      function selectEPGChannel(channelId, channelName) {
        document.getElementById('manualEPGId').value = channelId;
        document.getElementById('epgList').innerHTML = '';
      }

      function useManualId() {
        const manualId = document.getElementById('manualEPGId').value.trim();
        if (manualId) {
          const streamId = currentStreamId;
          currentEPGId = manualId;
          pendingAssociations.set(streamId, manualId);
          updateSaveButton();
          closeModal();
          showTab('streams');
        }
      }

      function clearAssociation() {
        const streamId = currentStreamId;
        currentEPGId = '';
        document.getElementById('manualEPGId').value = '';
        pendingAssociations.set(streamId, '');
        updateSaveButton();
        closeModal();
        showTab('streams');
      }

      function saveAssociation() {
        const manualId = document.getElementById('manualEPGId').value.trim();
        const streamId = currentStreamId;
        if (!streamId) return;
        currentEPGId = manualId;
        pendingAssociations.set(streamId, manualId);
        updateSaveButton();
        closeModal();
        saveAllAssociations();
      }

      function updateSaveButton() {
        const saveBtn = document.getElementById('saveAllBtn');
        const count = pendingAssociations.size;
        if (count > 0) {
          saveBtn.classList.remove('hidden');
          saveBtn.innerHTML = `<i class="fas fa-save mr-2"></i> Salvar (${count})`;
        } else {
          saveBtn.classList.add('hidden');
        }
      }

      async function saveAllAssociations() {
        if (pendingAssociations.size === 0) return;
        
        const associations = [];
        pendingAssociations.forEach((epgId, streamId) => {
          associations.push({ streamId, epgId });
        });
        
        try {
          const formData = new FormData();
          formData.append('action', 'save_associations');
          formData.append('associations', JSON.stringify(associations));
          const response = await fetch('', { method: 'POST', body: formData });
          const data = await response.json();
          if (data.success) {
            showSuccess(`${data.saved} associações salvas com sucesso!`);
            pendingAssociations.clear();
            updateSaveButton();
            setTimeout(() => location.reload(), 2000);
          } else {
            showError('Erro ao salvar associações');
          }
        } catch (error) {
          showError('Erro ao salvar associações: ' + error.message);
        }
      }

      async function autoAssociate() {
        const btn = document.getElementById('autoAssociateBtn');
        if (btn.disabled) return;
        btn.disabled = true;
        btn.innerHTML = '<i class="fas fa-spinner fa-spin mr-2"></i> Processando...';
        showTab('logs');
        const logContainer = document.getElementById('logContainer');
        logContainer.innerHTML = '<div class="text-center py-4"><div class="loading-spinner mx-auto mb-2"></div><p class="text-gray-500">Processando associações automáticas...</p></div>';
        try {
          const formData = new FormData();
          formData.append('action', 'auto_associate');
          const response = await fetch('', { method: 'POST', body: formData });
          const data = await response.json();
          logContainer.innerHTML = '';
          if (data.messages && data.messages.length > 0) {
            data.messages.forEach(message => {
              const logEntry = document.createElement('div');
              logEntry.innerHTML = message;
              logContainer.appendChild(logEntry);
            });
          }
          logContainer.scrollTop = logContainer.scrollHeight;
          setTimeout(() => {
            btn.disabled = false;
            btn.innerHTML = '<i class="fas fa-magic mr-2"></i> Auto-Associar';
            if (data.updated > 0) {
              showSuccess(`${data.updated} streams associados com sucesso!`);
              setTimeout(() => window.location.reload(), 3000);
            } else {
              showWarning('Nenhuma associação foi feita.');
            }
          }, 1000);
        } catch (error) {
          logContainer.innerHTML = `<div class="p-3 bg-red-100 text-red-800 rounded font-bold"><i class="fas fa-exclamation-triangle mr-2"></i>Erro: ${error.message}</div>`;
          btn.disabled = false;
          btn.innerHTML = '<i class="fas fa-magic mr-2"></i> Auto-Associar';
          showError('Erro ao processar');
        }
      }

      async function clearAllAssociations() {
        const result = await Swal.fire({
          title: 'Limpar todas as associações?',
          text: 'Tem certeza que deseja limpar TODAS as associações EPG?\nEsta ação removerá o epg_channel_id de todos os streams.',
          icon: 'warning', showCancelButton: true, confirmButtonColor: '#d33', cancelButtonColor: '#3085d6',
          confirmButtonText: 'Sim, limpar tudo!', cancelButtonText: 'Cancelar'
        });
        if (!result.isConfirmed) return;

        const btn = document.getElementById('clearAssociationsBtn');
        if (btn.disabled) return;
        btn.disabled = true;
        btn.innerHTML = '<i class="fas fa-spinner fa-spin mr-2"></i> Limpando...';
        showTab('logs');
        const logContainer = document.getElementById('logContainer');
        logContainer.innerHTML = '<div class="text-center py-4"><div class="loading-spinner mx-auto mb-2"></div><p class="text-gray-500">Limpando associações...</p></div>';

        try {
          const formData = new FormData();
          formData.append('action', 'clear_associations');
          const response = await fetch('', { method: 'POST', body: formData });
          const data = await response.json();
          logContainer.innerHTML = `
            <div class="p-3 ${data.success ? 'bg-green-100 text-green-800' : 'bg-red-100 text-red-800'} rounded font-bold">
              <i class="fas ${data.success ? 'fa-check-circle' : 'fa-times-circle'} mr-2"></i>
              ${data.message}
            </div>
          `;
          btn.disabled = false;
          btn.innerHTML = '<i class="fas fa-trash-alt mr-2"></i> Limpar Tudo';
          if (data.success) {
            showSuccess(data.message);
            setTimeout(() => window.location.reload(), 2000);
          } else {
            showError('Erro ao limpar associações');
          }
        } catch (error) {
          logContainer.innerHTML = `<div class="p-3 bg-red-100 text-red-800 rounded font-bold"><i class="fas fa-exclamation-triangle mr-2"></i>Erro: ${error.message}</div>`;
          btn.disabled = false;
          btn.innerHTML = '<i class="fas fa-trash-alt mr-2"></i> Limpar Tudo';
          showError('Erro ao processar');
        }
      }

      function showSuccess(msg) {
        const Toast = Swal.mixin({
          toast: true, position: 'top-end', showConfirmButton: false, timer: 3000,
          timerProgressBar: true, background: '#f8fafc',
          didOpen: (toast) => {
            toast.addEventListener('mouseenter', Swal.stopTimer);
            toast.addEventListener('mouseleave', Swal.resumeTimer);
          }
        });
        Toast.fire({ icon: 'success', title: `<span class="text-slate-800 font-bold text-sm">${msg}</span>` });
      }

      function showError(msg) {
        Swal.fire({
          icon: 'error', title: 'Ops!', text: msg, confirmButtonColor: '#6366f1',
          customClass: { popup: 'rounded-3xl border-none', confirmButton: 'rounded-xl px-8 py-3 font-bold' }
        });
      }

      function showWarning(msg) {
        const Toast = Swal.mixin({
          toast: true, position: 'top-end', showConfirmButton: false, timer: 3000,
          background: '#fffbeb', timerProgressBar: true
        });
        Toast.fire({ icon: 'warning', title: `<span class="text-amber-800 font-bold text-sm">${msg}</span>` });
      }

      function normalizeChannelName(name) {
        if (!name) return '';
        return name.toLowerCase()
          .replace(/\s+4k\s+/gi, ' ')
          .replace(/\s+hd\s+/gi, ' ')
          .replace(/\s+fhd\s+/gi, ' ')
          .replace(/\s+sd\s+/gi, ' ')
          .replace(/[^a-z0-9áéíóúâêîôûãõç\s]/gi, '')
          .replace(/\s+/g, ' ')
          .trim();
      }

      function escapeHtml(text) {
        if (!text) return '';
        const map = { '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#039;' };
        return text.replace(/[&<>"']/g, m => map[m]);
      }

      function copyToClipboard(text) {
        navigator.clipboard.writeText(text).then(() => showSuccess(`ID ${text} copiado!`));
      }

      function refreshPage() {
        showSuccess('Atualizando dados...');
        setTimeout(() => location.reload(), 1000);
      }

      document.addEventListener('DOMContentLoaded', () => {
        updateDateTime();
        setInterval(updateDateTime, 1000);
        loadCounts();
        document.getElementById('saveAllBtn').onclick = saveAllAssociations;
        document.getElementById('autoAssociateBtn').onclick = autoAssociate;
        document.getElementById('clearAssociationsBtn').onclick = clearAllAssociations;
        setTimeout(() => showTab('streams'), 300);
        document.addEventListener('keydown', (e) => { if (e.key === 'Escape') closeModal(); });
      });
    </script>

  </div>
</main>
