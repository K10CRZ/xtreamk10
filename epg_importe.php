<?php
session_start();
if (!isset($_SESSION['nivel_admin']) || (int)$_SESSION['nivel_admin'] !== 1) {
    header('Location: dashboard.php');
    exit;
}

if (isset($_GET['debug']) && (string)$_GET['debug'] === '1') {
    ini_set('display_errors', '1');
    ini_set('display_startup_errors', '1');
    error_reporting(E_ALL);

    register_shutdown_function(function () {
        $err = error_get_last();
        if (!$err) {
            return;
        }
        $fatalTypes = [E_ERROR, E_PARSE, E_CORE_ERROR, E_COMPILE_ERROR];
        if (!in_array((int)$err['type'], $fatalTypes, true)) {
            return;
        }
        if (!headers_sent()) {
            header('Content-Type: text/plain; charset=utf-8');
        }
        echo "EPG IMPORT DEBUG - ERRO FATAL\n";
        echo 'Mensagem: ' . ($err['message'] ?? '') . "\n";
        echo 'Arquivo: ' . ($err['file'] ?? '') . "\n";
        echo 'Linha: ' . ($err['line'] ?? '') . "\n";
    });
}
?>
<?php
require_once('api/controles/auth_check.php');
require_once('menu.php');
?>

<main class="container-fluid">
  <div id="main-content-wrapper">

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
          margin: 0;
          font-family: 'Inter', system-ui, -apple-system, sans-serif;
        }

        [data-theme="light"] html,
        [data-theme="light"] body {
          background-color: #f1f5f9 !important;
        }

        .glass {
          background: rgba(255, 255, 255, 0.8);
          backdrop-filter: blur(12px);
          -webkit-backdrop-filter: blur(12px);
          border: 1px solid rgba(255, 255, 255, 0.3);
        }

        .gradient-bg {
          background: linear-gradient(135deg, #6366f1 0%, #a855f7 100%);
        }

        .card-hover {
          transition: all 0.3s ease;
        }

        .card-hover:hover {
          transform: translateY(-2px);
          box-shadow: 0 10px 15px -3px rgba(0, 0, 0, 0.1);
        }

        .fade-in {
          animation: fadeIn 0.3s ease-out;
        }

        @keyframes fadeIn {
          from { opacity: 0; transform: translateY(10px); }
          to { opacity: 1; transform: translateY(0); }
        }

        .progress-bar {
          transition: width 0.5s ease-in-out;
        }

        .log-entry {
          border-left: 3px solid;
          padding: 8px 12px;
          margin-bottom: 6px;
          font-family: 'Inter', sans-serif;
          font-size: 0.75rem;
          background: white;
          border-radius: 4px;
          box-shadow: 0 1px 2px rgba(0, 0, 0, 0.05);
        }

        [data-theme="dark"] .glass {
          background: rgba(255, 255, 255, 0.06);
          border: 1px solid rgba(148, 163, 184, 0.18);
        }

        [data-theme="dark"] .log-entry {
          background: rgba(255, 255, 255, 0.06);
          box-shadow: none;
          color: rgba(226, 232, 240, 0.95) !important;
        }

        [data-theme="dark"] #logContainer {
          background: rgba(30, 41, 59, 0.8) !important;
          color: rgba(226, 232, 240, 0.95) !important;
          border: 1px solid rgba(148, 163, 184, 0.2) !important;
        }

        [data-theme="dark"] .log-entry * {
          color: rgba(226, 232, 240, 0.95) !important;
        }

        [data-theme="dark"] .log-entry .text-gray-500 {
          color: rgba(226, 232, 240, 0.95) !important;
        }

        [data-theme="dark"] .log-entry .text-gray-600 {
          color: rgba(226, 232, 240, 0.95) !important;
        }

        [data-theme="dark"] .log-entry .text-gray-700 {
          color: rgba(226, 232, 240, 0.95) !important;
        }

        [data-theme="dark"] #logContainer .text-blue-500,
        [data-theme="dark"] #logContainer .text-green-500,
        [data-theme="dark"] #logContainer .text-yellow-500,
        [data-theme="dark"] #logContainer .text-red-500 {
          opacity: 0.9 !important;
        }

        [data-theme="dark"] #logContainer .fa-info-circle,
        [data-theme="dark"] #logContainer .fa-check-circle,
        [data-theme="dark"] #logContainer .fa-exclamation-triangle,
        [data-theme="dark"] #logContainer .fa-times-circle {
          color: rgba(226, 232, 240, 0.95) !important;
        }

        [data-theme="dark"] #logContainer * {
          color: rgba(226, 232, 240, 0.95) !important;
        }

        [data-theme="dark"] #logContainer .text-blue-500 {
          color: #93c5fd !important;
        }

        [data-theme="dark"] #logContainer .text-green-500 {
          color: #86efac !important;
        }

        [data-theme="dark"] #logContainer .text-yellow-500 {
          color: #fde047 !important;
        }

        [data-theme="dark"] #logContainer .text-red-500 {
          color: #fca5a5 !important;
        }

        [data-theme="dark"] .log-entry .text-xs {
          color: rgba(226, 232, 240, 0.95) !important;
        }

        [data-theme="dark"] .log-entry .ml-1 {
          color: rgba(226, 232, 240, 0.95) !important;
        }

        [data-theme="dark"] .log-entry .flex-1 {
          color: rgba(226, 232, 240, 0.95) !important;
        }

        [data-theme="light"] .bg-slate-900,
        [data-theme="light"] .bg-slate-800,
        [data-theme="light"] .bg-gray-900,
        [data-theme="light"] .bg-gray-800,
        [data-theme="light"] .bg-zinc-900,
        [data-theme="light"] .bg-zinc-800 {
          background-color: #ffffff !important;
        }

        [data-theme="light"] .text-slate-100,
        [data-theme="light"] .text-slate-200,
        [data-theme="light"] .text-gray-100,
        [data-theme="light"] .text-gray-200,
        [data-theme="light"] .text-zinc-100,
        [data-theme="light"] .text-zinc-200 {
          color: #0f172a !important;
        }

        [data-theme="dark"] .bg-white,
        [data-theme="dark"] .bg-slate-50,
        [data-theme="dark"] .bg-gray-50,
        [data-theme="dark"] .bg-zinc-50,
        [data-theme="dark"] .bg-slate-100,
        [data-theme="dark"] .bg-gray-100,
        [data-theme="dark"] .bg-zinc-100,
        [data-theme="dark"] .bg-blue-50,
        [data-theme="dark"] .bg-indigo-50,
        [data-theme="dark"] .bg-purple-50,
        [data-theme="dark"] .bg-sky-50 {
          background-color: rgba(255, 255, 255, 0.06) !important;
        }

        [data-theme="dark"] .text-gray-900,
        [data-theme="dark"] .text-slate-900,
        [data-theme="dark"] .text-zinc-900 {
          color: rgba(226, 232, 240, 0.95) !important;
        }

        [data-theme="dark"] .text-gray-700,
        [data-theme="dark"] .text-gray-600,
        [data-theme="dark"] .text-gray-500,
        [data-theme="dark"] .text-slate-800,
        [data-theme="dark"] .text-slate-500,
        [data-theme="dark"] .text-slate-400,
        [data-theme="dark"] .text-slate-700,
        [data-theme="dark"] .text-slate-600,
        [data-theme="dark"] .text-slate-500 {
          color: rgba(148, 163, 184, 0.95) !important;
        }

        [data-theme="dark"] h1.text-slate-800 {
          color: rgba(226, 232, 240, 0.98) !important;
        }

        [data-theme="dark"] #currentDate {
          color: rgba(226, 232, 240, 0.98) !important;
        }

        [data-theme="dark"] .border-gray-100,
        [data-theme="dark"] .border-gray-200,
        [data-theme="dark"] .border-gray-300,
        [data-theme="dark"] .border-slate-100,
        [data-theme="dark"] .border-slate-200,
        [data-theme="dark"] .border-slate-300,
        [data-theme="dark"] .border-blue-100,
        [data-theme="dark"] .border-blue-200,
        [data-theme="dark"] .border-indigo-100,
        [data-theme="dark"] .border-indigo-200 {
          border-color: rgba(148, 163, 184, 0.18) !important;
        }

        [data-theme="dark"] .border-dashed {
          border-color: rgba(148, 163, 184, 0.28) !important;
        }

        [data-theme="dark"] .text-blue-700,
        [data-theme="dark"] .text-blue-600,
        [data-theme="dark"] .text-indigo-700,
        [data-theme="dark"] .text-indigo-600 {
          color: rgba(147, 197, 253, 0.95) !important;
        }

        [data-theme="dark"] input,
        [data-theme="dark"] select,
        [data-theme="dark"] textarea {
          background-color: rgba(255, 255, 255, 0.06) !important;
          color: rgba(226, 232, 240, 0.95) !important;
          border-color: rgba(148, 163, 184, 0.18) !important;
        }

        [data-theme="dark"] input::placeholder,
        [data-theme="dark"] textarea::placeholder {
          color: rgba(148, 163, 184, 0.8) !important;
        }

        .log-info { border-color: #3b82f6; }
        .log-success { border-color: #10b981; }
        .log-warning { border-color: #f59e0b; }
        .log-error { border-color: #ef4444; }

        .status-dot {
          width: 8px;
          height: 8px;
          border-radius: 50%;
          display: inline-block;
          margin-right: 6px;
        }

        .status-pending { background-color: #f59e0b; }
        .status-processing { background-color: #3b82f6; animation: pulse 1.5s infinite; }
        .status-completed { background-color: #10b981; }
        .status-error { background-color: #ef4444; }

        @keyframes pulse {
          0% { opacity: 1; }
          50% { opacity: 0.5; }
          100% { opacity: 1; }
        }

        .loading-spinner {
          border: 2px solid #f3f3f3;
          border-top: 2px solid var(--primary);
          border-radius: 50%;
          width: 16px;
          height: 16px;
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

        .drop-zone {
          border: 2px dashed #cbd5e1;
          border-radius: 1rem;
          padding: 2rem;
          text-align: center;
          cursor: pointer;
          transition: all 0.3s ease;
          background: #f8fafc;
        }

        .drop-zone.drag-over {
          border-color: var(--primary);
          background-color: #eef2ff;
        }

        [data-theme="dark"] .drop-zone {
          background: rgba(255, 255, 255, 0.06) !important;
          border-color: rgba(148, 163, 184, 0.28) !important;
          color: rgba(226, 232, 240, 0.95) !important;
        }

        [data-theme="dark"] .drop-zone.drag-over {
          border-color: rgba(99, 102, 241, 0.9) !important;
          background-color: rgba(99, 102, 241, 0.14) !important;
        }

        .source-item {
          border-left: 3px solid #e5e7eb;
          transition: all 0.2s ease;
        }

        .source-item:hover {
          border-left-color: #3b82f6;
          background-color: #f9fafb;
        }

        [data-theme="dark"] .source-item:hover {
          background-color: rgba(255, 255, 255, 0.06) !important;
        }

        .source-processed {
          border-left-color: #8b5cf6;
          opacity: 0.7;
        }

        .channel-list {
          max-height: 400px;
          overflow-y: auto;
        }

        .program-grid {
          display: grid;
          grid-template-columns: repeat(auto-fill, minmax(200px, 1fr));
          gap: 10px;
          max-height: 400px;
          overflow-y: auto;
        }

        .program-item {
          background: white;
          border: 1px solid #e5e7eb;
          border-radius: 6px;
          padding: 10px;
          transition: all 0.2s;
        }

        [data-theme="dark"] .program-item {
          background: rgba(255, 255, 255, 0.06) !important;
          border-color: rgba(148, 163, 184, 0.18) !important;
        }

        [data-theme="dark"] #collapseSection .bg-blue-50,
        [data-theme="dark"] #collapseSection .bg-green-50,
        [data-theme="dark"] #collapseSection .bg-yellow-50,
        [data-theme="dark"] #collapseSection .bg-gray-50 {
          background-color: rgba(255, 255, 255, 0.06) !important;
          border: 1px solid rgba(148, 163, 184, 0.18) !important;
        }

        [data-theme="dark"] #collapseSection .text-yellow-700,
        [data-theme="dark"] #collapseSection .text-yellow-600 {
          color: #fde047 !important;
        }

        [data-theme="dark"] #collapseSection .text-green-700,
        [data-theme="dark"] #collapseSection .text-green-600 {
          color: #86efac !important;
        }

        [data-theme="dark"] #collapseSection .text-blue-700,
        [data-theme="dark"] #collapseSection .text-blue-600 {
          color: #93c5fd !important;
        }

        .program-item:hover {
          transform: translateY(-2px);
          box-shadow: 0 4px 6px rgba(0, 0, 0, 0.1);
        }

        .collapse-content {
          max-height: 0;
          overflow: hidden;
          transition: max-height 0.3s ease-out;
        }

        .collapse-content.expanded {
          max-height: 1000px;
        }

        .modal-overlay {
          background-color: rgba(0, 0, 0, 0.5);
        }

        .modal-content {
          background: linear-gradient(135deg, #2563eb 0%, #7c3aed 100%);
          border-radius: 0.75rem;
          box-shadow: 0 25px 50px -12px rgba(0, 0, 0, 0.25);
        }

        .modal-header {
          background-color: rgba(0, 0, 0, 0.1);
          border-bottom: 1px solid rgba(255, 255, 255, 0.1);
        }

        .channel-duplicate {
          border-left: 3px solid #f59e0b !important;
        }

        .duplicate-badge {
          font-size: 0.6rem;
          padding: 1px 3px;
          border-radius: 4px;
          background-color: #fef3c7;
          color: #92400e;
          margin-left: 4px;
        }
      </style>

      <div class="container mx-auto md:p-4 p-3">
        <!-- Header -->
        <header class="mb-8 p-6 rounded-2xl glass shadow-sm border border-white/50 relative overflow-hidden">
          <div class="absolute top-0 right-0 -mt-8 -mr-8 w-32 h-32 bg-indigo-500/10 rounded-full blur-3xl"></div>
          <div class="absolute bottom-0 left-0 -mb-8 -ml-8 w-32 h-32 bg-purple-500/10 rounded-full blur-3xl"></div>
          <div class="flex flex-col md:flex-row md:items-center justify-between gap-4 relative z-10">
            <div class="flex items-center space-x-4">
              <div class="p-3 bg-gradient-to-br from-indigo-600 to-purple-600 rounded-xl shadow-lg shadow-indigo-200">
                <i class="fas fa-satellite-dish text-white text-xl"></i>
              </div>
              <div>
                <h1 class="text-2xl font-bold text-slate-800 tracking-tight">Importador EPG Inteligente</h1>
                <p class="text-slate-500 text-sm font-medium">Gestão de grades de programação</p>
              </div>
            </div>
            <div class="flex items-center space-x-3">
              <div class="flex items-center bg-slate-100/50 px-4 py-2 rounded-full border border-slate-200 shadow-inner">
                <i class="far fa-calendar-alt text-slate-400 mr-2"></i>
                <span class="text-xs font-bold text-slate-600" id="currentDate">--/--/--</span>
              </div>
              <button onclick="toggleFullStats()"
                class="p-2.5 bg-white text-slate-600 rounded-xl border border-slate-200 hover:bg-slate-50 transition-all shadow-sm">
                <i class="fas fa-chart-bar"></i>
              </button>
            </div>
          </div>
        </header>

        <div class="container mx-auto px-4 py-4">
          <!-- Automação Cron-Job -->
          <div class="bg-gray-800 border-blue-500 border-l-4 mb-6 p-4 rounded-xl shadow-lg">
            <h2 class="text-lg font-bold mb-2 text-white flex items-center">
              <i class="fas fa-robot mr-2 text-blue-500"></i> Importação Automática (Cron-Job)
            </h2>
            <p class="text-sm text-gray-400 mb-3">
              Configure uma tarefa automática para processar seu EPG. Note que o parâmetro <b class="text-red-400">?url=</b> é <span class="underline">obrigatório</span>.
            </p>
            <div class="bg-gray-900 border border-gray-700 p-3 rounded flex items-center justify-between">
              <code class="text-xs text-blue-400 break-all font-mono" id="epgEndpointUrl">http://5dp.lat/process_epg_url.php?url=SUA_URL_EPG&token=1584714308d17bf93541</code>
              <button onclick="copyToClipboard('epgEndpointUrl')"
                class="ml-2 text-gray-400 hover:text-blue-500 transition-colors p-2 bg-gray-800 rounded">
                <i class="fas fa-copy"></i>
              </button>
            </div>
            <p class="mt-2 text-[10px] text-gray-500 flex items-center">
              <i class="fas fa-info-circle mr-1"></i> Substitua <span class="text-blue-500">SUA_URL_EPG</span> pela URL real do XMLTV/GZ.
            </p>
          </div>

          <!-- Seção Superior: Controles e Adição de Fontes -->
          <div class="grid grid-cols-1 lg:grid-cols-2 gap-4 mb-6">
            <!-- Controles -->
            <div class="bg-white rounded-xl shadow">
              <h2 class="text-lg font-bold text-white mb-1 px-3 py-2 flex items-center bg-gradient-to-r rounded-xl shadow from-blue-600 to-purple-600 dark:from-gray-800 dark:to-gray-800 aplicar_tema_light">
                <i class="fas fa-sliders-h text-white mr-2"></i> Controles
              </h2>
              <!-- Filtro de Data -->
              <div class="mb-4 p-4">
                <label class="block text-sm font-medium text-gray-700 mb-2">
                  <i class="fas fa-filter mr-1"></i> Filtro de Programação
                </label>
                <div class="bg-blue-50 rounded p-3">
                  <div class="flex items-center mb-2">
                    <i class="fas fa-info-circle text-blue-500 mr-2 text-xs"></i>
                    <span class="text-xs text-gray-700">
                      Mostrando a partir de:
                      <span class="font-bold text-blue-600" id="filterDateDisplay">Hoje</span>
                    </span>
                  </div>
                  <div class="flex space-x-4">
                    <label class="flex items-center">
                      <input type="radio" name="dateFilter" value="today" checked class="h-3 w-3 text-blue-600 focus:ring-blue-500">
                      <span class="ml-1 text-xs text-gray-700">Hoje</span>
                    </label>
                    <label class="flex items-center">
                      <input type="radio" name="dateFilter" value="tomorrow" class="h-3 w-3 text-blue-600 focus:ring-blue-500">
                      <span class="ml-1 text-xs text-gray-700">Amanhã</span>
                    </label>
                  </div>
                </div>
              </div>
              <!-- Botões de Ação -->
              <div class="space-y-2 p-4">
                <button id="analyzeBtn"
                  class="w-full py-2 bg-blue-500 text-white rounded font-medium hover:bg-blue-600 transition disabled:opacity-50 disabled:cursor-not-allowed flex items-center justify-center text-sm">
                  <i class="fas fa-search mr-2"></i> Analisar Fontes
                </button>
                <button id="startImportBtn"
                  class="w-full py-2 bg-green-500 text-white rounded font-medium hover:bg-green-600 transition disabled:opacity-50 disabled:cursor-not-allowed flex items-center justify-center text-sm">
                  <i class="fas fa-play-circle mr-2"></i> Importar Selecionados
                </button>
                <button id="clearAllBtn"
                  class="w-full py-2 bg-red-500 text-white rounded font-medium hover:bg-red-600 transition flex items-center justify-center text-sm">
                  <i class="fas fa-trash-alt mr-2"></i> Limpar Tudo
                </button>
              </div>
            </div>

            <!-- Adicionar Fontes -->
            <div class="bg-white rounded-xl shadow">
              <h2 class="text-lg font-bold text-white mb-1 px-3 py-2 flex items-center bg-gradient-to-r rounded-xl shadow from-blue-600 to-purple-600 dark:from-gray-800 dark:to-gray-800 aplicar_tema_light">
                <i class="fas fa-plus-circle text-white mr-2"></i> Adcionar fontes
              </h2>
              <!-- URL -->
              <div class="mb-3 p-4">
                <label class="block text-xs font-medium text-gray-700 mb-1">
                  <i class="fas fa-link mr-1"></i> URL do EPG
                </label>
                <div class="flex space-x-2">
                  <input type="text" id="epgUrl" placeholder="https://exemplo.com/epg.xml ou .gz"
                    class="flex-1 px-3 py-2 border border-gray-300 rounded focus:ring-2 focus:ring-blue-500 focus:border-blue-500 text-sm">
                  <button id="addUrlBtn"
                    class="px-3 py-2 bg-blue-500 text-white rounded hover:bg-blue-600 transition text-sm">
                    <i class="fas fa-plus"></i>
                  </button>
                </div>
              </div>
              <!-- Upload com Drag & Drop -->
              <div class="p-4">
                <label class="block text-xs font-medium text-gray-700 mb-1">
                  <i class="fas fa-file-upload mr-1"></i> Upload de Arquivo (Arraste e Solte)
                </label>
                <div id="dropZone" class="drop-zone">
                  <i class="fas fa-cloud-upload-alt text-gray-400 text-lg mb-2"></i>
                  <p class="text-sm text-gray-600">Arraste arquivos XML ou GZ aqui ou clique para selecionar</p>
                  <p class="text-xs text-gray-500 mt-1">Suporta .xml, .txt, .gz</p>
                  <input type="file" id="xmlFile" accept=".xml,.txt,.gz" class="hidden" multiple>
                </div>
                <div id="selectedFiles" class="text-xs text-gray-500 mt-2"></div>
              </div>
            </div>
          </div>

          <!-- Seção Média: Fontes -->
          <div class="bg-white rounded-xl shadow mb-4">
            <div class="px-0 border-b border-gray-200">
              <div class="flex justify-between items-center px-6 py-4 border-b border-gray-200 bg-gradient-to-r rounded-xl shadow from-blue-600 to-purple-600 dark:from-gray-800 dark:to-gray-800 aplicar_tema_light">
                <h2 class="text-lg font-bold text-white dark:text-gray-300 flex items-center">
                  <i class="fas fa-list text-white mr-2"></i> Fontes de EPG
                  <span class="ml-2 text-sm font-normal text-gray-500" id="totalSources">(0)</span>
                </h2>
                <div class="flex items-center space-x-2">
                  <button onclick="selectAllSources()"
                    class="text-xs text-gray-300 hover:text-blue-800 px-2 py-1 hover:bg-blue-50 rounded">
                    <i class="fa-regular fa-check-square mr-1"></i>Selecionar Tudo
                  </button>
                  <button id="refreshSourcesBtn" class="p-1 text-gray-400 hover:text-blue-500 hover:bg-blue-50 rounded">
                    <i class="fas fa-sync-alt text-sm"></i>
                  </button>
                </div>
              </div>
              <!-- Filtros de Status -->
              <div class="mt-2 px-6 flex flex-wrap gap-1">
                <button onclick="filterSources('all')" class="text-xs px-2 py-1 bg-blue-100 text-blue-800 rounded hover:bg-blue-200">Todas</button>
                <button onclick="filterSources('ready')" class="text-xs px-2 py-1 bg-green-100 text-green-800 rounded hover:bg-green-200">Prontas</button>
                <button onclick="filterSources('pending')" class="text-xs px-2 py-1 bg-yellow-100 text-yellow-800 rounded hover:bg-yellow-200">Pendentes</button>
                <button onclick="filterSources('processed')" class="text-xs px-2 py-1 bg-purple-100 text-purple-800 rounded hover:bg-purple-200">Importadas</button>
              </div>
            </div>
            <!-- Lista de Fontes -->
            <div id="urlList" class="p-2 space-y-2 max-h-60 overflow-y-auto">
              <div class="text-center py-6 text-gray-400" id="emptySourcesMessage">
                <i class="fas fa-inbox text-xl mb-2"></i>
                <p class="text-sm">Nenhuma fonte adicionada</p>
                <p class="text-xs mt-1">Adicione URLs ou arraste arquivos XML/GZ</p>
              </div>
            </div>
          </div>

          <!-- Seção Inferior: Visualização de EPG -->
          <div class="bg-white rounded-xl shadow mb-4">
            <div class="px-4 py-3 border-b border-gray-200 bg-gradient-to-r rounded-xl shadow from-blue-600 to-purple-600 dark:from-gray-800 dark:to-gray-800 aplicar_tema_light">
              <h2 class="text-lg font-bold text-white flex items-center">
                <i class="fas fa-tv text-white mr-2"></i> Visualização de EPG
                <span class="ml-2 text-xs font-normal text-gray-500" id="epgInfo"></span>
              </h2>
            </div>
            <!-- Dias disponíveis -->
            <div class="px-4 py-3 border-b border-gray-200">
              <div class="flex items-center justify-between">
                <h3 class="text-sm font-medium text-gray-700">
                  <i class="fas fa-calendar-alt mr-2"></i>Dias disponíveis:
                </h3>
                <div id="availableDays" class="flex flex-wrap gap-1"></div>
              </div>
            </div>
            <!-- Visualização de Canais e Programas -->
            <div class="grid grid-cols-1 lg:grid-cols-4">
              <!-- Lista de Canais -->
              <div class="lg:col-span-1 border-r border-gray-200">
                <div class="px-4 py-2 bg-gray-50 flex justify-between items-center">
                  <h4 class="text-sm font-medium text-gray-700">
                    <i class="fas fa-broadcast-tower mr-2"></i>Canais
                  </h4>
                  <span id="channelCount" class="text-xs text-gray-500">0 canais</span>
                </div>
                <div id="channelList" class="channel-list p-2">
                  <div class="text-center py-4 text-gray-400 text-sm">
                    <i class="fas fa-tv mb-2"></i>
                    <p>Selecione uma fonte para ver os canais</p>
                  </div>
                </div>
              </div>
              <!-- Grade de Programação -->
              <div class="lg:col-span-3">
                <div class="px-4 py-2 bg-gray-50">
                  <div class="flex items-center justify-between">
                    <h4 id="selectedChannelTitle" class="text-sm font-medium text-gray-700">
                      <i class="fas fa-film mr-2"></i>Selecione um canal
                    </h4>
                    <div class="text-xs text-gray-500" id="programCount">0 programas</div>
                  </div>
                </div>
                <div id="programGrid" class="program-grid p-4">
                  <div class="text-center col-span-full py-8 text-gray-400">
                    <i class="fas fa-clapperboard text-xl mb-3"></i>
                    <p class="text-sm">Selecione um canal para ver a programação</p>
                  </div>
                </div>
              </div>
            </div>
          </div>

          <!-- Seção Colapsável: Progresso e Logs -->
          <div class="bg-white rounded-xl shadow">
            <div class="border-b border-gray-200 cursor-pointer" onclick="toggleCollapseSection()">
              <div class="flex items-center justify-between px-4 py-3 bg-gradient-to-r rounded-xl shadow from-blue-600 to-purple-600 dark:from-gray-800 dark:to-gray-800 aplicar_tema_light">
                <h2 class="text-lg font-bold text-white flex items-center">
                  <i class="fas fa-terminal text-white mr-2"></i> Progresso e Logs
                </h2>
                <i id="collapseIcon" class="fas fa-chevron-down text-gray-400 transition-transform"></i>
              </div>
            </div>
            <div id="collapseSection" class="collapse-content">
              <div class="p-4 grid grid-cols-1 lg:grid-cols-2 gap-4">
                <!-- Progresso -->
                <div>
                  <h3 class="text-sm font-medium text-gray-700 mb-2">
                    <i class="fas fa-tasks mr-2"></i>Progresso
                  </h3>
                  <div class="mb-3">
                    <div class="flex justify-between text-xs text-gray-600 mb-1">
                      <span id="progressText">0%</span>
                      <span id="processedText">0/0</span>
                    </div>
                    <div class="w-full bg-gray-200 rounded-full h-2">
                      <div id="progressFill" class="gradient-bg h-2 rounded-full progress-bar" style="width: 0%"></div>
                    </div>
                  </div>
                  <!-- Estatísticas do Processamento -->
                  <div class="grid grid-cols-3 gap-2 mb-3">
                    <div class="bg-gray-50 rounded p-2 text-center">
                      <div class="font-bold text-gray-800 text-sm" id="processingChannels">0</div>
                      <div class="text-xs text-gray-600">Canais</div>
                    </div>
                    <div class="bg-gray-50 hidden p-2 rounded text-center">
                      <div class="font-bold text-gray-800 text-sm" id="processingDays">0</div>
                      <div class="text-xs text-gray-600">Dias</div>
                    </div>
                    <div class="bg-blue-50 rounded p-2 text-center">
                      <div class="font-bold text-blue-700 text-sm" id="channelsInserted">0</div>
                      <div class="text-xs text-blue-600">Novos (Can)</div>
                    </div>
                    <div class="bg-yellow-50 rounded p-2 text-center">
                      <div class="font-bold text-yellow-700 text-sm" id="channelsDuplicates">0</div>
                      <div class="text-xs text-yellow-600">Duplicados (Can)</div>
                    </div>
                  </div>
                  <div class="grid grid-cols-3 gap-2 mb-3">
                    <div class="bg-gray-50 rounded p-2 text-center">
                      <div class="font-bold text-gray-800 text-sm" id="processingPrograms">0</div>
                      <div class="text-xs text-gray-600">Programas</div>
                    </div>
                    <div class="bg-green-50 rounded p-2 text-center">
                      <div class="font-bold text-green-700 text-sm" id="programsInserted">0</div>
                      <div class="text-xs text-green-600">Novos (Prog)</div>
                    </div>
                    <div class="bg-yellow-50 rounded p-2 text-center">
                      <div class="font-bold text-yellow-700 text-sm" id="programsDuplicates">0</div>
                      <div class="text-xs text-yellow-600">Duplicados (Prog)</div>
                    </div>
                  </div>
                  <!-- Timeline -->
                  <div>
                    <div class="flex justify-between items-center mb-2">
                      <h4 class="text-xs font-medium text-gray-700">
                        <i class="fas fa-stream mr-1"></i>Timeline
                      </h4>
                      <button onclick="clearTimeline()" class="text-xs text-gray-500 hover:text-gray-700">
                        <i class="fas fa-broom mr-1"></i>Limpar
                      </button>
                    </div>
                    <div id="timelineContainer" class="space-y-1 max-h-32 overflow-y-auto"></div>
                  </div>
                </div>
                <!-- Logs -->
                <div>
                  <div class="flex justify-between items-center mb-2">
                    <h3 class="text-sm font-medium text-gray-700">
                      <i class="fas fa-file-alt mr-2"></i>Log de Execução
                    </h3>
                    <button id="clearLogsBtn" class="text-xs text-gray-500 hover:text-gray-700">
                      <i class="fas fa-broom mr-1"></i>Limpar Logs
                    </button>
                  </div>
                  <div id="logContainer" class="bg-gray-50 rounded p-3 h-64 overflow-y-auto text-xs">
                    <div class="text-center text-gray-400 py-4">
                      <i class="fas fa-info-circle mb-2"></i>
                      <p>Logs aparecerão aqui</p>
                    </div>
                  </div>
                </div>
              </div>
            </div>
          </div>
        </div>

        <!-- Modal Personalizado -->
        <div id="modal_master" class="fixed inset-0 z-50 hidden overflow-y-auto">
          <div class="flex items-center justify-center min-h-screen pt-4 px-4 pb-20 text-center sm:block sm:p-0">
            <div class="fixed inset-0 transition-opacity" aria-hidden="true">
              <div class="absolute inset-0 bg-gray-500 opacity-75"
                onclick="document.getElementById('modal_master').classList.add('hidden')"></div>
            </div>
            <div id="modal_content"
              class="inline-block align-bottom bg-white rounded-lg text-left overflow-hidden shadow-xl transform transition-all sm:my-8 sm:align-middle sm:max-w-lg sm:w-full">
              <div id="modal_master-header" class="gradient-bg px-4 py-3">
                <div class="flex items-center justify-between">
                  <h5 id="modal_master-titulo" class="text-white text-md font-medium mr-auto"></h5>
                  <button type="button" class="text-white hover:text-gray-200 focus:outline-none"
                    onclick="document.getElementById('modal_master').classList.add('hidden')">
                    <i class="fas fa-times"></i>
                  </button>
                </div>
              </div>
              <div id="modal_master-body" class="px-4 py-3"></div>
              <div id="modal_master-footer" class="px-4 py-3 bg-gray-50 flex justify-end space-x-2"></div>
            </div>
          </div>
        </div>

        <script>
          // Estado da aplicação
          const state = {
            sources: [],
            processedSources: new Set(),
            processedData: {
              channels: [],
              totalPrograms: 0,
              newPrograms: 0,
              filteredPrograms: 0,
              daysAvailable: 0
            },
            existingIds: new Set(),
            filterDate: 'today',
            isAnalyzing: false,
            isProcessing: false,
            selectedSources: new Set(),
            currentFilter: 'all',
            currentChannel: null,
            currentSource: null,
            availableDates: [],
            epgData: {},
            channelCounter: {}
          };

          const elements = {
            currentDate: document.getElementById('currentDate'),
            epgUrl: document.getElementById('epgUrl'),
            addUrlBtn: document.getElementById('addUrlBtn'),
            xmlFile: document.getElementById('xmlFile'),
            dropZone: document.getElementById('dropZone'),
            selectedFiles: document.getElementById('selectedFiles'),
            urlList: document.getElementById('urlList'),
            emptySourcesMessage: document.getElementById('emptySourcesMessage'),
            startImportBtn: document.getElementById('startImportBtn'),
            analyzeBtn: document.getElementById('analyzeBtn'),
            clearAllBtn: document.getElementById('clearAllBtn'),
            progressFill: document.getElementById('progressFill'),
            progressText: document.getElementById('progressText'),
            processedText: document.getElementById('processedText'),
            logContainer: document.getElementById('logContainer'),
            clearLogsBtn: document.getElementById('clearLogsBtn'),
            timelineContainer: document.getElementById('timelineContainer'),
            totalSources: document.getElementById('totalSources'),
            refreshSourcesBtn: document.getElementById('refreshSourcesBtn'),
            processingChannels: document.getElementById('processingChannels'),
            processingPrograms: document.getElementById('processingPrograms'),
            processingDays: document.getElementById('processingDays'),
            filterDateDisplay: document.getElementById('filterDateDisplay'),
            availableDays: document.getElementById('availableDays'),
            channelList: document.getElementById('channelList'),
            channelCount: document.getElementById('channelCount'),
            selectedChannelTitle: document.getElementById('selectedChannelTitle'),
            programGrid: document.getElementById('programGrid'),
            programCount: document.getElementById('programCount'),
            collapseSection: document.getElementById('collapseSection'),
            collapseIcon: document.getElementById('collapseIcon'),
            epgInfo: document.getElementById('epgInfo'),
            channelsInserted: document.getElementById('channelsInserted'),
            channelsDuplicates: document.getElementById('channelsDuplicates'),
            programsInserted: document.getElementById('programsInserted'),
            programsDuplicates: document.getElementById('programsDuplicates')
          };

          document.addEventListener('DOMContentLoaded', function () {
            initApp();
            setupEventListeners();
            setupDragAndDrop();
            updateCurrentDate();
          });

          function initApp() {
            log('🚀 Sistema EPG inicializado', 'info');
            updateStats();
            updateButtons();
          }

          function updateCurrentDate() {
            const now = new Date();
            const options = { weekday: 'long', year: 'numeric', month: 'long', day: 'numeric' };
            elements.currentDate.textContent = now.toLocaleDateString('pt-BR', options);
            updateDateFilter();
          }

          function updateDateFilter() {
            const filter = document.querySelector('input[name="dateFilter"]:checked').value;
            state.filterDate = filter;
            elements.filterDateDisplay.textContent = filter === 'today' ? 'hoje' : 'amanhã';
            log(`Filtro atualizado: programas a partir de ${filter === 'today' ? 'hoje' : 'amanhã'}`, 'info');
            if (state.currentSource) {
              updateEPGDisplay(state.currentSource);
            }
          }

          function updateButtons() {
            const hasSources = state.sources.length > 0;
            const hasReadySources = state.sources.some(s => s.status === 'ready' || s.status === 'processed');
            const hasSelectedSources = state.selectedSources.size > 0;
            elements.analyzeBtn.disabled = !hasSources;
            elements.startImportBtn.disabled = !hasSelectedSources || !hasReadySources;
          }

          function log(message, type = 'info') {
            const time = new Date().toLocaleTimeString('pt-BR', { hour12: false });
            const typeIcons = {
              'info': 'fa-info-circle text-blue-500',
              'success': 'fa-check-circle text-green-500',
              'warning': 'fa-exclamation-triangle text-yellow-500',
              'error': 'fa-times-circle text-red-500'
            };
            const logEntry = document.createElement('div');
            logEntry.className = `log-entry log-${type} fade-in`;
            logEntry.innerHTML = `
              <div class="flex items-start">
                <i class="fas ${typeIcons[type]} mt-0.5 mr-1"></i>
                <div class="flex-1">
                  <span class="text-gray-500 text-xs">[${time}]</span>
                  <span class="text-gray-800 ml-1">${message}</span>
                </div>
              </div>
            `;
            const placeholder = elements.logContainer.querySelector('.text-center');
            if (placeholder) placeholder.remove();
            elements.logContainer.appendChild(logEntry);
            elements.logContainer.scrollTop = elements.logContainer.scrollHeight;
          }

          function addToTimeline(message, type) {
            const time = new Date().toLocaleTimeString('pt-BR', { hour12: false });
            const timelineItem = document.createElement('div');
            timelineItem.className = 'text-xs p-2 bg-gray-50 rounded fade-in';
            timelineItem.innerHTML = `
              <div class="flex items-start">
                <span class="status-dot status-${type} mt-0.5 mr-2"></span>
                <div class="flex-1">
                  <p class="text-gray-700 truncate">${message}</p>
                  <p class="text-gray-500 text-xs mt-0.5">${time}</p>
                </div>
              </div>
            `;
            elements.timelineContainer.prepend(timelineItem);
            const items = elements.timelineContainer.children;
            if (items.length > 5) items[items.length - 1].remove();
          }

          function copyToClipboard(elementId) {
            const text = document.getElementById(elementId).innerText;
            navigator.clipboard.writeText(text).then(() => {
              Swal.fire({
                title: 'Copiado!',
                text: 'URL copiada para a área de transferência.',
                icon: 'success',
                timer: 2000,
                showConfirmButton: false,
                toast: true,
                position: 'top-end'
              });
            }).catch(err => console.error('Erro ao copiar: ', err));
          }

          function clearTimeline() {
            elements.timelineContainer.innerHTML = '';
            log('Timeline limpa', 'info');
          }

          function updateProgress(current, total) {
            const percentage = total > 0 ? Math.round((current / total) * 100) : 0;
            elements.progressFill.style.width = `${percentage}%`;
            elements.progressText.textContent = `${percentage}%`;
            elements.processedText.textContent = `${current}/${total}`;
          }

          function updateStats() {
            const totalChannels = state.processedData.channels.length;
            const totalPrograms = state.processedData.totalPrograms;
            const totalSources = state.sources.length;
            elements.totalSources.textContent = `(${totalSources})`;
            elements.processingChannels.textContent = totalChannels;
            elements.processingPrograms.textContent = totalPrograms;
            elements.processingDays.textContent = state.availableDates.length;
          }

          function setupDragAndDrop() {
            const dropZone = elements.dropZone;
            ['dragenter', 'dragover', 'dragleave', 'drop'].forEach(eventName => {
              dropZone.addEventListener(eventName, e => { e.preventDefault(); e.stopPropagation(); }, false);
            });
            ['dragenter', 'dragover'].forEach(eventName => {
              dropZone.addEventListener(eventName, () => dropZone.classList.add('drag-over'), false);
            });
            ['dragleave', 'drop'].forEach(eventName => {
              dropZone.addEventListener(eventName, () => dropZone.classList.remove('drag-over'), false);
            });
            dropZone.addEventListener('drop', e => {
              const files = e.dataTransfer.files;
              if (files.length > 0) handleFiles(files);
            }, false);
            dropZone.addEventListener('click', () => elements.xmlFile.click());
          }

          async function addSource(url, type = 'url', file = null) {
            const isDuplicate = state.sources.some(source => {
              if (source.type === type) {
                if (type === 'file') return source.file && source.file.name === file.name;
                else return source.originalUrl === url;
              }
              return false;
            });

            if (isDuplicate) {
              showModalCustom('Fonte Duplicada', 'Esta fonte já foi adicionada anteriormente.', [
                { text: 'OK', class: 'bg-gray-500 text-white', action: () => document.getElementById('modal_master').classList.add('hidden') }
              ]);
              return;
            }

            const sourceId = Date.now() + '_' + Math.random().toString(36).substr(2, 9);
            let processedUrl = url;

            if (type === 'url') {
              try {
                if (url.includes('get.php')) {
                  const urlObj = new URL(url);
                  if (urlObj.pathname.endsWith('/get.php')) {
                    urlObj.pathname = urlObj.pathname.replace('get.php', 'xmltv.php');
                    urlObj.searchParams.delete('type');
                    urlObj.searchParams.delete('output');
                    processedUrl = urlObj.toString();
                    if (processedUrl !== url) log(`🔄 URL de M3U detectada e convertida para XMLTV`, 'info');
                  }
                }
              } catch (e) {
                processedUrl = url.replace(/get\.php/g, 'xmltv.php');
              }
            }

            const source = {
              id: sourceId,
              url: type === 'file' ? file.name : processedUrl,
              originalUrl: processedUrl,
              type: type,
              file: file,
              status: 'analyzing',
              addedAt: new Date(),
              size: file ? file.size : 0,
              daysAvailable: 0,
              content: null,
              metadata: null,
              processed: false,
              selected: false,
              channels: [],
              programs: []
            };

            state.sources.push(source);
            renderSource(source);
            updateButtons();
            elements.emptySourcesMessage.classList.add('hidden');
            log(`${type === 'url' ? 'URL' : 'Arquivo'} adicionado: ${source.url}`, 'info');
            await analyzeSourceOnAdd(source);
            updateStats();
          }

          async function analyzeSourceOnAdd(source) {
            try {
              let content;
              if (source.type === 'file' && source.file) {
                content = source.file.name.toLowerCase().endsWith('.gz')
                  ? await decompressGZFile(source.file)
                  : await readFileAsText(source.file);
              } else {
                content = source.originalUrl.toLowerCase().endsWith('.gz')
                  ? await fetchAndDecompressGZ(source.originalUrl, source.id)
                  : await fetchXML(source.originalUrl, source.id, false);
              }

              source.content = content;
              const analysis = await analyzeXMLContent(content, source.id);
              source.metadata = analysis;
              source.daysAvailable = analysis.futureDates.length;
              source.channels = analysis.channels;
              source.programs = analysis.programs;

              state.epgData[source.id] = {
                channels: analysis.channels,
                programs: analysis.programs,
                dates: analysis.futureDates
              };

              updateSourceStatus(source.id, 'ready');
              log(`✅ Análise automática: ${source.daysAvailable} dias úteis, ${analysis.channels.length} canais`, 'success');

              if (state.sources.length === 1) showSourceEPG(source.id);

            } catch (error) {
              log(`❌ Erro na análise automática: ${error.message}`, 'error');
              updateSourceStatus(source.id, 'error');
              source.metadata = { error: error.message, channels: [], programs: 0, futureDates: [] };
            }
          }

          async function decompressGZFile(file) {
            return new Promise((resolve, reject) => {
              const reader = new FileReader();
              reader.onload = async function (e) {
                try {
                  const decompressed = await decompressGzip(e.target.result);
                  resolve(decompressed);
                } catch (error) {
                  reject(new Error(`Erro ao descompactar GZ: ${error.message}`));
                }
              };
              reader.onerror = () => reject(new Error('Erro ao ler arquivo GZ'));
              reader.readAsArrayBuffer(file);
            });
          }

          async function fetchAndDecompressGZ(url, sourceId) {
            try {
              const response = await fetchWithProgress(url, sourceId);
              if (!response.ok) throw new Error(`HTTP ${response.status}`);
              const arrayBuffer = await response.arrayBuffer();
              return await decompressGzip(arrayBuffer);
            } catch (error) {
              throw new Error(`Falha ao baixar/descompactar GZ: ${error.message}`);
            }
          }

          async function decompressGzip(arrayBuffer) {
            if (typeof pako === 'undefined') {
              await loadScript('//cdnjs.cloudflare.com/ajax/libs/pako/2.1.0/pako.min.js');
            }
            try {
              return pako.inflate(new Uint8Array(arrayBuffer), { to: 'string' });
            } catch (error) {
              throw new Error(`Erro na descompressão GZIP: ${error.message}`);
            }
          }

          function loadScript(src) {
            return new Promise((resolve, reject) => {
              const script = document.createElement('script');
              script.src = src;
              script.onload = resolve;
              script.onerror = reject;
              document.head.appendChild(script);
            });
          }

          function cleanChannelName(name) {
            if (!name) return '';
            let cleaned = name.trim();
            const patterns = [
              /\s+(?:4k|8k)(?:\s+|$)/gi,
              /\s+(?:ultra\s+hd|uhd)(?:\s+|$)/gi,
              /\s+(?:full\s+hd|fhd)(?:[¹²³123]|\+|⁺|°)?(?:\s+|$)/gi,
              /\s+hd(?:[¹²³123]|\+|⁺|°)?(?:\s+|$)/gi,
              /\s+sd(?:[¹²³123]|\+|⁺|°)?(?:\s+|$)/gi,
              /\s+(?:hq|high\s+quality)(?:\s+|$)/gi,
              /\s+\d+p(?:\s+|$)/gi
            ];
            patterns.forEach(pattern => { cleaned = cleaned.replace(pattern, ' '); });
            return cleaned.replace(/\s+/g, ' ').trim();
          }

          async function analyzeXMLContent(xmlContent, sourceId) {
            try {
              const parser = new DOMParser();
              const xmlDoc = parser.parseFromString(xmlContent, "text/xml");
              const parseError = xmlDoc.querySelector('parsererror');
              if (parseError) throw new Error('XML inválido');

              const cutoffDate = getCutoffDate();
              const channelElements = xmlDoc.querySelectorAll('channel');
              const channels = [];
              const channelMap = {};
              const channelIds = new Set();

              state.channelCounter[sourceId] = {};

              channelElements.forEach(channel => {
                const originalId = channel.getAttribute('id') || '';
                const rawName = channel.querySelector('display-name')?.textContent || channel.querySelector('name')?.textContent || '';
                const name = cleanChannelName(rawName);

                if (originalId || name) {
                  let uniqueId = originalId || generateChannelId(name);
                  const isDuplicate = channelIds.has(uniqueId);

                  if (isDuplicate) {
                    if (!state.channelCounter[sourceId][uniqueId]) state.channelCounter[sourceId][uniqueId] = 1;
                    state.channelCounter[sourceId][uniqueId]++;
                    uniqueId = `${uniqueId}_${state.channelCounter[sourceId][uniqueId]}`;
                  } else {
                    channelIds.add(uniqueId);
                    state.channelCounter[sourceId][uniqueId] = 1;
                  }

                  const channelData = {
                    id: uniqueId,
                    originalId: originalId,
                    name: name,
                    displayName: name,
                    icon: channel.querySelector('icon')?.getAttribute('src') || null,
                    programs: [],
                    isDuplicate: isDuplicate,
                    duplicateCount: isDuplicate ? state.channelCounter[sourceId][originalId || generateChannelId(name)] : 1
                  };

                  channels.push(channelData);
                  if (originalId) channelMap[originalId] = channelData;
                  channelMap[uniqueId] = channelData;
                }
              });

              const programmeElements = xmlDoc.querySelectorAll('programme');
              const allDates = new Set();
              const futureDates = [];

              programmeElements.forEach(programme => {
                const originalChannelId = programme.getAttribute('channel');
                let channel = channelMap[originalChannelId];

                if (!channel && originalChannelId) {
                  const foundChannel = channels.find(c => c.originalId === originalChannelId);
                  if (foundChannel) channel = foundChannel;
                }

                if (channel) {
                  const startTimeStr = programme.getAttribute('start') || programme.getAttribute('Start');
                  const programDate = parseEPGDate(startTimeStr);

                  if (startTimeStr && startTimeStr.length >= 8) {
                    const dateStr = startTimeStr.substr(0, 8);
                    allDates.add(dateStr);

                    if (programDate >= cutoffDate && !futureDates.includes(dateStr)) futureDates.push(dateStr);

                    if (programDate >= cutoffDate) {
                      const programId = `${startTimeStr}-${channel.originalId || channel.id}`;
                      channel.programs.push({
                        id: programId,
                        start: startTimeStr,
                        stop: programme.getAttribute('stop') || programme.getAttribute('Stop'),
                        title: programme.querySelector('title')?.textContent || 'Sem título',
                        subTitle: programme.querySelector('sub-title')?.textContent || null,
                        description: programme.querySelector('desc')?.textContent || '',
                        category: programme.querySelector('category')?.textContent || null,
                        channelId: channel.originalId || channel.id,
                        channelUniqueId: channel.id,
                        originalChannelId: originalChannelId
                      });
                    }
                  }
                }
              });

              futureDates.sort();
              channels.sort((a, b) => a.name.localeCompare(b.name));
              channels.forEach(channel => {
                channel.programs.sort((a, b) => parseEPGDate(a.start).getTime() - parseEPGDate(b.start).getTime());
              });

              return {
                channels: channels,
                programs: programmeElements.length,
                totalDates: allDates.size,
                futureDates: futureDates,
                dateRange: futureDates.length > 0 ? {
                  from: formatDateStr(futureDates[0]),
                  to: formatDateStr(futureDates[futureDates.length - 1])
                } : null,
                duplicateChannels: channels.filter(c => c.isDuplicate).length
              };
            } catch (error) {
              throw new Error(`Erro na análise: ${error.message}`);
            }
          }

          function formatDateStr(dateStr) {
            if (dateStr.length === 8) {
              return `${dateStr.substr(6, 2)}/${dateStr.substr(4, 2)}/${dateStr.substr(0, 4)}`;
            }
            return dateStr;
          }

          function renderSource(source) {
            const existingItem = document.getElementById(`source-${source.id}`);
            if (existingItem) existingItem.remove();

            let statusClass = '', statusText = '', statusIcon = '';
            switch (source.status) {
              case 'analyzing':
                statusClass = 'border-yellow-500'; statusText = 'Analisando...'; statusIcon = 'fa-spinner fa-spin'; break;
              case 'ready':
                statusClass = source.processed ? 'border-purple-500 source-processed' : 'border-green-500';
                statusText = source.processed ? 'Importado' : 'Pronto';
                statusIcon = source.processed ? 'fa-check-double' : 'fa-check'; break;
              case 'error':
                statusClass = 'border-red-500'; statusText = 'Erro'; statusIcon = 'fa-exclamation-triangle'; break;
              default:
                statusClass = 'border-gray-300'; statusText = 'Pendente'; statusIcon = 'fa-clock';
            }

            const addedTime = source.addedAt.toLocaleTimeString('pt-BR', { hour: '2-digit', minute: '2-digit' });
            const usefulDays = source.daysAvailable || 0;
            let duplicateInfo = '';
            if (source.metadata && source.metadata.duplicateChannels > 0) {
              duplicateInfo = `<span class="duplicate-badge">${source.metadata.duplicateChannels} duplicado(s)</span>`;
            }
            let fileTypeInfo = '';
            if (source.type === 'file' && source.file && source.file.name.toLowerCase().endsWith('.gz')) {
              fileTypeInfo = `<span class="duplicate-badge" style="background-color: #dbeafe; color: #1e40af;">GZ</span>`;
            }

            const item = document.createElement('div');
            item.className = `source-item bg-white rounded p-3 border ${statusClass} fade-in cursor-pointer hover:shadow-sm`;
            item.id = `source-${source.id}`;
            item.dataset.status = source.status;
            item.dataset.processed = source.processed;
            item.onclick = () => showSourceEPG(source.id);

            item.innerHTML = `
              <div class="flex items-start justify-between">
                <div class="flex-1 min-w-0">
                  <div class="flex items-center justify-between mb-1">
                    <div class="flex items-center truncate">
                      <input type="checkbox"
                             ${source.processed ? 'disabled' : ''}
                             ${source.selected ? 'checked' : ''}
                             onclick="event.stopPropagation(); toggleSourceSelection('${source.id}', this.checked)"
                             class="h-3 w-3 text-blue-600 focus:ring-blue-500 mr-2">
                      <span class="text-sm font-medium text-gray-900 truncate" title="${source.url}">
                        <i class="fas ${source.type === 'file' ? 'fa-file' : 'fa-link'} text-gray-400 mr-1"></i>
                        ${source.url}
                      </span>
                      ${fileTypeInfo}
                      ${duplicateInfo}
                    </div>
                    <div class="flex items-center">
                      <span class="text-xs px-2 py-0.5 rounded-full ${source.processed ? 'bg-purple-100 text-purple-800' : 'bg-blue-100 text-blue-800'} ml-2">
                        <i class="fas ${statusIcon} mr-1"></i>${statusText}
                      </span>
                      <button onclick="event.stopPropagation(); removeSource('${source.id}')"
                              class="ml-2 text-gray-400 hover:text-red-500 transition p-1 rounded hover:bg-red-50" title="Remover Fonte">
                        <i class="fas fa-trash-alt"></i>
                      </button>
                    </div>
                  </div>
                  <div id="progress-container-${source.id}" class="mt-2 hidden">
                    <div class="flex justify-between items-center mb-1">
                      <span class="text-[10px] text-gray-500" id="progress-text-${source.id}">Baixando... 0%</span>
                      <span class="text-[10px] text-gray-400" id="progress-size-${source.id}">0/0</span>
                    </div>
                    <div class="w-full bg-gray-100 rounded-full h-1.5 overflow-hidden">
                      <div id="progress-bar-${source.id}" class="bg-blue-500 h-full transition-all duration-300" style="width: 0%"></div>
                    </div>
                  </div>
                  <div class="flex items-center text-xs text-gray-500 mb-1">
                    <span class="mr-3"><i class="far fa-clock mr-1"></i>${addedTime}</span>
                    ${source.size > 0 ? `<span class="mr-3"><i class="fas fa-hdd mr-1"></i>${formatBytes(source.size)}</span>` : ''}
                  </div>
                  ${(source.metadata && source.metadata.channels) ? `
                    <div class="mt-1">
                      <div class="flex items-center space-x-2">
                        <span class="text-xs px-2 py-0.5 rounded bg-blue-100 text-blue-700">
                          <i class="fas fa-calendar-alt mr-1"></i>${usefulDays} dia${usefulDays !== 1 ? 's' : ''} útil${usefulDays !== 1 ? 'eis' : ''}
                        </span>
                        <span class="text-xs text-gray-600">${source.metadata.channels.length} canais</span>
                        ${source.metadata.duplicateChannels > 0 ? `<span class="text-xs text-yellow-600"><i class="fas fa-exclamation-triangle mr-1"></i>${source.metadata.duplicateChannels} com ID duplicado</span>` : ''}
                      </div>
                    </div>
                  ` : (source.metadata && source.metadata.error ? `
                    <div class="mt-1 text-xs text-red-500 italic"><i class="fas fa-info-circle mr-1"></i>${source.metadata.error}</div>
                  ` : '')}
                </div>
              </div>
            `;

            elements.urlList.prepend(item);
          }

          function formatBytes(bytes) {
            if (bytes === 0) return '0 Bytes';
            const k = 1024;
            const sizes = ['Bytes', 'KB', 'MB', 'GB'];
            const i = Math.floor(Math.log(bytes) / Math.log(k));
            return parseFloat((bytes / Math.pow(k, i)).toFixed(1)) + ' ' + sizes[i];
          }

          function toggleSourceSelection(sourceId, selected) {
            const source = state.sources.find(s => s.id === sourceId);
            if (source && !source.processed) {
              source.selected = selected;
              if (selected) state.selectedSources.add(sourceId);
              else state.selectedSources.delete(sourceId);
              updateButtons();
            }
          }

          function selectAllSources() {
            const selectableSources = state.sources.filter(s => !s.processed && s.status === 'ready');
            selectableSources.forEach(source => {
              source.selected = true;
              state.selectedSources.add(source.id);
            });
            document.querySelectorAll('#urlList input[type="checkbox"]:not(:disabled)').forEach(checkbox => {
              checkbox.checked = true;
            });
            updateButtons();
            log(`${selectableSources.length} fontes selecionadas`, 'info');
          }

          function filterSources(filterType) {
            state.currentFilter = filterType;
            const items = elements.urlList.querySelectorAll('.source-item');
            items.forEach(item => {
              let show = false;
              switch (filterType) {
                case 'all': show = true; break;
                case 'ready': show = item.dataset.status === 'ready' && item.dataset.processed === 'false'; break;
                case 'pending': show = item.dataset.status === 'pending' || item.dataset.status === 'analyzing'; break;
                case 'processed': show = item.dataset.processed === 'true'; break;
              }
              item.style.display = show ? 'flex' : 'none';
            });
          }

          function updateSourceStatus(id, status) {
            const source = state.sources.find(s => s.id === id);
            if (source) {
              source.status = status;
              setTimeout(() => renderSource(source), 100);
            }
          }

          function showSourceEPG(sourceId) {
            const source = state.sources.find(s => s.id === sourceId);
            if (!source || !source.metadata) return;
            state.currentSource = source;

            const channelCount = (source.metadata && source.metadata.channels) ? source.metadata.channels.length : 0;
            const programCount = source.metadata ? (source.metadata.programs || 0) : 0;
            elements.epgInfo.textContent = `${channelCount} canais • ${source.daysAvailable} dias • ${programCount} programas`;

            updateAvailableDays(source.metadata.futureDates);
            if (source.metadata && source.metadata.channels) updateChannelList(source.metadata.channels);
            if (source.metadata && source.metadata.channels && source.metadata.channels.length > 0) {
              selectChannel(source.metadata.channels[0].id);
            }

            document.querySelectorAll('.source-item').forEach(item => item.classList.remove('bg-blue-50', 'border-blue-400'));
            const sourceItem = document.getElementById(`source-${sourceId}`);
            if (sourceItem) sourceItem.classList.add('bg-blue-50', 'border-blue-400');
            log(`Visualizando EPG: ${source.url}`, 'info');
          }

          function updateAvailableDays(dates) {
            elements.availableDays.innerHTML = '';
            state.availableDates = dates;
            if (dates.length === 0) {
              const noDates = document.createElement('span');
              noDates.className = 'text-xs text-gray-500 italic';
              noDates.textContent = 'Nenhum dia futuro disponível';
              elements.availableDays.appendChild(noDates);
              return;
            }
            dates.forEach(dateStr => {
              const dateBtn = document.createElement('button');
              const formattedDate = formatDateStr(dateStr);
              dateBtn.className = 'text-xs px-2 py-1 bg-blue-100 text-blue-800 rounded hover:bg-blue-200 transition';
              dateBtn.textContent = formattedDate;
              dateBtn.title = `Ver programas do dia ${formattedDate}`;
              dateBtn.onclick = () => filterProgramsByDate(dateStr);
              elements.availableDays.appendChild(dateBtn);
            });
          }

          function updateChannelList(channels) {
            elements.channelList.innerHTML = '';
            elements.channelCount.textContent = `${channels.length} canais`;
            if (channels.length === 0) {
              elements.channelList.innerHTML = `<div class="text-center py-4 text-gray-400 text-sm"><i class="fas fa-tv mb-2"></i><p>Nenhum canal encontrado</p></div>`;
              return;
            }
            channels.forEach(channel => {
              const channelItem = document.createElement('div');
              const channelClass = channel.isDuplicate
                ? 'channel-duplicate p-2 hover:bg-yellow-50 rounded cursor-pointer transition flex items-center justify-between border-l-4 border-yellow-500'
                : 'p-2 hover:bg-gray-100 rounded cursor-pointer transition flex items-center justify-between';
              channelItem.className = channelClass;
              channelItem.dataset.channelId = channel.id;
              channelItem.dataset.originalId = channel.originalId || '';
              channelItem.dataset.isDuplicate = channel.isDuplicate;
              channelItem.onclick = () => selectChannel(channel.id);

              let duplicateBadge = '';
              if (channel.isDuplicate && channel.duplicateCount > 1) {
                duplicateBadge = `<span class="duplicate-badge">#${channel.duplicateCount}</span>`;
              }

              channelItem.innerHTML = `
                <div class="flex items-center truncate">
                  ${channel.icon ? `<img src="${channel.icon}" class="w-6 h-6 rounded mr-2" alt="${channel.name}">` : `<i class="fas fa-tv text-gray-400 mr-2"></i>`}
                  <div class="truncate">
                    <div class="text-sm truncate" title="${channel.name}">${channel.name}</div>
                    ${channel.isDuplicate ? `<div class="text-xs text-yellow-600 truncate" title="ID original: ${channel.originalId}"><i class="fas fa-copy mr-1"></i>${channel.originalId}</div>` : ''}
                  </div>
                  ${duplicateBadge}
                </div>
                <span class="text-xs ${channel.isDuplicate ? 'bg-yellow-100 text-yellow-800' : 'bg-gray-200 text-gray-700'} px-2 py-0.5 rounded">${channel.programs.length}</span>
              `;
              elements.channelList.appendChild(channelItem);
            });
          }

          function selectChannel(channelId) {
            if (!state.currentSource || !state.currentSource.metadata) return;
            const channel = state.currentSource.metadata.channels.find(c => c.id === channelId);
            if (!channel) return;
            state.currentChannel = channel;

            document.querySelectorAll('#channelList > div').forEach(item => {
              item.classList.remove('bg-blue-600/30', 'border-l-4');
              item.classList.remove('border-purple-600');
              item.classList.add('border-l-0');
            });

            const selectedItem = document.querySelector(`[data-channel-id="${channelId}"]`);
            if (selectedItem) {
              selectedItem.classList.add('bg-blue-600/30', 'border-l-4', 'border-purple-600');
              selectedItem.classList.remove('border-l-0');
              if (channel.isDuplicate) selectedItem.classList.add('border-yellow-500');
            }

            let channelTitle = channel.name;
            if (channel.isDuplicate && channel.originalId) {
              channelTitle += ` <span class="text-xs text-yellow-600">(${channel.originalId})</span>`;
              if (channel.duplicateCount > 1) channelTitle += ` <span class="text-xs text-yellow-600">[Cópia ${channel.duplicateCount}]</span>`;
            }

            elements.selectedChannelTitle.innerHTML = `<i class="fas fa-film mr-2"></i>${channelTitle}`;
            updateProgramGrid(channel.programs);
            elements.programCount.textContent = `${channel.programs.length} programa${channel.programs.length !== 1 ? 's' : ''}`;
            if (channel.isDuplicate) log(`Canal duplicado selecionado: ${channel.name} (ID: ${channel.originalId})`, 'warning');
          }

          function updateProgramGrid(programs) {
            elements.programGrid.innerHTML = '';
            if (programs.length === 0) {
              elements.programGrid.innerHTML = `<div class="text-center col-span-full py-8 text-gray-400"><i class="fas fa-clapperboard text-xl mb-3"></i><p class="text-sm">Nenhum programa encontrado para este canal</p></div>`;
              return;
            }
            programs.forEach(program => {
              const programDate = parseEPGDate(program.start);
              const timeStr = programDate.toLocaleTimeString('pt-BR', { hour: '2-digit', minute: '2-digit' });
              const dateStr = programDate.toLocaleDateString('pt-BR');
              const endDate = parseEPGDate(program.stop);
              const endTimeStr = endDate.toLocaleTimeString('pt-BR', { hour: '2-digit', minute: '2-digit' });
              const duration = Math.round((endDate - programDate) / (1000 * 60));

              const programItem = document.createElement('div');
              programItem.className = 'program-item';
              programItem.innerHTML = `
                <div class="flex items-start mb-2">
                  <div class="bg-blue-100 text-blue-800 rounded p-1 mr-2"><i class="fas fa-clock text-xs"></i></div>
                  <div class="flex-1">
                    <div class="text-xs font-medium text-gray-900">${program.title}</div>
                    <div class="text-xs text-gray-500">${dateStr} ${timeStr} - ${endTimeStr} (${duration}min)</div>
                  </div>
                </div>
                ${program.subTitle ? `<div class="text-xs text-gray-600 mb-1">${program.subTitle}</div>` : ''}
                ${program.category ? `<div class="text-xs mb-1"><span class="bg-gray-100 text-gray-700 px-2 py-0.5 rounded">${program.category}</span></div>` : ''}
                ${program.description ? `<p class="text-xs text-gray-600 line-clamp-2">${program.description}</p>` : ''}
              `;
              elements.programGrid.appendChild(programItem);
            });
          }

          function filterProgramsByDate(dateStr) {
            if (!state.currentChannel || !state.currentSource || !state.currentSource.metadata) return;
            const channel = state.currentSource.metadata.channels.find(c => c.id === state.currentChannel.id);
            if (!channel) return;
            const filteredPrograms = channel.programs.filter(program => program.start.substr(0, 8) === dateStr);
            updateProgramGrid(filteredPrograms);
            const formattedDate = formatDateStr(dateStr);
            elements.selectedChannelTitle.innerHTML = `<i class="fas fa-film mr-2"></i>${channel.name} - ${formattedDate}`;
            elements.programCount.textContent = `${filteredPrograms.length} programa${filteredPrograms.length !== 1 ? 's' : ''}`;
            log(`Filtrado: ${filteredPrograms.length} programas do dia ${formattedDate}`, 'info');
          }

          async function analyzeSources() {
            if (state.isAnalyzing) return;
            const sourcesToAnalyze = state.sources.filter(s => !s.processed && s.status !== 'analyzing');
            if (sourcesToAnalyze.length === 0) {
              showModalCustom('Análise', 'Todas as fontes já foram analisadas.', [
                { text: 'Fechar', class: 'bg-gray-500 text-white', action: () => document.getElementById('modal_master').classList.add('hidden') }
              ]);
              return;
            }
            state.isAnalyzing = true;
            log('🔍 Iniciando análise detalhada das fontes...', 'info');
            addToTimeline('Análise iniciada', 'info');
            let analyzedCount = 0;

            for (const source of sourcesToAnalyze) {
              try {
                log(`Analisando: ${source.url}`, 'info');
                updateSourceStatus(source.id, 'analyzing');
                let content = source.content;
                if (!content) {
                  if (source.type === 'file' && source.file) {
                    content = source.file.name.toLowerCase().endsWith('.gz') ? await decompressGZFile(source.file) : await readFileAsText(source.file);
                  } else {
                    content = source.originalUrl.toLowerCase().endsWith('.gz') ? await fetchAndDecompressGZ(source.originalUrl) : await fetchXML(source.originalUrl, false);
                  }
                }
                const analysis = await analyzeXMLContent(content, source.id);
                source.content = content;
                source.metadata = analysis;
                source.daysAvailable = analysis.futureDates.length;
                state.epgData[source.id] = { channels: analysis.channels, programs: analysis.programs, dates: analysis.futureDates };
                updateSourceStatus(source.id, 'ready');
                analyzedCount++;
                updateProgress(analyzedCount, sourcesToAnalyze.length);
                log(`✅ ${source.url}: ${analysis.channels.length} canais, ${analysis.futureDates.length} dias`, 'success');
              } catch (error) {
                log(`❌ Erro na análise: ${error.message}`, 'error');
                updateSourceStatus(source.id, 'error');
                source.metadata = { error: error.message, channels: [], programs: 0, futureDates: [] };
              }
            }

            state.isAnalyzing = false;
            updateStats();
            updateButtons();
            log(`✅ Análise concluída: ${analyzedCount} fontes analisadas`, 'success');
            addToTimeline('Análise concluída', 'success');
          }

          async function startImport() {
            if (state.isProcessing || state.selectedSources.size === 0) return;
            const sourcesToImport = state.sources.filter(s => state.selectedSources.has(s.id) && !s.processed && s.status === 'ready');
            if (sourcesToImport.length === 0) {
              showModalCustom('Importação', 'Nenhuma fonte válida selecionada para importação.', [
                { text: 'Fechar', class: 'bg-gray-500 text-white', action: () => document.getElementById('modal_master').classList.add('hidden') }
              ]);
              return;
            }

            state.isProcessing = true;
            if (elements.channelsInserted) elements.channelsInserted.textContent = '0';
            if (elements.channelsDuplicates) elements.channelsDuplicates.textContent = '0';
            if (elements.programsInserted) elements.programsInserted.textContent = '0';
            if (elements.programsDuplicates) elements.programsDuplicates.textContent = '0';

            expandCollapseSection();
            elements.logContainer.scrollIntoView({ behavior: 'smooth' });
            updateButtons();

            const startTime = Date.now();
            let processedCount = 0;
            const sessionStats = { channels: 0, channels_inserted: 0, channels_duplicates: 0, programs: 0, programs_inserted: 0, programs_duplicates: 0 };

            log('🚀 Iniciando importação de EPG...', 'info');
            log(`Filtro ativo: programas a partir de ${state.filterDate === 'today' ? 'hoje' : 'amanhã'}`, 'info');
            addToTimeline('Importação iniciada', 'info');

            for (const source of sourcesToImport) {
              try {
                log(`Importando: ${source.url}`, 'info');
                if (!source.metadata) throw new Error('Fonte não analisada');

                state.processedData = { channels: [], totalPrograms: 0, newPrograms: 0, filteredPrograms: 0, daysAvailable: 0 };
                state.existingIds.clear();

                const result = await processSourceData(source);
                if (result.success) {
                  if (state.processedData.channels.length > 0) {
                    const dbResult = await sendToDatabase();
                    if (dbResult && dbResult.success) {
                      const s = dbResult.stats;
                      log(`📊 Resultados [${source.url}]:`, 'info');
                      log(`   📺 CANAIS: ${s.channels_total} total`, 'info');
                      log(`      • Novos: ${s.channels_inserted}`, s.channels_inserted > 0 ? 'success' : 'info');
                      log(`      • Duplicados: ${s.channels_duplicates}`, 'info');
                      log(`   🎬 PROGRAMAÇÕES: ${s.total} total`, 'info');
                      log(`      • Novos: ${s.inserted}`, s.inserted > 0 ? 'success' : 'info');
                      log(`      • Duplicados: ${s.duplicates}`, 'info');

                      sessionStats.channels += s.channels_total;
                      sessionStats.channels_inserted += s.channels_inserted;
                      sessionStats.channels_duplicates += s.channels_duplicates;
                      sessionStats.programs += s.total;
                      sessionStats.programs_inserted += s.inserted;
                      sessionStats.programs_duplicates += s.duplicates;

                      elements.processingChannels.textContent = sessionStats.channels;
                      elements.channelsInserted.textContent = sessionStats.channels_inserted;
                      elements.channelsDuplicates.textContent = sessionStats.channels_duplicates;
                      elements.processingPrograms.textContent = sessionStats.programs;
                      elements.programsInserted.textContent = sessionStats.programs_inserted;
                      elements.programsDuplicates.textContent = sessionStats.programs_duplicates;
                    }
                  } else {
                    log(`⚠️ ${source.url}: Nenhum programa futuro encontrado para importar`, 'warning');
                  }
                  source.processed = true;
                  state.processedSources.add(source.id);
                  updateSourceStatus(source.id, 'ready');
                }

                processedCount++;
                updateProgress(processedCount, sourcesToImport.length);
              } catch (error) {
                log(`❌ Erro ao importar ${source.url}: ${error.message}`, 'error');
                updateSourceStatus(source.id, 'error');
              }
            }

            const totalTime = (((Date.now()) - startTime) / 1000).toFixed(1);
            state.isProcessing = false;
            updateButtons();
            log(`✅ Importação concluída em ${totalTime} segundos!`, 'success');
            log(`📊 RESUMO GERAL:`, 'success');
            log(`📺 Canais: ${sessionStats.channels} total (${sessionStats.channels_inserted} novos, ${sessionStats.channels_duplicates} duplicados)`, 'info');
            log(`🎬 Programas: ${sessionStats.programs} total (${sessionStats.programs_inserted} novos, ${sessionStats.programs_duplicates} duplicados)`, 'info');
            addToTimeline('Importação concluída', 'success');
            state.selectedSources.clear();
            updateCheckboxes();
            updateStats();
          }

          async function processSourceData(source) {
            if (!source.metadata || !source.metadata.channels) return { success: false, error: 'Dados não disponíveis' };
            const cutoffDate = getCutoffDate();
            let importedChannels = 0, importedPrograms = 0;

            source.metadata.channels.forEach(channel => {
              if (channel.programs.length > 0) {
                importedChannels++;
                const futurePrograms = channel.programs.filter(program => parseEPGDate(program.start) >= cutoffDate);
                importedPrograms += futurePrograms.length;
                state.processedData.totalPrograms += futurePrograms.length;
                state.processedData.newPrograms += futurePrograms.length;

                const channelIdForDB = channel.originalId || channel.id;
                const existingChannel = state.processedData.channels.find(c => c.id === channelIdForDB);
                if (existingChannel) {
                  existingChannel.programs.push(...futurePrograms.map(p => ({ ...p, channelId: channelIdForDB })));
                } else {
                  state.processedData.channels.push({
                    id: channelIdForDB,
                    originalId: channel.originalId,
                    name: channel.name,
                    displayName: channel.displayName,
                    icon: channel.icon,
                    programs: futurePrograms.map(p => ({ ...p, channelId: channelIdForDB }))
                  });
                }
              }
            });

            return { success: true, channels: importedChannels, programs: importedPrograms };
          }

          function getCutoffDate() {
            const cutoff = new Date();
            cutoff.setHours(0, 0, 0, 0);
            if (state.filterDate === 'tomorrow') cutoff.setDate(cutoff.getDate() + 1);
            return cutoff;
          }

          function parseEPGDate(epgTime) {
            if (epgTime && epgTime.length >= 14) {
              return new Date(
                parseInt(epgTime.substr(0, 4)),
                parseInt(epgTime.substr(4, 2)) - 1,
                parseInt(epgTime.substr(6, 2)),
                parseInt(epgTime.substr(8, 2)),
                parseInt(epgTime.substr(10, 2)),
                parseInt(epgTime.substr(12, 2))
              );
            }
            const timestamp = Date.parse(epgTime);
            return isNaN(timestamp) ? new Date() : new Date(timestamp);
          }

          function generateChannelId(name) {
            return 'ch_' + name.substring(0, 30);
          }

          async function sendToDatabase() {
            try {
              log('📡 Enviando dados para o servidor...', 'info');
              const channelsForDB = state.processedData.channels.map(channel => {
                const cleanId = channel.id.replace(/_\d+$/, '');
                return {
                  ...channel,
                  id: cleanId,
                  programs: channel.programs.map(program => ({ ...program, channelId: cleanId }))
                };
              });

              const response = await fetch('process_epg.php', {
                method: 'POST',
                headers: { 'Content-Type': 'application/json' },
                body: JSON.stringify({
                  channels: channelsForDB,
                  stats: { totalPrograms: state.processedData.totalPrograms, newPrograms: state.processedData.newPrograms },
                  filterDate: state.filterDate,
                  timestamp: new Date().toISOString()
                })
              });

              if (!response.ok) throw new Error(`Erro HTTP ${response.status}`);
              const result = await response.json();
              if (result.success) {
                log(`✅ ${result.message}`, 'success');
                if (result.cleaned) log(`🗑️  ${result.cleaned}`, 'info');
                return result;
              } else {
                throw new Error(result.message);
              }
            } catch (error) {
              log(`❌ Erro ao enviar dados: ${error.message}`, 'error');
              return null;
            }
          }

          async function fetchXML(url, sourceId, sampleOnly = false) {
            try {
              const response = await fetchWithProgress(url, sourceId);
              const contentType = response.headers.get('content-type') || '';
              if (contentType.includes('gzip') || url.toLowerCase().endsWith('.gz')) {
                const arrayBuffer = await response.arrayBuffer();
                return await decompressGzip(arrayBuffer);
              }
              const text = await response.text();
              if (!text.trim().startsWith('<' + '?xml') && !text.trim().startsWith('<tv')) {
                throw new Error('O conteúdo não parece ser um XML válido');
              }
              return text;
            } catch (error) {
              throw new Error(`Falha ao baixar: ${error.message}`);
            }
          }

          async function fetchWithProgress(url, sourceId) {
            const separator = url.includes('?') ? '&' : '?';
            const cacheBusterUrl = `${url}${separator}_t=${Date.now()}`;
            const response = await fetch(cacheBusterUrl, { redirect: 'follow' });
            if (!response.ok) throw new Error(`HTTP ${response.status}`);

            const contentLength = response.headers.get('content-length');
            const total = contentLength ? parseInt(contentLength, 10) : 0;
            let loaded = 0;

            const progressContainer = document.getElementById(`progress-container-${sourceId}`);
            const progressBar = document.getElementById(`progress-bar-${sourceId}`);
            const progressText = document.getElementById(`progress-text-${sourceId}`);
            const progressSize = document.getElementById(`progress-size-${sourceId}`);

            if (progressContainer) progressContainer.classList.remove('hidden');

            const reader = response.body.getReader();
            const stream = new ReadableStream({
              async start(controller) {
                while (true) {
                  try {
                    const { done, value } = await reader.read();
                    if (done) {
                      await new Promise(resolve => setTimeout(resolve, 2000));
                      if (progressContainer) setTimeout(() => progressContainer.classList.add('hidden'), 500);
                      controller.close();
                      break;
                    }
                    loaded += value.length;
                    if (progressText) {
                      if (total > 0) {
                        const percent = Math.round((loaded / total) * 100);
                        if (progressBar) progressBar.style.width = `${percent}%`;
                        progressText.textContent = `Aguardando... ${percent}%`;
                        if (progressSize) progressSize.textContent = `${formatBytes(loaded)} / ${formatBytes(total)}`;
                      } else {
                        if (progressBar) { progressBar.style.width = '100%'; progressBar.classList.add('animate-pulse'); }
                        progressText.textContent = `Recebendo dados...`;
                        if (progressSize) progressSize.textContent = `${formatBytes(loaded)} / ?`;
                      }
                    }
                    controller.enqueue(value);
                  } catch (error) {
                    controller.error(error);
                    break;
                  }
                }
              }
            });

            return new Response(stream, { headers: response.headers });
          }

          function readFileAsText(file) {
            return new Promise((resolve, reject) => {
              const reader = new FileReader();
              reader.onload = (e) => resolve(e.target.result);
              reader.onerror = () => reject(new Error('Erro ao ler arquivo'));
              reader.readAsText(file);
            });
          }

          function handleFiles(files) {
            const validFiles = Array.from(files).filter(file =>
              file.name.toLowerCase().endsWith('.xml') ||
              file.name.toLowerCase().endsWith('.txt') ||
              file.name.toLowerCase().endsWith('.gz')
            );
            if (validFiles.length === 0) {
              showModalCustom('Arquivos Inválidos', 'Nenhum arquivo XML, TXT ou GZ válido encontrado.', [
                { text: 'OK', class: 'bg-gray-500 text-white', action: () => document.getElementById('modal_master').classList.add('hidden') }
              ]);
              return;
            }
            elements.selectedFiles.textContent = `${validFiles.length} arquivo(s) selecionado(s)`;
            validFiles.forEach(file => {
              const isDuplicate = state.sources.some(source => source.type === 'file' && source.file && source.file.name === file.name);
              if (!isDuplicate) addSource(file.name, 'file', file);
              else log(`Arquivo duplicado ignorado: ${file.name}`, 'warning');
            });
          }

          function removeSource(id) {
            if (state.isProcessing || state.isAnalyzing) {
              showModalCustom('Ação não permitida', 'Não é possível remover fontes durante processamento.', [
                { text: 'Fechar', class: 'bg-gray-500 text-white', action: () => document.getElementById('modal_master').classList.add('hidden') }
              ]);
              return;
            }
            showModalCustom('Remover Fonte', 'Tem certeza que deseja remover esta fonte?', [
              { text: 'Cancelar', class: 'bg-gray-500 text-white', action: () => document.getElementById('modal_master').classList.add('hidden') },
              {
                text: 'Remover', class: 'bg-red-500 text-white', action: () => {
                  const sourceIndex = state.sources.findIndex(s => s.id === id);
                  if (sourceIndex !== -1) {
                    if (state.currentSource && state.currentSource.id === id) clearEPGDisplay();
                    state.sources.splice(sourceIndex, 1);
                    state.selectedSources.delete(id);
                    state.processedSources.delete(id);
                    delete state.epgData[id];
                    delete state.channelCounter[id];
                    const item = document.getElementById(`source-${id}`);
                    if (item) item.remove();
                    if (state.sources.length === 0) { elements.emptySourcesMessage.classList.remove('hidden'); clearEPGDisplay(); }
                    updateButtons();
                    updateStats();
                    log('Fonte removida', 'info');
                  }
                  document.getElementById('modal_master').classList.add('hidden');
                }
              }
            ]);
          }

          function clearEPGDisplay() {
            state.currentSource = null;
            state.currentChannel = null;
            state.availableDates = [];
            elements.epgInfo.textContent = '';
            elements.availableDays.innerHTML = '';
            elements.channelList.innerHTML = `<div class="text-center py-4 text-gray-400 text-sm"><i class="fas fa-tv mb-2"></i><p>Selecione uma fonte para ver os canais</p></div>`;
            elements.channelCount.textContent = '0 canais';
            elements.selectedChannelTitle.innerHTML = `<i class="fas fa-film mr-2"></i>Selecione um canal`;
            elements.programGrid.innerHTML = `<div class="text-center col-span-full py-8 text-gray-400"><i class="fas fa-clapperboard text-xl mb-3"></i><p class="text-sm">Selecione um canal para ver a programação</p></div>`;
            elements.programCount.textContent = '0 programas';
          }

          function clearAll() {
            if (state.isProcessing || state.isAnalyzing) {
              showModalCustom('Ação não permitida', 'Não é possível limpar durante processamento.', [
                { text: 'Fechar', class: 'bg-gray-500 text-white', action: () => document.getElementById('modal_master').classList.add('hidden') }
              ]);
              return;
            }
            showModalCustom('Limpar Tudo', 'Tem certeza que deseja limpar todas as fontes, logs e resultados?', [
              { text: 'Cancelar', class: 'bg-gray-500 text-white', action: () => document.getElementById('modal_master').classList.add('hidden') },
              {
                text: 'Limpar Tudo', class: 'bg-red-500 text-white', action: () => {
                  state.sources = [];
                  state.selectedSources.clear();
                  state.processedSources.clear();
                  state.processedData = { channels: [], totalPrograms: 0, newPrograms: 0, filteredPrograms: 0, daysAvailable: 0 };
                  state.epgData = {};
                  state.channelCounter = {};
                  elements.urlList.innerHTML = '';
                  elements.emptySourcesMessage.classList.remove('hidden');
                  elements.logContainer.innerHTML = `<div class="text-center text-gray-400 py-4"><i class="fas fa-info-circle mb-2"></i><p>Logs aparecerão aqui</p></div>`;
                  elements.timelineContainer.innerHTML = '';
                  elements.selectedFiles.textContent = '';
                  elements.xmlFile.value = '';
                  clearEPGDisplay();
                  updateButtons();
                  updateStats();
                  log('Todos os dados foram limpos.', 'info');
                  document.getElementById('modal_master').classList.add('hidden');
                }
              }
            ]);
          }

          function updateCheckboxes() {
            document.querySelectorAll('#urlList input[type="checkbox"]').forEach(checkbox => {
              const sourceId = checkbox.closest('.source-item').id.replace('source-', '');
              const source = state.sources.find(s => s.id === sourceId);
              if (source) { checkbox.checked = source.selected; checkbox.disabled = source.processed; }
            });
          }

          function toggleCollapseSection() {
            elements.collapseSection.classList.toggle('expanded');
            elements.collapseIcon.classList.toggle('rotate-180');
          }

          function expandCollapseSection() {
            elements.collapseSection.classList.add('expanded');
            elements.collapseIcon.classList.add('rotate-180');
          }

          function showModalCustom(title, bodyHtml, buttons = []) {
            document.getElementById('modal_master-titulo').textContent = title;
            document.getElementById('modal_master-body').innerHTML = bodyHtml;
            const footer = document.getElementById('modal_master-footer');
            footer.innerHTML = '';
            buttons.forEach(button => {
              const btn = document.createElement('button');
              btn.type = 'button';
              btn.className = `px-3 py-1 rounded text-sm font-medium transition ${button.class}`;
              btn.textContent = button.text;
              btn.onclick = button.action;
              footer.appendChild(btn);
            });
            document.getElementById('modal_master').classList.remove('hidden');
          }

          function setupEventListeners() {
            elements.addUrlBtn.addEventListener('click', () => {
              const url = elements.epgUrl.value.trim();
              if (url && (isValidUrl(url) || url.toLowerCase().endsWith('.gz'))) {
                addSource(url, 'url');
                elements.epgUrl.value = '';
                elements.epgUrl.classList.remove('border-red-300');
              } else if (url) {
                elements.epgUrl.classList.add('border-red-300');
                showModalCustom('URL Inválida', 'Por favor, insira uma URL válida começando com http:// ou https://, ou um arquivo .gz', [
                  { text: 'OK', class: 'bg-gray-500 text-white', action: () => document.getElementById('modal_master').classList.add('hidden') }
                ]);
              }
            });

            elements.epgUrl.addEventListener('keypress', (e) => { if (e.key === 'Enter') elements.addUrlBtn.click(); });

            elements.xmlFile.addEventListener('change', (e) => {
              const files = e.target.files;
              if (files.length > 0) { handleFiles(files); e.target.value = ''; }
            });

            document.querySelectorAll('input[name="dateFilter"]').forEach(radio => {
              radio.addEventListener('change', () => updateDateFilter());
            });

            elements.analyzeBtn.addEventListener('click', analyzeSources);
            elements.startImportBtn.addEventListener('click', startImport);
            elements.clearAllBtn.addEventListener('click', clearAll);

            elements.clearLogsBtn.addEventListener('click', () => {
              elements.logContainer.innerHTML = `<div class="text-center text-gray-400 py-4"><i class="fas fa-info-circle mb-2"></i><p>Logs aparecerão aqui</p></div>`;
              log('Logs limpos', 'info');
            });

            elements.refreshSourcesBtn.addEventListener('click', async () => {
              log('Atualizando análise de fontes...', 'info');
              const pendingSources = state.sources.filter(s => s.status === 'ready' && !s.processed);
              for (const source of pendingSources) {
                try {
                  updateSourceStatus(source.id, 'analyzing');
                  let content = source.content;
                  if (!content) {
                    if (source.type === 'file' && source.file) {
                      content = source.file.name.toLowerCase().endsWith('.gz') ? await decompressGZFile(source.file) : await readFileAsText(source.file);
                    } else {
                      content = source.originalUrl.toLowerCase().endsWith('.gz') ? await fetchAndDecompressGZ(source.originalUrl) : await fetchXML(source.originalUrl, false);
                    }
                    source.content = content;
                  }
                  const analysis = await analyzeXMLContent(content, source.id);
                  source.metadata = analysis;
                  source.daysAvailable = analysis.futureDates.length;
                  updateSourceStatus(source.id, 'ready');
                  log(`✅ ${source.url}: análise atualizada`, 'success');
                } catch (error) {
                  log(`❌ Erro ao atualizar ${source.url}: ${error.message}`, 'error');
                  updateSourceStatus(source.id, 'error');
                }
              }
              log('Análise atualizada', 'success');
              updateStats();
            });
          }

          function isValidUrl(string) {
            try {
              const url = new URL(string);
              return url.protocol === 'http:' || url.protocol === 'https:';
            } catch (_) {
              return false;
            }
          }

          window.toggleSourceSelection = toggleSourceSelection;
          window.selectAllSources = selectAllSources;
          window.filterSources = filterSources;
          window.removeSource = removeSource;
        </script>

        <!-- pako para descompressão GZIP -->
        <script src="//cdnjs.cloudflare.com/ajax/libs/pako/2.1.0/pako.min.js"></script>
    </div>
  </div>
</main>
