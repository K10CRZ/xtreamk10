<?php
require_once("menu.php");

// Carrega as configurações de tutoriais
$tutoriais_file = __DIR__ . '/config/tutoriais.json';
$tutoriais = [];
if (file_exists($tutoriais_file)) {
    $raw = file_get_contents($tutoriais_file);
    $decoded = json_decode($raw, true);
    if (is_array($decoded)) {
        $tutoriais = $decoded;
    }
}

// Apenas o administrador (nivel_admin == 1) pode salvar alterações
$is_admin = (isset($_SESSION['nivel_admin']) && (int)$_SESSION['nivel_admin'] === 1);
?>

<div class="p-3 p-md-4">
    <h4 class="align-items-center d-flex mb-4 text-primary text-uppercase">
        <i class="fa-solid fa-video me-2 text-primary"></i> Tutorial Painel
    </h4>

    <?php if ($is_admin): ?>
    <div class="card p-4 shadow-sm mb-4">
        <h5>Adicionar Novo Vídeo</h5>
        <p class="text-secondary">Preencha os campos abaixo para adicionar um novo tutorial (YouTube ou Google Drive).</p>
        <form id="form_tutorial" method="POST">
            <div class="row">
                <div class="col-md-5 mb-3">
                    <label class="form-label">Nome do Vídeo</label>
                    <input type="text" class="form-control" name="video_nome" placeholder="Ex: Como criar um teste" required>
                </div>
                <div class="col-md-5 mb-3">
                    <label class="form-label">Link do Vídeo (YouTube ou Google Drive)</label>
                    <input type="url" class="form-control" name="video_link" placeholder="https://..." required>
                    <small class="text-muted">Para Google Drive, use o link de compartilhamento "Qualquer pessoa com o link".</small>
                </div>
                <div class="col-md-2 mb-3 d-flex align-items-end">
                    <button class="btn btn-primary w-100" type="submit">
                        <i class="fas fa-plus me-1"></i> Adicionar
                    </button>
                </div>
            </div>
            <input type="hidden" name="action" value="add_tutorial">
        </form>
    </div>
    <?php endif; ?>

    <div class="card p-4 shadow-sm">
        <h5>Vídeos Disponíveis</h5>
        <hr>
        <div id="lista_tutoriais" class="row">
            <?php if (empty($tutoriais)): ?>
                <div class="col-12 text-center py-4">
                    <p class="text-muted">Nenhum tutorial cadastrado ainda.</p>
                </div>
            <?php else: ?>
                <?php foreach ($tutoriais as $index => $tutorial): ?>
                    <div class="col-md-6 col-lg-4 mb-4 tutorial-item" data-index="<?php echo $index; ?>">
                        <div class="card h-100 border-0 shadow-sm">
                            <div class="card-body">
                                <h6 class="card-title fw-bold mb-3"><?php echo htmlspecialchars($tutorial['nome']); ?></h6>
                                <div class="ratio ratio-16x9 mb-3">
                                    <?php
                                        $url = $tutorial['link'];
                                        $embed_url = "";
                                        $is_drive = false;

                                        // Lógica para YouTube
                                        if (preg_match('/(?:youtube\.com\/(?:[^\/]+\/.+\/|(?:v|e(?:mbed)?)\/|.*[?&]v=)|youtu\.be\/)([^"&?\/\s]{11})/i', $url, $match)) {
                                            $embed_url = "https://www.youtube.com/embed/" . $match[1];
                                        }
                                        // Lógica para Google Drive
                                        elseif (preg_match('/(?:drive\.google\.com\/file\/d\/|drive\.google\.com\/open\?id=)([^"&?\/\s]+)/i', $url, $match)) {
                                            $embed_url = "https://drive.google.com/file/d/" . $match[1] . "/preview";
                                            $is_drive = true;
                                        }
                                    ?>
                                    <?php if ($embed_url): ?>
                                        <iframe src="<?php echo $embed_url; ?>" title="Video player" frameborder="0" allow="accelerometer; autoplay; clipboard-write; encrypted-media; gyroscope; picture-in-picture" allowfullscreen></iframe>
                                    <?php else: ?>
                                        <div class="d-flex align-items-center justify-content-center bg-dark text-white text-center p-3">
                                            <span>Link não suportado ou inválido para incorporação.</span>
                                        </div>
                                    <?php endif; ?>
                                </div>
                                <div class="d-flex justify-content-between align-items-center">
                                    <a href="<?php echo htmlspecialchars($tutorial['link']); ?>" target="_blank" class="btn btn-sm btn-outline-primary">
                                        <i class="<?php echo $is_drive ? 'fab fa-google-drive' : 'fab fa-youtube'; ?> me-1"></i> Abrir Original
                                    </a>
                                    <?php if ($is_admin): ?>
                                    <button class="btn btn-sm btn-outline-danger btn-delete-tutorial" data-index="<?php echo $index; ?>">
                                        <i class="fas fa-trash"></i>
                                    </button>
                                    <?php endif; ?>
                                </div>
                            </div>
                        </div>
                    </div>
                <?php endforeach; ?>
            <?php endif; ?>
        </div>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
<script>
$(document).ready(function() {
    <?php if ($is_admin): ?>
    $('#form_tutorial').on('submit', function(e) {
        e.preventDefault();
        const formData = new FormData(this);

        Swal.fire({
            title: 'Salvando...',
            text: 'Por favor, aguarde.',
            icon: 'info',
            showConfirmButton: false,
            allowOutsideClick: false
        });

        $.ajax({
            url: './api/tutorial_painel.php',
            type: 'POST',
            data: formData,
            processData: false,
            contentType: false,
            success: function(response) {
                Swal.fire({
                    title: response.status === 'success' ? 'Sucesso!' : 'Erro!',
                    text: response.message,
                    icon: response.status,
                }).then(() => {
                    if (response.status === 'success') {
                        location.reload();
                    }
                });
            },
            error: function() {
                Swal.fire('Erro!', 'Não foi possível salvar o tutorial.', 'error');
            }
        });
    });

    $('.btn-delete-tutorial').on('click', function() {
        const index = $(this).data('index');

        Swal.fire({
            title: 'Tem certeza?',
            text: "Você não poderá reverter isso!",
            icon: 'warning',
            showCancelButton: true,
            confirmButtonColor: '#3085d6',
            cancelButtonColor: '#d33',
            confirmButtonText: 'Sim, excluir!',
            cancelButtonText: 'Cancelar'
        }).then((result) => {
            if (result.isConfirmed) {
                $.ajax({
                    url: './api/tutorial_painel.php',
                    type: 'POST',
                    data: { action: 'delete_tutorial', index: index },
                    success: function(response) {
                        if (response.status === 'success') {
                            Swal.fire('Excluído!', response.message, 'success').then(() => {
                                location.reload();
                            });
                        } else {
                            Swal.fire('Erro!', response.message, 'error');
                        }
                    }
                });
            }
        });
    });
    <?php endif; ?>
});
</script>

<style>
    /* Tema escuro - página de tutoriais */
    [data-theme="dark"] .p-3,
    [data-theme="dark"] .p-md-4 {
        background-color: var(--futuristic-bg) !important;
        color: var(--futuristic-text) !important;
    }

    [data-theme="dark"] .card {
        background-color: var(--futuristic-card-bg, #1e2228) !important;
        border-color: var(--futuristic-border) !important;
        color: var(--futuristic-text) !important;
    }

    [data-theme="dark"] .card-title,
    [data-theme="dark"] .card-text,
    [data-theme="dark"] h5,
    [data-theme="dark"] h6 {
        color: var(--futuristic-text) !important;
    }

    [data-theme="dark"] .form-label {
        color: var(--futuristic-text) !important;
    }

    [data-theme="dark"] .form-control {
        background-color: #232730 !important;
        border-color: var(--futuristic-border) !important;
        color: var(--futuristic-text) !important;
    }

    [data-theme="dark"] .form-control:focus {
        background-color: #232730 !important;
        border-color: var(--futuristic-accent) !important;
        color: var(--futuristic-text) !important;
        box-shadow: 0 0 0 0.2rem rgba(0, 174, 255, 0.25) !important;
    }

    [data-theme="dark"] .text-secondary {
        color: var(--futuristic-text-muted) !important;
    }

    [data-theme="dark"] .text-muted {
        color: var(--futuristic-text-muted) !important;
    }

    [data-theme="dark"] .btn-primary {
        background-color: var(--futuristic-accent) !important;
        border-color: var(--futuristic-accent) !important;
        color: #fff !important;
    }

    [data-theme="dark"] .btn-primary:hover {
        background-color: var(--futuristic-accent-hover) !important;
        border-color: var(--futuristic-accent-hover) !important;
    }

    [data-theme="dark"] .btn-outline-primary {
        color: var(--futuristic-accent) !important;
        border-color: var(--futuristic-accent) !important;
    }

    [data-theme="dark"] .btn-outline-primary:hover {
        background-color: var(--futuristic-accent) !important;
        border-color: var(--futuristic-accent) !important;
        color: #fff !important;
    }

    [data-theme="dark"] .btn-outline-danger {
        color: #ff6b6b !important;
        border-color: #ff6b6b !important;
    }

    [data-theme="dark"] .btn-outline-danger:hover {
        background-color: #ff6b6b !important;
        border-color: #ff6b6b !important;
        color: #fff !important;
    }

    [data-theme="dark"] hr {
        border-color: var(--futuristic-border) !important;
    }

    /* Animação dos cards */
    .tutorial-item .card {
        transition: transform 0.3s ease, box-shadow 0.3s ease;
    }

    .tutorial-item .card:hover {
        transform: translateY(-5px);
        box-shadow: 0 8px 16px rgba(0, 174, 255, 0.2) !important;
    }

    /* Tema claro - fallback */
    [data-theme="light"] .card {
        background-color: #ffffff !important;
        border-color: rgba(15, 23, 42, 0.12) !important;
        color: #0f172a !important;
    }

    [data-theme="light"] .form-control {
        background-color: #ffffff !important;
        border-color: rgba(15, 23, 42, 0.12) !important;
        color: #0f172a !important;
    }
</style>
