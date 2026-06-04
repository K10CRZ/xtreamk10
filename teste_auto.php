<?php
require_once(__DIR__ . '/api/controles/db.php');

$pacotes = [];
$conexao = conectar_bd();
if ($conexao) {
    try {
        $stmt = $conexao->query("SELECT id, nome FROM pacotes ORDER BY nome ASC");
        $pacotes = $stmt ? $stmt->fetchAll(PDO::FETCH_ASSOC) : [];
    } catch (Throwable $e) {
        $pacotes = [];
    }
}
?>
<!DOCTYPE html>
<html lang="pt-br">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Teste Grátis | Cuber Player</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.0.2/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <script src="https://cdn.jsdelivr.net/npm/jquery@3.6.0/dist/jquery.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
    <style>
        :root {
            --primary-color: #6d5cff;
            --primary-color-2: #4f46e5;
            --dark-bg: #0b0b17;
            --card-bg: rgba(20, 20, 40, 0.92);
            --text-light: #ffffff;
            --text-muted: rgba(255, 255, 255, 0.7);
            --input-bg: #eef2ff;
            --input-text: #0b1020;
            --input-border: rgba(109, 92, 255, 0.45);
        }
        body {
            font-family: 'Arial', sans-serif;
            background: radial-gradient(1200px 700px at 50% 20%, rgba(109, 92, 255, 0.35), transparent 55%),
                        linear-gradient(135deg, #0a0a0a 0%, #121330 50%, #0b0b17 100%);
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
            color: var(--text-light);
            padding: 20px;
        }
        .test-card {
            background: var(--card-bg);
            border: 1px solid rgba(109, 92, 255, 0.25);
            border-radius: 20px;
            backdrop-filter: blur(20px);
            padding: 2.5rem;
            width: 100%;
            max-width: 450px;
            box-shadow: 0 18px 50px rgba(0, 0, 0, 0.45);
        }
        .brand-pill {
            width: 100%;
            text-align: center;
            padding: 14px 16px;
            border-radius: 14px;
            background: rgba(255, 255, 255, 0.06);
            border: 1px solid rgba(255, 255, 255, 0.10);
            font-weight: 800;
            letter-spacing: 1px;
            color: rgba(109, 92, 255, 0.95);
            margin-bottom: 18px;
        }
        .brand-image {
            width: 100%;
            border-radius: 14px;
            overflow: hidden;
            border: 1px solid rgba(255, 255, 255, 0.10);
            background: rgba(0, 0, 0, 0.15);
            margin: 0 auto 18px;
        }
        .brand-image img {
            width: 100%;
            height: auto;
            display: block;
        }
        .subtitle-muted {
            color: var(--text-muted) !important;
        }
        .form-control, .form-select {
            background: var(--input-bg);
            border: 2px solid var(--input-border);
            border-radius: 10px;
            color: var(--input-text);
            padding: 0.75rem 1rem;
        }
        .form-control:focus, .form-select:focus {
            background: #ffffff;
            border-color: var(--primary-color);
            box-shadow: 0 0 0 3px rgba(109, 92, 255, 0.22);
            color: var(--input-text);
        }
        #res_m3u, #res_ts {
            color: #000;
            background: rgba(255, 255, 255, 0.9);
            border-color: rgba(109, 92, 255, 0.45);
        }
        #res_m3u::placeholder, #res_ts::placeholder {
            color: rgba(0, 0, 0, 0.65);
        }
        #res_m3u:read-only, #res_ts:read-only {
            -webkit-text-fill-color: #000;
            opacity: 1;
        }
        .form-select option { background: #ffffff; color: #0b1020; }
        .btn-cyber {
            background: linear-gradient(90deg, var(--primary-color), var(--primary-color-2));
            border: none;
            border-radius: 10px;
            color: #ffffff;
            font-weight: 600;
            padding: 0.75rem;
            width: 100%;
            text-transform: uppercase;
            margin-top: 1rem;
            transition: all 0.3s ease;
        }
        .btn-cyber:hover {
            transform: translateY(-2px);
            box-shadow: 0 14px 28px rgba(109, 92, 255, 0.35);
            color: #ffffff;
        }

        .btn-back {
            background: transparent;
            border: 1px solid rgba(255, 255, 255, 0.22);
            border-radius: 10px;
            color: rgba(255, 255, 255, 0.9);
            font-weight: 600;
            padding: 0.75rem;
            width: 100%;
            text-transform: uppercase;
            margin-top: 0.75rem;
            transition: all 0.3s ease;
            text-decoration: none;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            gap: 10px;
        }

        .btn-back:hover {
            border-color: rgba(109, 92, 255, 0.65);
            box-shadow: 0 14px 28px rgba(109, 92, 255, 0.22);
            transform: translateY(-2px);
            color: #ffffff;
        }
        .result-box {
            display: none;
            margin-top: 20px;
            padding: 15px;
            background: rgba(255, 255, 255, 0.06);
            border: 1px solid rgba(255, 255, 255, 0.10);
            border-radius: 10px;
        }
        .copy-btn {
            cursor: pointer;
            color: var(--primary-color);
            margin-left: 10px;
        }
    </style>
</head>
<body>
    <div class="test-card">
        <div class="brand-pill">CYBER PLAYER TV</div>
        <div class="brand-image">
            <img src="logo.png" alt="Cyber Player" onerror="this.style.display='none'; this.parentElement.style.display='none';">
        </div>
        <h4 class="text-center mb-2">Solicitar Teste Grátis</h4>
        <p class="text-center subtitle-muted mb-4">Receba seus dados de acesso instantaneamente na tela e por e-mail.</p>
        
        <form id="form_teste">
            <div class="mb-3">
                <label class="form-label">Seu E-mail</label>
                <input type="email" name="email" id="email" class="form-control" placeholder="exemplo@email.com" required>
            </div>
            
            <div class="mb-3">
                <label class="form-label">Pacote</label>
                <select name="pacote_id" id="pacote_id" class="form-select" required>
                    <?php if (!empty($pacotes)) { ?>
                        <?php foreach ($pacotes as $p) { ?>
                            <option value="<?php echo (int)$p['id']; ?>"><?php echo htmlspecialchars((string)$p['nome'], ENT_QUOTES, 'UTF-8'); ?></option>
                        <?php } ?>
                    <?php } else { ?>
                        <option value="">Nenhum pacote encontrado</option>
                    <?php } ?>
                </select>
            </div>

            <input type="hidden" name="adulto" id="adulto" value="0">
            <input type="hidden" name="fingerprint" id="fingerprint">
            <button type="submit" class="btn btn-cyber">Gerar Teste Agora</button>
        </form>
        
        <div id="resultado_teste" class="result-box">
            <h5 class="text-center mb-3">Dados de Acesso</h5>
            <div class="mb-2"><strong>DNS:</strong> <span id="res_dns"></span></div>
            <div class="mb-2"><strong>Usuário:</strong> <span id="res_user"></span></div>
            <div class="mb-2"><strong>Senha:</strong> <span id="res_pass"></span></div>
            <hr>
            <div class="mb-2"><small><strong>Link M3U:</strong></small><br>
                <input type="text" id="res_m3u" class="form-control form-control-sm mt-1" readonly>
            </div>
            <div class="mb-2"><small><strong>Link TS:</strong></small><br>
                <input type="text" id="res_ts" class="form-control form-control-sm mt-1" readonly>
            </div>
            <p class="text-center mt-3 mb-0"><small class="text-info">Estes dados também foram enviados para seu e-mail.</small></p>
        </div>

        <div class="mt-4 text-center">
            <small class="text-muted">Apenas 2 testes por IP permitido (e-mail não pode repetir).</small>
        </div>

        <a href="index.php" class="btn-back">
            <i class="fas fa-arrow-left"></i>
            Voltar para Login
        </a>
    </div>

    <script>
        function generateFingerprint() {
            const canvas = document.createElement('canvas');
            const ctx = canvas.getContext('2d');
            const txt = 'RaioTV-AntiPapaTeste';
            ctx.textBaseline = "top";
            ctx.font = "14px 'Arial'";
            ctx.textBaseline = "alphabetic";
            ctx.fillStyle = "#f60";
            ctx.fillRect(125,1,62,20);
            ctx.fillStyle = "#069";
            ctx.fillText(txt, 2, 15);
            ctx.fillStyle = "rgba(102, 204, 0, 0.7)";
            ctx.fillText(txt, 4, 17);
            const b64 = canvas.toDataURL().replace("data:image/png;base64,","");
            const bin = atob(b64);
            let crc = 0;
            for (let i = 0; i < bin.length; i++) {
                crc = (crc << 5) - crc + bin.charCodeAt(i);
                crc |= 0;
            }
            return crc.toString(16) + "-" + screen.width + "x" + screen.height;
        }

        $(document).ready(function() {
            $('#fingerprint').val(generateFingerprint());

            $('#form_teste').on('submit', function(e) {
                e.preventDefault();
                const btn = $(this).find('button');
                btn.prop('disabled', true).text('Processando...');
                $('#resultado_teste').hide();

                $.ajax({
                    url: 'api/gerar_teste_auto.php',
                    type: 'POST',
                    data: $(this).serialize(),
                    dataType: 'json',
                    success: function(res) {
                        if(res.icon === 'success' || res.icon === 'warning' && res.title === 'Sucesso parcial!') {
                            Swal.fire({
                                title: res.title,
                                text: res.msg,
                                icon: res.icon
                            });
                            
                            if(res.dados) {
                                $('#res_dns').text(res.dados.dns);
                                $('#res_user').text(res.dados.usuario);
                                $('#res_pass').text(res.dados.senha);
                                $('#res_m3u').val(res.dados.m3u);
                                $('#res_ts').val(res.dados.hls || res.dados.ts || '');
                                $('#resultado_teste').fadeIn();
                                $('#form_teste').slideUp();
                            }
                        } else {
                            Swal.fire({
                                title: res.title,
                                text: res.msg,
                                icon: res.icon
                            });
                        }
                    },
                    error: function(xhr) {
                        let errorMsg = 'Ocorreu um erro no servidor.';
                        if (xhr.responseText) {
                            errorMsg = 'Erro técnico: ' + xhr.responseText.substring(0, 200);
                        }
                        Swal.fire('Erro!', errorMsg, 'error');
                    },
                    complete: function() {
                        btn.prop('disabled', false).text('Gerar Teste Agora');
                    }
                });
            });
        });
    </script>
</body>
</html>
