<?php
session_start();

if (!empty($_SESSION['personalizar_flash_success'])) {
    $successMsg = (string)$_SESSION['personalizar_flash_success'];
    unset($_SESSION['personalizar_flash_success']);
} else {
    $successMsg = null;
}

if (!empty($_SESSION['personalizar_flash_error'])) {
    $errorMsg = (string)$_SESSION['personalizar_flash_error'];
    unset($_SESSION['personalizar_flash_error']);
} else {
    $errorMsg = null;
}

$nivel_admin = (int)($_SESSION['nivel_admin'] ?? 0);
if ($nivel_admin !== 1) {
    header('Location: dashboard.php');
    exit();
}

$configDir = __DIR__ . '/config';
$configFile = $configDir . '/branding.json';

$branding = [
    'name' => 'CYBER PLAYER',
    'logo' => 'https://i.postimg.cc/zX524T8f/logo-tranparente2.png',
    'favicon' => 'https://i.postimg.cc/HLjhBHH4/icon.png',
    'login_illustration' => '',
    'footer_text' => '© ' . date('Y') . ' Painel Stream V1.2.1 - Sistema em Desenvolvimento',
    'footer_link' => '',
    'header_mode' => 'logo_only',
    'logo_size_px' => 59
];

if (is_file($configFile)) {
    $raw = file_get_contents($configFile);
    $decoded = json_decode($raw, true);
    if (is_array($decoded)) {
        $branding = array_merge($branding, $decoded);
    }
}

/**
 * Detecta o tipo MIME real de uma imagem usando múltiplos métodos:
 * 1. magic bytes (leitura binária do arquivo)
 * 2. getimagesize()
 * 3. mime_content_type()
 * 4. extensão do arquivo original como fallback
 */
function detectImageMime(string $tmpPath, string $originalName): ?string
{
    // --- Método 1: magic bytes ---
    $fp = @fopen($tmpPath, 'rb');
    if ($fp) {
        $header = fread($fp, 12);
        fclose($fp);

        if (substr($header, 0, 8) === "\x89PNG\r\n\x1a\n") {
            return 'image/png';
        }
        if (substr($header, 0, 3) === "\xff\xd8\xff") {
            return 'image/jpeg';
        }
        if (substr($header, 0, 4) === 'RIFF' && substr($header, 8, 4) === 'WEBP') {
            return 'image/webp';
        }
        if (substr($header, 0, 2) === "\x00\x00" && substr($header, 4, 4) === "\x00\x00\x01\x00") {
            return 'image/x-icon';
        }
        // ICO alternativo
        if (substr($header, 0, 4) === "\x00\x00\x01\x00") {
            return 'image/x-icon';
        }
    }

    // SVG: verificar conteúdo textual
    $content = @file_get_contents($tmpPath, false, null, 0, 512);
    if ($content !== false) {
        $trimmed = ltrim($content);
        if (
            stripos($trimmed, '<svg') !== false ||
            stripos($trimmed, '<?xml') !== false ||
            stripos($trimmed, '<!DOCTYPE svg') !== false
        ) {
            return 'image/svg+xml';
        }
    }

    // --- Método 2: getimagesize ---
    if (function_exists('getimagesize')) {
        $info = @getimagesize($tmpPath);
        if (!empty($info['mime'])) {
            return $info['mime'];
        }
    }

    // --- Método 3: mime_content_type ---
    if (function_exists('mime_content_type')) {
        $mime = @mime_content_type($tmpPath);
        if ($mime && $mime !== 'application/octet-stream') {
            return $mime;
        }
    }

    // --- Método 4: extensão do arquivo original como fallback ---
    $ext = strtolower(pathinfo($originalName, PATHINFO_EXTENSION));
    $extMap = [
        'png'  => 'image/png',
        'jpg'  => 'image/jpeg',
        'jpeg' => 'image/jpeg',
        'webp' => 'image/webp',
        'svg'  => 'image/svg+xml',
        'ico'  => 'image/x-icon',
    ];
    if (isset($extMap[$ext])) {
        return $extMap[$ext];
    }

    return null;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $newName = trim((string)($_POST['brand_name'] ?? ''));
    $newFooterText = trim((string)($_POST['footer_text'] ?? ''));
    $newLoginIllustrationUrl = trim((string)($_POST['login_illustration_url'] ?? ''));

    $maxUploadBytes = 10 * 1024 * 1024;

    if ($newName !== '') {
        $branding['name'] = $newName;
    }

    if ($newFooterText !== '') {
        $branding['footer_text'] = $newFooterText;
    }

    if ($newLoginIllustrationUrl !== '') {
        $branding['login_illustration'] = $newLoginIllustrationUrl;
    }

    if (isset($_FILES['brand_logo']) && is_array($_FILES['brand_logo']) && ($_FILES['brand_logo']['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_NO_FILE) {
        if (($_FILES['brand_logo']['error'] ?? UPLOAD_ERR_OK) !== UPLOAD_ERR_OK) {
            $errorMsg = 'Erro ao enviar a logo.';
        } else {
            $tmp = $_FILES['brand_logo']['tmp_name'] ?? null;
            $size = (int)($_FILES['brand_logo']['size'] ?? 0);
            $originalName = (string)($_FILES['brand_logo']['name'] ?? '');

            if (!$tmp || !is_uploaded_file($tmp)) {
                $errorMsg = 'Arquivo inválido.';
            } elseif ($size > $maxUploadBytes) {
                $errorMsg = 'A logo deve ter no máximo 10MB.';
            } else {
                $mime = detectImageMime($tmp, $originalName);
                $allowed = ['image/png' => 'png', 'image/jpeg' => 'jpg', 'image/webp' => 'webp', 'image/svg+xml' => 'svg'];
                $ext = ($mime && isset($allowed[$mime])) ? $allowed[$mime] : null;

                if (!$ext) {
                    $errorMsg = 'Formato de imagem não suportado. Use PNG, JPG, WEBP ou SVG.';
                } else {
                    $uploadDir = __DIR__ . '/assets/branding';
                    if (!is_dir($uploadDir)) {
                        @mkdir($uploadDir, 0755, true);
                    }

                    $fileName = 'logo_' . date('Ymd_His') . '.' . $ext;
                    $dest = $uploadDir . '/' . $fileName;

                    if (!move_uploaded_file($tmp, $dest)) {
                        $errorMsg = 'Não foi possível salvar a logo.';
                    } else {
                        $branding['logo'] = 'assets/branding/' . $fileName;
                    }
                }
            }
        }
    }

    if (!$errorMsg && isset($_FILES['login_illustration']) && is_array($_FILES['login_illustration']) && ($_FILES['login_illustration']['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_NO_FILE) {
        if (($_FILES['login_illustration']['error'] ?? UPLOAD_ERR_OK) !== UPLOAD_ERR_OK) {
            $errorMsg = 'Erro ao enviar a imagem do login.';
        } else {
            $tmp = $_FILES['login_illustration']['tmp_name'] ?? null;
            $size = (int)($_FILES['login_illustration']['size'] ?? 0);
            $originalName = (string)($_FILES['login_illustration']['name'] ?? '');

            if (!$tmp || !is_uploaded_file($tmp)) {
                $errorMsg = 'Arquivo inválido.';
            } elseif ($size > $maxUploadBytes) {
                $errorMsg = 'A imagem do login deve ter no máximo 10MB.';
            } else {
                $mime = detectImageMime($tmp, $originalName);
                $allowed = ['image/png' => 'png', 'image/jpeg' => 'jpg', 'image/webp' => 'webp', 'image/svg+xml' => 'svg'];
                $ext = ($mime && isset($allowed[$mime])) ? $allowed[$mime] : null;

                if (!$ext) {
                    $errorMsg = 'Formato de imagem não suportado. Use PNG, JPG, WEBP ou SVG.';
                } else {
                    $uploadDir = __DIR__ . '/assets/branding';
                    if (!is_dir($uploadDir)) {
                        @mkdir($uploadDir, 0755, true);
                    }

                    $fileName = 'login_' . date('Ymd_His') . '.' . $ext;
                    $dest = $uploadDir . '/' . $fileName;

                    if (!move_uploaded_file($tmp, $dest)) {
                        $errorMsg = 'Não foi possível salvar a imagem do login.';
                    } else {
                        $branding['login_illustration'] = 'assets/branding/' . $fileName;
                    }
                }
            }
        }
    }

    if (!$errorMsg && isset($_FILES['brand_favicon']) && is_array($_FILES['brand_favicon']) && ($_FILES['brand_favicon']['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_NO_FILE) {
        if (($_FILES['brand_favicon']['error'] ?? UPLOAD_ERR_OK) !== UPLOAD_ERR_OK) {
            $errorMsg = 'Erro ao enviar o favicon.';
        } else {
            $tmp = $_FILES['brand_favicon']['tmp_name'] ?? null;
            $size = (int)($_FILES['brand_favicon']['size'] ?? 0);
            $originalName = (string)($_FILES['brand_favicon']['name'] ?? '');

            if (!$tmp || !is_uploaded_file($tmp)) {
                $errorMsg = 'Arquivo inválido.';
            } elseif ($size > $maxUploadBytes) {
                $errorMsg = 'O favicon deve ter no máximo 10MB.';
            } else {
                $mime = detectImageMime($tmp, $originalName);
                $allowed = ['image/png' => 'png', 'image/jpeg' => 'jpg', 'image/webp' => 'webp', 'image/svg+xml' => 'svg', 'image/x-icon' => 'ico', 'image/vnd.microsoft.icon' => 'ico'];
                $ext = ($mime && isset($allowed[$mime])) ? $allowed[$mime] : null;

                if (!$ext) {
                    $errorMsg = 'Formato de imagem não suportado. Use PNG, JPG, WEBP, SVG ou ICO.';
                } else {
                    $uploadDir = __DIR__ . '/assets/branding';
                    if (!is_dir($uploadDir)) {
                        @mkdir($uploadDir, 0755, true);
                    }

                    $fileName = 'favicon_' . date('Ymd_His') . '.' . $ext;
                    $dest = $uploadDir . '/' . $fileName;

                    if (!move_uploaded_file($tmp, $dest)) {
                        $errorMsg = 'Não foi possível salvar o favicon.';
                    } else {
                        $branding['favicon'] = 'assets/branding/' . $fileName;
                    }
                }
            }
        }
    }

    if (!$errorMsg) {
        if (!is_dir($configDir)) {
            @mkdir($configDir, 0755, true);
        }

        $encoded = json_encode($branding, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT);
        if ($encoded === false || file_put_contents($configFile, $encoded) === false) {
            $errorMsg = 'Não foi possível salvar as configurações.';
        } else {
            $successMsg = 'Personalização salva com sucesso.';
        }
    }

    if ($successMsg) {
        $_SESSION['personalizar_flash_success'] = $successMsg;
        header('Location: personalizar.php');
        exit();
    }
    if ($errorMsg) {
        $_SESSION['personalizar_flash_error'] = $errorMsg;
        header('Location: personalizar.php');
        exit();
    }
}
?>

<?php require_once("menu.php"); ?>

<main class="main" id="main-content-wrapper">
    <style>
        [data-theme="dark"] #main-content-wrapper h4,
        [data-theme="dark"] #main-content-wrapper h5,
        [data-theme="dark"] #main-content-wrapper .form-label,
        [data-theme="dark"] #main-content-wrapper .form-text,
        [data-theme="dark"] #main-content-wrapper .fw-semibold,
        [data-theme="dark"] #main-content-wrapper .text-muted {
            color: #ffffff !important;
        }
    </style>
    <div class="container-fluid p-4">
        <div class="d-flex align-items-center justify-content-between mb-3">
            <h4 class="mb-0">Personalizar</h4>
        </div>

        <div class="card" style="background: rgba(255,255,255,0.02); border: 1px solid var(--futuristic-border);">
            <div class="card-body">
                <?php if ($successMsg): ?>
                    <div class="alert alert-success" role="alert"><?php echo htmlspecialchars($successMsg); ?></div>
                <?php endif; ?>
                <?php if ($errorMsg): ?>
                    <div class="alert alert-danger" role="alert"><?php echo htmlspecialchars($errorMsg); ?></div>
                <?php endif; ?>

                <form method="post" enctype="multipart/form-data">
                    <div class="row g-3">
                        <div class="col-12">
                            <h5 class="mb-3">Personalização Visual</h5>
                        </div>

                        <div class="col-12">
                            <label class="form-label">Nome do Sistema</label>
                            <input type="text" name="brand_name" class="form-control" value="<?php echo htmlspecialchars((string)($branding['name'] ?? '')); ?>" placeholder="Nome do sistema">
                            <div class="form-text">Exibido no título da página e no rodapé.</div>
                        </div>

                        <div class="col-12">
                            <label class="form-label">Texto do Rodapé</label>
                            <input type="text" name="footer_text" class="form-control" value="<?php echo htmlspecialchars((string)($branding['footer_text'] ?? '')); ?>" placeholder="Texto do rodapé">
                        </div>

                        <div class="col-12 col-lg-6">
                            <label class="form-label">Logo Principal</label>
                            <input type="file" name="brand_logo" class="form-control" accept="image/png,image/jpeg,image/webp,image/svg+xml">
                            <div class="form-text">PNG, JPG, WEBP ou SVG (máx 10MB).</div>
                        </div>

                        <div class="col-12 col-lg-6">
                            <label class="form-label">Favicon (ícone da Aba)</label>
                            <input type="file" name="brand_favicon" class="form-control" accept="image/png,image/jpeg,image/webp,image/svg+xml,image/x-icon">
                            <div class="form-text">PNG, JPG, WEBP, SVG ou ICO (máx 10MB).</div>
                        </div>

                        <div class="col-12 col-lg-6">
                            <label class="form-label">Imagem dos Bonecos (Login)</label>
                            <input type="file" name="login_illustration" class="form-control" accept="image/png,image/jpeg,image/webp,image/svg+xml">
                            <div class="form-text">PNG, JPG, WEBP ou SVG (máx 10MB).</div>
                        </div>

                        <div class="col-12 col-lg-6">
                            <label class="form-label">Imagem dos Bonecos (Login) - URL</label>
                            <input type="text" name="login_illustration_url" class="form-control" value="<?php echo htmlspecialchars((string)($branding['login_illustration'] ?? '')); ?>" placeholder="https://...">
                            <div class="form-text">Opcional. Se preencher, sobrescreve o upload acima.</div>
                        </div>

                        <div class="col-12">
                            <div class="d-flex align-items-center gap-3">
                                <div style="width: 70px; height: 70px; border-radius: 50%; overflow: hidden; border: 2px solid var(--futuristic-accent); display: flex; align-items: center; justify-content: center; background: rgba(0,0,0,0.2);">
                                    <img src="<?php echo htmlspecialchars((string)($branding['logo'] ?? '')); ?>" alt="Logo" style="max-width: 100%; max-height: 100%;">
                                </div>
                                <div style="width: 70px; height: 70px; border-radius: 12px; overflow: hidden; border: 2px solid var(--futuristic-accent); display: flex; align-items: center; justify-content: center; background: rgba(0,0,0,0.2);">
                                    <img src="<?php echo htmlspecialchars((string)($branding['favicon'] ?? '')); ?>" alt="Favicon" style="max-width: 100%; max-height: 100%;">
                                </div>
                                <div style="width: 110px; height: 70px; border-radius: 12px; overflow: hidden; border: 2px solid var(--futuristic-accent); display: flex; align-items: center; justify-content: center; background: rgba(0,0,0,0.2);">
                                    <img src="<?php echo htmlspecialchars((string)($branding['login_illustration'] ?? '')); ?>" alt="Login" style="max-width: 100%; max-height: 100%;">
                                </div>
                                <div>
                                    <div class="fw-semibold">Pré-visualização</div>
                                    <div class="text-muted" style="color: var(--futuristic-text-muted) !important;">Essas configurações serão usadas no topo, menu lateral e rodapé.</div>
                                </div>
                            </div>
                        </div>

                        <div class="col-12">
                            <button type="submit" class="btn btn-primary">Salvar</button>
                            <a href="dashboard.php" class="btn btn-secondary ms-2">Voltar</a>
                        </div>
                    </div>
                </form>
            </div>
        </div>
    </div>
</main>
