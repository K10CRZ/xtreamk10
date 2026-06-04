<?php
require_once("menu.php");

// Redireciona se não for admin
if (isset($_SESSION["nivel_admin"]) && $_SESSION["nivel_admin"] == 0) {
    header("Location: ./clientes.php");
    exit();
}

require_once("api/controles/db.php");

$pacotes = [];
$todas_categorias = [];
$db_error = null;

try {
    $conexao = conectar_bd();
    $admin_id = $_SESSION["admin_id"];

    // Busca pacotes
    $sql_pacotes = "SELECT id, nome FROM pacotes WHERE admin_id = :admin_id ORDER BY nome ASC";
    $stmt_pacotes = $conexao->prepare($sql_pacotes);
    $stmt_pacotes->bindParam(":admin_id", $admin_id, PDO::PARAM_INT);
    $stmt_pacotes->execute();
    $pacotes = $stmt_pacotes->fetchAll(PDO::FETCH_ASSOC);

    // Busca categorias
    $sql_categorias = "SELECT id, nome FROM categoria WHERE admin_id = :admin_id ORDER BY nome ASC";
    $stmt_categorias = $conexao->prepare($sql_categorias);
    $stmt_categorias->bindParam(":admin_id", $admin_id, PDO::PARAM_INT);
    $stmt_categorias->execute();
    $todas_categorias = $stmt_categorias->fetchAll(PDO::FETCH_ASSOC);
} catch (Exception $e) {
    $db_error = "Erro ao conectar com o banco de dados: " . $e->getMessage();
}

?>
<!DOCTYPE html>
<html lang="pt-br">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Gerenciar Pacotes - Admin</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0-beta3/css/all.min.css">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
    <style>
        :root {
            --primary-color: #6366f1; --primary-hover: #4f46e5; --success-color: #10b981;
            --success-hover: #059669; --danger-color: #ef4444; --danger-hover: #dc2626;
            --bg-primary: #f0f2f5; --bg-secondary: #ffffff; --bg-tertiary: #f8fafc;
            --bg-card: #ffffff; --bg-hover: #f1f5f9; --text-primary: #0f172a;
            --text-secondary: #334155; --text-muted: #64748b; --border-color: #e2e8f0;
            --border-hover: #cbd5e1; --shadow-xl: 0 20px 25px -5px rgb(0 0 0 / 0.10), 0 8px 10px -6px rgb(0 0 0 / 0.10);
        }

        [data-theme="dark"] {
            --bg-primary: #0f172a; --bg-secondary: #1e293b; --bg-tertiary: #334155;
            --bg-card: #1e293b; --bg-hover: #475569; --text-primary: #f8fafc;
            --text-secondary: #cbd5e1; --text-muted: #94a3b8; --border-color: #334155;
            --border-hover: #475569;
        }

        [data-theme="dark"] .form-check-label {
            color: var(--text-secondary);
        }

        [data-theme="dark"] .category-item-wrapper .form-check-label {
            color: var(--text-secondary);
        }

        .content-groups {
            display: flex;
            flex-direction: column;
            gap: 8px;
        }

        .content-group-btn {
            width: 100%;
            border-radius: 10px;
            padding: 10px 12px;
            text-align: left;
            border: 1px solid var(--border-color);
            background: var(--bg-tertiary);
            color: var(--text-primary);
            font-weight: 700;
            transition: all 0.2s ease;
        }

        .content-group-btn:hover {
            background: var(--bg-hover);
            border-color: var(--border-hover);
        }

        .content-group-btn.active {
            border-color: rgba(99, 102, 241, 0.60);
            box-shadow: 0 0 0 4px rgba(99, 102, 241, 0.14);
        }

        .content-modal-body {
            display: grid;
            grid-template-columns: 220px minmax(0, 1fr);
            gap: 14px;
        }

        @media (max-width: 768px) {
            .content-modal-body { grid-template-columns: 1fr; }
        }

        :root:not([data-theme="dark"]) .cp-btn {
            color: #0f172a;
        }

        :root:not([data-theme="dark"]) .cp-action {
            border: 1px solid rgba(148, 163, 184, 0.45);
            background: rgba(148, 163, 184, 0.16);
            color: #0f172a;
        }

        :root:not([data-theme="dark"]) .cp-action-content {
            border-color: rgba(8, 145, 178, 0.35);
            background: rgba(8, 145, 178, 0.12);
            color: #0e7490;
        }

        :root:not([data-theme="dark"]) .cp-icon-danger {
            border-color: rgba(185, 28, 28, 0.35);
            background: rgba(185, 28, 28, 0.10);
            color: #b91c1c;
        }

        body { background-color: var(--bg-primary); color: var(--text-primary); font-family: 'Inter', sans-serif; }
        main { padding: 1.5rem; margin-top: 3rem; }
        .content-container { background-color: var(--bg-card); border-radius: 12px; box-shadow: var(--shadow-xl); border: 1px solid var(--border-color); padding: 2rem; margin: 0 auto; max-width: 1200px; }

        @media (max-width: 768px) {
            .content-container { max-width: 100%; }
        }
        .page-header { display: flex; justify-content: space-between; align-items: center; margin-bottom: 2rem; padding-bottom: 1rem; border-bottom: 1px solid var(--border-color); }
        .page-title { font-size: 1.875rem; font-weight: 700; }
        .page-subtitle { font-size: 0.875rem; color: var(--text-muted); margin-top: 0.25rem; }

        .cp-btn {
            border-radius: 10px;
            padding: 10px 14px;
            font-weight: 600;
            letter-spacing: 0.2px;
            border: 1px solid rgba(99, 102, 241, 0.30);
            background: rgba(99, 102, 241, 0.10);
            color: #c7d2fe;
            transition: all 0.2s ease;
        }
        .cp-btn:hover {
            transform: translateY(-1px);
            border-color: rgba(99, 102, 241, 0.55);
            box-shadow: 0 0 0 4px rgba(99, 102, 241, 0.12), 0 0 20px rgba(99, 102, 241, 0.28);
            color: #ffffff;
        }
        .cp-btn-primary {
            background: linear-gradient(135deg, rgba(99, 102, 241, 0.95), rgba(79, 70, 229, 0.95));
            border-color: rgba(99, 102, 241, 0.60);
            color: #ffffff;
        }
        .cp-btn-primary:hover {
            box-shadow: 0 0 0 4px rgba(99, 102, 241, 0.18), 0 0 25px rgba(99, 102, 241, 0.35);
        }

        .package-card {
            border: 1px solid var(--border-color);
            background: rgba(255,255,255,0.02);
            border-radius: 14px;
            padding: 14px 16px;
            margin-bottom: 14px;
            transition: all 0.2s ease;
        }
        .package-card:hover {
            border-color: var(--border-hover);
            box-shadow: 0 12px 26px rgba(0,0,0,0.18);
            transform: translateY(-1px);
        }

        .packages-grid {
            display: grid;
            grid-template-columns: repeat(2, minmax(0, 1fr));
            gap: 16px;
        }

        .packages-grid .accordion-item {
            min-width: 0;
        }

        .packages-grid .package-card {
            margin-bottom: 0;
        }

        @media (max-width: 768px) {
            .packages-grid { grid-template-columns: 1fr; }
        }
        .package-row {
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 12px;
        }
        .package-left {
            display: flex;
            align-items: center;
            gap: 12px;
            min-width: 0;
        }
        .package-icon {
            width: 38px;
            height: 38px;
            border-radius: 12px;
            display: flex;
            align-items: center;
            justify-content: center;
            background: rgba(99, 102, 241, 0.18);
            border: 1px solid rgba(99, 102, 241, 0.25);
            color: #c7d2fe;
            flex: 0 0 auto;
        }
        .package-meta { min-width: 0; }
        .package-name-line {
            display: flex;
            align-items: center;
            gap: 10px;
            min-width: 0;
        }
        .package-name-text {
            font-weight: 800;
            font-size: 1.05rem;
            color: var(--text-primary);
            white-space: nowrap;
            overflow: hidden;
            text-overflow: ellipsis;
            cursor: default;
        }
        .package-desc {
            color: var(--text-muted);
            font-size: 0.9rem;
            margin-top: 2px;
            white-space: nowrap;
            overflow: hidden;
            text-overflow: ellipsis;
        }
        .package-actions {
            display: flex;
            align-items: center;
            gap: 8px;
            flex: 0 0 auto;
        }
        .cp-action {
            border-radius: 10px;
            padding: 8px 12px;
            font-weight: 700;
            border: 1px solid rgba(148, 163, 184, 0.22);
            background: rgba(148, 163, 184, 0.08);
            color: #e2e8f0;
            transition: all 0.2s ease;
        }
        .cp-action:hover {
            transform: translateY(-1px);
            box-shadow: 0 0 0 4px rgba(148, 163, 184, 0.12);
        }
        .cp-action-content {
            border-color: rgba(34, 211, 238, 0.25);
            background: rgba(34, 211, 238, 0.10);
            color: #a5f3fc;
        }
        .cp-action-content:hover {
            box-shadow: 0 0 0 4px rgba(34, 211, 238, 0.12), 0 0 18px rgba(34, 211, 238, 0.18);
        }
        .cp-icon-btn {
            width: 40px;
            height: 36px;
            padding: 0;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            border-radius: 10px;
        }
        .cp-icon-danger {
            border-color: rgba(239, 68, 68, 0.35);
            background: rgba(239, 68, 68, 0.10);
            color: #fecaca;
        }
        .cp-icon-danger:hover {
            box-shadow: 0 0 0 4px rgba(239, 68, 68, 0.12), 0 0 18px rgba(239, 68, 68, 0.18);
        }

        .accordion-body { background-color: transparent; border-top: 0; padding: 14px 0 0 0; }
        .form-check-input {
            width: 1.5em;
            height: 1.5em;
            margin-top: 0.2em;
        }

        .form-check-input:checked { background-color: var(--primary-color); border-color: var(--primary-color); }
        .modal-content { background-color: var(--bg-card); border: 1px solid var(--border-color); }
        .modal-header { border-bottom: 1px solid var(--border-color); }

        /* Layout vertical para as categorias */
        .sortable-list {
            display: flex !important;
            flex-direction: column !important;
            gap: 8px;
        }

        .category-item-wrapper {
            display: flex;
            align-items: center;
            min-height: 40px;
            transition: all 0.2s ease;
            position: relative;
            width: 100%;
            padding: 8px 12px;
            border-radius: 6px;
            background-color: var(--bg-tertiary);
            border: 1px solid var(--border-color);
        }
        
        .category-item-wrapper:hover {
            background-color: var(--bg-hover);
            border-color: var(--border-hover);
        }

        .category-item-wrapper .form-check-input {
            margin-left: 5px;
        }
        .category-item-wrapper .form-check-label {
            margin-left: 8px;
            flex: 1;
        }

        .drag-handle {
            cursor: grab;
            margin-right: 10px;
            color: #9ca3af;
            font-size: 1.4em;
            line-height: 1;
            transition: color 0.2s ease;
        }
        
        .drag-handle:hover {
            color: #6b7280;
        }
        
        .drag-handle:active {
            cursor: grabbing;
        }
        
        /* Estilos para o item sendo arrastado */
        .sortable-ghost {
            background-color: rgba(59, 130, 246, 0.3) !important;
            border: 2px dashed #3b82f6 !important;
            border-radius: 6px;
            opacity: 0.8;
        }
        
        /* Estilos para o item escolhido (sendo arrastado) */
        .sortable-chosen {
            background-color: rgba(59, 130, 246, 0.1);
            border-radius: 6px;
            transform: scale(1.02);
            box-shadow: 0 4px 12px rgba(0, 0, 0, 0.15);
            z-index: 1000;
        }
        
        /* Estilos para quando está a arrastar */
        .sortable-drag {
            opacity: 0.8;
            transform: rotate(2deg);
        }
        
        /* Indicador visual de onde o item será inserido - agora horizontal */
        .drop-indicator {
            position: absolute;
            top: -2px;
            left: 0;
            right: 0;
            height: 4px;
            background-color: #3b82f6;
            border-radius: 2px;
            opacity: 0;
            transition: opacity 0.2s ease;
            z-index: 10;
        }
        
        .drop-indicator.active {
            opacity: 1;
        }
        
        /* Previne seleção de texto durante o arrasto */
        .sortable-list.dragging {
            user-select: none;
            -webkit-user-select: none;
            -moz-user-select: none;
            -ms-user-select: none;
        }

        /* Estilos para o título do pacote editável */
        .package-title {
            display: flex;
            align-items: center;
            gap: 10px;
        }

        .package-title h5 {
            margin: 0;
            cursor: pointer;
            padding: 5px 8px;
            border-radius: 4px;
            transition: background-color 0.2s ease;
        }

        .package-title h5:hover {
            background-color: var(--bg-hover);
        }

        .package-title .edit-input {
            display: none;
            background-color: var(--bg-secondary);
            border: 1px solid var(--border-color);
            color: var(--text-primary);
            padding: 5px 8px;
            border-radius: 4px;
            font-size: 1.125rem;
            font-weight: 600;
        }

        .package-title .edit-input:focus {
            outline: none;
            border-color: var(--primary-color);
        }

        .edit-buttons {
            display: none;
            gap: 5px;
        }

        /* Ajuste para o novo layout (package-card) */
        .package-card .edit-input {
            display: none;
            background: rgba(15, 23, 42, 0.35);
            border: 1px solid rgba(148, 163, 184, 0.25);
            color: #ffffff;
            padding: 6px 10px;
            border-radius: 10px;
            font-weight: 700;
            width: min(420px, 100%);
        }
        [data-theme="light"] .package-card .edit-input {
            background: rgba(255, 255, 255, 0.9);
            border-color: rgba(15, 23, 42, 0.18);
            color: #0f172a;
        }
        .package-card .edit-buttons {
            display: none;
            gap: 6px;
            margin-top: 8px;
        }

        .btn-edit {
            background-color: var(--primary-color);
            border: none;
            color: white;
            padding: 4px 8px;
            border-radius: 4px;
            font-size: 0.75rem;
            cursor: pointer;
            transition: background-color 0.2s ease;
        }

        .btn-edit:hover {
            background-color: var(--primary-hover);
        }

        .btn-cancel {
            background-color: var(--text-muted);
            border: none;
            color: white;
            padding: 4px 8px;
            border-radius: 4px;
            font-size: 0.75rem;
            cursor: pointer;
            transition: background-color 0.2s ease;
        }

        .btn-cancel:hover {
            background-color: #6b7280;
        }
    </style>
</head>
<body>
    <main>
        <div class="page-header">
            <div>
                <h1 class="page-title">Meus Pacotes</h1>
                <p class="page-subtitle">Gerencie os pacotes e o conteúdo de cada um.</p>
            </div>
            <div class="d-flex align-items-center">
                <button class="cp-btn cp-btn-primary" data-bs-toggle="modal" data-bs-target="#modalNovoPacote"><i class="fas fa-plus"></i> Novo Pacote</button>
            </div>
        </div>

        <div class="content-container">
            <?php if ($db_error) : ?>
                <div class="alert alert-danger"><?php echo $db_error; ?></div>
            <?php elseif (empty($pacotes)) : ?>
                <div class="text-center p-4">
                    <h4>Nenhum pacote criado ainda.</h4>
                    <p>Clique em "+ Novo Pacote" para começar.</p>
                </div>
            <?php else : ?>
                <div class="accordion packages-grid" id="accordionPacotes">
                    <?php foreach ($pacotes as $pacote) : ?>
                        <?php
                        // Busca categorias do pacote com ordem personalizada
                        $categorias_do_pacote = [];
                        $categorias_ordenadas = [];
                        
                        try {
                            // Busca as categorias associadas ao pacote com sua ordem
                            $sql_pac_cats = "SELECT categoria_id, ordem FROM pacote_categorias WHERE pacote_id = :pacote_id ORDER BY ordem ASC";
                            $stmt_pac_cats = $conexao->prepare($sql_pac_cats);
                            $stmt_pac_cats->bindParam(":pacote_id", $pacote["id"], PDO::PARAM_INT);
                            $stmt_pac_cats->execute();
                            $categorias_com_ordem = $stmt_pac_cats->fetchAll(PDO::FETCH_ASSOC);
                            
                            // Cria um array com as categorias selecionadas
                            $categorias_do_pacote = array_column($categorias_com_ordem, 'categoria_id');
                            $categorias_do_pacote = array_map("intval", $categorias_do_pacote);
                            
                            // Cria um mapa de ordem para as categorias
                            $ordem_map = [];
                            foreach ($categorias_com_ordem as $cat_ordem) {
                                $ordem_map[$cat_ordem['categoria_id']] = $cat_ordem['ordem'];
                            }
                            
                            // Reordena as categorias baseado na ordem salva
                            $categorias_ordenadas = $todas_categorias;
                            
                            // Separa categorias selecionadas e não selecionadas
                            $categorias_selecionadas = [];
                            $categorias_nao_selecionadas = [];
                            
                            foreach ($todas_categorias as $categoria) {
                                if (in_array($categoria['id'], $categorias_do_pacote)) {
                                    $categoria['ordem_salva'] = isset($ordem_map[$categoria['id']]) ? $ordem_map[$categoria['id']] : 999;
                                    $categorias_selecionadas[] = $categoria;
                                } else {
                                    $categorias_nao_selecionadas[] = $categoria;
                                }
                            }
                            
                            // Ordena as categorias selecionadas pela ordem salva
                            usort($categorias_selecionadas, function($a, $b) {
                                return $a['ordem_salva'] - $b['ordem_salva'];
                            });
                            
                            // Combina: primeiro as selecionadas (na ordem correta), depois as não selecionadas
                            $categorias_ordenadas = array_merge($categorias_selecionadas, $categorias_nao_selecionadas);
                            
                        } catch (Exception $e) { 
                            // Em caso de erro, usa a ordem padrão
                            $categorias_ordenadas = $todas_categorias;
                        }
                        ?>
                        <div class="accordion-item" style="border: 0 !important; background: transparent;">
                            <div class="package-card" data-package-id="<?php echo $pacote["id"]; ?>">
                                <div class="package-row">
                                    <div class="package-left">
                                        <div class="package-icon"><i class="fas fa-box"></i></div>
                                        <div class="package-meta">
                                            <div class="package-name-line">
                                                <div class="package-name-text package-name">
                                                    <?php echo htmlspecialchars($pacote["nome"]); ?>
                                                </div>
                                            </div>
                                            <div class="package-desc"><?php echo count($categorias_do_pacote); ?> categorias selecionadas</div>
                                            <input type="text" class="edit-input" value="<?php echo htmlspecialchars($pacote["nome"]); ?>" onkeypress="handleKeyPress(event, <?php echo $pacote["id"]; ?>)">
                                            <div class="edit-buttons">
                                                <button class="btn-edit" onclick="salvarNomePacote(<?php echo $pacote["id"]; ?>)"><i class="fas fa-check"></i></button>
                                                <button class="btn-cancel" onclick="cancelarEdicao(<?php echo $pacote["id"]; ?>)"><i class="fas fa-times"></i></button>
                                            </div>
                                        </div>
                                    </div>
                                    <div class="package-actions">
                                        <button type="button" class="cp-action cp-action-content" onclick="toggleConteudo(<?php echo $pacote["id"]; ?>)"><i class="fas fa-layer-group me-2"></i>Conteúdo</button>
                                        <button type="button" class="cp-action cp-icon-btn" onclick="editarNomePacote(<?php echo $pacote["id"]; ?>)" aria-label="Editar"><i class="fas fa-pen"></i></button>
                                        <button type="button" class="cp-action cp-icon-btn cp-icon-danger" onclick="confirmarExclusaoPacote(<?php echo $pacote["id"]; ?>, '<?php echo htmlspecialchars($pacote["nome"], ENT_QUOTES, 'UTF-8'); ?>')" aria-label="Excluir"><i class="fas fa-trash"></i></button>
                                    </div>
                                </div>
                            </div>

                            <div id="collapse-<?php echo $pacote["id"]; ?>" class="collapse">
                                <div class="accordion-body">

                                    <form id="form-pacote-<?php echo $pacote["id"]; ?>" onsubmit="event.preventDefault(); salvarCategorias(<?php echo $pacote["id"]; ?>);">
                                        <input type="hidden" name="salvar_categorias_pacote" value="1">
                                        <input type="hidden" name="pacote_id" value="<?php echo $pacote["id"]; ?>">

                                        
                                            <div class="form-check mb-3 d-flex align-items-center">
                                                <input class="form-check-input" type="checkbox" id="select-all-<?php echo $pacote["id"]; ?>" onclick="toggleAll(this, <?php echo $pacote["id"]; ?>)">
                                                <label class="form-check-label fw-bold" for="select-all-<?php echo $pacote["id"]; ?>" style="margin-top: 2px;">
                                                    Selecionar Todas as Categorias
                                                </label>
                                            </div>
                                            <hr class="mb-3">
                                            <div class="sortable-list" id="sortable-<?php echo $pacote["id"]; ?>">
                                            <?php foreach ($categorias_ordenadas as $categoria) : ?>
                                                <?php
                                                    $nome_categoria_raw = $categoria["nome"];
                                                    $grupo_categoria = "Outros";
                                                    $nome_categoria_exib = $nome_categoria_raw;
                                                    if (strpos($nome_categoria_raw, "|") !== false) {
                                                        $parts = explode("|", $nome_categoria_raw, 2);
                                                        if (count($parts) === 2) {
                                                            $grupo_categoria = trim($parts[0]);
                                                            $nome_categoria_exib = trim($parts[1]);
                                                        }
                                                    }
                                                ?>
                                                <div class="category-item-wrapper sortable-item" data-category-id="<?php echo $categoria["id"]; ?>" data-group="<?php echo htmlspecialchars($grupo_categoria, ENT_QUOTES, 'UTF-8'); ?>">
                                                    <div class="drop-indicator"></div>
                                                    <span class="drag-handle">&#x2630;</span>
                                                    <input class="form-check-input" type="checkbox" name="categorias[]" value="<?php echo $categoria["id"]; ?>" id="cat-<?php echo $pacote["id"]; ?>-<?php echo $categoria["id"]; ?>" <?php echo in_array($categoria["id"], $categorias_do_pacote) ? "checked" : ""; ?>>
                                                    <label class="form-check-label" for="cat-<?php echo $pacote["id"]; ?>-<?php echo $categoria["id"]; ?>" data-raw-name="<?php echo htmlspecialchars($nome_categoria_raw, ENT_QUOTES, 'UTF-8'); ?>">
                                                        <?php echo htmlspecialchars($nome_categoria_raw); ?>
                                                    </label>
                                                </div>
                                            <?php endforeach; ?>
                                        </div>
                                        <div class="mt-3">
                                            <button type="submit" class="btn btn-success"><i class="fas fa-save"></i> Salvar Alterações</button>
                                        </div>
                                    </form>
                                </div>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
        </div>
    </main>

    <!-- Modal para Criar Novo Pacote -->
    <div class="modal fade" id="modalNovoPacote" tabindex="-1" aria-labelledby="modalNovoPacoteLabel" aria-hidden="true">
      <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content">
          <form id="formNovoPacote">
            <div class="modal-header">
              <h5 class="modal-title" id="modalNovoPacoteLabel">Criar Novo Pacote</h5>
              <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body">
              <div class="mb-3">
                <label for="nome_pacote" class="form-label">Nome do Pacote</label>
                <input type="text" class="form-control" id="nome_pacote" name="nome_pacote" placeholder="Digite o nome do pacote" required>
              </div>
            </div>
            <div class="modal-footer">
              <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Fechar</button>
              <button type="submit" class="btn btn-primary">Salvar</button>
            </div>
          </form>
        </div>
      </div>
    </div>

    <div class="modal fade" id="modalConteudo" tabindex="-1" aria-labelledby="modalConteudoLabel" aria-hidden="true">
      <div class="modal-dialog modal-xl modal-dialog-centered modal-dialog-scrollable">
        <div class="modal-content">
          <div class="modal-header">
            <h5 class="modal-title" id="modalConteudoLabel">Gerenciar Conteúdo</h5>
            <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
          </div>
          <div class="modal-body">
            <div class="content-modal-body">
              <div>
                <div id="contentGroups" class="content-groups"></div>
              </div>
              <div id="contentFormHost"></div>
            </div>
          </div>
        </div>
      </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
    <script src="https://cdn.jsdelivr.net/npm/sortablejs@latest/Sortable.min.js"></script>
    <script>
        // Variáveis globais para controlar o estado do drag and drop
        let dragState = {};
        let currentDropIndicator = null;

        function confirmarExclusaoPacote(pacoteId, pacoteNome) {
            if (!pacoteId) {
                return Swal.fire({title: "Atenção!", text: "Pacote inválido.", icon: "warning"});
            }
            Swal.fire({
                title: "Você tem certeza?",
                text: `Deseja realmente excluir o pacote "${pacoteNome}"? Esta ação não pode ser desfeita.`,
                icon: "warning",
                showCancelButton: true, confirmButtonColor: "#ef4444", cancelButtonColor: "#3b82f6",
                confirmButtonText: "Sim, excluir!", cancelButtonText: "Cancelar", background: "#1e293b", color: "#f8fafc"
            }).then((result) => {
                if (!result.isConfirmed) return;
                const formData = new FormData();
                formData.append("excluir_pacote", "1");
                formData.append("pacote_id", pacoteId);
                fetch("./api/pacotes.php", { method: "POST", body: formData })
                    .then(response => response.json())
                    .then(data => {
                        Swal.fire({ title: data.title, text: data.msg, icon: data.icon, background: "#1e293b", color: "#f8fafc" })
                            .then(() => { if (data.icon === "success") window.location.reload(); });
                    }).catch(err => Swal.fire("Erro!", "Ocorreu um erro de comunicação.", "error"));
            });
        }

        function toggleConteudo(pacoteId) {
            const el = document.getElementById(`collapse-${pacoteId}`);
            if (!el) return;
            const body = el.querySelector('.accordion-body');
            if (!body) return;

            window.__conteudoModalState = window.__conteudoModalState || { pacoteId: null, placeholder: null, bodyEl: null };

            const modalEl = document.getElementById('modalConteudo');
            const modal = bootstrap.Modal.getOrCreateInstance(modalEl);

            const host = document.getElementById('contentFormHost');
            const groupsHost = document.getElementById('contentGroups');
            if (!host || !groupsHost) return;

            // Restore any previous moved content
            if (window.__conteudoModalState.bodyEl && window.__conteudoModalState.placeholder) {
                window.__conteudoModalState.placeholder.replaceWith(window.__conteudoModalState.bodyEl);
            }

            // Move current body into modal
            const placeholder = document.createElement('div');
            placeholder.setAttribute('data-conteudo-placeholder', String(pacoteId));
            body.parentNode.insertBefore(placeholder, body);
            host.innerHTML = '';
            host.appendChild(body);

            window.__conteudoModalState.pacoteId = pacoteId;
            window.__conteudoModalState.placeholder = placeholder;
            window.__conteudoModalState.bodyEl = body;

            // Build groups from categories
            const items = body.querySelectorAll('.category-item-wrapper');
            const groupsSet = new Set();
            items.forEach(it => {
                let group = (it.getAttribute('data-group') || '').trim();
                if (!group) group = 'Outros';
                groupsSet.add(group);
            });

            const groups = Array.from(groupsSet);
            groupsHost.innerHTML = '';

            const selectGroup = (groupName) => {
                groupsHost.querySelectorAll('.content-group-btn').forEach(btn => {
                    btn.classList.toggle('active', btn.getAttribute('data-group') === groupName);
                });
                items.forEach(it => {
                    const g = (it.getAttribute('data-group') || 'Outros').trim();
                    it.style.display = (g === groupName) ? '' : 'none';
                });
            };

            if (groups.length === 0) {
                // no-op
            } else {
                groups.forEach((g, idx) => {
                    const btn = document.createElement('button');
                    btn.type = 'button';
                    btn.className = 'content-group-btn' + (idx === 0 ? ' active' : '');
                    btn.textContent = g;
                    btn.setAttribute('data-group', g);
                    btn.addEventListener('click', () => selectGroup(g));
                    groupsHost.appendChild(btn);
                });
                selectGroup(groups[0]);
            }

            modal.show();
        }

        function criarNovoPacote(event) {
            event.preventDefault();
            const form = document.getElementById("formNovoPacote");
            const formData = new FormData(form);
            formData.append("add_pacote_action", "1");
            const modalElement = document.getElementById("modalNovoPacote");
            const modal = bootstrap.Modal.getInstance(modalElement);
            if (modal) modal.hide();

            fetch("./api/pacotes.php", { method: "POST", body: formData })
                .then(response => response.json())
                .then(data => {
                    if (data.reload) {
                        form.reset();
                        window.location.reload();
                    } else {
                        Swal.fire({title: data.title, text: data.msg, icon: data.icon, background: "#1e293b", color: "#f8fafc"});
                    }
                }).catch(err => Swal.fire("Erro!", "Ocorreu um erro de comunicação.", "error"));
        }

        // Funções para edição do nome do pacote
        function editarNomePacote(pacoteId) {
            const packageTitle = document.querySelector(`[data-package-id="${pacoteId}"]`);
            const nameElement = packageTitle.querySelector(".package-name");
            const inputElement = packageTitle.querySelector(".edit-input");
            const buttonsElement = packageTitle.querySelector(".edit-buttons");

            nameElement.style.display = "none";
            inputElement.style.display = "block";
            buttonsElement.style.display = "flex";
            inputElement.focus();
            inputElement.select();
        }

        function cancelarEdicao(pacoteId) {
            const packageTitle = document.querySelector(`[data-package-id="${pacoteId}"]`);
            const nameElement = packageTitle.querySelector(".package-name");
            const inputElement = packageTitle.querySelector(".edit-input");
            const buttonsElement = packageTitle.querySelector(".edit-buttons");

            nameElement.style.display = "block";
            inputElement.style.display = "none";
            buttonsElement.style.display = "none";
            
            // Restaura o valor original
            const originalName = nameElement.textContent.trim().replace(/\s*\uf044\s*$/, ""); // Remove o ícone de edição
            inputElement.value = originalName;
        }

        function handleKeyPress(event, pacoteId) {
            if (event.key === "Enter") {
                salvarNomePacote(pacoteId);
            } else if (event.key === "Escape") {
                cancelarEdicao(pacoteId);
            }
        }

        function salvarNomePacote(pacoteId) {
            const packageTitle = document.querySelector(`[data-package-id="${pacoteId}"]`);
            const nameElement = packageTitle.querySelector(".package-name");
            const inputElement = packageTitle.querySelector(".edit-input");
            const buttonsElement = packageTitle.querySelector(".edit-buttons");
            const novoNome = inputElement.value.trim();

            if (!novoNome) {
                Swal.fire({
                    title: "Erro!",
                    text: "O nome do pacote não pode estar vazio.",
                    icon: "error",
                    background: "#1e293b",
                    color: "#f8fafc"
                });
                return;
            }

            const formData = new FormData();
            formData.append("editar_pacote_action", "1");
            formData.append("pacote_id", pacoteId);
            formData.append("novo_nome", novoNome);

            fetch("./api/pacotes.php", { method: "POST", body: formData })
                .then(response => response.json())
                .then(data => {
                    if (data.icon === "success") {
                        // Atualiza o nome na interface
                        nameElement.textContent = novoNome;
                        
                        // Esconde os elementos de edição
                        nameElement.style.display = "block";
                        inputElement.style.display = "none";
                        buttonsElement.style.display = "none";
                    }
                    
                    Swal.fire({
                        title: data.title,
                        text: data.msg,
                        icon: data.icon,
                        background: "#1e293b",
                        color: "#f8fafc"
                    });
                })
                .catch(err => {
                    Swal.fire("Erro!", "Ocorreu um erro de comunicação.", "error");
                });
        }

        function toggleAll(source, pacoteId) {
            const form = document.getElementById("form-pacote-" + pacoteId);
            const checkboxes = form.querySelectorAll("input[name='categorias[]']");
            const changeEvent = new Event("change", { bubbles: true });

            checkboxes.forEach(checkbox => {
                const wrapper = checkbox.closest('.category-item-wrapper');
                if (wrapper && wrapper.style && wrapper.style.display === 'none') return;
                if (checkbox.checked !== source.checked) {
                    checkbox.checked = source.checked;
                    checkbox.dispatchEvent(changeEvent);
                }
            });
        }

        function salvarCategorias(pacoteId) {
            const form = document.getElementById("form-pacote-" + pacoteId);
            const formData = new FormData();

            formData.append("salvar_categorias_pacote", "1");
            formData.append("pacote_id", pacoteId);

            const checkboxes = form.querySelectorAll("input[name='categorias[]']:checked");
            checkboxes.forEach(checkbox => {
                formData.append("categorias[]", checkbox.value);
            });

            const sortableList = document.getElementById("sortable-" + pacoteId);
            const orderedCategoryIds = Array.from(sortableList.querySelectorAll(".sortable-item")).map(item => item.dataset.categoryId);
            formData.append("ordem_categorias", JSON.stringify(orderedCategoryIds));

            const btn = form.querySelector("button[type='submit']");
            const originalBtnHtml = btn.innerHTML;
            btn.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Salvando...';
            btn.disabled = true;

            fetch("./api/pacotes.php", { method: "POST", body: formData })
                .then(response => response.json())
                .then(data => {
                    if (data.icon === "success") {
                        const packageTitle = document.querySelector(`[data-package-id="${pacoteId}"]`);
                        const checkedCount = form.querySelectorAll("input[name='categorias[]']:checked").length;
                        const desc = packageTitle ? packageTitle.querySelector('.package-desc') : null;
                        if (desc) desc.textContent = `${checkedCount} categorias selecionadas`;

                        const modalEl = document.getElementById('modalConteudo');
                        if (modalEl) {
                            const modalInstance = bootstrap.Modal.getInstance(modalEl);
                            if (modalInstance) modalInstance.hide();
                        }
                    }

                    return Swal.fire({ title: data.title, text: data.msg, icon: data.icon, background: "#1e293b", color: "#f8fafc" });
                })
                .catch(err => Swal.fire("Erro!", "Ocorreu um erro de comunicação.", "error"))
                .finally(() => { btn.innerHTML = originalBtnHtml; btn.disabled = false; });
        }

        // Função para mostrar indicador de drop
        function showDropIndicator(element) {
            hideDropIndicator();
            const indicator = element.querySelector(".drop-indicator");
            if (indicator) {
                indicator.classList.add("active");
                currentDropIndicator = indicator;
            }
        }

        // Função para esconder indicador de drop
        function hideDropIndicator() {
            if (currentDropIndicator) {
                currentDropIndicator.classList.remove("active");
                currentDropIndicator = null;
            }
        }

        // Função para inserir elemento na nova posição
        function insertAtPosition(container, element, targetElement, insertBefore = true) {
            if (insertBefore) {
                container.insertBefore(element, targetElement);
            } else {
                const nextSibling = targetElement.nextSibling;
                if (nextSibling) {
                    container.insertBefore(element, nextSibling);
                } else {
                    container.appendChild(element);
                }
            }
        }

        document.addEventListener("DOMContentLoaded", function () {
            // Configuração do drag and drop com comportamento totalmente controlado e layout vertical
            document.querySelectorAll(".sortable-list").forEach(function(list) {
                const listId = list.id;
                
                new Sortable(list, {
                    animation: 0, // Remove animação para controlo total
                    handle: ".drag-handle",
                    ghostClass: "sortable-ghost",
                    chosenClass: "sortable-chosen",
                    dragClass: "sortable-drag",
                    forceFallback: false,
                    direction: 'vertical', // Força direção vertical
                    
                    onStart: function(evt) {
                        list.classList.add("dragging");
                        
                        // Guarda informações sobre o arrasto
                        dragState = {
                            draggedElement: evt.item,
                            originalIndex: evt.oldIndex,
                            originalParent: evt.from,
                            targetIndex: evt.oldIndex,
                            targetElement: null
                        };
                        
                        evt.item.style.zIndex = "1000";
                    },
                    
                    onMove: function(evt) {
                        // Bloqueia completamente qualquer movimento automático
                        // Apenas mostra indicador visual de onde será inserido
                        const targetElement = evt.related;
                        const willInsertAfter = evt.willInsertAfter;
                        
                        // Calcula a nova posição baseada no target
                        const allItems = Array.from(list.children);
                        let targetIndex = allItems.indexOf(targetElement);
                        
                        if (willInsertAfter) {
                            targetIndex++;
                        }
                        
                        // Atualiza o estado do drag
                        dragState.targetIndex = targetIndex;
                        dragState.targetElement = targetElement;
                        dragState.willInsertAfter = willInsertAfter;
                        
                        // Mostra indicador visual
                        showDropIndicator(targetElement);
                        
                        // SEMPRE retorna false para bloquear movimento automático
                        return false;
                    },
                    
                    onEnd: function(evt) {
                        list.classList.remove("dragging");
                        evt.item.style.zIndex = "";
                        hideDropIndicator();
                        
                        // Aplica a mudança apenas agora
                        if (dragState.targetElement && dragState.targetIndex !== dragState.originalIndex) {
                            const draggedElement = dragState.draggedElement;
                            const targetElement = dragState.targetElement;
                            const willInsertAfter = dragState.willInsertAfter;
                            
                            // Remove o elemento da posição atual
                            draggedElement.remove();
                            
                            // Insere na nova posição
                            insertAtPosition(list, draggedElement, targetElement, !willInsertAfter);
                            
                            console.log(`Item movido da posição ${dragState.originalIndex} para ${dragState.targetIndex}`);
                        }
                        
                        // Limpa o estado do arrasto
                        dragState = {};
                    }
                });
            });

            const formNovoPacote = document.getElementById("formNovoPacote");
            if (formNovoPacote) {
                formNovoPacote.addEventListener("submit", criarNovoPacote);
            }

            const accordion = document.getElementById("accordionPacotes");
            if (accordion) {
                const collapseElements = accordion.querySelectorAll(".collapse");
                collapseElements.forEach(element => {
                    element.addEventListener("show.bs.collapse", event => {
                        collapseElements.forEach(otherElement => {
                            if (otherElement !== event.target) {
                                const otherCollapse = bootstrap.Collapse.getInstance(otherElement);
                                if (otherCollapse) otherCollapse.hide();
                            }
                        });
                    });
                });
            }

            const modalConteudoEl = document.getElementById('modalConteudo');
            if (modalConteudoEl) {
                modalConteudoEl.addEventListener('hidden.bs.modal', () => {
                    if (!window.__conteudoModalState || !window.__conteudoModalState.bodyEl || !window.__conteudoModalState.placeholder) return;
                    window.__conteudoModalState.placeholder.replaceWith(window.__conteudoModalState.bodyEl);
                    window.__conteudoModalState.pacoteId = null;
                    window.__conteudoModalState.placeholder = null;
                    window.__conteudoModalState.bodyEl = null;

                    const host = document.getElementById('contentFormHost');
                    const groupsHost = document.getElementById('contentGroups');
                    if (host) host.innerHTML = '';
                    if (groupsHost) groupsHost.innerHTML = '';
                });
            }

            <?php if (isset($_SESSION["flash_message"])) : ?>
            Swal.fire({
                icon: '<?= $_SESSION["flash_message"]["icon"] ?>',
                title: '<?= $_SESSION["flash_message"]["title"] ?>',
                text: '<?= $_SESSION["flash_message"]["text"] ?>',
                background: "#1e293b",
                color: "#f8fafc",
                confirmButtonColor: "#6366f1"
            });
            <?php unset($_SESSION["flash_message"]); ?>
            <?php endif; ?>
        });
    </script>
</body>
</html>

