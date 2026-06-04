<?php
session_start();
require_once('./api/controles/db.php');

// Restrição de DNS Personalizada no Login
if ($conexao = conectar_bd()) {
    $host_atual = $_SERVER['HTTP_HOST'];
    $dns_original = "testepainelteste.cyberplayer.com.br";

    // Se o host atual NÃO for o DNS original, verificamos se é um DNS personalizado
    if (strcasecmp($host_atual, $dns_original) !== 0) {
        $stmt_check_dns = $conexao->prepare("SELECT id FROM revendedor_configuracoes WHERE dns_personalizado LIKE ? OR dns_personalizado LIKE ?");
        $search_http = "http://" . $host_atual . "%";
        $search_https = "https://" . $host_atual . "%";
        $stmt_check_dns->execute([$search_http, $search_https]);
        
        if ($stmt_check_dns->fetch()) {
            header("Location: restrito.php");
            exit();
        }
    }
}

$branding = [
  'name' => 'CYBER PLAYER',
  'logo' => 'https://i.postimg.cc/zX524T8f/logo-tranparente2.png',
  'favicon' => 'https://i.postimg.cc/HLjhBHH4/icon.png',
  'login_illustration' => '',
  'footer_text' => ''
];

$brandingFile = __DIR__ . '/config/branding.json';
if (is_file($brandingFile)) {
  $rawBranding = file_get_contents($brandingFile);
  $decodedBranding = json_decode($rawBranding, true);
  if (is_array($decodedBranding)) {
    $branding = array_merge($branding, $decodedBranding);
  }
}

$brandName = (string)($branding['name'] ?? 'CYBER PLAYER');
$brandLogo = (string)($branding['logo'] ?? 'https://i.postimg.cc/zX524T8f/logo-tranparente2.png');
$brandFavicon = (string)($branding['favicon'] ?? 'https://i.postimg.cc/HLjhBHH4/icon.png');
$brandFooterText = (string)($branding['footer_text'] ?? '');
$loginIllustration = trim((string)($branding['login_illustration'] ?? ''));
?>
<!DOCTYPE html>
<html lang="pt-br" data-theme="dark">
<head>
  <meta http-equiv="Content-Type" content="text/html; charset=UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Login | <?php echo htmlspecialchars($brandName, ENT_QUOTES, 'UTF-8'); ?></title>
  <link rel="shortcut icon" href="<?php echo htmlspecialchars($brandFavicon, ENT_QUOTES, 'UTF-8'); ?>">

  <script>
    (function () {
      try {
        var theme = localStorage.getItem('theme');
        if (theme !== 'light' && theme !== 'dark') theme = 'dark';
        document.documentElement.setAttribute('data-theme', theme);
      } catch (e) {}
    })();
  </script>
  
  <!-- Bootstrap CSS -->
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.0.2/dist/css/bootstrap.min.css" rel="stylesheet">
  <!-- Font Awesome -->
  <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
  <!-- Google Fonts - Poppins para tipografia moderna -->
  <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">
  <!-- jQuery -->
  <script src="https://cdn.jsdelivr.net/npm/jquery@3.6.0/dist/jquery.min.js"></script>
  <!-- SweetAlert2 -->
  <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
  <!-- Google reCAPTCHA v2 -->
  <script src="https://www.google.com/recaptcha/api.js" async defer></script>
  
  <style>
    :root {
      --primary-purple: #6366f1;
      --primary-purple-dark: #4f46e5;
      --secondary-purple: #8b5cf6;
      --accent-green: #10b981;
      --accent-yellow: #f59e0b;
      --accent-pink: #ec4899;
      
      --bg-dark: #0f0f23;
      --bg-card: #1a1a2e;
      --bg-input: #16213e;
      --bg-overlay: rgba(26, 26, 46, 0.95);
      
      --text-white: #ffffff;
      --text-light: #e2e8f0;
      --text-muted: #94a3b8;
      --text-dark: #1e293b;
      
      --border-light: rgba(255, 255, 255, 0.1);
      --border-accent: rgba(99, 102, 241, 0.3);
      
      --shadow-sm: 0 1px 2px 0 rgba(0, 0, 0, 0.05);
      --shadow-md: 0 4px 6px -1px rgba(0, 0, 0, 0.1), 0 2px 4px -1px rgba(0, 0, 0, 0.06);
      --shadow-lg: 0 10px 15px -3px rgba(0, 0, 0, 0.1), 0 4px 6px -2px rgba(0, 0, 0, 0.05);
      --shadow-xl: 0 20px 25px -5px rgba(0, 0, 0, 0.1), 0 10px 10px -5px rgba(0, 0, 0, 0.04);
      --shadow-glow: 0 0 20px rgba(99, 102, 241, 0.3);
      
      --radius-sm: 0.375rem;
      --radius-md: 0.5rem;
      --radius-lg: 0.75rem;
      --radius-xl: 1rem;
      --radius-2xl: 1.5rem;
    }

    [data-theme="light"] {
      --bg-dark: #f0f2f5;
      --bg-card: #ffffff;
      --bg-input: #f8fafc;
      --bg-overlay: rgba(255, 255, 255, 0.92);

      --text-white: #0f172a;
      --text-light: #0f172a;
      --text-muted: #475569;

      --border-light: rgba(15, 23, 42, 0.12);
      --border-accent: rgba(13, 110, 253, 0.25);

      --shadow-glow: 0 0 20px rgba(13, 110, 253, 0.18);
    }

    .theme-switcher { position: fixed; top: 12px; right: 12px; z-index: 10000; }
    .theme-trigger { border: none; background: rgba(255,255,255,0.85); border-radius: 999px; width: 34px; height: 34px; display: inline-flex; align-items: center; justify-content: center; box-shadow: 0 1px 10px rgba(0,0,0,.18); cursor: pointer; }
    [data-theme="dark"] .theme-trigger { background: rgba(30, 41, 59, 0.92); color: #e2e8f0; }
    .theme-trigger .icon-sun { display: none; }
    .theme-trigger .icon-moon { display: inline-flex; }
    [data-theme="dark"] .theme-trigger .icon-sun { display: inline-flex; }
    [data-theme="dark"] .theme-trigger .icon-moon { display: none; }
    .theme-menu { display: none; position: absolute; top: 38px; right: 0; min-width: 170px; background: #ffffff; border: 1px solid rgba(15,23,42,0.1); border-radius: 10px; padding: 6px; box-shadow: 0 10px 25px rgba(0,0,0,.16); }
    [data-theme="dark"] .theme-menu { background: #1e293b; border-color: rgba(255,255,255,0.12); }
    .theme-switcher.open .theme-menu { display: block; }
    .theme-option { display: flex; align-items: center; gap: .5rem; padding: 8px 10px; border-radius: 8px; color: #0f172a; text-decoration: none; cursor: pointer; font-size: 0.95rem; }
    [data-theme="dark"] .theme-option { color: #e2e8f0; }
    .theme-option:hover { background: #f1f5f9; }
    [data-theme="dark"] .theme-option:hover { background: rgba(255,255,255,0.06); }
    .theme-option.active { background: rgba(99, 102, 241, 0.14); color: #4f46e5; font-weight: 700; }
    [data-theme="dark"] .theme-option.active { background: rgba(99, 102, 241, 0.20); color: #c7d2fe; }

    [data-theme="light"] body {
      background: #f0f2f5;
      color: #0f172a;
    }

    [data-theme="light"] .login-card,
    [data-theme="light"] .location-section {
      background: #ffffff;
      border-color: rgba(15, 23, 42, 0.12);
      box-shadow: 0 10px 30px rgba(15, 23, 42, 0.12);
    }

    [data-theme="light"] .welcome-title,
    [data-theme="light"] .administrators-title {
      color: #0f172a;
    }

    [data-theme="light"] .welcome-subtitle,
    [data-theme="light"] .location-subtitle,
    [data-theme="light"] .form-label,
    [data-theme="light"] .location-text,
    [data-theme="light"] .copyright {
      color: #475569;
    }

    [data-theme="light"] .form-control {
      background: #f8fafc;
      border-color: rgba(15, 23, 42, 0.18);
      color: #0f172a;
    }

    [data-theme="light"] .location-info {
      background: #ffffff;
      border-color: rgba(15, 23, 42, 0.12);
    }

    * {
      margin: 0;
      padding: 0;
      box-sizing: border-box;
    }

    body {
      font-family: 'Poppins', -apple-system, BlinkMacSystemFont, 'Segoe UI', sans-serif;
      background: linear-gradient(135deg, var(--bg-dark) 0%, var(--bg-card) 50%, var(--bg-dark) 100%);
      min-height: 100vh;
      overflow-x: hidden;
      position: relative;
      color: var(--text-white);
      line-height: 1.6;
    }

    .topbar {
      position: fixed;
      top: 0;
      left: 0;
      right: 0;
      height: 84px;
      display: flex;
      align-items: center;
      justify-content: space-between;
      padding: 0 20px;
      background: rgba(15, 15, 35, 0.65);
      backdrop-filter: blur(18px);
      border-bottom: 1px solid var(--border-light);
      z-index: 10001;
    }

    .topbar-left {
      display: flex;
      align-items: center;
      gap: 10px;
      min-width: 0;
    }

    .topbar-actions {
      display: flex;
      align-items: center;
      gap: 12px;
      margin-left: 14px;
    }

    .topbar-logo {
      width: 118px;
      height: 46px;
      border-radius: 10px;
      overflow: hidden;
      border: 1px solid var(--border-light);
      background: rgba(255, 255, 255, 0.03);
      display: flex;
      align-items: center;
      justify-content: center;
      flex: 0 0 auto;
    }

    .topbar-logo img {
      width: 100%;
      height: 100%;
      object-fit: cover;
      display: block;
    }

    .topbar-title {
      font-size: 0.95rem;
      font-weight: 700;
      color: var(--text-light);
      white-space: nowrap;
      overflow: hidden;
      text-overflow: ellipsis;
      max-width: 45vw;
    }

    .topbar-right {
      display: flex;
      align-items: center;
      gap: 10px;
    }

    .topbar-link {
      display: inline-flex;
      align-items: center;
      gap: 8px;
      padding: 8px 12px;
      border-radius: 12px;
      border: 1px solid var(--border-light);
      background: rgba(255,255,255,0.03);
      color: var(--text-light);
      text-decoration: none;
      font-weight: 700;
      font-size: 0.9rem;
      transition: all 0.2s ease;
      white-space: nowrap;
    }

    .topbar-link:hover {
      border-color: var(--border-accent);
      box-shadow: 0 0 18px rgba(99, 102, 241, 0.25);
      transform: translateY(-1px);
    }

    .theme-switcher { position: fixed; top: 25px; right: 12px; z-index: 10002; }

    /* Loading Screen */
    .loading-screen {
      position: fixed;
      top: 0;
      left: 0;
      width: 100%;
      height: 100%;
      background: linear-gradient(135deg, var(--bg-dark) 0%, var(--bg-card) 100%);
      display: flex;
      flex-direction: column;
      align-items: center;
      justify-content: center;
      z-index: 9999;
      transition: opacity 0.5s ease, visibility 0.5s ease;
    }

    .loading-screen.hidden {
      opacity: 0;
      visibility: hidden;
    }

    .loading-logo {
      width: 260px;
      max-width: 78vw;
      height: 110px;
      background: linear-gradient(135deg, var(--primary-purple), var(--secondary-purple));
      border-radius: var(--radius-xl);
      display: flex;
      align-items: center;
      justify-content: center;
      margin-bottom: 1.2rem;
      box-shadow: var(--shadow-glow);
      animation: logoFloat 2s ease-in-out infinite;
      overflow: hidden;
      border: 1px solid var(--border-accent);
    }

    .loading-logo img {
      width: 100%;
      height: 100%;
      object-fit: cover;
      display: block;
    }

    .loading-brand {
      width: 260px;
      max-width: 78vw;
      display: grid;
      grid-template-rows: auto 110px;
      gap: 10px;
      margin-bottom: 0.8rem;
    }

    .loading-brand-name {
      width: 100%;
      padding: 14px 16px;
      border-radius: var(--radius-xl);
      border: 1px solid var(--border-light);
      background: rgba(255, 255, 255, 0.03);
      box-shadow: var(--shadow-md);
      text-align: center;
      font-weight: 800;
      letter-spacing: -0.02em;
      font-size: 1.35rem;
      background-image: linear-gradient(135deg, var(--primary-purple), var(--secondary-purple));
      -webkit-background-clip: text;
      background-clip: text;
      color: transparent;
    }

    [data-theme="light"] .loading-brand-name {
      background: rgba(15, 23, 42, 0.03);
      background-image: none;
      color: #0f172a;
      -webkit-text-fill-color: #0f172a;
    }

    @keyframes logoFloat {
      0%, 100% { transform: translateY(0px); }
      50% { transform: translateY(-10px); }
    }

    .loading-bar {
      width: 220px;
      max-width: 70vw;
      height: 8px;
      border-radius: 999px;
      background: rgba(255, 255, 255, 0.10);
      border: 1px solid var(--border-light);
      overflow: hidden;
      position: relative;
      margin-bottom: 1rem;
    }

    [data-theme="light"] .loading-bar {
      background: rgba(15, 23, 42, 0.06);
    }

    .loading-bar-fill {
      position: absolute;
      top: 0;
      left: -40%;
      width: 40%;
      height: 100%;
      background: linear-gradient(90deg, transparent, rgba(255,255,255,0.55), transparent);
      animation: loadingShimmer 1.15s ease-in-out infinite;
    }

    [data-theme="light"] .loading-bar-fill {
      background: linear-gradient(90deg, transparent, rgba(13, 110, 253, 0.35), transparent);
    }

    @keyframes loadingShimmer {
      0% { left: -40%; }
      100% { left: 100%; }
    }

    .loading-text {
      color: var(--text-light);
      font-size: 1.1rem;
      font-weight: 500;
      margin-bottom: 0.5rem;
    }

    .loading-subtext {
      color: var(--text-muted);
      font-size: 0.9rem;
    }

    /* Animated background */
    body::before {
      content: '';
      position: fixed;
      top: 0;
      left: 0;
      width: 100%;
      height: 100%;
      background: 
        radial-gradient(circle at 20% 20%, rgba(99, 102, 241, 0.1) 0%, transparent 50%),
        radial-gradient(circle at 80% 80%, rgba(139, 92, 246, 0.1) 0%, transparent 50%),
        radial-gradient(circle at 40% 60%, rgba(16, 185, 129, 0.05) 0%, transparent 50%);
      animation: backgroundPulse 15s ease-in-out infinite;
      z-index: -1;
    }

    @keyframes backgroundPulse {
      0%, 100% { opacity: 0.5; transform: scale(1); }
      50% { opacity: 0.8; transform: scale(1.05); }
    }

    /* Grid pattern */
    .grid-pattern {
      position: fixed;
      top: 0;
      left: 0;
      width: 100%;
      height: 100%;
      opacity: 0.03;
      background-image: 
        linear-gradient(rgba(99, 102, 241, 0.5) 1px, transparent 1px),
        linear-gradient(90deg, rgba(99, 102, 241, 0.5) 1px, transparent 1px);
      background-size: 50px 50px;
      z-index: -1;
      animation: gridMove 20s linear infinite;
    }

    @keyframes gridMove {
      0% { transform: translate(0, 0); }
      100% { transform: translate(50px, 50px); }
    }

    .main-content {
      opacity: 0;
      transition: opacity 0.5s ease;
    }

    .main-content.visible {
      opacity: 1;
    }

    .auth-container {
      min-height: 100vh;
      display: flex;
      align-items: center;
      justify-content: center;
      padding: 2rem;
      position: relative;
      gap: 4rem;
    }

    .login-wrapper {
      display: flex;
      gap: 4rem;
      align-items: center;
      max-width: 1200px;
      width: 100%;
    }

    .login-card {
      background: var(--bg-overlay);
      border: 1px solid var(--border-light);
      border-radius: var(--radius-2xl);
      backdrop-filter: blur(20px);
      box-shadow: var(--shadow-xl), var(--shadow-glow);
      padding: 3rem;
      flex: 1;
      max-width: 450px;
      position: relative;
      overflow: hidden;
      transition: all 0.3s ease;
    }

    .location-section {
      background: var(--bg-overlay);
      border: 1px solid var(--border-light);
      border-radius: var(--radius-2xl);
      backdrop-filter: blur(20px);
      box-shadow: var(--shadow-xl), var(--shadow-glow);
      padding: 3rem;
      position: relative;
      overflow: hidden;
      transition: all 0.3s ease;
      flex: 1;
      text-align: center;
      color: var(--text-light);
      max-width: 450px;
    }

    .location-title {
      font-size: 2rem;
      font-weight: 700;
      margin-bottom: 1rem;
      background: linear-gradient(135deg, var(--primary-purple), var(--secondary-purple));
      -webkit-background-clip: text;
      -webkit-text-fill-color: transparent;
      background-clip: text;
    }

    .location-subtitle {
      font-size: 1.1rem;
      margin-bottom: 2rem;
      opacity: 0.8;
    }

    .location-info {
      background: rgba(255, 255, 255, 0.05);
      border: 1px solid var(--border-light);
      border-radius: var(--radius-xl);
      padding: 2rem;
      backdrop-filter: blur(10px);
    }

    .location-text {
      font-size: 1.2rem;
      color: var(--text-light);
      margin-top: 1rem;
      display: flex;
      align-items: center;
      justify-content: center;
      gap: 0.5rem;
    }

    .location-text i {
      color: var(--primary-purple);
      font-size: 1.3rem;
    }

    .login-card::before {
      content: '';
      position: absolute;
      top: 0;
      left: 0;
      right: 0;
      height: 2px;
      background: linear-gradient(90deg, var(--primary-purple), var(--secondary-purple), var(--accent-green));
      border-radius: var(--radius-2xl) var(--radius-2xl) 0 0;
    }

    .location-section::before {
      content: '';
      position: absolute;
      top: 0;
      left: 0;
      right: 0;
      height: 2px;
      background: linear-gradient(90deg, var(--primary-purple), var(--secondary-purple), var(--accent-green));
      border-radius: var(--radius-2xl) var(--radius-2xl) 0 0;
    }

    .login-card:hover {
      border-color: var(--border-accent);
      transform: translateY(-5px);
      box-shadow: var(--shadow-xl), 0 0 30px rgba(99, 102, 241, 0.4);
    }

    .location-section:hover {
      border-color: var(--border-accent);
      transform: translateY(-5px);
      box-shadow: var(--shadow-xl), 0 0 30px rgba(99, 102, 241, 0.4);
    }

    .logo-section {
      text-align: center;
      margin-bottom: 2.5rem;
    }

    .brand-name-box {
      width: 100%;
      padding: 0.9rem 1rem;
      margin-bottom: 0.75rem;
      border-radius: var(--radius-xl);
      border: 1px solid var(--border-light);
      background: rgba(255, 255, 255, 0.03);
    }

    [data-theme="light"] .brand-name-box {
      background: rgba(15, 23, 42, 0.03);
    }

    .brand-name-text {
      font-size: 1.6rem;
      font-weight: 800;
      background: linear-gradient(135deg, var(--primary-purple), var(--secondary-purple));
      -webkit-background-clip: text;
      -webkit-text-fill-color: transparent;
      background-clip: text;
      letter-spacing: -0.02em;
      line-height: 1.1;
    }

    .brand-logo-box {
      width: 100%;
      height: 100px;
      border-radius: var(--radius-xl);
      border: 1px solid var(--border-light);
      background: rgba(255, 255, 255, 0.03);
      overflow: hidden;
      display: flex;
      align-items: center;
      justify-content: center;
    }

    [data-theme="light"] .brand-logo-box {
      background: rgba(15, 23, 42, 0.03);
    }

    .brand-logo-box img {
      width: 100%;
      height: 100%;
      object-fit: cover;
      padding: 0;
      display: block;
    }

    .logo-container {
      display: inline-flex;
      align-items: center;
      gap: 1rem;
      margin-bottom: 1rem;
    }

    .logo-icon {
      width: 50px;
      height: 50px;
      background: linear-gradient(135deg, var(--primary-purple), var(--secondary-purple));
      border-radius: var(--radius-lg);
      display: flex;
      align-items: center;
      justify-content: center;
      box-shadow: var(--shadow-md);
      position: relative;
    }

    .logo-icon::after {
      content: '';
      position: absolute;
      inset: -2px;
      background: linear-gradient(135deg, var(--primary-purple), var(--secondary-purple));
      border-radius: var(--radius-lg);
      z-index: -1;
      opacity: 0.3;
      filter: blur(8px);
    }

    .logo-text {
      font-size: 2rem;
      font-weight: 800;
      background: linear-gradient(135deg, var(--primary-purple), var(--secondary-purple));
      -webkit-background-clip: text;
      -webkit-text-fill-color: transparent;
      background-clip: text;
      letter-spacing: -0.025em;
    }

    .logo-subtitle {
      color: var(--text-muted);
      font-size: 0.875rem;
      font-weight: 500;
      text-transform: uppercase;
      letter-spacing: 0.1em;
    }

    .welcome-section {
      text-align: center;
      margin-bottom: 2.5rem;
    }

    .welcome-title {
      color: var(--text-white);
      font-size: 1.75rem;
      font-weight: 700;
      margin-bottom: 0.75rem;
      letter-spacing: -0.025em;
    }

    .welcome-subtitle {
      color: var(--text-muted);
      font-size: 0.95rem;
      line-height: 1.6;
      max-width: 320px;
      margin: 0 auto;
    }

    .form-group {
      margin-bottom: 1.75rem;
      position: relative;
    }

    .form-label {
      color: var(--text-light);
      font-weight: 600;
      margin-bottom: 0.75rem;
      font-size: 0.9rem;
      display: block;
      text-transform: uppercase;
      letter-spacing: 0.05em;
    }

    .form-control {
      background: var(--bg-input);
      border: 2px solid var(--border-light);
      border-radius: var(--radius-lg);
      color: var(--text-white);
      padding: 1rem 3rem 1rem 1.25rem;
      font-size: 0.95rem;
      width: 100%;
      transition: all 0.3s ease;
      backdrop-filter: blur(10px);
      font-weight: 500;
    }
      
    .password-container .form-control {
      padding-left: 3rem;
      padding-right: 3.5rem;
    }

    .password-container > i {
      position: absolute;
      left: 1rem;
      top: 50%;
      transform: translateY(-50%);
      color: #818cf8;
      font-size: 0.95rem;
      pointer-events: none;
      z-index: 2;
    }

    .form-control::placeholder {
      color: var(--text-muted);
      font-weight: 400;
    }

    .password-container {
      position: relative;
    }

    .password-toggle {
      position: absolute;
      right: 20px;
      top: 50%;
      transform: translateY(-50%);
      background: none;
      border: none;
      color: var(--text-muted);
      cursor: pointer;
      padding: 0.5rem;
      border-radius: var(--radius-sm);
      transition: all 0.3s ease;
      z-index: 10;
    }

    .password-toggle:hover {
      color: var(--primary-purple);
      background: rgba(99, 102, 241, 0.1);
      transform: translateY(-50%) scale(1.1);
    }

    .btn-login {
      background: linear-gradient(135deg, var(--primary-purple), var(--primary-purple-dark));
      border: none;
      border-radius: var(--radius-lg);
      color: var(--text-white);
      font-weight: 700;
      padding: 1rem 2rem;
      font-size: 1rem;
      width: 100%;
      transition: all 0.3s ease;
      position: relative;
      overflow: hidden;
      box-shadow: var(--shadow-lg);
      text-transform: uppercase;
      letter-spacing: 0.05em;
    }

    .btn-login::before {
      content: '';
      position: absolute;
      top: 0;
      left: -100%;
      width: 100%;
      height: 100%;
      background: linear-gradient(90deg, transparent, rgba(255, 255, 255, 0.2), transparent);
      transition: left 0.5s;
    }

    .btn-login:hover {
      transform: translateY(-3px);
      box-shadow: var(--shadow-xl), 0 0 25px rgba(99, 102, 241, 0.4);
      background: linear-gradient(135deg, var(--primary-purple-dark), var(--secondary-purple));
    }

    .btn-login:hover::before {
      left: 100%;
    }

    .btn-login:active {
      transform: translateY(-1px);
    }

    .btn-login:disabled {
      opacity: 0.7;
      cursor: not-allowed;
      transform: none;
    }

    .btn-loading {
      display: inline-flex;
      align-items: center;
      gap: 0.75rem;
    }

    .btn-spinner {
      width: 18px;
      height: 18px;
      border: 2px solid rgba(255, 255, 255, 0.3);
      border-top: 2px solid white;
      border-radius: 50%;
      animation: spin 1s linear infinite;
    }

    .footer {
      position: fixed;
      bottom: 0;
      left: 0;
      right: 0;
      background: rgba(15, 15, 35, 0.95);
      backdrop-filter: blur(20px);
      border-top: 1px solid var(--border-light);
      padding: 1.25rem 0;
      z-index: 100;
    }

    .footer-content {
      display: flex;
      justify-content: space-between;
      align-items: center;
      max-width: 1200px;
      margin: 0 auto;
      padding: 0 2rem;
      flex-wrap: wrap;
      gap: 1rem;
    }

    .footer-brand {
      display: flex;
      align-items: center;
      gap: 0.75rem;
    }

    .footer-logo {
      width: 32px;
      height: 32px;
      background: linear-gradient(135deg, var(--primary-purple), var(--secondary-purple));
      border-radius: var(--radius-md);
      display: flex;
      align-items: center;
      justify-content: center;
      box-shadow: var(--shadow-md);
    }

    .footer-text {
      color: var(--text-white);
      font-weight: 700;
      font-size: 1rem;
    }

    .footer-links {
      display: flex;
      gap: 2rem;
      align-items: center;
    }

    .footer-link {
      color: var(--text-muted);
      text-decoration: none;
      font-size: 0.9rem;
      font-weight: 500;
      transition: all 0.3s ease;
      display: flex;
      align-items: center;
      gap: 0.5rem;
      padding: 0.5rem 1rem;
      border-radius: var(--radius-md);
    }

    .footer-link:hover {
      color: var(--primary-purple);
      background: rgba(99, 102, 241, 0.1);
      transform: translateY(-2px);
    }

    .copyright {
      color: var(--text-muted);
      font-size: 0.8rem;
      text-align: center;
      width: 100%;
      margin-top: 1rem;
      font-weight: 400;
    }

    /* Responsive Design */
    @media (max-width: 768px) {
      .auth-container {
        padding: 1rem;
      }
      
      .login-wrapper {
        flex-direction: column;
        gap: 2rem;
      }
      
      .login-card {
        padding: 2rem;
        max-width: 100%;
      }
      
      .location-section {
        max-width: 100%;
      }
      
      .logo-text {
        font-size: 1.75rem;
      }
      
      .welcome-title {
        font-size: 1.5rem;
      }
      
      .footer-content {
        flex-direction: column;
        text-align: center;
        padding: 0 1rem;
      }
      
      .footer-links {
        justify-content: center;
        gap: 1rem;
      }
    }

    /* Accessibility */
    .form-control:focus,
    .btn-login:focus,
    .password-toggle:focus,
    .footer-link:focus {
      outline: 2px solid var(--primary-purple);
      outline-offset: 2px;
    }

    /* High contrast mode */
    @media (prefers-contrast: high) {
      :root {
        --border-light: rgba(255, 255, 255, 0.3);
        --border-accent: rgba(99, 102, 241, 0.6);
      }
    }

    /* Reduced motion */
    @media (prefers-reduced-motion: reduce) {
      *,
      *::before,
      *::after {
        animation-duration: 0.01ms !important;
        animation-iteration-count: 1 !important;
        transition-duration: 0.01ms !important;
      }
    }

    body {
      background: #0f172a;
      color: #ffffff;
      display: flex;
      flex-direction: column;
      align-items: center;
      justify-content: center;
      padding: 2rem;
    }

    .logo-top {
      position: absolute;
      top: 1rem;
      left: 1rem;
      width: 120px;
      height: auto;
      display: flex;
      align-items: center;
      justify-content: center;
      z-index: 100;
    }

    .logo-top img {
      width: 100%;
      height: auto;
      object-fit: contain;
    }

    .auth-container {
      display: flex;
      gap: 1.5rem;
      align-items: center;
      justify-content: center;
      width: 100%;
      max-width: 1000px;
      margin: 0 auto;
    }

    .login-card,
    .location-section {
      background: #1e293b;
      border: 1px solid rgba(99, 102, 241, 0.5);
      border-radius: 1.5rem;
      padding: 3rem;
      width: 100%;
      max-width: 450px;
      min-height: 550px;
      box-shadow: 0 10px 30px rgba(0, 0, 0, 0.5);
      display: flex;
      flex-direction: column;
      position: relative;
    }

    .location-section {
      align-items: center;
      text-align: center;
      justify-content: flex-start;
    }

    .form-label {
      color: #e2e8f0;
      font-weight: 500;
      margin-bottom: 0.5rem;
      font-size: 0.9rem;
      display: block;
      text-transform: none;
      letter-spacing: normal;
    }

    .input-icon {
      position: relative;
      width: 100%;
    }

    .input-icon i {
      position: absolute;
      left: 1rem;
      top: 50%;
      transform: translateY(-50%);
      color: #818cf8;
      font-size: 0.95rem;
      pointer-events: none;
      z-index: 2;
    }

    .form-control {
      background: #0f172a;
      border: 1px solid rgba(99, 102, 241, 0.3);
      border-radius: 0.5rem;
      color: #ffffff;
      padding: 0.8rem 1rem 0.8rem 2.8rem;
      font-size: 0.95rem;
      width: 100%;
      transition: all 0.3s ease;
      backdrop-filter: none;
      font-weight: 400;
    }

    .form-control:focus {
      border-color: #3b82f6;
      box-shadow: 0 0 0 2px rgba(59, 130, 246, 0.2);
      outline: none;
    }

    .btn-login {
      background: #2563eb;
      border: none;
      border-radius: 0.5rem;
      color: #ffffff;
      font-weight: 700;
      padding: 0.8rem 2rem;
      font-size: 0.95rem;
      width: 100%;
      display: flex;
      align-items: center;
      justify-content: center;
      white-space: nowrap;
      transition: all 0.3s ease;
      margin-top: 1rem;
      text-transform: none;
      letter-spacing: normal;
      box-shadow: none;
    }

    .btn-login:hover {
      background: #1d4ed8;
      transform: translateY(-1px);
    }

    .location-title {
      font-size: 1.8rem;
      font-weight: 700;
      color: #818cf8;
      margin-bottom: 0.5rem;
      margin-top: 1rem;
    }

    .location-subtitle {
      font-size: 0.9rem;
      color: #94a3b8;
      margin-bottom: 1.5rem;
    }

    .location-info {
      background: #1e293b;
      border: 1px solid rgba(99, 102, 241, 0.3);
      border-radius: 0.75rem;
      padding: 1.2rem;
      width: 100%;
      margin-bottom: 2rem;
    }

    .location-text {
      color: #e2e8f0;
      display: flex;
      align-items: center;
      justify-content: center;
      gap: 0.75rem;
    }

    .location-text i {
      color: #818cf8;
    }

    .administrators-title {
      font-size: 1.8rem;
      font-weight: 700;
      color: #ffffff;
      margin-bottom: 1.5rem;
      margin-top: 1rem;
    }

    .administrators-section {
      width: 100%;
      margin-top: auto;
      display: flex;
      justify-content: center;
      align-items: flex-end;
    }

    .administrator-image {
      width: 100%;
      max-width: 350px;
      height: auto;
      object-fit: contain;
    }

    [data-theme="light"] body {
      background: #f0f2f5;
      color: #0f172a;
    }

    [data-theme="light"] .login-card,
    [data-theme="light"] .location-section,
    [data-theme="light"] .location-info {
      background: #ffffff;
      border-color: rgba(15, 23, 42, 0.12);
      box-shadow: 0 10px 30px rgba(15, 23, 42, 0.12);
    }

    [data-theme="light"] .welcome-title,
    [data-theme="light"] .administrators-title {
      color: #0f172a;
    }

    [data-theme="light"] .welcome-subtitle,
    [data-theme="light"] .location-subtitle,
    [data-theme="light"] .form-label,
    [data-theme="light"] .location-text,
    [data-theme="light"] .copyright {
      color: #475569;
    }

    [data-theme="light"] .form-control {
      background: #f8fafc;
      border-color: rgba(15, 23, 42, 0.18);
      color: #0f172a;
    }

    [data-theme="light"] .location-title {
      color: #4f46e5;
    }

    [data-theme="light"] .location-text i {
      color: #4f46e5;
    }

  </style>
</head>

<body>
  <header class="topbar">
    <div class="topbar-left">
      <div class="topbar-logo">
        <img src="<?php echo htmlspecialchars($brandLogo, ENT_QUOTES, 'UTF-8'); ?>" alt="Logo">
      </div>
      <div class="topbar-title"><?php echo htmlspecialchars($brandName, ENT_QUOTES, 'UTF-8'); ?></div>

      <div class="topbar-actions">
        <a class="topbar-link" href="teste_auto.php">
          <i class="fas fa-bolt"></i>
          Teste Automático
        </a>
      </div>
    </div>

    <div class="topbar-right"></div>
  </header>

  <div class="theme-switcher" id="theme-switcher">
    <button type="button" class="theme-trigger" id="theme-trigger" aria-label="Tema">
      <span class="icon-moon"><i class="fas fa-moon"></i></span>
      <span class="icon-sun"><i class="fas fa-sun"></i></span>
    </button>
    <div class="theme-menu" id="theme-menu">
      <a href="#" class="theme-option" data-theme="light">
        <i class="fas fa-sun"></i>
        Claro
      </a>
      <a href="#" class="theme-option" data-theme="dark">
        <i class="fas fa-moon"></i>
        Escuro
      </a>
    </div>
  </div>

  <script>
    (function () {
      const themeKey = 'theme';
      const switcher = document.getElementById('theme-switcher');
      const trigger = document.getElementById('theme-trigger');
      const options = switcher ? switcher.querySelectorAll('.theme-option') : [];

      function getTheme() {
        try {
          const t = localStorage.getItem(themeKey);
          return (t === 'light' || t === 'dark') ? t : 'dark';
        } catch (e) {
          return 'dark';
        }
      }

      function setTheme(theme) {
        document.documentElement.setAttribute('data-theme', theme);
        try { localStorage.setItem(themeKey, theme); } catch (e) {}
        options.forEach(function (el) {
          el.classList.toggle('active', el.getAttribute('data-theme') === theme);
        });
      }

      setTheme(getTheme());

      if (trigger) {
        trigger.addEventListener('click', function () {
          switcher.classList.toggle('open');
        });
      }

      options.forEach(function (el) {
        el.addEventListener('click', function (ev) {
          ev.preventDefault();
          setTheme(el.getAttribute('data-theme'));
          switcher.classList.remove('open');
        });
      });

      document.addEventListener('click', function (ev) {
        if (!switcher) return;
        if (!switcher.contains(ev.target)) {
          switcher.classList.remove('open');
        }
      });
    })();
  </script>

  <!-- Loading Screen -->
  <div class="loading-screen" id="loadingScreen">
    <div class="loading-brand">
      <div class="loading-brand-name"><?php echo htmlspecialchars($brandName, ENT_QUOTES, 'UTF-8'); ?></div>
      <div class="loading-logo">
        <img src="<?php echo htmlspecialchars($brandLogo, ENT_QUOTES, 'UTF-8'); ?>" alt="Logo">
      </div>
    </div>
    <div class="loading-bar" aria-hidden="true"><div class="loading-bar-fill"></div></div>
    <div class="loading-text">Carregando Servidor</div>
    <div class="loading-subtext">Aguarde enquanto preparamos tudo para você...</div>
  </div>

  <div class="grid-pattern"></div>
  
  <div class="main-content" id="mainContent">
    <div class="auth-container">
      <div class="login-wrapper">
        <!-- Coluna do Login -->
        <div class="login-card">
          <div class="logo-section">
            <div class="brand-name-box">
              <div class="brand-name-text"><?php echo htmlspecialchars($brandName, ENT_QUOTES, 'UTF-8'); ?></div>
            </div>
            <div class="brand-logo-box">
              <img src="<?php echo htmlspecialchars($brandLogo, ENT_QUOTES, 'UTF-8'); ?>" alt="Logo">
            </div>
          </div>
          
          <div class="welcome-section">
            <h1 class="welcome-title">Acesso Restrito</h1>
            <p class="welcome-subtitle">Painel exclusivo para administradores e revendedores autorizados do sistema</p>
          </div>

          <form id="login_form" onsubmit="event.preventDefault();">
            <input name="login" type="hidden" id="login" value="1">
            
            <div class="form-group">
              <label for="username" class="form-label">Usuário</label>
              <div class="input-icon">
                <i class="fas fa-user"></i>
                <input 
                  name="username" 
                  type="text" 
                  class="form-control" 
                  id="username" 
                  placeholder="Digite seu nome de usuário"
                  required
                  autocomplete="username"
                >
              </div>
            </div>
            
            <div class="form-group">
              <label for="password-input" class="form-label">Senha</label>
              <div class="password-container">
                <i class="fas fa-key"></i>
                <input 
                  name="password" 
                  type="password" 
                  class="form-control" 
                  id="password-input" 
                  placeholder="Digite sua senha de acesso"
                  required
                  autocomplete="current-password"
                >
                <button 
                  type="button" 
                  class="password-toggle" 
                  id="password-toggle"
                  onclick="togglePassword()"
                  aria-label="Mostrar/ocultar senha"
                >
                  <i class="fas fa-eye" id="eye-icon"></i>
                </button>
              </div>
            </div>
            
            <!-- Google reCAPTCHA v2 -->
            <div class="form-group" style="margin: 1rem 0; display: flex; justify-content: center;">
              <div class="g-recaptcha" data-sitekey="SUA_SITE_KEY_AQUI" data-callback="enableLoginButton" data-expired-callback="disableLoginButton"></div>
            </div>
            
            <button type="submit" class="btn-login" onclick="enviardados('login_form')" id="login-btn" disabled>
              <span id="btn-text">Acessar Sistema</span>
              <span id="btn-loading" class="btn-loading" style="display: none;">
                <span class="btn-spinner"></span>
                Autenticando...
              </span>
            </button>
          </form>
        </div>

        <!-- Coluna da Localização -->
        <div class="location-section">
          <h2 class="location-title">Bem-vindo!</h2>
          <p class="location-subtitle">Sua localização de acesso</p>
          <div class="location-info">
            <div class="location-text">
              <i class="fas fa-map-marker-alt"></i>
              <span id="location-text">Buscando localização...</span>
            </div>
          </div>

          <?php if ($loginIllustration !== ''): ?>
            <h3 class="administrators-title">Administradores!</h3>

            <div class="administrators-section">
              <img src="<?php echo htmlspecialchars($loginIllustration, ENT_QUOTES, 'UTF-8'); ?>" alt="Administradores" class="administrator-image">
            </div>
          <?php endif; ?>
        </div>
      </div>
    </div>

    <footer class="footer">
      <div class="footer-content" style="justify-content: center;">
        <div class="copyright" style="margin-top: 0;">
          <?php echo htmlspecialchars($brandFooterText !== '' ? $brandFooterText : $brandName, ENT_QUOTES, 'UTF-8'); ?>
        </div>
      </div>
    </footer>
  </div>

  <script>
    var solicitacaoPendente = false;

    // Loading screen management
    window.addEventListener('load', function() {
      setTimeout(function() {
        document.getElementById('loadingScreen').classList.add('hidden');
        document.getElementById('mainContent').classList.add('visible');
      }, 4000); // 4 seconds loading time
    });

    function togglePassword() {
      const passwordInput = document.getElementById('password-input');
      const eyeIcon = document.getElementById('eye-icon');
      
      if (passwordInput.type === 'password') {
        passwordInput.type = 'text';
        eyeIcon.classList.remove('fa-eye');
        eyeIcon.classList.add('fa-eye-slash');
      } else {
        passwordInput.type = 'password';
        eyeIcon.classList.remove('fa-eye-slash');
        eyeIcon.classList.add('fa-eye');
      }
    }

    function enviardados(id_formulario) {
      if (solicitacaoPendente) {
        SweetAlert2('Aguarde! Processando solicitação anterior.', 'warning');
        return;
      }

      // Enhanced validation
      const username = document.getElementById('username').value.trim();
      const password = document.getElementById('password-input').value;
      
      if (!username) {
        SweetAlert2('Por favor, digite seu nome de usuário.', 'warning');
        document.getElementById('username').focus();
        return;
      }
      
      if (!password) {
        SweetAlert2('Por favor, digite sua senha de acesso.', 'warning');
        document.getElementById('password-input').focus();
        return;
      }

      if (username.length < 3) {
        SweetAlert2('Nome de usuário deve ter pelo menos 3 caracteres.', 'warning');
        document.getElementById('username').focus();
        return;
      }

      solicitacaoPendente = true;
      
      // Show loading state
      const loginBtn = document.getElementById('login-btn');
      loginBtn.disabled = true;
      document.getElementById('btn-text').style.display = 'none';
      document.getElementById('btn-loading').style.display = 'inline-flex';

      // Adiciona token do reCAPTCHA aos dados
      var recaptchaToken = grecaptcha.getResponse();
      if (!recaptchaToken) {
        SweetAlert2('Por favor, complete a verificação "Não sou um robô".', 'warning');
        solicitacaoPendente = false;
        loginBtn.disabled = false;
        document.getElementById('btn-text').style.display = 'inline';
        document.getElementById('btn-loading').style.display = 'none';
        return;
      }
      
      // Serialize form data e adiciona o token do reCAPTCHA
      var dados = $("#" + id_formulario).serialize() + '&g-recaptcha-response=' + encodeURIComponent(recaptchaToken);
      
      $.ajax({
        type: "GET",
        url: "./api/login.php",
        data: dados,
        timeout: 15000, // 15 seconds timeout
        success: function(response) {
          if (response.trim() === '') {
            SweetAlert2('Resposta do servidor vazia. Tente novamente.', 'error');
          } else {
            try {
              var jsonResponse = JSON.parse(response);

              if (jsonResponse.url && jsonResponse.icon !== 'error') {
                SweetAlert2(jsonResponse.title, jsonResponse.icon);
                setTimeout(function() {
                  window.location.href = jsonResponse.url;
                }, Math.max(parseInt(jsonResponse.time, 10) || 1200, 600));
              } else {
                SweetAlert2(jsonResponse.title, jsonResponse.icon);
              }
            } catch (e) {
              console.error('Erro ao processar resposta:', e);
              SweetAlert2('Erro ao processar resposta do servidor.', 'error');
            }
          }
        },
        error: function(xhr, status, error) {
          console.error('Erro na requisição:', status, error);
          if (status === 'timeout') {
            SweetAlert2('Tempo limite excedido. Verifique sua conexão e tente novamente.', 'error');
          } else if (xhr.status === 0) {
            SweetAlert2('Erro de conexão. Verifique sua internet.', 'error');
          } else {
            SweetAlert2('Erro na comunicação com o servidor. Tente novamente.', 'error');
          }
          // Reseta o reCAPTCHA em caso de erro
          if (typeof grecaptcha !== 'undefined') {
            grecaptcha.reset();
            disableLoginButton();
          }
        },
        complete: function() {
          solicitacaoPendente = false;
          // Hide loading state
          const loginBtn = document.getElementById('login-btn');
          loginBtn.disabled = false;
          document.getElementById('btn-text').style.display = 'inline';
          document.getElementById('btn-loading').style.display = 'none';
        }
      });
    }

    // Callbacks do reCAPTCHA
    function enableLoginButton() {
      document.getElementById('login-btn').disabled = false;
    }
    
    function disableLoginButton() {
      document.getElementById('login-btn').disabled = true;
    }

    function SweetAlert2(title, icon) {
      const theme = document.documentElement.getAttribute('data-theme') || 'dark';
      const isDark = theme !== 'light';

      Swal.fire({
        title: title,
        icon: icon,
        timer: 2000,
        showConfirmButton: false,
        background: isDark ? 'rgba(26, 26, 46, 0.98)' : '#ffffff',
        color: isDark ? '#ffffff' : '#0f172a',
        iconColor: getIconColor(icon)
      });
    }

    function getIconColor(icon) {
      switch(icon) {
        case 'success': return '#10b981';
        case 'error': return '#ef4444';
        case 'warning': return '#f59e0b';
        case 'info': return '#6366f1';
        default: return '#6366f1';
      }
    }

    // Enhanced form handling
    document.addEventListener('DOMContentLoaded', function() {
      const form = document.getElementById('login_form');
      const inputs = form.querySelectorAll('input[required]');
      
      // Real-time validation
      inputs.forEach(input => {
        input.addEventListener('blur', function() {
          validateField(this);
        });
        
        input.addEventListener('input', function() {
          if (this.classList.contains('is-invalid')) {
            validateField(this);
          }
        });
      });
      
      // Enter key submission
      form.addEventListener('keypress', function(e) {
        if (e.key === 'Enter') {
          e.preventDefault();
          enviardados('login_form');
        }
      });

      // Auto-focus on first input after loading
      setTimeout(function() {
        document.getElementById('username').focus();
      }, 2500);
    });

    function validateField(field) {
      const value = field.value.trim();
      
      if (!value) {
        field.classList.add('is-invalid');
        field.style.borderColor = '#ef4444';
        field.style.boxShadow = '0 0 0 4px rgba(239, 68, 68, 0.1)';
        return false;
      } else {
        field.classList.remove('is-invalid');
        field.style.borderColor = '';
        field.style.boxShadow = '';
        return true;
      }
    }

    // Keyboard shortcuts
    document.addEventListener('keydown', function(e) {
      // ESC key to clear form
      if (e.key === 'Escape') {
        document.getElementById('login_form').reset();
        document.getElementById('username').focus();
      }
      
      // Ctrl+Enter to submit
      if (e.ctrlKey && e.key === 'Enter') {
        e.preventDefault();
        enviardados('login_form');
      }
    });

    // Prevent multiple rapid submissions
    document.getElementById('login_form').addEventListener('submit', function(e) {
      e.preventDefault();
      if (!solicitacaoPendente) {
        enviardados('login_form');
      }
    });

    // Função para traduzir nomes de países e estados
    function translateLocation(country, region, city) {
      // Dicionário de traduções
      const translations = {
        // Países
        'Brazil': 'Brasil',
        'United States': 'Estados Unidos',
        'United Kingdom': 'Reino Unido',
        'Spain': 'Espanha',
        'France': 'França',
        'Germany': 'Alemanha',
        'Italy': 'Itália',
        'Portugal': 'Portugal',
        'Argentina': 'Argentina',
        'Mexico': 'México',
        'Canada': 'Canadá',
        'Australia': 'Austrália',
        'Japan': 'Japão',
        'China': 'China',
        'India': 'Índia',
        'Russia': 'Rússia',
        'South Korea': 'Coreia do Sul',
        'Netherlands': 'Países Baixos',
        'Belgium': 'Bélgica',
        'Switzerland': 'Suíça',
        'Sweden': 'Suécia',
        'Norway': 'Noruega',
        'Denmark': 'Dinamarca',
        'Finland': 'Finlândia',
        'Poland': 'Polônia',
        'Czech Republic': 'República Tcheca',
        'Austria': 'Áustria',
        'Greece': 'Grécia',
        'Turkey': 'Turquia',
        'Egypt': 'Egito',
        'South Africa': 'África do Sul',
        'New Zealand': 'Nova Zelândia',
        'Singapore': 'Cingapura',
        'Thailand': 'Tailândia',
        'Malaysia': 'Malásia',
        'Indonesia': 'Indonésia',
        'Philippines': 'Filipinas',
        'Vietnam': 'Vietnã',
        'Chile': 'Chile',
        'Colombia': 'Colômbia',
        'Peru': 'Peru',
        'Venezuela': 'Venezuela',
        'Uruguay': 'Uruguai',
        'Paraguay': 'Paraguai',
        'Bolivia': 'Bolívia',
        'Ecuador': 'Equador',
        'Guyana': 'Guiana',
        'Suriname': 'Suriname',
        
        // Estados do Brasil
        'Federal District': 'Distrito Federal',
        'São Paulo': 'São Paulo',
        'Rio de Janeiro': 'Rio de Janeiro',
        'Minas Gerais': 'Minas Gerais',
        'Bahia': 'Bahia',
        'Paraná': 'Paraná',
        'Rio Grande do Sul': 'Rio Grande do Sul',
        'Pernambuco': 'Pernambuco',
        'Ceará': 'Ceará',
        'Maranhão': 'Maranhão',
        'Santa Catarina': 'Santa Catarina',
        'Goiás': 'Goiás',
        'Paraíba': 'Paraíba',
        'Amazonas': 'Amazonas',
        'Espírito Santo': 'Espírito Santo',
        'Mato Grosso': 'Mato Grosso',
        'Rio Grande do Norte': 'Rio Grande do Norte',
        'Alagoas': 'Alagoas',
        'Mato Grosso do Sul': 'Mato Grosso do Sul',
        'Piauí': 'Piauí',
        'Rondônia': 'Rondônia',
        'Roraima': 'Roraima',
        'Acre': 'Acre',
        'Amapá': 'Amapá',
        'Tocantins': 'Tocantins',
        'Sergipe': 'Sergipe',
        
        // Estados dos EUA
        'California': 'Califórnia',
        'Texas': 'Texas',
        'Florida': 'Flórida',
        'New York': 'Nova York',
        'Illinois': 'Illinois',
        'Pennsylvania': 'Pensilvânia',
        'Ohio': 'Ohio',
        'Georgia': 'Geórgia',
        'North Carolina': 'Carolina do Norte',
        'Michigan': 'Michigan',
        'New Jersey': 'Nova Jersey',
        'Virginia': 'Virgínia',
        'Washington': 'Washington',
        'Arizona': 'Arizona',
        'Massachusetts': 'Massachusetts',
        'Tennessee': 'Tennessee',
        'Indiana': 'Indiana',
        'Missouri': 'Missouri',
        'Maryland': 'Maryland',
        'Wisconsin': 'Wisconsin',
        'Colorado': 'Colorado',
        'Minnesota': 'Minnesota',
        'South Carolina': 'Carolina do Sul',
        'Alabama': 'Alabama',
        'Louisiana': 'Louisiana',
        'Kentucky': 'Kentucky',
        'Oregon': 'Oregon',
        'Oklahoma': 'Oklahoma',
        'Connecticut': 'Connecticut',
        'Utah': 'Utah',
        'Iowa': 'Iowa',
        'Nevada': 'Nevada',
        'Arkansas': 'Arkansas',
        'Mississippi': 'Mississippi',
        'Kansas': 'Kansas',
        'New Mexico': 'Novo México',
        'Nebraska': 'Nebraska',
        'West Virginia': 'Virgínia Ocidental',
        'Idaho': 'Idaho',
        'Hawaii': 'Havaí',
        'New Hampshire': 'Nova Hampshire',
        'Maine': 'Maine',
        'Montana': 'Montana',
        'Rhode Island': 'Rhode Island',
        'Delaware': 'Delaware',
        'South Dakota': 'Dakota do Sul',
        'North Dakota': 'Dakota do Norte',
        'Alaska': 'Alasca',
        'Vermont': 'Vermont',
        'Wyoming': 'Wyoming'
      };
      
      // Retornar traduzido ou original se não encontrar tradução
      const translatedCountry = translations[country] || country;
      const translatedRegion = translations[region] || region;
      const translatedCity = translations[city] || city;
      
      return {
        country: translatedCountry,
        region: translatedRegion,
        city: translatedCity
      };
    }

    // Função para buscar localização do usuário
    async function fetchUserLocation() {
      const locationElement = document.getElementById('location-text');
      
      try {
        // Usar API simples e confiável
        const response = await fetch('https://ipapi.co/json/');
        const data = await response.json();
        
        if (data && data.city) {
          const city = data.city || 'Desconhecida';
          const region = data.region || '';
          const country = data.country_name || 'Desconhecido';
          
          // Traduzir para o idioma local
          const translated = translateLocation(country, region, city);
          
          let location = translated.city;
          if (translated.region) {
            location += ', ' + translated.region;
          }
          location += ', ' + translated.country;
          
          locationElement.textContent = location;
        } else {
          locationElement.textContent = 'Localização não disponível';
        }
      } catch (error) {
        console.error('Erro ao buscar localização:', error);
        locationElement.textContent = 'Verifique sua conexão';
      }
    }

    // Chamar a função quando a página carregar
    window.addEventListener('load', function() {
      setTimeout(fetchUserLocation, 1000); // Pequeno delay para garantir que a página esteja totalmente carregada
    });
  </script>
</body>
</html>
