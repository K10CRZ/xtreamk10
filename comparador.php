<?php
/**
 * Comparador M3U Integrado - Versão Simplificada com Redirecionamento
 * Desenvolvido para o Painel Xtream Server
 */

// 1. Iniciar Sessão e Validar Acesso
if (session_status() == PHP_SESSION_NONE) {
    session_start();
}

// Verifica se o usuário está logado
if (!isset($_SESSION['username']) && !isset($_SESSION['admin_id'])) {
    header('Location: ./index.php');
    exit();
}

// 2. Incluir o Menu do Painel
if (file_exists("menu.php")) {
    require_once("menu.php");
} else {
    echo "Erro: Arquivo menu.php não encontrado na raiz do painel.";
    exit();
}
?>

<style>
    /* Ajustes de Cores para Temas - Foco no Tema Escuro Padrão */
    .text-description { color: #a9b6cf !important; }
    .text-mode-fast { color: #dbe6ff !important; font-weight: 500; }
    
    /* Estilos para Tema Escuro (Padrão do Painel) */
    [data-theme="dark"] .card-custom,
    [data-bs-theme="dark"] .card-custom { background-color: #0f1b33 !important; border: 1px solid rgba(255,255,255,0.1) !important; color: #e6edf7 !important; }
    [data-theme="dark"] .textarea-custom,
    [data-bs-theme="dark"] .textarea-custom { background-color: rgba(0,0,0,0.3) !important; color: #e6edf7 !important; border: 1px solid rgba(255,255,255,0.1) !important; }
    [data-theme="dark"] .list-group-item-custom,
    [data-bs-theme="dark"] .list-group-item-custom { background-color: #0f1b33 !important; color: #e6edf7 !important; border-bottom: 1px solid rgba(255,255,255,0.05) !important; }
    [data-theme="dark"] .text-white,
    [data-bs-theme="dark"] .text-white { color: #ffffff !important; }
    [data-theme="dark"] .h3, [data-theme="dark"] .h4, [data-theme="dark"] .h5,
    [data-bs-theme="dark"] .h3, [data-bs-theme="dark"] .h4, [data-bs-theme="dark"] .h5 { color: #ffffff !important; }
    [data-theme="dark"] .form-control-sm,
    [data-bs-theme="dark"] .form-control-sm { background-color: rgba(0,0,0,0.3) !important; color: #fff !important; border: 1px solid rgba(255,255,255,0.1) !important; }
    [data-theme="dark"] .form-control,
    [data-bs-theme="dark"] .form-control { background-color: rgba(0,0,0,0.3) !important; color: #fff !important; border: 1px solid rgba(255,255,255,0.1) !important; }
    [data-theme="dark"] .form-select,
    [data-bs-theme="dark"] .form-select { background-color: rgba(0,0,0,0.3) !important; color: #fff !important; border: 1px solid rgba(255,255,255,0.1) !important; }
    [data-theme="dark"] .card-header,
    [data-bs-theme="dark"] .card-header { background-color: rgba(255,255,255,0.03) !important; border-bottom: 1px solid rgba(255,255,255,0.1) !important; }
    [data-theme="dark"] .card-body,
    [data-bs-theme="dark"] .card-body { background-color: #0f1b33 !important; }
    [data-theme="dark"] .progress,
    [data-bs-theme="dark"] .progress { background-color: rgba(0,0,0,0.2) !important; }
    [data-theme="dark"] .list-group,
    [data-bs-theme="dark"] .list-group { background-color: #0f1b33 !important; }
    [data-theme="dark"] .list-group-item,
    [data-bs-theme="dark"] .list-group-item { background-color: #0f1b33 !important; color: #e6edf7 !important; border-color: rgba(255,255,255,0.1) !important; }
    [data-theme="dark"] .bg-light,
    [data-bs-theme="dark"] .bg-light { background-color: rgba(255,255,255,0.05) !important; }
    [data-theme="dark"] .text-muted,
    [data-bs-theme="dark"] .text-muted { color: #a9b6cf !important; }
    
    /* Estilos para Tema Claro */
    [data-theme="light"] .card-custom,
    [data-bs-theme="light"] .card-custom { background-color: #ffffff !important; border: 1px solid #dee2e6 !important; color: #212529 !important; }
    [data-theme="light"] .textarea-custom,
    [data-bs-theme="light"] .textarea-custom { background-color: #f8f9fa !important; color: #212529 !important; border: 1px solid #ced4da !important; }
    [data-theme="light"] .list-group-item-custom,
    [data-bs-theme="light"] .list-group-item-custom { background-color: #ffffff !important; color: #212529 !important; border-bottom: 1px solid #dee2e6 !important; }
    [data-theme="light"] .text-description { color: #6c757d !important; }
    [data-theme="light"] .text-mode-fast { color: #495057 !important; }
    [data-theme="light"] .h3, [data-theme="light"] .h4, [data-theme="light"] .h5 { color: #212529 !important; }
    [data-theme="light"] .text-white { color: #212529 !important; }
    [data-theme="light"] .form-control-sm { background-color: #fff !important; color: #212529 !important; border: 1px solid #ced4da !important; }
    [data-theme="light"] .form-control { background-color: #fff !important; color: #212529 !important; border: 1px solid #ced4da !important; }
    [data-theme="light"] .form-select { background-color: #fff !important; color: #212529 !important; border: 1px solid #ced4da !important; }
    [data-theme="light"] .card-header { background-color: #f8f9fa !important; border-bottom: 1px solid #dee2e6 !important; }
    [data-theme="light"] .card-body { background-color: #ffffff !important; }
    [data-theme="light"] .list-group { background-color: #ffffff !important; }
    [data-theme="light"] .list-group-item { background-color: #ffffff !important; color: #212529 !important; border-color: #dee2e6 !important; }

    /* Ajustes Gerais */
    .card-custom { border-radius: 12px; overflow: hidden; transition: all 0.3s ease; }
    .textarea-custom { border-radius: 8px; padding: 10px; font-family: monospace; }
    .list-group-item-custom { padding: 15px; }
    .badge-new { background-color: #ffc107; color: #000; font-weight: bold; }
    .badge-dup { background-color: #198754; color: #fff; font-weight: bold; }
    
    /* Garantir que o container principal não tenha fundo branco forçado */
    .container-fluid { background: transparent !important; }
</style>

<!-- Início do Conteúdo do Comparador -->
<div class="container-fluid">
    <div class="row mb-4">
        <div class="col-12 d-flex justify-content-between align-items-center flex-wrap gap-3">
            <div>
                <h1 class="h3 mb-1 text-white">Comparador de M3U (Novos vs Duplicados)</h1>
                <p class="text-description small mb-0">Compare uma lista antiga com uma nova para identificar e importar apenas os conteúdos inéditos.</p>
            </div>
            <button id="toggleTextareas" class="btn btn-outline-secondary btn-sm">
                <i class="fas fa-eye me-2"></i>Mostrar Prévias
            </button>
        </div>
    </div>

    <div class="row" id="textareasRow">
        <!-- Lista Antiga -->
        <div class="col-md-6 mb-4">
            <div class="card card-custom h-100 shadow-sm">
                <div class="card-header">
                    <h5 class="card-title mb-0 text-info"><i class="fas fa-history me-2"></i>Lista Antiga (Existente)</h5>
                </div>
                <div class="card-body">
                    <div class="mb-3">
                        <input id="oldFile" type="file" class="form-control form-control-sm" accept=".m3u,.m3u8,.txt" />
                        <div class="mt-2 small text-muted" id="oldInfo">Nenhum arquivo selecionado.</div>
                    </div>
                    <textarea id="oldText" class="form-control textarea-custom" style="height: 150px; font-size: 12px; display: none;" placeholder="Ou cole o conteúdo M3U aqui..."></textarea>
                    <button class="btn btn-outline-secondary btn-sm mt-2 w-100" id="clearOld">Limpar</button>
                </div>
            </div>
        </div>

        <!-- Lista Nova -->
        <div class="col-md-6 mb-4">
            <div class="card card-custom h-100 shadow-sm">
                <div class="card-header">
                    <h5 class="card-title mb-0 text-warning"><i class="fas fa-plus-circle me-2"></i>Lista Nova (Atualizada)</h5>
                </div>
                <div class="card-body">
                    <div class="mb-3">
                        <input id="newFile" type="file" class="form-control form-control-sm" accept=".m3u,.m3u8,.txt" />
                        <div class="mt-2 small text-muted" id="newInfo">Nenhum arquivo selecionado.</div>
                    </div>
                    <textarea id="newText" class="form-control textarea-custom" style="height: 150px; font-size: 12px; display: none;" placeholder="Ou cole o conteúdo M3U aqui..."></textarea>
                    <button class="btn btn-outline-secondary btn-sm mt-2 w-100" id="clearNew">Limpar</button>
                </div>
            </div>
        </div>
    </div>

    <!-- Ações -->
    <div class="row mb-4">
        <div class="col-12 d-flex flex-wrap gap-3 align-items-center">
            <button id="compareBtn" class="btn btn-primary px-4 shadow-sm"><i class="fas fa-sync-alt me-2"></i>Comparar Listas</button>
            <div class="form-check form-switch d-flex align-items-center ms-2">
                <input class="form-check-input" type="checkbox" id="fastMode" checked>
                <label class="form-check-label text-mode-fast ms-2 small" for="fastMode">Modo Rápido</label>
            </div>
            <div class="ms-auto d-flex gap-2">
                <button id="downloadNew" class="btn btn-outline-info btn-sm" disabled><i class="fas fa-download me-1"></i>Baixar Novos</button>
                <button id="importPanel" class="btn btn-success btn-sm px-4 shadow-sm" disabled><i class="fas fa-upload me-2"></i>Importar para o Painel</button>
            </div>
        </div>
    </div>

    <!-- Filtros de Tipo de Conteúdo -->
    <div class="row mb-4" id="filterRow" style="display:none;">
        <div class="col-12">
            <div class="card card-custom shadow-sm">
                <div class="card-header">
                    <h5 class="card-title mb-0 text-white"><i class="fas fa-filter me-2"></i>Selecionar Tipo de Conteúdo para Importar</h5>
                </div>
                <div class="card-body">
                    <div class="form-check form-check-inline">
                        <input class="form-check-input" type="radio" name="contentType" id="importAll" value="all" checked>
                        <label class="form-check-label" for="importAll">Todos</label>
                    </div>
                    <div class="form-check form-check-inline">
                        <input class="form-check-input" type="radio" name="contentType" id="importLive" value="live">
                        <label class="form-check-label" for="importLive">Canais (Ao Vivo)</label>
                    </div>
                    <div class="form-check form-check-inline">
                        <input class="form-check-input" type="radio" name="contentType" id="importMovies" value="movie">
                        <label class="form-check-label" for="importMovies">Filmes</label>
                    </div>
                    <div class="form-check form-check-inline">
                        <input class="form-check-input" type="radio" name="contentType" id="importSeries" value="series">
                        <label class="form-check-label" for="importSeries">Séries</label>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Estatísticas Gerais -->
    <div class="row mb-4" id="statsRow" style="display:none;">
        <div class="col-md-4 mb-2">
            <div class="card card-custom text-center p-3 shadow-sm border-start border-4 border-info">
                <div class="small text-muted text-uppercase fw-bold">Itens na lista antiga</div>
                <div class="h3 mb-0 text-info" id="sOld">0</div>
            </div>
        </div>
        <div class="col-md-4 mb-2">
            <div class="card card-custom text-center p-3 shadow-sm border-start border-4 border-warning">
                <div class="small text-muted text-uppercase fw-bold">Novos (Amarelo)</div>
                <div class="h3 mb-0 text-warning" id="sAdded">0</div>
            </div>
        </div>
        <div class="col-md-4 mb-2">
            <div class="card card-custom text-center p-3 shadow-sm border-start border-4 border-success">
                <div class="small text-muted text-uppercase fw-bold">Duplicados (Verde)</div>
                <div class="h3 mb-0 text-success" id="sDup">0</div>
            </div>
        </div>
    </div>

    <!-- Estatísticas Detalhadas por Categoria -->
    <div class="row mb-4" id="detailedStatsRow" style="display:none;">
        <div class="col-12">
            <div class="card card-custom shadow-sm">
                <div class="card-header">
                    <h5 class="card-title mb-0 text-white"><i class="fas fa-chart-bar me-2"></i>Novos Conteúdos por Categoria</h5>
                </div>
                <div class="card-body">
                    <div class="row">
                        <div class="col-md-4 mb-3">
                            <div class="p-3 bg-light bg-opacity-10 rounded-3 border border-info border-opacity-25">
                                <div class="d-flex align-items-center justify-content-between">
                                    <div>
                                        <div class="small text-muted fw-bold">CANAIS (AO VIVO)</div>
                                        <div class="h4 mb-0 text-info" id="newCanais">0</div>
                                    </div>
                                    <i class="fas fa-tv fa-2x text-info opacity-50"></i>
                                </div>
                            </div>
                        </div>
                        <div class="col-md-4 mb-3">
                            <div class="p-3 bg-light bg-opacity-10 rounded-3 border border-warning border-opacity-25">
                                <div class="d-flex align-items-center justify-content-between">
                                    <div>
                                        <div class="small text-muted fw-bold">FILMES</div>
                                        <div class="h4 mb-0 text-warning" id="newFilmes">0</div>
                                    </div>
                                    <i class="fas fa-film fa-2x text-warning opacity-50"></i>
                                </div>
                            </div>
                        </div>
                        <div class="col-md-4 mb-3">
                            <div class="p-3 bg-light bg-opacity-10 rounded-3 border border-primary border-opacity-25">
                                <div class="d-flex align-items-center justify-content-between">
                                    <div>
                                        <div class="small text-muted fw-bold">SÉRIES</div>
                                        <div class="h4 mb-0 text-primary" id="newSeries">0</div>
                                    </div>
                                    <i class="fas fa-video fa-2x text-primary opacity-50"></i>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Progresso de Importação -->
    <div class="row mb-4" id="importProgressRow" style="display:none;">
        <div class="col-12">
            <div class="card card-custom p-4 shadow-lg border-success">
                <h6 class="text-success mb-3 d-flex align-items-center fw-bold">
                    <span class="spinner-border spinner-border-sm me-2"></span> IMPORTANDO PARA O PAINEL...
                </h6>
                <div class="progress mb-4" style="height: 25px; border-radius: 12px; background-color: rgba(0,0,0,0.1);">
                    <div id="importProgressBar" class="progress-bar progress-bar-striped progress-bar-animated bg-success" role="progressbar" style="width: 0%; font-weight: bold; font-size: 14px;">0%</div>
                </div>
                <div class="row text-center">
                    <div class="col-md-4 mb-3">
                        <div class="p-3 bg-light bg-opacity-10 rounded-3 border border-info border-opacity-25">
                            <div class="small text-muted fw-bold">CANAIS</div>
                            <div class="h4 mb-0 text-info" id="importCanais">0</div>
                        </div>
                    </div>
                    <div class="col-md-4 mb-3">
                        <div class="p-3 bg-light bg-opacity-10 rounded-3 border border-warning border-opacity-25">
                            <div class="small text-muted fw-bold">FILMES</div>
                            <div class="h4 mb-0 text-warning" id="importFilmes">0</div>
                        </div>
                    </div>
                    <div class="col-md-4 mb-3">
                        <div class="p-3 bg-light bg-opacity-10 rounded-3 border border-primary border-opacity-25">
                            <div class="small text-muted fw-bold">SÉRIES</div>
                            <div class="h4 mb-0 text-primary" id="importSeries">0</div>
                        </div>
                    </div>
                </div>
                <div class="row text-center mt-2 small text-muted fw-bold">
                    <div class="col-6">URLs PROCESSADAS: <span id="importUrls" class="text-white">0</span></div>
                    <div class="col-6">ERROS: <span id="importErros" class="text-danger">0</span></div>
                </div>
            </div>
        </div>
    </div>

    <!-- Resultados -->
    <div class="row" id="resultRow" style="display:none;">
        <div class="col-12">
            <div class="card card-custom shadow-sm">
                <div class="card-header d-flex justify-content-between align-items-center flex-wrap gap-2">
                    <h5 class="card-title mb-0 text-white">Itens Identificados</h5>
                    <div class="d-flex gap-2 align-items-center flex-wrap">
                        <button id="toggleListagem" class="btn btn-outline-secondary btn-sm">
                            <i class="fas fa-eye me-1"></i>Mostrar Listagem
                        </button>
                        <select id="viewMode" class="form-select form-select-sm textarea-custom" style="width: auto;">
                            <option value="added">Mostrar: apenas novos (amarelo)</option>
                            <option value="duplicates">Mostrar: apenas duplicados (verde)</option>
                            <option value="all">Mostrar: todos (novos e duplicados)</option>
                        </select>
                    </div>
                </div>
                <div class="card-body p-0" id="listContainer" style="display: none;">
                    <div id="list" class="list-group list-group-flush" style="max-height: 500px; overflow-y: auto; background-color: inherit;">
                        <!-- Itens via JS -->
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Scripts de Lógica -->
<script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
<script>
    // Configurações do Painel
    const QNT_URL = 150;
    let state = {
        oldUrls: new Set(),
        newItems: [],
        allResults: [],
        importStats: { canais: 0, filmes: 0, series: 0, duplicados: 0, erros: 0, processados: 0, urls: 0 },
        textareasHidden: true,
        listVisible: false,
        contentType: 'all'
    };

    // Utilitários
    const el = id => document.getElementById(id);
    const normalize = u => (u || "").trim().replace(/\r/g, "");
    const yieldUI = () => new Promise(r => setTimeout(r, 0));

    // Controle de Visibilidade das Textareas
    el('toggleTextareas').onclick = () => {
        state.textareasHidden = !state.textareasHidden;
        el('oldText').style.display = state.textareasHidden ? 'none' : 'block';
        el('newText').style.display = state.textareasHidden ? 'none' : 'block';
        el('toggleTextareas').innerHTML = state.textareasHidden ? 
            '<i class="fas fa-eye me-2"></i>Mostrar Prévias' : 
            '<i class="fas fa-eye-slash me-2"></i>Ocultar Prévias';
    };

    // Controle de Visibilidade da Listagem
    el('toggleListagem').onclick = () => {
        state.listVisible = !state.listVisible;
        el('listContainer').style.display = state.listVisible ? 'block' : 'none';
        el('toggleListagem').innerHTML = state.listVisible ? 
            '<i class="fas fa-eye-slash me-1"></i>Ocultar Listagem' : 
            '<i class="fas fa-eye me-1"></i>Mostrar Listagem';
        if (state.listVisible) {
            renderResults();
        }
    };

    // Controle de tipo de conteúdo
    document.querySelectorAll('input[name="contentType"]').forEach(radio => {
        radio.addEventListener('change', (e) => {
            state.contentType = e.target.value;
            if (state.listVisible) {
                renderResults();
            }
        });
    });

    // Parser M3U
    function parseM3U(text) {
        const lines = text.split('\n').map(l => l.trim());
        const items = [];
        let currentExtinf = "";
        let currentMeta = [];

        for (let i = 0; i < lines.length; i++) {
            const line = lines[i];
            if (!line) continue;
            if (line.startsWith("#EXTM3U")) continue;
            if (line.startsWith("#EXTINF")) {
                currentExtinf = line;
                currentMeta = [];
            } else if (line.startsWith("#")) {
                if (currentExtinf) currentMeta.push(line);
            } else if (currentExtinf && /^(https?|rtmp|ftp):\/\//i.test(line)) {
                const url = normalize(line);
                const title = extinfToTitle(currentExtinf);
                items.push({
                    url, title, extinf: currentExtinf,
                    groupTitle: extractMeta(currentExtinf, "group-title"),
                    tvgLogo: extractMeta(currentExtinf, "tvg-logo"),
                    tvgId: extractMeta(currentExtinf, "tvg-id"),
                    tvgName: extractMeta(currentExtinf, "tvg-name"),
                    blockText: [currentExtinf, ...currentMeta, line].join('\n')
                });
                currentExtinf = "";
            }
        }
        return items;
    }

    function extractMeta(extinf, key) {
        const match = extinf.match(new RegExp(`${key}="([^"]+)"`));
        return match ? match[1] : "";
    }

    function extinfToTitle(extinf) {
        const parts = extinf.split(',');
        return parts.length > 1 ? parts.slice(1).join(',').trim() : "Sem Título";
    }

    // Classificar item por tipo
    function classifyItem(item) {
        const url = item.url.toLowerCase();
        const groupTitle = (item.groupTitle || '').toLowerCase();
        
        if (url.includes('/live') || groupTitle.includes('canais')) return 'live';
        if (url.includes('/series') || groupTitle.includes('séries') || groupTitle.includes('series')) return 'series';
        if (url.includes('/movie') || groupTitle.includes('filmes') || groupTitle.includes('movies')) return 'movie';
        return 'live';
    }
    
    // Filtrar itens por tipo de conteúdo
    function filterByContentType(items, contentType) {
        if (contentType === 'all') return items;
        return items.filter(item => classifyItem(item) === contentType);
    }

    // Ações de Arquivo
    el('oldFile').onchange = e => handleFile(e, 'old');
    el('newFile').onchange = e => handleFile(e, 'new');
    el('clearOld').onclick = () => { el('oldText').value = ""; el('oldFile').value = ""; el('oldInfo').innerText = "Nenhum arquivo selecionado."; };
    el('clearNew').onclick = () => { el('newText').value = ""; el('newFile').value = ""; el('newInfo').innerText = "Nenhum arquivo selecionado."; };

    async function handleFile(e, type) {
        const file = e.target.files[0];
        if (!file) return;
        el(type + 'Info').innerText = `Arquivo: ${file.name} (${(file.size / 1024 / 1024).toFixed(2)} MB)`;
        const reader = new FileReader();
        reader.onload = ev => {
            el(type + 'Text').value = ev.target.result;
            state.textareasHidden = true;
            el('oldText').style.display = 'none';
            el('newText').style.display = 'none';
            el('toggleTextareas').innerHTML = '<i class="fas fa-eye me-2"></i>Mostrar Prévias';
        };
        reader.readAsText(file);
    }

    // Comparação
    el('compareBtn').onclick = async () => {
        const oldT = el('oldText').value;
        const newT = el('newText').value;
        if (!oldT || !newT) return Swal.fire("Erro", "Preencha as duas listas!", "error");

        el('compareBtn').disabled = true;
        el('compareBtn').innerHTML = '<span class="spinner-border spinner-border-sm me-2"></span>Processando...';

        await yieldUI();
        const oldItems = parseM3U(oldT);
        const newItems = parseM3U(newT);

        state.oldUrls = new Set(oldItems.map(i => i.url));
        state.allResults = newItems.map(item => ({ ...item, isNew: !state.oldUrls.has(item.url) }));
        state.newItems = state.allResults.filter(i => i.isNew);

        updateStats(oldItems.length, newItems.length);

        state.textareasHidden = true;
        el('oldText').style.display = 'none';
        el('newText').style.display = 'none';
        el('toggleTextareas').innerHTML = '<i class="fas fa-eye me-2"></i>Mostrar Prévias';
        
        state.listVisible = false;
        el('resultRow').style.display = 'block';
        el('listContainer').style.display = 'none';
        el('toggleListagem').innerHTML = '<i class="fas fa-eye me-1"></i>Mostrar Listagem';
        
        // Mostrar filtros de tipo de conteúdo
        el('filterRow').style.display = 'block';

        el('compareBtn').disabled = false;
        el('compareBtn').innerHTML = '<i class="fas fa-sync-alt me-2"></i>Comparar Listas';
    };

    function updateStats(oldCount, newCount) {
        const duplicated = newCount - state.newItems.length;
        el('sOld').textContent = oldCount;
        el('sAdded').textContent = state.newItems.length;
        el('sDup').textContent = duplicated;
        el('statsRow').style.display = 'block';
        
        // Calcular estatísticas por categoria
        let newCanais = 0, newFilmes = 0, newSeries = 0;
        state.newItems.forEach(item => {
            const type = classifyItem(item);
            if (type === 'live') newCanais++;
            else if (type === 'movie') newFilmes++;
            else if (type === 'series') newSeries++;
        });
        
        el('newCanais').textContent = newCanais;
        el('newFilmes').textContent = newFilmes;
        el('newSeries').textContent = newSeries;
        el('detailedStatsRow').style.display = 'block';
    }

    function renderResults() {
        const filteredItems = filterByContentType(state.allResults, state.contentType);
        const container = el('list');
        container.innerHTML = '';
        
        let viewMode = el('viewMode').value;
        let itemsToShow = filteredItems;
        
        if (viewMode === 'added') {
            itemsToShow = filteredItems.filter(i => i.isNew);
        } else if (viewMode === 'duplicates') {
            itemsToShow = filteredItems.filter(i => !i.isNew);
        }
        
        itemsToShow.forEach(item => {
            const badge = item.isNew ? '<span class="badge badge-new">NOVO</span>' : '<span class="badge badge-dup">DUPLICADO</span>';
            const li = document.createElement('div');
            li.className = 'list-group-item list-group-item-custom';
            li.innerHTML = `${badge} <strong>${item.title}</strong><br><small class="text-muted">${item.url}</small>`;
            container.appendChild(li);
        });
    }

    el('viewMode').onchange = () => {
        if (state.listVisible) renderResults();
    };

    // Função para enviar itens filtrados
    async function sendFilteredItems() {
        const filteredItems = filterByContentType(state.newItems, state.contentType);
        if (filteredItems.length === 0) {
            Swal.fire("Aviso", "Nenhum item novo do tipo selecionado para importar.", "warning");
            return;
        }
        
        const blocks = [];
        for (let i = 0; i < filteredItems.length; i += QNT_URL) {
            blocks.push(filteredItems.slice(i, i + QNT_URL));
        }
        
        el('importProgressRow').style.display = 'block';
        let totalProcessed = 0;
        
        for (let blockIdx = 0; blockIdx < blocks.length; blockIdx++) {
            const block = blocks[blockIdx];
            const formData = new URLSearchParams();
            
            block.forEach((item, idx) => {
                formData.append(`block[${idx}][tvgName]`, item.tvgName || '');
                formData.append(`block[${idx}][tvgId]`, item.tvgId || '');
                formData.append(`block[${idx}][tvgLogo]`, item.tvgLogo || '');
                formData.append(`block[${idx}][groupTitle]`, item.groupTitle || '');
                formData.append(`block[${idx}][url]`, item.url);
                formData.append(`block[${idx}][channelName]`, item.title);
            });
            
            try {
                const response = await fetch('./api/controles/importar-arquivo-m3u.php', {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
                    body: formData.toString()
                });
                
                const data = await response.json();
                if (data.results) {
                    const r = data.results;
                    state.importStats.canais += r.live || 0;
                    state.importStats.filmes += r.movie || 0;
                    state.importStats.series += r.series || 0;
                    state.importStats.duplicados += r.exists || 0;
                    state.importStats.erros += (r.error && r.error.length) || 0;
                    state.importStats.urls += r.urls || 0;
                }
                
                totalProcessed += block.length;
                const progress = Math.round((totalProcessed / filteredItems.length) * 100);
                el('importProgressBar').style.width = progress + '%';
                el('importProgressBar').textContent = progress + '%';
                el('importCanais').textContent = state.importStats.canais;
                el('importFilmes').textContent = state.importStats.filmes;
                el('importSeries').textContent = state.importStats.series;
                el('importUrls').textContent = state.importStats.urls;
                el('importErros').textContent = state.importStats.erros;
            } catch (error) {
                console.error('Erro ao enviar bloco:', error);
                state.importStats.erros++;
            }
        }
        
        el('importProgressRow').style.display = 'none';
        
        // --- NOVO: Zerar visualização após importação ---
        // Filtrar quais itens foram importados para removê-los completamente
        const importedUrls = new Set(filteredItems.map(item => item.url));
        
        // Remover completamente os itens importados de state.allResults
        // Isso faz com que eles desapareçam tanto da aba de "novos" quanto de "duplicados"
        state.allResults = state.allResults.filter(item => !importedUrls.has(item.url));
        
        // Atualizar state.newItems: remover os itens que foram importados
        state.newItems = state.allResults.filter(i => i.isNew);
        
        // Recalcular estatísticas
        const oldCount = parseInt(el('sOld').textContent);
        const newCount = state.allResults.length;
        updateStats(oldCount, newCount);
        
        // Atualizar a listagem visual se estiver aberta
        if (state.listVisible) {
            renderResults();
        }
        
        // Atualizar estados dos botões (desabilita se não sobrar nada novo)
        updateButtonStates();
        
        // Mensagem dinâmica baseada no tipo de conteúdo importado
        let tipoConteudo = 'Importação concluída!';
        if (state.contentType === 'live') {
            tipoConteudo = 'Importação concluída de Canais!';
        } else if (state.contentType === 'movie') {
            tipoConteudo = 'Importação concluída de Filmes!';
        } else if (state.contentType === 'series') {
            tipoConteudo = 'Importação concluída de Séries!';
        }
        
        Swal.fire('Sucesso', tipoConteudo, 'success');
    }

    // Importação
    el('importPanel').onclick = async () => {
        if (state.newItems.length === 0) {
            Swal.fire("Aviso", "Nenhum item novo para importar.", "warning");
            return;
        }
        
        el('importPanel').disabled = true;
        await sendFilteredItems();
        el('importPanel').disabled = false;
    };

    // Download
    el('downloadNew').onclick = () => {
        if (state.newItems.length === 0) {
            Swal.fire("Aviso", "Nenhum item novo para baixar.", "warning");
            return;
        }
        
        const filteredItems = filterByContentType(state.newItems, state.contentType);
        let m3uContent = "#EXTM3U\n";
        filteredItems.forEach(item => {
            m3uContent += item.blockText + "\n";
        });
        
        const blob = new Blob([m3uContent], { type: 'text/plain' });
        const url = URL.createObjectURL(blob);
        const a = document.createElement('a');
        a.href = url;
        a.download = 'novos_itens.m3u';
        a.click();
        URL.revokeObjectURL(url);
    };

    // Habilitar botões quando há itens novos
    function updateButtonStates() {
        const hasNewItems = state.newItems.length > 0;
        el('downloadNew').disabled = !hasNewItems;
        el('importPanel').disabled = !hasNewItems;
    }

    // Atualizar estado dos botões após comparação
    const originalCompareClick = el('compareBtn').onclick;
    el('compareBtn').onclick = async function() {
        await originalCompareClick.call(this);
        updateButtonStates();
    };
</script>