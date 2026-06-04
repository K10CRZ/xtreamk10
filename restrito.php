<?php
// Captura o IP real do usuário
$ip = $_SERVER['REMOTE_ADDR'];
$data = date('d/m/Y H:i:s');
$navegador = $_SERVER['HTTP_USER_AGENT'];
?>
<!DOCTYPE html>
<html lang="pt-br">
<head>
    <meta charset="UTF-8">
    <title>SISTEMA DE MONITORAMENTO ATIVO</title>
    <style>
        body { background-color: black; color: #00FF00; font-family: "Courier New", Courier, monospace; display: flex; justify-content: center; align-items: center; height: 100vh; margin: 0; text-align: center; }
        .box { border: 2px solid #00FF00; padding: 40px; box-shadow: 0 0 20px rgba(0, 255, 0, 0.5); }
        h1 { font-size: 1.5em; text-transform: uppercase; margin-bottom: 20px; }
        .info { font-size: 1.2em; color: red; font-weight: bold; }
        .blink { animation: blinker 1s linear infinite; }
        @keyframes blinker { 50% { opacity: 0; } }
    </style>
</head>
<body>
    <div class="box">
        <h1 class="blink">CYBER PLAYER INFORMA: ACESSO NÃO AUTORIZADO DETECTADO.</h1>

        <p>LOCALIZAÇÃO: BRASIL</p>
        <p>DATA/HORA: <?php echo $data; ?></p>
        <p>----------------------------------------</p>
        <p class="blink">SOMENTE ADMINISTRADORES PODEM ACESSAR ESTA ÁREA!</p>
    </div>
</body>
</html>