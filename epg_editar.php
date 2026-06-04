<?php
session_start();
if (!isset($_SESSION['nivel_admin']) || (int)$_SESSION['nivel_admin'] !== 1) {
    header('Location: dashboard.php');
    exit;
}

require_once(__DIR__ . '/api/controles/db.php');

function epg_ensure_tables_editar(PDO $pdo): void
{
    $pdo->exec("CREATE TABLE IF NOT EXISTS epg_channels (
        id VARCHAR(255) NOT NULL,
        name VARCHAR(255) NULL,
        display_name VARCHAR(255) NULL,
        icon_url TEXT NULL,
        updated_at TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
        PRIMARY KEY (id),
        INDEX idx_name (name)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci");

    $pdo->exec("CREATE TABLE IF NOT EXISTS epg_data (
        id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
        channel_id VARCHAR(255) NOT NULL,
        start_time DATETIME NOT NULL,
        end_time DATETIME NOT NULL,
        title TEXT NOT NULL,
        description TEXT NULL,
        PRIMARY KEY (id),
        INDEX idx_channel_start (channel_id, start_time),
        INDEX idx_start_time (start_time),
        INDEX idx_end_time (end_time)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci");
}

function epg_parse_date_time_local(?string $date, ?string $time): ?string
{
    if (!$date || !$time) return null;
    $date = trim($date);
    $time = trim($time);
    if ($date === '' || $time === '') return null;
    $ts = strtotime($date . ' ' . $time);
    if ($ts === false) return null;
    return date('Y-m-d H:i:s', $ts);
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action'])) {
    header('Content-Type: application/json; charset=utf-8');

    try {
        $pdo = conectar_bd();
        if (!$pdo) {
            throw new Exception('Falha ao conectar ao banco');
        }
        epg_ensure_tables_editar($pdo);

        $action = (string)$_POST['action'];

        if ($action === 'get_stats') {
            $totalPrograms = (int)$pdo->query('SELECT COUNT(*) FROM epg_data')->fetchColumn();
            $totalChannels = (int)$pdo->query('SELECT COUNT(*) FROM epg_channels')->fetchColumn();

            $today = date('Y-m-d');
            $tomorrow = date('Y-m-d', strtotime('+1 day'));

            $stmtToday = $pdo->prepare('SELECT COUNT(*) FROM epg_data WHERE DATE(start_time) = :d');
            $stmtToday->execute([':d' => $today]);
            $todayPrograms = (int)$stmtToday->fetchColumn();

            $stmtTomorrow = $pdo->prepare('SELECT COUNT(*) FROM epg_data WHERE DATE(start_time) = :d');
            $stmtTomorrow->execute([':d' => $tomorrow]);
            $tomorrowPrograms = (int)$stmtTomorrow->fetchColumn();

            echo json_encode([
                'success' => true,
                'stats' => [
                    'total_programs' => $totalPrograms,
                    'total_channels' => $totalChannels,
                    'today_programs' => $todayPrograms,
                    'tomorrow_programs' => $tomorrowPrograms,
                ],
            ], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
            exit;
        }

        if ($action === 'get_programs') {
            $page = isset($_POST['page']) ? max(1, (int)$_POST['page']) : 1;
            $limit = isset($_POST['limit']) ? max(1, min(200, (int)$_POST['limit'])) : 15;
            $offset = ($page - 1) * $limit;

            $channel = isset($_POST['channel']) ? trim((string)$_POST['channel']) : '';
            $date = isset($_POST['date']) ? trim((string)$_POST['date']) : '';
            $search = isset($_POST['search']) ? trim((string)$_POST['search']) : '';

            $where = [];
            $params = [];
            if ($channel !== '') {
                $where[] = 'd.channel_id = :channel';
                $params[':channel'] = $channel;
            }
            if ($date !== '') {
                $where[] = 'DATE(d.start_time) = :date';
                $params[':date'] = $date;
            }
            if ($search !== '') {
                $where[] = '(d.title LIKE :q OR d.description LIKE :q)';
                $params[':q'] = '%' . $search . '%';
            }

            $whereSql = $where ? ('WHERE ' . implode(' AND ', $where)) : '';

            $stmtCount = $pdo->prepare("SELECT COUNT(*) FROM epg_data d $whereSql");
            $stmtCount->execute($params);
            $total = (int)$stmtCount->fetchColumn();

            $stmt = $pdo->prepare(
                "SELECT d.id, d.channel_id, d.start_time, d.end_time, d.title, d.description,
                        c.name AS channel_name
                 FROM epg_data d
                 LEFT JOIN epg_channels c ON c.id = d.channel_id
                 $whereSql
                 ORDER BY d.start_time ASC
                 LIMIT :limit OFFSET :offset"
            );
            foreach ($params as $k => $v) {
                $stmt->bindValue($k, $v);
            }
            $stmt->bindValue(':limit', $limit, PDO::PARAM_INT);
            $stmt->bindValue(':offset', $offset, PDO::PARAM_INT);
            $stmt->execute();
            $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);

            $programs = [];
            foreach ($rows as $r) {
                $start = (string)$r['start_time'];
                $end = (string)$r['end_time'];
                $startTs = strtotime($start);
                $endTs = strtotime($end);
                $durationMin = ($startTs !== false && $endTs !== false) ? max(0, (int)round(($endTs - $startTs) / 60)) : 0;

                $programs[] = [
                    'id' => (string)$r['id'],
                    'channel_id' => (string)$r['channel_id'],
                    'channel_name' => (string)($r['channel_name'] ?? ''),
                    'title' => (string)$r['title'],
                    'subtitle' => '',
                    'category' => '',
                    'episode_num' => '',
                    'description' => (string)($r['description'] ?? ''),
                    'start_formatted' => date('d/m/Y H:i', strtotime($start)),
                    'end_formatted' => date('d/m/Y H:i', strtotime($end)),
                    'start_date' => date('Y-m-d', strtotime($start)),
                    'start_time' => date('H:i', strtotime($start)),
                    'end_date' => date('Y-m-d', strtotime($end)),
                    'end_time' => date('H:i', strtotime($end)),
                    'duration' => $durationMin . ' min',
                ];
            }

            $stmtChannels = $pdo->query(
                "SELECT c.id, COALESCE(NULLIF(c.display_name, ''), NULLIF(c.name, ''), c.id) AS name,
                        c.icon_url,
                        (SELECT COUNT(*) FROM epg_data d WHERE d.channel_id = c.id) AS program_count
                 FROM epg_channels c
                 ORDER BY c.id ASC"
            );
            $channels = $stmtChannels ? $stmtChannels->fetchAll(PDO::FETCH_ASSOC) : [];

            $totalPages = (int)ceil($total / $limit);
            echo json_encode([
                'success' => true,
                'programs' => $programs,
                'channels' => $channels,
                'pagination' => [
                    'page' => $page,
                    'total_pages' => max(1, $totalPages),
                    'total' => $total,
                ],
            ], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
            exit;
        }

        if ($action === 'get_program') {
            $id = isset($_POST['id']) ? (int)$_POST['id'] : 0;
            if ($id <= 0) throw new Exception('ID inválido');

            $stmt = $pdo->prepare(
                'SELECT d.id, d.channel_id, d.start_time, d.end_time, d.title, d.description, c.name AS channel_name '
                . 'FROM epg_data d LEFT JOIN epg_channels c ON c.id = d.channel_id WHERE d.id = :id LIMIT 1'
            );
            $stmt->execute([':id' => $id]);
            $r = $stmt->fetch(PDO::FETCH_ASSOC);
            if (!$r) throw new Exception('Programa não encontrado');

            $start = (string)$r['start_time'];
            $end = (string)$r['end_time'];
            echo json_encode([
                'success' => true,
                'program' => [
                    'id' => (string)$r['id'],
                    'channel_id' => (string)$r['channel_id'],
                    'channel_name' => (string)($r['channel_name'] ?? ''),
                    'title' => (string)$r['title'],
                    'subtitle' => '',
                    'category' => '',
                    'episode_num' => '',
                    'description' => (string)($r['description'] ?? ''),
                    'start_date' => date('Y-m-d', strtotime($start)),
                    'start_time' => date('H:i', strtotime($start)),
                    'end_date' => date('Y-m-d', strtotime($end)),
                    'end_time' => date('H:i', strtotime($end)),
                ],
            ], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
            exit;
        }

        if ($action === 'get_channel_days') {
            $cid = isset($_POST['channel_id']) ? trim((string)$_POST['channel_id']) : '';
            if ($cid === '') throw new Exception('Canal inválido');

            $stmt = $pdo->prepare('SELECT DISTINCT DATE(start_time) AS d FROM epg_data WHERE channel_id = :cid ORDER BY d ASC');
            $stmt->execute([':cid' => $cid]);
            $days = [];
            while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
                if (!empty($row['d'])) $days[] = (string)$row['d'];
            }
            echo json_encode(['success' => true, 'days' => $days], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
            exit;
        }

        if ($action === 'create_channel' || $action === 'update_channel') {
            $cid = isset($_POST['channel_id']) ? trim((string)$_POST['channel_id']) : '';
            $name = isset($_POST['name']) ? trim((string)$_POST['name']) : '';
            $displayName = isset($_POST['display_name']) ? trim((string)$_POST['display_name']) : '';
            $iconUrl = isset($_POST['icon_url']) ? trim((string)$_POST['icon_url']) : '';
            if ($cid === '' || $name === '') throw new Exception('Preencha ID e Nome do canal');

            if ($action === 'create_channel') {
                $stmt = $pdo->prepare('INSERT INTO epg_channels (id, name, display_name, icon_url) VALUES (:id, :name, :display_name, :icon_url)');
                $stmt->execute([
                    ':id' => $cid,
                    ':name' => $name,
                    ':display_name' => ($displayName !== '' ? $displayName : $name),
                    ':icon_url' => ($iconUrl !== '' ? $iconUrl : null),
                ]);
                echo json_encode(['success' => true, 'message' => 'Canal criado com sucesso'], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
                exit;
            }

            $stmt = $pdo->prepare('UPDATE epg_channels SET name = :name, display_name = :display_name, icon_url = :icon_url WHERE id = :id');
            $stmt->execute([
                ':id' => $cid,
                ':name' => $name,
                ':display_name' => ($displayName !== '' ? $displayName : $name),
                ':icon_url' => ($iconUrl !== '' ? $iconUrl : null),
            ]);
            echo json_encode(['success' => true, 'message' => 'Canal atualizado com sucesso'], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
            exit;
        }

        if ($action === 'delete_channel') {
            $cid = isset($_POST['channel_id']) ? trim((string)$_POST['channel_id']) : '';
            if ($cid === '') throw new Exception('Canal inválido');
            $pdo->beginTransaction();
            $stmt1 = $pdo->prepare('DELETE FROM epg_data WHERE channel_id = :cid');
            $stmt1->execute([':cid' => $cid]);
            $stmt2 = $pdo->prepare('DELETE FROM epg_channels WHERE id = :cid');
            $stmt2->execute([':cid' => $cid]);
            $pdo->commit();
            echo json_encode(['success' => true, 'message' => 'Canal excluído com sucesso'], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
            exit;
        }

        if ($action === 'delete_all_channels') {
            $ids = [];
            if (isset($_POST['ids'])) {
                $decoded = json_decode((string)$_POST['ids'], true);
                if (is_array($decoded)) {
                    foreach ($decoded as $v) {
                        $v = trim((string)$v);
                        if ($v !== '') $ids[] = $v;
                    }
                }
            }

            $pdo->beginTransaction();
            if ($ids) {
                $in = implode(',', array_fill(0, count($ids), '?'));
                $stmtD = $pdo->prepare("DELETE FROM epg_data WHERE channel_id IN ($in)");
                $stmtD->execute($ids);
                $stmtC = $pdo->prepare("DELETE FROM epg_channels WHERE id IN ($in)");
                $stmtC->execute($ids);
            } else {
                $pdo->exec('DELETE FROM epg_data');
                $pdo->exec('DELETE FROM epg_channels');
            }
            $pdo->commit();
            echo json_encode(['success' => true, 'message' => 'Sistema limpo com sucesso'], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
            exit;
        }

        if ($action === 'save_program') {
            $programId = isset($_POST['program_id']) ? (int)$_POST['program_id'] : 0;
            $createNew = isset($_POST['create_new_channel']) && (string)$_POST['create_new_channel'] !== '';
            $channelId = $createNew ? trim((string)($_POST['new_channel_id'] ?? '')) : trim((string)($_POST['channel_id'] ?? ''));
            $channelName = $createNew ? trim((string)($_POST['new_channel_name'] ?? '')) : '';
            $channelDisplay = $createNew ? trim((string)($_POST['new_channel_display_name'] ?? '')) : '';
            $channelIcon = $createNew ? trim((string)($_POST['new_channel_icon'] ?? '')) : '';
            if ($channelId === '') throw new Exception('Selecione um canal');

            $title = trim((string)($_POST['title'] ?? ''));
            if ($title === '') throw new Exception('Título obrigatório');

            $description = trim((string)($_POST['description'] ?? ''));
            $subtitle = trim((string)($_POST['subtitle'] ?? ''));
            if ($description === '' && $subtitle !== '') $description = $subtitle;

            $start = epg_parse_date_time_local((string)($_POST['start_date'] ?? ''), (string)($_POST['start_time'] ?? ''));
            $end = epg_parse_date_time_local((string)($_POST['end_date'] ?? ''), (string)($_POST['end_time'] ?? ''));
            if ($start === null || $end === null) throw new Exception('Data/hora inválida');
            if (strtotime($end) <= strtotime($start)) throw new Exception('Fim precisa ser maior que início');

            $recType = isset($_POST['recurrence_type']) ? (string)$_POST['recurrence_type'] : 'single';
            $recDays = [];
            if ($recType === 'multiple_days') {
                $decodedDays = json_decode((string)($_POST['recurring_days'] ?? '[]'), true);
                if (is_array($decodedDays)) {
                    foreach ($decodedDays as $d) {
                        $d = trim((string)$d);
                        if (preg_match('/^\d{4}-\d{2}-\d{2}$/', $d)) $recDays[] = $d;
                    }
                }
                if (!$recDays) throw new Exception('Selecione pelo menos um dia');
            }

            $pdo->beginTransaction();

            if ($createNew) {
                if ($channelName === '') $channelName = $channelId;
                $stmt = $pdo->prepare(
                    'INSERT INTO epg_channels (id, name, display_name, icon_url) VALUES (:id, :name, :display_name, :icon_url) '
                    . 'ON DUPLICATE KEY UPDATE name = VALUES(name), display_name = VALUES(display_name), icon_url = VALUES(icon_url)'
                );
                $stmt->execute([
                    ':id' => $channelId,
                    ':name' => $channelName,
                    ':display_name' => ($channelDisplay !== '' ? $channelDisplay : $channelName),
                    ':icon_url' => ($channelIcon !== '' ? $channelIcon : null),
                ]);
            }

            $programIds = [];
            $stmtIns = $pdo->prepare('INSERT INTO epg_data (channel_id, start_time, end_time, title, description) VALUES (:cid, :st, :et, :t, :d)');
            $stmtUpd = $pdo->prepare('UPDATE epg_data SET channel_id = :cid, start_time = :st, end_time = :et, title = :t, description = :d WHERE id = :id');

            if ($recType === 'multiple_days') {
                foreach ($recDays as $day) {
                    $st = epg_parse_date_time_local($day, date('H:i', strtotime($start)));
                    $et = epg_parse_date_time_local($day, date('H:i', strtotime($end)));
                    if ($st === null || $et === null) continue;

                    $stmtIns->execute([
                        ':cid' => $channelId,
                        ':st' => $st,
                        ':et' => $et,
                        ':t' => $title,
                        ':d' => ($description !== '' ? $description : null),
                    ]);
                    $programIds[] = (string)$pdo->lastInsertId();
                }
                $pdo->commit();
                echo json_encode(['success' => true, 'message' => 'Programas criados com sucesso', 'is_multiple_days' => true, 'program_ids' => $programIds], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
                exit;
            }

            if ($programId > 0) {
                $stmtUpd->execute([
                    ':id' => $programId,
                    ':cid' => $channelId,
                    ':st' => $start,
                    ':et' => $end,
                    ':t' => $title,
                    ':d' => ($description !== '' ? $description : null),
                ]);
                $pdo->commit();
                echo json_encode(['success' => true, 'message' => 'Programa atualizado com sucesso'], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
                exit;
            }

            $stmtIns->execute([
                ':cid' => $channelId,
                ':st' => $start,
                ':et' => $end,
                ':t' => $title,
                ':d' => ($description !== '' ? $description : null),
            ]);
            $newId = (string)$pdo->lastInsertId();
            $pdo->commit();

            echo json_encode(['success' => true, 'message' => 'Programa criado com sucesso', 'program_id' => $newId], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
            exit;
        }

        if ($action === 'delete_program') {
            $id = isset($_POST['id']) ? (int)$_POST['id'] : 0;
            if ($id <= 0) throw new Exception('ID inválido');
            $stmt = $pdo->prepare('DELETE FROM epg_data WHERE id = :id');
            $stmt->execute([':id' => $id]);
            echo json_encode(['success' => true, 'message' => 'Programa excluído com sucesso'], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
            exit;
        }

        if ($action === 'bulk_delete') {
            $ids = [];
            if (isset($_POST['ids'])) {
                $decoded = json_decode((string)$_POST['ids'], true);
                if (is_array($decoded)) {
                    foreach ($decoded as $v) {
                        $iv = (int)$v;
                        if ($iv > 0) $ids[] = $iv;
                    }
                }
            }
            if (!$ids) throw new Exception('Nenhum ID informado');
            $in = implode(',', array_fill(0, count($ids), '?'));
            $stmt = $pdo->prepare("DELETE FROM epg_data WHERE id IN ($in)");
            $stmt->execute($ids);
            echo json_encode(['success' => true, 'message' => 'Programas excluídos com sucesso'], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
            exit;
        }

        if ($action === 'delete_programs') {
            $mode = isset($_POST['mode']) ? (string)$_POST['mode'] : '';
            $cid = isset($_POST['channel_id']) ? trim((string)$_POST['channel_id']) : '';
            $date = isset($_POST['date']) ? trim((string)$_POST['date']) : '';

            $where = [];
            $params = [];
            if ($cid !== '') {
                $where[] = 'channel_id = :cid';
                $params[':cid'] = $cid;
            }

            $today = date('Y-m-d');
            if ($mode === 'past') {
                $where[] = 'DATE(start_time) < :d';
                $params[':d'] = $today;
            } elseif ($mode === 'today') {
                $where[] = 'DATE(start_time) = :d';
                $params[':d'] = $today;
            } elseif ($mode === 'tomorrow') {
                $where[] = 'DATE(start_time) = :d';
                $params[':d'] = date('Y-m-d', strtotime('+1 day'));
            } elseif ($mode === 'specific') {
                if ($date === '') throw new Exception('Selecione uma data');
                $where[] = 'DATE(start_time) = :d';
                $params[':d'] = $date;
            } elseif ($mode === 'all') {
            } else {
                throw new Exception('Modo inválido');
            }

            $whereSql = $where ? ('WHERE ' . implode(' AND ', $where)) : '';
            $stmt = $pdo->prepare("DELETE FROM epg_data $whereSql");
            $stmt->execute($params);
            echo json_encode(['success' => true, 'message' => 'Programação removida com sucesso'], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
            exit;
        }

        echo json_encode(['success' => false, 'message' => 'Ação inválida'], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
        exit;
    } catch (Throwable $e) {
        http_response_code(500);
        echo json_encode(['success' => false, 'message' => $e->getMessage()], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
        exit;
    }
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

        [data-theme="dark"] .glass {
          background: rgba(255, 255, 255, 0.06);
          border: 1px solid rgba(148, 163, 184, 0.18);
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
        [data-theme="dark"] [class*="bg-slate-100/"] {
          background-color: rgba(255, 255, 255, 0.06) !important;
        }

        [data-theme="dark"] main.container-fluid,
        [data-theme="dark"] #main-content-wrapper {
          background-color: var(--futuristic-bg) !important;
        }

        [data-theme="dark"] footer {
          background-color: var(--futuristic-bg) !important;
          border-top-color: rgba(148, 163, 184, 0.18) !important;
          color: rgba(148, 163, 184, 0.95) !important;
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
        [data-theme="dark"] .text-slate-700,
        [data-theme="dark"] .text-slate-600,
        [data-theme="dark"] .text-slate-500,
        [data-theme="dark"] .text-slate-400 {
          color: rgba(148, 163, 184, 0.95) !important;
        }

        [data-theme="dark"] h1.text-slate-800 {
          color: rgba(226, 232, 240, 0.98) !important;
        }

        [data-theme="dark"] #currentDateTime {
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

        [data-theme="dark"] .divide-gray-200 > :not([hidden]) ~ :not([hidden]),
        [data-theme="dark"] .divide-slate-200 > :not([hidden]) ~ :not([hidden]),
        [data-theme="dark"] .divide-gray-100 > :not([hidden]) ~ :not([hidden]) {
          border-color: rgba(148, 163, 184, 0.18) !important;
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

        .tab-button { transition: all 0.2s ease; }
        .tab-button.active { background-color: var(--primary); color: white; }

        .day-selector { transition: all 0.2s ease; }
        .day-selector.selected { background-color: var(--primary); color: white; transform: scale(1.05); }

        .channel-option {
          border-left: 3px solid transparent;
          transition: all 0.2s ease;
        }
        .channel-option.selected {
          border-left-color: var(--primary);
          background-color: #eef2ff;
        }

        [data-theme="dark"] .channel-option.selected {
          background-color: rgba(99, 102, 241, 0.14) !important;
        }

        .modal-overlay {
          background-color: rgba(0, 0, 0, 0.7);
          backdrop-filter: blur(4px);
        }

        .fade-in {
          animation: fadeIn 0.3s ease-out;
        }

        @keyframes fadeIn {
          from { opacity: 0; transform: translateY(10px); }
          to { opacity: 1; transform: translateY(0); }
        }

        .calendar-day-today {
          background-color: #eff6ff !important;
          border-color: #3b82f6 !important;
          color: #1d4ed8 !important;
          font-weight: 600;
        }

        [data-theme="dark"] .calendar-day-today {
          background-color: rgba(59, 130, 246, 0.14) !important;
          border-color: rgba(59, 130, 246, 0.5) !important;
          color: rgba(147, 197, 253, 0.95) !important;
        }

        .custom-scrollbar::-webkit-scrollbar { width: 6px; }
        .custom-scrollbar::-webkit-scrollbar-track { background: transparent; }
        .custom-scrollbar::-webkit-scrollbar-thumb { background: #cbd5e1; border-radius: 10px; }
        .custom-scrollbar::-webkit-scrollbar-thumb:hover { background: #94a3b8; }
      </style>

      <div class="container mx-auto px-4 py-6">
        <!-- Header -->
        <header class="mb-8 p-6 rounded-2xl glass shadow-sm border border-white/50 relative overflow-hidden">
          <div class="absolute top-0 right-0 -mt-8 -mr-8 w-32 h-32 bg-indigo-500/10 rounded-full blur-3xl"></div>
          <div class="absolute bottom-0 left-0 -mb-8 -ml-8 w-32 h-32 bg-purple-500/10 rounded-full blur-3xl"></div>
          <div class="flex flex-col md:flex-row md:items-center justify-between gap-4 relative z-10">
            <div class="flex items-center space-x-4">
              <div class="p-3 bg-gradient-to-br from-indigo-600 to-purple-600 rounded-xl shadow-lg shadow-indigo-200">
                <i class="fas fa-clapperboard text-white text-xl"></i>
              </div>
              <div>
                <h1 class="text-2xl font-bold text-slate-800 tracking-tight">Gerenciador de Programação EPG</h1>
                <p class="text-slate-500 text-sm font-medium">Crie, edite e gerencie programas e canais</p>
              </div>
            </div>
            <div class="flex items-center space-x-3">
              <div class="flex items-center bg-slate-100/50 px-4 py-2 rounded-full border border-slate-200 shadow-inner">
                <i class="far fa-clock text-slate-400 mr-2"></i>
                <span class="text-xs font-bold text-slate-600" id="currentDateTime">--/--/-- --:--:--</span>
              </div>
              <button onclick="location.reload()"
                class="p-2.5 bg-white text-slate-600 rounded-xl border border-slate-200 hover:bg-slate-50 transition-all shadow-sm">
                <i class="fas fa-sync-alt"></i>
              </button>
            </div>
          </div>
        </header>

        <!-- Cartões de Estatísticas -->
        <div class="grid grid-cols-2 lg:grid-cols-4 gap-6 mb-6" id="statsCards">
          <div class="text-center py-8 text-gray-400 col-span-full">
            <div class="loading-spinner mx-auto mb-2"></div>
            <p class="text-gray-300">Carregando estatísticas...</p>
          </div>
        </div>

        <!-- Layout Dividido -->
        <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">

          <!-- Coluna Esquerda: Lista de Canais -->
          <div class="lg:col-span-1 space-y-4">
            <div class="bg-white rounded-xl shadow-lg p-4">
              <h3 class="font-bold text-gray-700 mb-3 flex items-center justify-between">
                <span><i class="fas fa-broadcast-tower mr-2 text-indigo-600"></i> Canais</span>
                <div class="flex items-center gap-2">
                  <button onclick="confirmDeleteAllChannels()"
                    class="text-xs bg-red-50 text-red-600 px-2 py-1 rounded hover:bg-red-100 transition border border-red-200"
                    title="Apagar TODOS os canais e programação">
                    <i class="fas fa-trash-alt"></i>
                  </button>
                  <span id="sidebarChannelCount" class="text-xs bg-gray-100 text-gray-600 px-2 py-1 rounded-full">0</span>
                </div>
              </h3>
              <div class="relative mb-3 flex gap-2">
                <div class="relative flex-1">
                  <i class="fas fa-search absolute left-3 top-3 text-gray-400 text-sm"></i>
                  <input type="text" id="sidebarChannelSearch" placeholder="Filtrar nome/ID..."
                    class="w-full pl-9 pr-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-indigo-500 focus:border-indigo-500 text-sm transition-shadow">
                </div>
                <select id="sidebarProgramFilter"
                  class="px-2 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-indigo-500 text-sm bg-white cursor-pointer"
                  title="Filtrar por programação">
                  <option value="all">Todos</option>
                  <option value="with">Com Progr.</option>
                  <option value="without">Sem Progr.</option>
                </select>
              </div>
              <div id="sidebarChannelList" class="space-y-1 max-h-[410px] overflow-y-auto pr-1 customize-scrollbar">
                <div class="text-center py-8 text-gray-400 text-sm">
                  <div class="loading-spinner mx-auto mb-2 w-6 h-6 border-2"></div>
                  Carregando...
                </div>
              </div>
            </div>

            <!-- Ações Rápidas -->
            <div class="bg-white rounded-xl shadow-lg p-4">
              <button id="newChannelBtn"
                class="w-full py-2.5 bg-gradient-to-r from-blue-500 to-cyan-600 text-white rounded-lg font-medium hover:from-blue-600 hover:to-cyan-700 transition flex items-center justify-center shadow-md mb-3 text-sm group">
                <i class="fas fa-plus-circle mr-2 group-hover:scale-110 transition-transform"></i> Novo Canal
              </button>
              <button onclick="openGlobalToolsModal()"
                class="w-full py-2.5 bg-white border border-gray-300 text-gray-700 rounded-lg font-medium hover:bg-gray-50 transition flex items-center justify-center shadow-sm text-sm">
                <i class="fas fa-tools mr-2 text-gray-500"></i> Ferramentas
              </button>
            </div>
          </div>

          <!-- Coluna Direita: Gerenciamento de Programação -->
          <div class="lg:col-span-2 space-y-4">

            <!-- Cabeçalho do Canal Selecionado -->
            <div id="selectedChannelHeader"
              class="bg-white rounded-xl shadow-lg p-2 border-l-4 border-indigo-500 relative overflow-hidden hidden animate-fade-in">
              <div class="absolute right-0 top-0 opacity-5">
                <i class="fas fa-broadcast-tower text-9xl"></i>
              </div>
              <div class="relative z-10">
                <div class="flex justify-between items-start mb-4">
                  <div class="flex items-center">
                    <div id="selectedChannelIcon"
                      class="w-12 h-12 rounded-lg bg-gray-100 flex items-center justify-center mr-4 shadow-sm border border-gray-200">
                      <i class="fas fa-tv text-gray-400"></i>
                    </div>
                    <div>
                      <h2 class="text-2xl font-bold text-gray-800 leading-tight" id="selectedChannelName">Nome do Canal</h2>
                      <div class="flex items-center text-sm text-gray-500 mt-1">
                        <span class="bg-gray-100 px-2 py-0.5 rounded text-xs font-mono select-all" id="selectedChannelId">ID</span>
                      </div>
                    </div>
                  </div>
                  <div id="headerChannelActions" class="flex space-x-2 bg-white/80 backdrop-blur-sm p-1 rounded-lg"></div>
                </div>
                <div class="border-t border-gray-100 pt-3">
                  <h4 class="text-xs font-semibold text-gray-500 uppercase tracking-wider mb-2 flex items-center">
                    <i class="fas fa-calendar-alt mr-1"></i> Dias com Programação
                  </h4>
                  <div class="flex flex-wrap gap-2" id="availableDaysContainer">
                    <span class="text-sm text-gray-400 italic">Nenhum dia com programação encontrado.</span>
                  </div>
                </div>
              </div>
            </div>

            <!-- Barra de Ferramentas / Filtros -->
            <div class="bg-white rounded-xl shadow-lg p-3 flex flex-col md:flex-row justify-between items-center gap-4 border-b border-gray-100">
              <div class="flex items-center space-x-3 w-full md:w-auto">
                <button id="newProgramBtn" disabled
                  class="px-4 py-2 bg-gradient-to-r from-green-500 to-emerald-600 text-white rounded-lg font-medium hover:from-green-600 hover:to-emerald-700 transition flex items-center shadow-md text-sm disabled:opacity-50 disabled:cursor-not-allowed">
                  <i class="fas fa-plus mr-2"></i> Criar Programação
                </button>
                <button id="bulkDeleteBtn"
                  class="px-4 py-2 bg-red-50 text-red-600 border border-red-200 rounded-lg font-medium hover:bg-red-100 transition flex items-center shadow-sm hidden text-sm">
                  <i class="fas fa-trash-alt mr-2"></i> Excluir
                </button>
              </div>
              <div class="flex items-center space-x-2 w-full md:w-auto justify-end">
                <div class="relative flex-grow md:flex-grow-0">
                  <div class="absolute inset-y-0 left-0 pl-3 flex items-center pointer-events-none">
                    <i class="fas fa-calendar text-gray-400 text-xs"></i>
                  </div>
                  <input type="date" id="filterDate"
                    class="pl-8 pr-3 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-indigo-500 text-sm w-full md:w-auto">
                </div>
                <div class="relative flex-grow md:flex-grow-0">
                  <div class="absolute inset-y-0 left-0 pl-3 flex items-center pointer-events-none">
                    <i class="fas fa-search text-gray-400 text-xs"></i>
                  </div>
                  <input type="text" id="filterSearch" placeholder="Buscar no canal..."
                    class="pl-8 pr-3 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-indigo-500 text-sm w-full md:w-48">
                </div>
                <button id="refreshBtn"
                  class="p-2 text-gray-500 hover:text-indigo-600 hover:bg-indigo-50 rounded-lg transition"
                  title="Atualizar">
                  <i class="fas fa-sync-alt"></i>
                </button>
              </div>
            </div>

            <!-- Tabela de Programas -->
            <div class="bg-white rounded-xl shadow-lg overflow-hidden border border-gray-100 min-h-[400px] flex flex-col">
              <div class="overflow-x-auto max-h-[410px] flex-grow">
                <table id="programsTable" class="min-w-full divide-y divide-gray-200">
                  <thead class="bg-gray-50/80 backdrop-blur">
                    <tr>
                      <th class="px-4 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider w-8">
                        <input type="checkbox" id="selectAllCheckbox"
                          class="h-4 w-4 text-indigo-600 focus:ring-indigo-500 rounded border-gray-300">
                      </th>
                      <th class="px-4 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider w-28">Ações</th>
                      <th class="px-4 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Programa</th>
                      <th class="px-4 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider w-32">Horário</th>
                      <th class="px-4 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider w-24">Duração</th>
                      <th class="px-4 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider w-32">Categoria</th>
                    </tr>
                  </thead>
                  <tbody id="programsList" class="bg-white divide-y divide-gray-200">
                    <tr id="initialEmptyState">
                      <td colspan="6" class="px-6 py-20 text-center text-gray-500">
                        <div class="flex flex-col items-center justify-center">
                          <div class="bg-indigo-50 rounded-full p-6 mb-4">
                            <i class="fas fa-arrow-left text-3xl text-indigo-400 animate-pulse"></i>
                          </div>
                          <h3 class="text-lg font-medium text-gray-900 mb-1">Selecione um canal</h3>
                          <p class="text-gray-500 max-w-sm mx-auto">Escolha um canal na lista à esquerda para visualizar e gerenciar sua programação.</p>
                        </div>
                      </td>
                    </tr>
                  </tbody>
                </table>
              </div>
              <div id="paginationContainer" class="px-6 py-4 border-t border-gray-200 bg-gray-50/50"></div>
            </div>

          </div>
        </div>
      </div>

      <!-- Modal de Programa -->
      <div id="programModal" class="fixed inset-0 z-50 hidden overflow-y-auto">
        <div class="flex items-center justify-center min-h-screen p-4">
          <div class="fixed inset-0 bg-black bg-opacity-50 modal-overlay" onclick="closeProgramModal()"></div>
          <div class="relative bg-white rounded-xl shadow-2xl w-full max-w-5xl max-h-[90vh] overflow-y-auto fade-in">
            <div class="sticky top-0 z-10 bg-gradient-to-r from-blue-600 to-purple-600 dark:from-gray-800 dark:to-gray-800 px-8 py-5 rounded-t-xl">
              <div class="flex items-center justify-between mb-4">
                <h3 id="modalTitle" class="text-2xl font-bold text-white">Novo Programa</h3>
                <button type="button" class="text-white hover:text-gray-200 focus:outline-none text-2xl" onclick="closeProgramModal()">
                  <i class="fas fa-times"></i>
                </button>
              </div>
              <div class="flex grid grid-cols-2 lg:grid-cols-4 space-x-2 space-y-2" id="modalTabs">
                <button class="tab-button flex-1 py-2 px-4 rounded-t-lg text-sm font-medium bg-white text-indigo-700"
                  data-tab="basic" onclick="switchTab('basic')">
                  <i class="fas fa-info-circle mr-2"></i>Informações Básicas
                </button>
                <button class="tab-button flex-1 py-2 px-4 rounded-t-lg text-sm font-medium bg-indigo-500/20 text-white hover:bg-indigo-500/30"
                  data-tab="channel" onclick="switchTab('channel')">
                  <i class="fas fa-tv mr-2"></i>Canal
                </button>
                <button class="tab-button flex-1 py-2 px-4 rounded-t-lg text-sm font-medium bg-indigo-500/20 text-white hover:bg-indigo-500/30"
                  data-tab="schedule" onclick="switchTab('schedule')">
                  <i class="fas fa-calendar-alt mr-2"></i>Programação
                </button>
                <button class="tab-button flex-1 py-2 px-4 rounded-t-lg text-sm font-medium bg-indigo-500/20 text-white hover:bg-indigo-500/30"
                  data-tab="multiple" onclick="switchTab('multiple')">
                  <i class="fas fa-copy mr-2"></i>Múltiplos Dias
                </button>
              </div>
            </div>

            <div class="p-8">
              <form id="programForm">
                <input type="hidden" id="programId" name="id">
                <input type="hidden" id="recurrenceType" name="recurrence_type" value="single">
                <input type="hidden" id="recurringDays" name="recurring_days" value="[]">

                <!-- Tab: Informações Básicas -->
                <div id="tab-basic" class="tab-content space-y-6">
                  <div>
                    <label class="block text-sm font-medium text-gray-700 mb-2">
                      <i class="fas fa-heading mr-2 text-indigo-600"></i>Título do Programa *
                    </label>
                    <input type="text" id="title" name="title" required
                      class="w-full px-4 py-3 border border-gray-300 rounded-lg focus:ring-2 focus:ring-indigo-500 focus:border-indigo-500 text-lg"
                      placeholder="Digite o título do programa">
                    <p class="text-xs text-gray-500 mt-1">Título principal que aparecerá no EPG</p>
                  </div>
                  <div>
                    <label class="block text-sm font-medium text-gray-700 mb-2">
                      <i class="fas fa-heading mr-2 text-gray-600"></i>Subtítulo
                    </label>
                    <input type="text" id="subtitle" name="subtitle"
                      class="w-full px-4 py-3 border border-gray-300 rounded-lg focus:ring-2 focus:ring-indigo-500 focus:border-indigo-500"
                      placeholder="Subtítulo (opcional)">
                  </div>
                  <div>
                    <label class="block text-sm font-medium text-gray-700 mb-2">
                      <i class="fas fa-tag mr-2 text-purple-600"></i>Categoria
                    </label>
                    <select id="category" name="category"
                      class="w-full px-4 py-3 border border-gray-300 rounded-lg focus:ring-2 focus:ring-indigo-500 focus:border-indigo-500">
                      <option value="">Selecione uma categoria</option>
                      <option value="Filme">🎬 Filme</option>
                      <option value="Série">📺 Série</option>
                      <option value="Jornalismo">📰 Jornalismo</option>
                      <option value="Esportes">⚽ Esportes</option>
                      <option value="Infantil">🧸 Infantil</option>
                      <option value="Documentário">📚 Documentário</option>
                      <option value="Show">🎤 Show</option>
                      <option value="Novela">💃 Novela</option>
                      <option value="Reality">🎭 Reality</option>
                      <option value="Notícias">📢 Notícias</option>
                    </select>
                  </div>
                  <div>
                    <label class="block text-sm font-medium text-gray-700 mb-2">
                      <i class="fas fa-list-ol mr-2 text-blue-600"></i>Número do Episódio
                    </label>
                    <input type="text" id="episodeNum" name="episode_num"
                      class="w-full px-4 py-3 border border-gray-300 rounded-lg focus:ring-2 focus:ring-indigo-500 focus:border-indigo-500"
                      placeholder="Ex: S01E01, Temporada 1 Episódio 1">
                  </div>
                  <div>
                    <label class="block text-sm font-medium text-gray-700 mb-2">
                      <i class="fas fa-align-left mr-2 text-green-600"></i>Descrição
                    </label>
                    <textarea id="description" name="description" rows="4"
                      class="w-full px-4 py-3 border border-gray-300 rounded-lg focus:ring-2 focus:ring-indigo-500 focus:border-indigo-500"
                      placeholder="Descrição detalhada do programa..."></textarea>
                  </div>
                </div>

                <!-- Tab: Canal -->
                <div id="tab-channel" class="tab-content space-y-6 hidden">
                  <div class="mb-6">
                    <div class="flex items-center mb-4">
                      <div class="flex-1">
                        <h4 class="text-lg font-medium text-gray-800">Selecione como associar o canal</h4>
                        <p class="text-sm text-gray-600">Escolha um canal existente ou crie um novo</p>
                      </div>
                      <div class="flex space-x-3">
                        <button type="button" onclick="showChannelSection('existing')"
                          class="px-4 py-2 bg-indigo-100 text-indigo-700 rounded-lg font-medium hover:bg-indigo-200 transition">
                          <i class="fas fa-search mr-2"></i>Canal Existente
                        </button>
                        <button type="button" onclick="showChannelSection('new')"
                          class="px-4 py-2 bg-green-100 text-green-700 rounded-lg font-medium hover:bg-green-200 transition">
                          <i class="fas fa-plus mr-2"></i>Novo Canal
                        </button>
                      </div>
                    </div>
                  </div>

                  <!-- Seção: Canal Existente -->
                  <div id="channel-existing-section">
                    <div class="mb-4">
                      <label class="block text-sm font-medium text-gray-700 mb-2">
                        <i class="fas fa-filter mr-2"></i>Buscar Canal
                      </label>
                      <div class="flex gap-2">
                        <input type="text" id="channelSearch" placeholder="Digite para buscar..."
                          class="flex-1 px-4 py-2.5 border border-gray-300 rounded-lg focus:ring-2 focus:ring-indigo-500 focus:border-indigo-500"
                          onkeyup="searchChannels(this.value)">
                        <button type="button" onclick="searchChannels()"
                          class="px-4 py-2.5 bg-indigo-500 text-white rounded-lg hover:bg-indigo-600">
                          <i class="fas fa-search"></i>
                        </button>
                      </div>
                    </div>
                    <div class="max-h-64 overflow-y-auto border border-gray-200 rounded-lg" id="channelList">
                      <div class="text-center py-8 text-gray-400">
                        <div class="loading-spinner mx-auto mb-2"></div>
                        <p class="text-gray-500">Carregando canais...</p>
                      </div>
                    </div>
                    <input type="hidden" id="channelId" name="channel_id">
                  </div>

                  <!-- Seção: Novo Canal -->
                  <div id="channel-new-section" class="space-y-4 hidden">
                    <div class="bg-blue-50 border border-blue-200 rounded-lg p-4 mb-4">
                      <div class="flex items-center">
                        <i class="fas fa-info-circle text-blue-500 text-xl mr-3"></i>
                        <div>
                          <h5 class="font-medium text-blue-800">Criando novo canal EPG</h5>
                          <p class="text-sm text-blue-600">O canal será criado antes do programa</p>
                        </div>
                      </div>
                    </div>
                    <input type="hidden" name="create_new_channel" value="1">
                    <div>
                      <label class="block text-sm font-medium text-gray-700 mb-2">
                        <i class="fas fa-id-card mr-2"></i>ID do Canal *
                        <span id="channelIdStatus" class="ml-2 text-xs"></span>
                      </label>
                      <div class="flex gap-2">
                        <input type="text" id="newChannelId" name="new_channel_id" required
                          class="flex-1 px-4 py-3 border border-gray-300 rounded-lg focus:ring-2 focus:ring-indigo-500 focus:border-indigo-500"
                          placeholder="Ex: globo.br, sportv.hd" onblur="checkChannelId(this.value)">
                        <button type="button" onclick="checkChannelId()"
                          class="px-4 py-3 bg-blue-500 text-white rounded-lg hover:bg-blue-600">
                          <i class="fas fa-check"></i>
                        </button>
                      </div>
                      <p class="text-xs text-gray-500 mt-1">ID único para o canal (sem espaços, usar . ou _)</p>
                    </div>
                    <div>
                      <label class="block text-sm font-medium text-gray-700 mb-2">
                        <i class="fas fa-font mr-2"></i>Nome do Canal *
                      </label>
                      <input type="text" id="newChannelName" name="new_channel_name" required
                        class="w-full px-4 py-3 border border-gray-300 rounded-lg focus:ring-2 focus:ring-indigo-500 focus:border-indigo-500"
                        placeholder="Ex: Globo, SportTV">
                    </div>
                    <div>
                      <label class="block text-sm font-medium text-gray-700 mb-2">
                        <i class="fas fa-eye mr-2"></i>Nome para Exibição
                      </label>
                      <input type="text" id="newChannelDisplayName" name="new_channel_display_name"
                        class="w-full px-4 py-3 border border-gray-300 rounded-lg focus:ring-2 focus:ring-indigo-500 focus:border-indigo-500"
                        placeholder="Ex: Rede Globo">
                    </div>
                    <div>
                      <label class="block text-sm font-medium text-gray-700 mb-2">
                        <i class="fas fa-image mr-2"></i>URL do Ícone
                      </label>
                      <input type="url" id="newChannelIcon" name="new_channel_icon"
                        class="w-full px-4 py-3 border border-gray-300 rounded-lg focus:ring-2 focus:ring-indigo-500 focus:border-indigo-500"
                        placeholder="https://exemplo.com/logo.png">
                    </div>
                  </div>
                </div>

                <!-- Tab: Programação -->
                <div id="tab-schedule" class="tab-content space-y-6 hidden">
                  <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                    <div class="bg-gradient-to-br from-blue-50 to-blue-100 p-5 rounded-xl border border-blue-200">
                      <h4 class="font-medium text-blue-800 mb-4 flex items-center">
                        <i class="fas fa-play-circle text-xl mr-3"></i>Início do Programa
                      </h4>
                      <div class="space-y-4">
                        <div>
                          <label class="block text-xs font-medium text-gray-600 mb-1">Data *</label>
                          <input type="date" id="startDate" name="start_date" required
                            class="w-full px-4 py-2.5 border border-blue-300 rounded-lg focus:ring-2 focus:ring-blue-500 focus:border-blue-500 bg-white">
                        </div>
                        <div>
                          <label class="block text-xs font-medium text-gray-600 mb-1">Hora *</label>
                          <input type="time" id="startTime" name="start_time" required
                            class="w-full px-4 py-2.5 border border-blue-300 rounded-lg focus:ring-2 focus:ring-blue-500 focus:border-blue-500 bg-white">
                        </div>
                      </div>
                    </div>
                    <div class="bg-gradient-to-br from-red-50 to-red-100 p-5 rounded-xl border border-red-200">
                      <h4 class="font-medium text-red-800 mb-4 flex items-center">
                        <i class="fas fa-stop-circle text-xl mr-3"></i>Término do Programa
                      </h4>
                      <div class="space-y-4">
                        <div>
                          <label class="block text-xs font-medium text-gray-600 mb-1">Data *</label>
                          <input type="date" id="endDate" name="end_date" required
                            class="w-full px-4 py-2.5 border border-red-300 rounded-lg focus:ring-2 focus:ring-red-500 focus:border-red-500 bg-white">
                        </div>
                        <div>
                          <label class="block text-xs font-medium text-gray-600 mb-1">Hora *</label>
                          <input type="time" id="endTime" name="end_time" required
                            class="w-full px-4 py-2.5 border border-red-300 rounded-lg focus:ring-2 focus:ring-red-500 focus:border-red-500 bg-white">
                        </div>
                      </div>
                    </div>
                  </div>
                  <div id="previewSection" class="bg-gradient-to-r from-gray-50 to-gray-100 p-5 rounded-xl border border-gray-300">
                    <h4 class="font-medium text-gray-800 mb-3 flex items-center">
                      <i class="fas fa-eye text-xl mr-3"></i>Pré-visualização
                    </h4>
                    <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
                      <div class="text-center p-4 bg-white rounded-lg border">
                        <div class="text-xs text-gray-500 mb-1">Início</div>
                        <div class="text-lg font-bold text-blue-600" id="previewTime">--:--</div>
                      </div>
                      <div class="text-center p-4 bg-white rounded-lg border">
                        <div class="text-xs text-gray-500 mb-1">Término</div>
                        <div class="text-lg font-bold text-red-600" id="previewEndTime">--:--</div>
                      </div>
                      <div class="text-center p-4 bg-white rounded-lg border">
                        <div class="text-xs text-gray-500 mb-1">Duração</div>
                        <div class="text-lg font-bold text-green-600" id="previewDuration">--</div>
                      </div>
                    </div>
                  </div>
                </div>

                <!-- Tab: Múltiplos Dias -->
                <div id="tab-multiple" class="tab-content space-y-6 hidden">
                  <div class="mb-6">
                    <div class="flex items-center justify-between mb-4">
                      <div>
                        <h4 class="text-lg font-medium text-gray-800">Criar Programa em Múltiplos Dias</h4>
                        <p class="text-sm text-gray-600">Crie cópias do mesmo programa em vários dias</p>
                      </div>
                      <div class="flex items-center">
                        <label class="flex items-center cursor-pointer">
                          <input type="radio" name="recurrence_type_form" value="single" checked
                            class="h-5 w-5 text-indigo-600 focus:ring-indigo-500 mr-2"
                            onchange="toggleMultipleDays('single')">
                          <span class="text-sm font-medium text-gray-700">Programa Único</span>
                        </label>
                        <label class="flex items-center cursor-pointer ml-4">
                          <input type="radio" name="recurrence_type_form" value="multiple_days"
                            class="h-5 w-5 text-indigo-600 focus:ring-indigo-500 mr-2"
                            onchange="toggleMultipleDays('multiple_days')">
                          <span class="text-sm font-medium text-gray-700">Múltiplos Dias</span>
                        </label>
                      </div>
                    </div>
                  </div>

                  <div id="multipleDaysOptions" class="space-y-6 hidden">
                    <div>
                      <div class="mb-4">
                        <div class="flex items-center justify-between mb-3">
                          <div>
                            <label class="block text-sm font-medium text-gray-700 mb-1">
                              <i class="fas fa-calendar-week mr-2"></i>Selecione os Dias
                            </label>
                          </div>
                          <div class="flex items-center space-x-2">
                            <button type="button" onclick="changeCalendarMonth(-1)"
                              class="p-2 bg-gray-100 text-gray-700 rounded-lg hover:bg-gray-200 transition">
                              <i class="fas fa-chevron-left"></i>
                            </button>
                            <span id="currentMonthYear" class="text-sm font-medium text-gray-700 min-w-[120px] text-center">Carregando...</span>
                            <button type="button" onclick="changeCalendarMonth(1)"
                              class="p-2 bg-gray-100 text-gray-700 rounded-lg hover:bg-gray-200 transition">
                              <i class="fas fa-chevron-right"></i>
                            </button>
                          </div>
                        </div>
                        <div class="grid grid-cols-7 gap-1 mb-2">
                          <div class='text-center text-xs font-medium text-gray-500 py-1'>Dom</div>
                          <div class='text-center text-xs font-medium text-gray-500 py-1'>Seg</div>
                          <div class='text-center text-xs font-medium text-gray-500 py-1'>Ter</div>
                          <div class='text-center text-xs font-medium text-gray-500 py-1'>Qua</div>
                          <div class='text-center text-xs font-medium text-gray-500 py-1'>Qui</div>
                          <div class='text-center text-xs font-medium text-gray-500 py-1'>Sex</div>
                          <div class='text-center text-xs font-medium text-gray-500 py-1'>Sáb</div>
                        </div>
                        <div id="dayCalendar" class="grid grid-cols-7 gap-1"></div>
                      </div>
                      <div id="selectedDaysPreview" class="bg-gradient-to-r from-indigo-50 to-purple-50 p-4 rounded-lg border border-indigo-200">
                        <div class="flex items-center mb-2">
                          <i class="fas fa-calendar-check text-indigo-600 mr-2"></i>
                          <h5 class="font-medium text-indigo-800">Dias Selecionados</h5>
                        </div>
                        <div id="selectedDaysList" class="text-sm text-gray-600">Nenhum dia selecionado</div>
                        <div id="totalSelectedDays" class="text-xs text-gray-500 mt-2"></div>
                      </div>
                    </div>
                    <div class="bg-yellow-50 border border-yellow-200 rounded-lg p-4">
                      <div class="flex items-start">
                        <i class="fas fa-info-circle text-yellow-500 text-lg mr-3 mt-0.5"></i>
                        <div>
                          <h5 class="font-medium text-yellow-800">Observação</h5>
                          <p class="text-sm text-yellow-700 mt-1">
                            Serão criados programas independentes para cada dia selecionado, cada um com seu próprio ID único no banco de dados.
                          </p>
                        </div>
                      </div>
                    </div>
                  </div>
                </div>
              </form>
            </div>

            <!-- Rodapé do Modal -->
            <div class="sticky bottom-0 bg-gray-50 px-8 py-5 rounded-b-xl border-t border-gray-200">
              <div class="flex justify-between items-center">
                <div id="formErrors" class="text-red-600 text-sm max-w-md"></div>
                <div class="flex space-x-3">
                  <button type="button" onclick="closeProgramModal()"
                    class="px-6 py-3 bg-gray-200 text-gray-700 rounded-lg font-medium hover:bg-gray-300 transition shadow">
                    <i class="fas fa-times mr-2"></i>Cancelar
                  </button>
                  <button id="saveProgramBtn" type="button" onclick="saveProgram()"
                    class="px-6 py-3 bg-gradient-to-r from-blue-600 to-purple-600 text-white rounded-lg font-medium hover:from-blue-600 hover:to-purple-600 transition shadow-lg flex items-center">
                    <i class="fas fa-save mr-2"></i>
                    <span id="saveBtnText">Salvar Programa</span>
                  </button>
                </div>
              </div>
            </div>
          </div>
        </div>
      </div>

      <!-- Modal de Criação Rápida de Canal -->
      <div id="quickChannelModal" class="fixed inset-0 z-40 hidden overflow-y-auto">
        <div class="flex items-center justify-center min-h-screen p-4">
          <div class="fixed inset-0 bg-black bg-opacity-50" onclick="closeQuickChannelModal()"></div>
          <div class="relative bg-white rounded-xl shadow-2xl w-full max-w-md fade-in">
            <div class="bg-gradient-to-r from-blue-600 to-purple-600 dark:from-gray-800 dark:to-gray-800 px-6 py-4 rounded-t-xl">
              <div class="flex items-center justify-between">
                <h3 class="text-lg font-bold text-white" id="quickChannelModalTitle">Criar Novo Canal</h3>
                <button type="button" class="text-white hover:text-gray-200 focus:outline-none text-xl" onclick="closeQuickChannelModal()">
                  <i class="fas fa-times"></i>
                </button>
              </div>
            </div>
            <div class="p-6">
              <div id="quickChannelForm" class="space-y-4">
                <div id="quickChannelIdContainer">
                  <label class="block text-sm font-medium text-gray-700 mb-1">
                    <i class="fas fa-id-card mr-2 text-indigo-500"></i>ID do Canal *
                  </label>
                  <input type="text" id="quickChannelId"
                    class="w-full px-4 py-3 border border-gray-300 rounded-lg focus:ring-2 focus:ring-indigo-500 focus:border-indigo-500"
                    placeholder="Ex: globo.br">
                </div>
                <div>
                  <label class="block text-sm font-medium text-gray-700 mb-1">
                    <i class="fas fa-font mr-2 text-indigo-500"></i>Nome do Canal *
                  </label>
                  <input type="text" id="quickChannelName"
                    class="w-full px-4 py-3 border border-gray-300 rounded-lg focus:ring-2 focus:ring-indigo-500 focus:border-indigo-500"
                    placeholder="Ex: Rede Globo">
                </div>
                <div>
                  <label class="block text-sm font-medium text-gray-700 mb-1">
                    <i class="fas fa-image mr-2 text-indigo-500"></i>URL do Ícone
                  </label>
                  <input type="text" id="quickChannelIconUrl"
                    class="w-full px-4 py-3 border border-gray-300 rounded-lg focus:ring-2 focus:ring-indigo-500 focus:border-indigo-500"
                    placeholder="https://exemplo.com/logo.png">
                </div>
              </div>
            </div>
            <div class="px-8 py-5 bg-gray-50 rounded-b-xl flex justify-end space-x-3 border-t border-gray-100">
              <button type="button" onclick="closeQuickChannelModal()"
                class="px-6 py-2.5 bg-white border border-gray-300 text-gray-700 rounded-lg font-medium hover:bg-gray-50 transition-all shadow-sm">
                Cancelar
              </button>
              <button type="button" onclick="saveQuickChannel()" id="saveQuickChannelBtn"
                class="px-6 py-2.5 bg-gradient-to-r from-blue-600 to-purple-600 text-white rounded-lg font-medium hover:from-blue-700 hover:to-purple-700 transition-all shadow-md flex items-center group">
                <i class="fas fa-plus mr-2 group-hover:scale-110 transition-transform" id="saveQuickChannelIcon"></i>
                <span id="saveQuickChannelText">Criar Canal</span>
              </button>
            </div>
          </div>
        </div>
      </div>

      <!-- Modal master -->
      <div class="modal fade" id="modal_master" tabindex="-1" aria-labelledby="modal_master" aria-hidden="true">
        <div class="modal-dialog" role="document">
          <div class="modal-content">
            <div class="d-block modal-header" id="modal_master-header">
              <h5 class="float-start modal-title" id="modal_master-titulo"></h5>
              <button type="button" class="fa btn text-white fa-close fs-6 float-end" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <form id="modal_master_form" onsubmit="event.preventDefault();" autocomplete="off">
              <div id="modal_master-body" class="modal-body overflow-auto" style="max-height: 421px;"></div>
              <div id="modal_master-footer" class="modal-footer"></div>
            </form>
          </div>
        </div>
      </div>

      <!-- Modal de Edição de Canal -->
      <div id="editChannelModal" class="fixed inset-0 z-50 hidden overflow-y-auto">
        <div class="flex items-center justify-center min-h-screen p-4">
          <div class="fixed inset-0 bg-black bg-opacity-50 modal-overlay" onclick="closeEditChannelModal()"></div>
          <div class="relative bg-white rounded-xl shadow-2xl w-full max-w-lg fade-in">
            <div class="bg-gradient-to-r from-yellow-500 to-amber-600 px-6 py-4 rounded-t-xl">
              <div class="flex items-center justify-between">
                <h3 class="text-xl font-bold text-white">Editar Canal</h3>
                <button type="button" class="text-white hover:text-gray-200 focus:outline-none" onclick="closeEditChannelModal()">
                  <i class="fas fa-times"></i>
                </button>
              </div>
            </div>
            <div class="p-6">
              <form id="editChannelForm">
                <input type="hidden" id="editChannelId" name="channel_id">
                <div class="mb-4">
                  <label class="block text-sm font-medium text-gray-700 mb-1">ID do Canal</label>
                  <input type="text" id="editChannelIdDisplay" disabled
                    class="w-full px-4 py-2 bg-gray-100 border border-gray-300 rounded-lg text-gray-500 cursor-not-allowed">
                </div>
                <div class="mb-4">
                  <label class="block text-sm font-medium text-gray-700 mb-1">Nome Interno</label>
                  <input type="text" id="editChannelName" name="name" required
                    class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-yellow-500 focus:border-yellow-500">
                </div>
                <div class="mb-4">
                  <label class="block text-sm font-medium text-gray-700 mb-1">Nome de Exibição</label>
                  <input type="text" id="editChannelDisplayName" name="display_name"
                    class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-yellow-500 focus:border-yellow-500">
                </div>
                <div class="mb-6">
                  <label class="block text-sm font-medium text-gray-700 mb-1">URL do Ícone</label>
                  <input type="text" id="editChannelIcon" name="icon_url"
                    class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-yellow-500 focus:border-yellow-500">
                </div>
                <div class="flex justify-end space-x-3">
                  <button type="button" onclick="closeEditChannelModal()"
                    class="px-4 py-2 bg-gray-300 text-gray-700 rounded-lg hover:bg-gray-400 transition">Cancelar</button>
                  <button type="button" onclick="saveChannelEdits()"
                    class="px-4 py-2 bg-yellow-500 text-white rounded-lg hover:bg-yellow-600 transition shadow">
                    <i class="fas fa-save mr-2"></i>Salvar Alterações
                  </button>
                </div>
              </form>
            </div>
          </div>
        </div>
      </div>

      <!-- Modal de Ferramentas / Limpeza -->
      <div id="toolsModal" class="fixed inset-0 z-50 hidden overflow-y-auto" aria-labelledby="modal-title" role="dialog" aria-modal="true">
        <div class="flex items-end justify-center min-h-screen pt-4 px-4 pb-20 text-center sm:block sm:p-0">
          <div class="fixed inset-0 bg-black bg-opacity-50 transition-opacity" aria-hidden="true"
            onclick="document.getElementById('toolsModal').classList.add('hidden')"></div>
          <span class="hidden sm:inline-block sm:align-middle sm:h-screen" aria-hidden="true">&#8203;</span>
          <div class="relative bg-white rounded-xl shadow-2xl w-full max-w-lg mx-auto sm:inline-block sm:align-middle fade-in">
            <div class="bg-gradient-to-r from-gray-700 to-gray-800 px-6 py-4 rounded-t-xl">
              <div class="flex items-center justify-between">
                <h3 class="text-lg font-bold text-white"><i class="fas fa-trash-alt mr-2"></i> Limpeza Avançada</h3>
                <button type="button" class="text-white hover:text-gray-200 focus:outline-none"
                  onclick="document.getElementById('toolsModal').classList.add('hidden')">
                  <span class="sr-only">Fechar</span>
                  <i class="fas fa-times text-xl"></i>
                </button>
              </div>
            </div>
            <div class="p-6 text-left">
              <p id="cleanupAlertMessage" class="text-gray-600 mb-4 bg-yellow-50 p-3 rounded border-l-4 border-yellow-400 text-sm">
                <i class="fas fa-exclamation-triangle text-yellow-500 mr-2"></i>
                <strong>Atenção:</strong> Estas ações são irreversíveis. Verifique o filtro de canal antes de executar. Se nenhum canal estiver selecionado no filtro principal, a ação afetará TODOS os canais.
              </p>
              <div class="space-y-3">
                <button onclick="executeCleanup('past')"
                  class="w-full flex items-center justify-between p-4 bg-gray-50 hover:bg-red-50 border border-gray-200 hover:border-red-200 rounded-lg transition group">
                  <div class="flex items-center">
                    <div class="bg-gray-200 group-hover:bg-red-100 p-2 rounded-full mr-3 text-gray-600 group-hover:text-red-500 transition">
                      <i class="fas fa-history"></i>
                    </div>
                    <div>
                      <div class="font-bold text-gray-800 group-hover:text-red-700">Apagar Dias Anteriores</div>
                      <div class="text-xs text-gray-500">Remove tudo anterior a hoje</div>
                    </div>
                  </div>
                  <i class="fas fa-chevron-right text-gray-400 group-hover:text-red-400"></i>
                </button>

                <button onclick="executeCleanup('today')"
                  class="w-full flex items-center justify-between p-4 bg-gray-50 hover:bg-red-50 border border-gray-200 hover:border-red-200 rounded-lg transition group">
                  <div class="flex items-center">
                    <div class="bg-gray-200 group-hover:bg-red-100 p-2 rounded-full mr-3 text-gray-600 group-hover:text-red-500 transition">
                      <i class="fas fa-calendar-day"></i>
                    </div>
                    <div>
                      <div class="font-bold text-gray-800 group-hover:text-red-700">Apagar Hoje</div>
                      <div class="text-xs text-gray-500">Remove toda a programação de hoje</div>
                    </div>
                  </div>
                  <i class="fas fa-chevron-right text-gray-400 group-hover:text-red-400"></i>
                </button>

                <button onclick="executeCleanup('tomorrow')"
                  class="w-full flex items-center justify-between p-4 bg-gray-50 hover:bg-red-50 border border-gray-200 hover:border-red-200 rounded-lg transition group">
                  <div class="flex items-center">
                    <div class="bg-gray-200 group-hover:bg-red-100 p-2 rounded-full mr-3 text-gray-600 group-hover:text-red-500 transition">
                      <i class="fas fa-calendar-plus"></i>
                    </div>
                    <div>
                      <div class="font-bold text-gray-800 group-hover:text-red-700">Apagar Amanhã</div>
                      <div class="text-xs text-gray-500">Remove toda a programação de amanhã</div>
                    </div>
                  </div>
                  <i class="fas fa-chevron-right text-gray-400 group-hover:text-red-400"></i>
                </button>

                <div class="p-3 bg-gray-50 border border-gray-200 rounded-lg">
                  <label class="block text-sm font-medium text-gray-700 mb-2">Data Específica</label>
                  <div class="flex space-x-2">
                    <input type="date" id="cleanupDate"
                      class="flex-1 px-3 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-red-500 focus:border-red-500">
                    <button onclick="executeCleanup('specific')"
                      class="px-4 py-2 bg-red-100 text-red-700 rounded-lg hover:bg-red-200 font-medium">
                      Apagar
                    </button>
                  </div>
                </div>

                <button onclick="executeCleanup('all')"
                  class="w-full mt-4 flex items-center justify-center p-3 bg-red-600 text-white rounded-lg hover:bg-red-700 shadow-md transition">
                  <i class="fas fa-bomb mr-2"></i> APAGAR TUDO
                </button>
              </div>
            </div>
          </div>
        </div>
      </div>

      <script src="//code.jquery.com/jquery-3.7.0.min.js"></script>
      <script src="//cdn.jsdelivr.net/npm/sweetalert2@11"></script>
      <script>
        const state = {
          programs: [],
          channels: [],
          selectedPrograms: new Set(),
          filters: { date: '', search: '' },
          currentPage: 1,
          totalPages: 1,
          totalPrograms: 0,
          currentModalTab: 'basic',
          selectedChannel: null,
          isMultipleDays: false,
          programFilter: 'all'
        };

        const calendarState = {
          currentMonth: new Date().getMonth(),
          currentYear: new Date().getFullYear(),
          selectedDates: new Set()
        };

        document.addEventListener('DOMContentLoaded', function () {
          updateDateTime();
          setInterval(updateDateTime, 1000);
          loadStats();
          loadPrograms();
          loadChannels();
          setupEventListeners();
          generateCalendar();
        });

        async function loadStats() {
          try {
            const response = await fetch('', {
              method: 'POST',
              headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
              body: 'action=get_stats'
            });
            const data = await response.json();
            if (data.success) updateStatsCards(data.stats);
          } catch (error) {
            console.error('Erro ao carregar estatísticas:', error);
          }
        }

        function updateStatsCards(stats) {
          const statsHTML = `
            <div class="bg-gradient-to-r rounded-xl shadow from-blue-600 to-purple-600 dark:from-gray-800 dark:to-gray-800">
              <div class="bg-[url('./img/dashboard/blob-haikei1.svg')] bg-cover bg-left flex grid items-center p-2 rounded-xl text-white">
                <div class="grid grid-cols-2">
                  <h2 class="font-bold mt-1 p-2 text-3xl">${stats.total_programs.toLocaleString()}</h2>
                  <div class="flex justify-end">
                    <i class="fa-solid fa-film content-end max-h-[44px] min-h-[44px] min-w-[44px] p-2 rounded-[6px] text-center text-2xl text-white/50 translate-y-5"></i>
                  </div>
                </div>
                <p class="grid-cols-1 opacity-80 p-2 text-sm">Total de Programas</p>
              </div>
            </div>
            <div class="bg-gradient-to-r rounded-xl shadow from-blue-600 to-purple-600 dark:from-gray-800 dark:to-gray-800">
              <div class="bg-[url('./img/dashboard/blob-haikei1.svg')] bg-cover bg-left flex grid items-center p-2 rounded-xl text-white">
                <div class="grid grid-cols-2">
                  <h2 class="font-bold mt-1 p-2 text-3xl">${stats.total_channels.toLocaleString()}</h2>
                  <div class="flex justify-end">
                    <i class="fa-solid fa-tv content-end max-h-[44px] min-h-[44px] min-w-[44px] p-2 rounded-[6px] text-center text-2xl text-white/50 translate-y-5"></i>
                  </div>
                </div>
                <p class="grid-cols-1 opacity-80 p-2 text-sm">Total de Canais</p>
              </div>
            </div>
            <div class="bg-gradient-to-r rounded-xl shadow from-blue-600 to-purple-600 dark:from-gray-800 dark:to-gray-800">
              <div class="bg-[url('./img/dashboard/blob-haikei1.svg')] bg-cover bg-left flex grid items-center p-2 rounded-xl text-white">
                <div class="grid grid-cols-2">
                  <h2 class="font-bold mt-1 p-2 text-3xl">${stats.today_programs.toLocaleString()}</h2>
                  <div class="flex justify-end">
                    <i class="fas fa-calendar-day content-end max-h-[44px] min-h-[44px] min-w-[44px] p-2 rounded-[6px] text-center text-2xl text-white/50 translate-y-5"></i>
                  </div>
                </div>
                <p class="grid-cols-1 opacity-80 p-2 text-sm">Programas Hoje</p>
              </div>
            </div>
            <div class="bg-gradient-to-r rounded-xl shadow from-blue-600 to-purple-600 dark:from-gray-800 dark:to-gray-800">
              <div class="bg-[url('./img/dashboard/blob-haikei1.svg')] bg-cover bg-left flex grid items-center p-2 rounded-xl text-white">
                <div class="grid grid-cols-2">
                  <h2 class="font-bold mt-1 p-2 text-3xl">${stats.tomorrow_programs.toLocaleString()}</h2>
                  <div class="flex justify-end">
                    <i class="fas fa-calendar-alt content-end max-h-[44px] min-h-[44px] min-w-[44px] p-2 rounded-[6px] text-center text-2xl text-white/50 translate-y-5"></i>
                  </div>
                </div>
                <p class="grid-cols-1 opacity-80 p-2 text-sm">Programas Amanhã</p>
              </div>
            </div>
          `;
          const statsContainer = document.getElementById('statsCards');
          if (statsContainer) statsContainer.innerHTML = statsHTML;
        }

        function updateDateTime() {
          const now = new Date();
          document.getElementById('currentDateTime').textContent = now.toLocaleDateString('pt-BR') + ' ' + now.toLocaleTimeString('pt-BR');
        }

        async function loadPrograms(page = state.currentPage) {
          const programsList = document.getElementById('programsList');
          programsList.innerHTML = `<tr><td colspan="6" class="px-6 py-12 text-center"><div class="loading-spinner mx-auto mb-3"></div><p class="text-gray-500 font-medium">Carregando programas...</p></td></tr>`;

          if (!state.selectedChannel && !state.filters.search) {
            programsList.innerHTML = `<tr><td colspan="6" class="px-6 py-20 text-center text-gray-500"><div class="flex flex-col items-center justify-center"><div class="bg-indigo-50 rounded-full p-6 mb-4"><i class="fas fa-arrow-left text-3xl text-indigo-400 animate-pulse"></i></div><h3 class="text-lg font-medium text-gray-900 mb-1">Selecione um canal</h3><p class="text-gray-500 max-w-sm mx-auto">Escolha um canal na lista à esquerda para visualizar e gerenciar sua programação.</p></div></td></tr>`;
            return;
          }

          try {
            const formData = new FormData();
            formData.append('action', 'get_programs');
            formData.append('page', page);
            formData.append('limit', 15);
            formData.append('channel', state.selectedChannel ? state.selectedChannel.id : '');
            formData.append('date', state.filters.date);
            formData.append('search', state.filters.search);

            const response = await fetch('', { method: 'POST', body: formData });
            const data = await response.json();

            if (data.success) {
              if (data.programs.length === 0 && data.pagination.total > 0 && page > 1) {
                loadPrograms(1);
                return;
              }
              state.programs = data.programs;
              state.channels = data.channels;
              state.currentPage = data.pagination.page;
              state.totalPages = data.pagination.total_pages;
              state.totalPrograms = data.pagination.total;
              updateProgramsList();
              updatePagination();
            }
          } catch (error) {
            console.error('Erro ao carregar programas:', error);
            programsList.innerHTML = `<tr><td colspan="7" class="px-6 py-12 text-center text-red-500"><i class="fas fa-exclamation-triangle text-3xl mb-3"></i><p class="font-medium">Erro ao carregar programas</p><p class="text-sm mt-1">${error.message}</p></td></tr>`;
          }
        }

        function updateProgramsList() {
          const programsList = document.getElementById('programsList');

          if (state.programs.length === 0) {
            programsList.innerHTML = `<tr><td colspan="6" class="px-6 py-12 text-center text-gray-400"><i class="fas fa-inbox text-3xl mb-3"></i><p class="font-medium text-lg">Nenhum programa encontrado para este canal</p><p class="text-sm mt-2">Tente ajustar os filtros ou adicionar novos programas.</p><button onclick="openProgramModal()" class="mt-4 px-4 py-2 bg-indigo-500 text-white rounded-lg hover:bg-indigo-600 transition"><i class="fas fa-plus mr-2"></i>Criar Primeiro Programa</button></td></tr>`;
            return;
          }

          let html = '';
          state.programs.forEach(program => {
            const isSelected = state.selectedPrograms.has(program.id);
            let categoryIcon = '📺';
            switch (program.category) {
              case 'Filme': categoryIcon = '🎬'; break;
              case 'Série': categoryIcon = '📺'; break;
              case 'Jornalismo': categoryIcon = '📰'; break;
              case 'Esportes': categoryIcon = '⚽'; break;
              case 'Infantil': categoryIcon = '🧸'; break;
              case 'Documentário': categoryIcon = '📚'; break;
              case 'Show': categoryIcon = '🎤'; break;
              case 'Novela': categoryIcon = '💃'; break;
              case 'Reality': categoryIcon = '🎭'; break;
              case 'Notícias': categoryIcon = '📢'; break;
            }

            html += `
              <tr class="program-row ${isSelected ? 'bg-indigo-50' : 'hover:bg-gray-50'} transition-colors">
                <td class="px-6 py-4 whitespace-nowrap w-4">
                  <input type="checkbox" class="program-checkbox h-4 w-4 text-indigo-600 focus:ring-indigo-500 rounded"
                         value="${program.id}" ${isSelected ? 'checked' : ''}
                         onchange="toggleProgramSelection('${program.id}', this.checked)">
                </td>
                <td class="px-6 py-4 whitespace-nowrap text-sm font-medium w-32">
                  <div class="flex space-x-2">
                    <button onclick="editProgram('${program.id}')" class="text-indigo-600 hover:text-indigo-900 p-2 hover:bg-indigo-50 rounded-lg transition-colors" title="Editar"><i class="fas fa-edit"></i></button>
                    <button onclick="duplicateProgram('${program.id}')" class="text-blue-600 hover:text-blue-900 p-2 hover:bg-blue-50 rounded-lg transition-colors" title="Duplicar"><i class="fas fa-copy"></i></button>
                    <button onclick="deleteProgram('${program.id}', '${escapeHtml(program.title).replace(/'/g, "\\'")}')" class="text-red-600 hover:text-red-900 p-2 hover:bg-red-50 rounded-lg transition-colors" title="Excluir"><i class="fas fa-trash"></i></button>
                  </div>
                </td>
                <td class="px-6 py-4">
                  <div class="flex items-start">
                    <div class="flex-1 min-w-0">
                      <div class="flex items-center">
                        <div class="text-sm font-semibold text-gray-900 truncate">${escapeHtml(program.title)}</div>
                      </div>
                      ${program.subtitle ? `<div class="text-sm text-gray-600 mt-1">${escapeHtml(program.subtitle)}</div>` : ''}
                      <div class="text-xs text-gray-500 mt-1 line-clamp-2">${escapeHtml(program.description || '').substring(0, 100)}${program.description && program.description.length > 100 ? '...' : ''}</div>
                    </div>
                  </div>
                </td>
                <td class="px-6 py-4 whitespace-nowrap">
                  <div class="text-sm text-gray-900 font-medium">${program.start_formatted}</div>
                  <div class="text-xs text-gray-500">${program.end_formatted}</div>
                </td>
                <td class="px-6 py-4 whitespace-nowrap">
                  <span class="px-3 py-1 text-xs font-medium bg-gradient-to-r from-green-100 to-emerald-100 text-green-800 rounded-full">${program.duration}</span>
                </td>
                <td class="px-6 py-4 whitespace-nowrap">
                  ${program.category ? `<div class="flex items-center"><span class="text-lg mr-2">${categoryIcon}</span><span class="px-3 py-1 text-xs font-medium bg-gray-100 text-gray-800 rounded">${escapeHtml(program.category)}</span></div>` : '<span class="text-gray-400 text-sm">-</span>'}
                </td>
              </tr>
            `;
          });

          programsList.innerHTML = html;
        }

        function updatePagination() {
          const paginationContainer = document.getElementById('paginationContainer');
          if (state.totalPages <= 1) { paginationContainer.innerHTML = ''; return; }

          const currentPage = state.currentPage;
          const totalPages = state.totalPages;
          let html = `<div class="flex items-center justify-between"><div class="text-sm text-gray-700">Mostrando <span class="font-medium">${((currentPage - 1) * 15) + 1}</span> a <span class="font-medium">${Math.min(currentPage * 15, state.totalPrograms)}</span> de <span class="font-medium">${state.totalPrograms}</span> programas</div><div class="flex justify-center items-center space-x-1">`;

          if (currentPage > 1) {
            html += `<button onclick="changePage(${currentPage - 1})" class="px-3 py-2 bg-gray-200 text-gray-700 rounded hover:bg-gray-300 transition-colors"><i class="fas fa-chevron-left"></i></button>`;
          } else {
            html += `<button disabled class="px-3 py-2 bg-gray-100 text-gray-400 rounded cursor-not-allowed"><i class="fas fa-chevron-left"></i></button>`;
          }

          let pagesToShow = [];
          const maxVisiblePages = 5;
          if (totalPages <= maxVisiblePages) {
            for (let i = 1; i <= totalPages; i++) pagesToShow.push(i);
          } else {
            pagesToShow.push(1);
            let startPage = Math.max(2, currentPage - 1);
            let endPage = Math.min(totalPages - 1, currentPage + 1);
            while (endPage - startPage + 1 > maxVisiblePages - 2) {
              if (currentPage - startPage > endPage - currentPage) startPage++;
              else endPage--;
            }
            if (startPage > 2) pagesToShow.push('...');
            for (let i = startPage; i <= endPage; i++) pagesToShow.push(i);
            if (endPage < totalPages - 1) pagesToShow.push('...');
            if (totalPages > 1) pagesToShow.push(totalPages);
          }

          pagesToShow.forEach(page => {
            if (page === '...') {
              html += `<span class="px-3 py-2 text-gray-400">...</span>`;
            } else if (page == currentPage) {
              html += `<button onclick="changePage(${page})" class="px-3 py-2 bg-indigo-500 text-white rounded hover:bg-indigo-600">${page}</button>`;
            } else {
              html += `<button onclick="changePage(${page})" class="px-3 py-2 bg-gray-200 text-gray-700 rounded hover:bg-gray-300">${page}</button>`;
            }
          });

          if (currentPage < totalPages) {
            html += `<button onclick="changePage(${currentPage + 1})" class="px-3 py-2 bg-gray-200 text-gray-700 rounded hover:bg-gray-300 transition-colors"><i class="fas fa-chevron-right"></i></button>`;
          } else {
            html += `<button disabled class="px-3 py-2 bg-gray-100 text-gray-400 rounded cursor-not-allowed"><i class="fas fa-chevron-right"></i></button>`;
          }

          html += `</div></div>`;
          paginationContainer.innerHTML = html;
        }

        function changePage(page) { state.currentPage = page; loadPrograms(page); }

        async function loadChannels() {
          try {
            state.channels = await getChannels();
            renderSidebarChannels();
            updateChannelSelect();
          } catch (error) { console.error('Erro ao carregar canais:', error); }
        }

        async function getChannels() {
          const formData = new FormData();
          formData.append('action', 'get_programs');
          formData.append('limit', 1);
          const response = await fetch('', { method: 'POST', body: formData });
          const data = await response.json();
          return data.channels || [];
        }

        function renderSidebarChannels(searchTerm = '') {
          const sidebarList = document.getElementById('sidebarChannelList');
          const countBadge = document.getElementById('sidebarChannelCount');
          const progFilter = document.getElementById('sidebarProgramFilter')?.value || 'all';
          if (!searchTerm) searchTerm = document.getElementById('sidebarChannelSearch')?.value || '';

          let filteredChannels = state.channels.filter(channel => {
            const matchesSearch = channel.name.toLowerCase().includes(searchTerm.toLowerCase()) ||
              channel.id.toLowerCase().includes(searchTerm.toLowerCase());
            if (!matchesSearch) return false;
            if (progFilter === 'with') return parseInt(channel.program_count) > 0;
            if (progFilter === 'without') return parseInt(channel.program_count) === 0;
            return true;
          });

          countBadge.textContent = filteredChannels.length;
          state.currentFilteredChannels = filteredChannels;

          if (filteredChannels.length === 0) {
            sidebarList.innerHTML = `<div class="text-center py-8 text-gray-400 text-sm"><i class="fas fa-search mb-2"></i><p>Nenhum canal encontrado</p></div>`;
            return;
          }

          let html = '';
          filteredChannels.forEach(channel => {
            const isSelected = state.selectedChannel && state.selectedChannel.id === channel.id;
            const hasPrograms = parseInt(channel.program_count) > 0;
            const iconHtml = channel.icon_url
              ? `<img src="${channel.icon_url}" class="w-8 h-8 rounded object-contain bg-gray-50" onerror="this.parentNode.innerHTML='<div class=\'w-8 h-8 rounded bg-indigo-100 text-indigo-500 flex items-center justify-center text-xs font-bold\'>${channel.name.substring(0, 2).toUpperCase()}</div>'">`
              : `<div class="w-8 h-8 rounded bg-indigo-100 text-indigo-500 flex items-center justify-center text-xs font-bold">${channel.name.substring(0, 2).toUpperCase()}</div>`;

            html += `
              <div class="group relative flex items-center p-3 rounded-lg cursor-pointer transition-all duration-200 border border-transparent ${isSelected ? 'bg-indigo-50 border-indigo-200 shadow-sm' : 'hover:bg-gray-50'}"
                   onclick="onSidebarChannelSelect('${channel.id}', '${escapeHtml(channel.name).replace(/'/g, "\\'")}', '${escapeHtml(channel.icon_url || '')}')">
                <div class="mr-3">${iconHtml}</div>
                <div class="flex-1 min-w-0">
                  <h4 class="text-sm font-medium text-gray-900 truncate ${isSelected ? 'text-indigo-700' : ''}">${escapeHtml(channel.name)}</h4>
                  <div class="flex items-center gap-2">
                    <p class="text-[10px] text-gray-400 truncate">ID: ${channel.id}</p>
                    ${hasPrograms ? '<span class="w-1.5 h-1.5 rounded-full bg-green-500" title="Com programação"></span>' : '<span class="w-1.5 h-1.5 rounded-full bg-gray-300" title="Sem programação"></span>'}
                  </div>
                </div>
              </div>
            `;
          });
          sidebarList.innerHTML = html;
        }

        async function onSidebarChannelSelect(id, name, icon) {
          state.selectedChannel = { id, name, icon_url: icon };
          renderSidebarChannels();

          const header = document.getElementById('selectedChannelHeader');
          header.classList.remove('hidden');
          document.getElementById('selectedChannelName').textContent = name;
          document.getElementById('selectedChannelId').textContent = id;

          const iconContainer = document.getElementById('selectedChannelIcon');
          if (icon) {
            iconContainer.innerHTML = `<img src="${icon}" class="w-full h-full object-contain rounded" onerror="this.src='';this.classList.add('hidden')">`;
          } else {
            iconContainer.innerHTML = `<i class="fas fa-tv text-gray-400"></i>`;
          }

          const actionsContainer = document.getElementById('headerChannelActions');
          actionsContainer.innerHTML = `
            <button onclick="editChannel('${id}', '${escapeHtml(name).replace(/'/g, "\\'")}', '${escapeHtml(icon || '')}')"
              class="flex items-center space-x-1.5 px-3 py-1.5 text-indigo-600 hover:bg-indigo-50 rounded-lg transition-colors font-medium text-xs" title="Editar Canal">
              <i class="fas fa-edit"></i> <span>Editar</span>
            </button>
            <button onclick="openChannelCleanupModal()"
              class="flex items-center space-x-1.5 px-3 py-1.5 text-amber-600 hover:bg-amber-50 rounded-lg transition-colors font-medium text-xs" title="Limpar Programação">
              <i class="fas fa-eraser"></i> <span>Limpar</span>
            </button>
            <button onclick="deleteChannel('${id}', '${escapeHtml(name).replace(/'/g, "\\'")}')"
              class="flex items-center space-x-1.5 px-3 py-1.5 text-red-600 hover:bg-red-50 rounded-lg transition-colors font-medium text-xs" title="Apagar Canal">
              <i class="fas fa-trash"></i> <span>Apagar</span>
            </button>
          `;

          document.getElementById('newProgramBtn').disabled = false;
          state.currentPage = 1;
          loadPrograms();

          document.getElementById('availableDaysContainer').innerHTML = '<span class="text-xs text-gray-400">Carregando dias...</span>';
          try {
            const formData = new FormData();
            formData.append('action', 'get_channel_days');
            formData.append('channel_id', id);
            const response = await fetch('', { method: 'POST', body: formData });
            const data = await response.json();

            if (data.success && data.days.length > 0) {
              const today = new Date().toISOString().split('T')[0];
              let daysHtml = '';
              data.days.forEach(day => {
                const date = new Date(day + 'T00:00:00');
                const dayFormatted = date.toLocaleDateString('pt-BR', { day: '2-digit', month: '2-digit' });
                let bgClass = 'bg-gray-100 text-gray-600';
                if (day === today) bgClass = 'bg-green-100 text-green-700 border border-green-200';
                else if (day > today) bgClass = 'bg-blue-50 text-blue-600 border border-blue-100';
                daysHtml += `<span class="px-2 py-1 rounded-md text-xs font-medium ${bgClass} cursor-pointer hover:opacity-80 transition" onclick="document.getElementById('filterDate').value = '${day}'; applyFilters();" title="Filtrar por este dia">${dayFormatted}</span>`;
              });
              document.getElementById('availableDaysContainer').innerHTML = daysHtml;
            } else {
              document.getElementById('availableDaysContainer').innerHTML = '<span class="text-sm text-gray-400 italic">Nenhum dia com programação encontrado.</span>';
            }
          } catch (error) {
            document.getElementById('availableDaysContainer').innerHTML = '<span class="text-xs text-red-400">Erro ao carregar dias</span>';
          }
        }

        function updateChannelSelect() {
          const channelList = document.getElementById('channelList');
          let html = '';
          if (state.channels.length === 0) {
            html = '<div class="text-center py-8 text-gray-400"><i class="fas fa-tv text-2xl mb-3"></i><p class="font-medium">Nenhum canal encontrado</p></div>';
          } else {
            state.channels.forEach(channel => {
              const isSelected = state.selectedChannel && state.selectedChannel.id === channel.id;
              html += `
                <div class="channel-option p-4 border-b border-gray-100 cursor-pointer hover:bg-gray-50 transition-colors ${isSelected ? 'selected' : ''}"
                     onclick="selectChannel('${channel.id}', '${escapeHtml(channel.name).replace(/'/g, "\\'")}')">
                  <div class="flex items-center">
                    <div class="flex-1">
                      <div class="font-medium text-gray-800">${escapeHtml(channel.name)}</div>
                      <div class="text-xs text-gray-500 mt-1">ID: <code class="bg-gray-100 px-1 py-0.5 rounded">${channel.id}</code></div>
                    </div>
                    ${isSelected ? '<i class="fas fa-check text-green-500 text-lg"></i>' : ''}
                  </div>
                </div>
              `;
            });
          }
          channelList.innerHTML = html;
          if (state.selectedChannel) {
            const selectedElement = channelList.querySelector('.selected');
            if (selectedElement) setTimeout(() => selectedElement.scrollIntoView({ behavior: 'smooth', block: 'center' }), 100);
          }
        }

        function setupEventListeners() {
          const newProgramBtn = document.getElementById('newProgramBtn');
          if (newProgramBtn) newProgramBtn.addEventListener('click', () => openProgramModal());

          const newChannelBtn = document.getElementById('newChannelBtn');
          if (newChannelBtn) newChannelBtn.addEventListener('click', () => openQuickChannelModal());

          const sidebarChannelSearch = document.getElementById('sidebarChannelSearch');
          if (sidebarChannelSearch) sidebarChannelSearch.addEventListener('input', (e) => renderSidebarChannels(e.target.value));

          const refreshBtn = document.getElementById('refreshBtn');
          if (refreshBtn) refreshBtn.addEventListener('click', () => { loadPrograms(); loadStats(); loadChannels(); });

          const selectAllCheckbox = document.getElementById('selectAllCheckbox');
          if (selectAllCheckbox) {
            selectAllCheckbox.addEventListener('change', function () {
              document.querySelectorAll('.program-checkbox').forEach(checkbox => {
                checkbox.checked = this.checked;
                toggleProgramSelection(checkbox.value, this.checked);
              });
            });
          }

          const bulkDeleteBtn = document.getElementById('bulkDeleteBtn');
          if (bulkDeleteBtn) bulkDeleteBtn.addEventListener('click', bulkDeletePrograms);

          ['startDate', 'startTime', 'endDate', 'endTime'].forEach(id => {
            const el = document.getElementById(id);
            if (el) el.addEventListener('change', updatePreview);
          });

          const filterSearch = document.getElementById('filterSearch');
          if (filterSearch) filterSearch.addEventListener('input', () => applyFilters());

          const filterDate = document.getElementById('filterDate');
          if (filterDate) filterDate.addEventListener('change', () => applyFilters());

          const sidebarProgramFilter = document.getElementById('sidebarProgramFilter');
          if (sidebarProgramFilter) sidebarProgramFilter.addEventListener('change', () => renderSidebarChannels());
        }

        function applyFilters() {
          state.filters = {
            channel: state.selectedChannel ? state.selectedChannel.id : '',
            date: document.getElementById('filterDate').value,
            search: document.getElementById('filterSearch').value
          };
          state.selectedPrograms.clear();
          loadPrograms();
        }

        function openProgramModal(programId = null) {
          resetProgramModal();
          const modal = document.getElementById('programModal');
          const modalTitle = document.getElementById('modalTitle');
          const saveBtnText = document.getElementById('saveBtnText');

          if (programId) {
            modalTitle.textContent = 'Editar Programa';
            saveBtnText.textContent = 'Atualizar Programa';
            loadProgramData(programId);
          } else {
            modalTitle.textContent = 'Novo Programa';
            saveBtnText.textContent = 'Salvar Programa';
            const today = new Date().toISOString().split('T')[0];
            document.getElementById('startDate').value = today;
            document.getElementById('endDate').value = today;
            document.getElementById('startTime').value = '20:00';
            document.getElementById('endTime').value = '21:00';
            updatePreview();
          }

          modal.classList.remove('hidden');
          switchTab('basic');
        }

        function resetProgramModal() {
          document.getElementById('programForm').reset();
          document.getElementById('formErrors').textContent = '';
          document.getElementById('programId').value = '';
          state.isMultipleDays = false;
          showChannelSection('existing');
          if (state.selectedChannel) document.getElementById('channelId').value = state.selectedChannel.id;
          else document.getElementById('channelId').value = '';
          document.getElementById('newChannelId').value = '';
          document.getElementById('newChannelName').value = '';
          document.getElementById('newChannelDisplayName').value = '';
          document.getElementById('newChannelIcon').value = '';
          document.querySelector('input[name="recurrence_type_form"][value="single"]').checked = true;
          toggleMultipleDays('single');
          const today = new Date();
          calendarState.currentMonth = today.getMonth();
          calendarState.currentYear = today.getFullYear();
          calendarState.selectedDates.clear();
          document.getElementById('recurringDays').value = '[]';
          setTimeout(() => { generateCalendar(); updateSelectedDaysPreview(); updateChannelSelect(); }, 100);
        }

        function closeProgramModal() { document.getElementById('programModal').classList.add('hidden'); }

        function switchTab(tabName) {
          state.currentModalTab = tabName;
          document.querySelectorAll('.tab-button').forEach(btn => {
            btn.classList.remove('bg-white', 'text-indigo-700');
            btn.classList.add('bg-indigo-500/20', 'text-white', 'hover:bg-indigo-500/30');
          });
          const activeBtn = document.querySelector(`.tab-button[data-tab="${tabName}"]`);
          if (activeBtn) {
            activeBtn.classList.remove('bg-indigo-500/20', 'text-white', 'hover:bg-indigo-500/30');
            activeBtn.classList.add('bg-white', 'text-indigo-700');
          }
          document.querySelectorAll('.tab-content').forEach(content => content.classList.add('hidden'));
          const activeContent = document.getElementById(`tab-${tabName}`);
          if (activeContent) activeContent.classList.remove('hidden');
          if (tabName === 'channel' && state.selectedChannel) {
            setTimeout(() => {
              const selectedElement = document.querySelector('.channel-option.selected');
              if (selectedElement) selectedElement.scrollIntoView({ behavior: 'smooth', block: 'center' });
            }, 100);
          }
        }

        function showChannelSection(section) {
          if (section === 'existing') {
            document.getElementById('channel-existing-section').classList.remove('hidden');
            document.getElementById('channel-new-section').classList.add('hidden');
            document.querySelector('input[name="create_new_channel"]').value = '';
          } else {
            document.getElementById('channel-existing-section').classList.add('hidden');
            document.getElementById('channel-new-section').classList.remove('hidden');
            document.querySelector('input[name="create_new_channel"]').value = '1';
          }
        }

        function searchChannels(searchTerm = '') {
          if (!searchTerm) searchTerm = document.getElementById('channelSearch').value;
          const channelList = document.getElementById('channelList');
          const filteredChannels = state.channels.filter(channel =>
            channel.name.toLowerCase().includes(searchTerm.toLowerCase()) ||
            channel.id.toLowerCase().includes(searchTerm.toLowerCase())
          );
          let html = '';
          if (filteredChannels.length === 0) {
            html = '<div class="text-center py-8 text-gray-400"><i class="fas fa-search text-2xl mb-3"></i><p class="font-medium">Nenhum canal encontrado</p></div>';
          } else {
            filteredChannels.forEach(channel => {
              const isSelected = state.selectedChannel && state.selectedChannel.id === channel.id;
              html += `<div class="channel-option p-4 border-b border-gray-100 cursor-pointer hover:bg-gray-50 transition-colors ${isSelected ? 'selected' : ''}" onclick="selectChannel('${channel.id}', '${escapeHtml(channel.name).replace(/'/g, "\\'")}')"><div class="flex items-center"><div class="flex-1"><div class="font-medium text-gray-800">${escapeHtml(channel.name)}</div><div class="text-xs text-gray-500 mt-1">ID: <code class="bg-gray-100 px-1 py-0.5 rounded">${channel.id}</code></div></div>${isSelected ? '<i class="fas fa-check text-green-500 text-lg"></i>' : ''}</div></div>`;
            });
          }
          channelList.innerHTML = html;
        }

        function selectChannel(channelId, channelName) {
          state.selectedChannel = { id: channelId, name: channelName };
          document.getElementById('channelId').value = channelId;
          document.querySelectorAll('.channel-option').forEach(option => {
            option.classList.remove('selected');
            const optionId = option.querySelector('code')?.textContent;
            if (optionId === channelId) option.classList.add('selected');
          });
          showSuccess(`Canal "${channelName}" selecionado`);
        }

        async function checkChannelId(channelId = '') {
          if (!channelId) channelId = document.getElementById('newChannelId').value.trim();
          if (!channelId) { document.getElementById('channelIdStatus').innerHTML = '<span class="text-gray-500">Digite um ID</span>'; return; }
          try {
            const response = await fetch('', {
              method: 'POST',
              headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
              body: new URLSearchParams({ action: 'check_channel_id', channel_id: channelId })
            });
            const data = await response.json();
            if (data.success) {
              if (data.exists) {
                document.getElementById('channelIdStatus').innerHTML = '<span class="text-red-600 font-medium"><i class="fas fa-times-circle mr-1"></i>Já existe</span>';
              } else {
                document.getElementById('channelIdStatus').innerHTML = '<span class="text-green-600 font-medium"><i class="fas fa-check-circle mr-1"></i>Disponível</span>';
              }
            }
          } catch (error) { console.error('Erro ao verificar ID:', error); }
        }

        async function loadProgramData(programId) {
          try {
            const formData = new FormData();
            formData.append('action', 'get_program');
            formData.append('id', programId);
            const response = await fetch('', { method: 'POST', body: formData });
            const data = await response.json();
            if (data.success) {
              const program = data.program;
              document.getElementById('programId').value = program.id;
              document.getElementById('title').value = program.title;
              document.getElementById('subtitle').value = program.subtitle || '';
              document.getElementById('category').value = program.category || '';
              document.getElementById('startDate').value = program.start_date;
              document.getElementById('startTime').value = program.start_time;
              document.getElementById('endDate').value = program.end_date;
              document.getElementById('endTime').value = program.end_time;
              document.getElementById('episodeNum').value = program.episode_num || '';
              document.getElementById('description').value = program.description || '';
              if (program.channel_id) {
                state.selectedChannel = { id: program.channel_id, name: program.channel_name };
                document.getElementById('channelId').value = program.channel_id;
                showChannelSection('existing');
                updateChannelSelect();
              }
              updatePreview();
            } else { showError(data.message); }
          } catch (error) { showError('Erro ao carregar programa: ' + error.message); }
        }

        function updatePreview() {
          const startDate = document.getElementById('startDate').value;
          const startTime = document.getElementById('startTime').value;
          const endDate = document.getElementById('endDate').value;
          const endTime = document.getElementById('endTime').value;
          if (startDate && startTime && endDate && endTime) {
            const start = new Date(startDate + 'T' + startTime);
            const end = new Date(endDate + 'T' + endTime);
            document.getElementById('previewTime').textContent = start.toLocaleTimeString('pt-BR', { hour: '2-digit', minute: '2-digit' });
            document.getElementById('previewEndTime').textContent = end.toLocaleTimeString('pt-BR', { hour: '2-digit', minute: '2-digit' });
            const durationMs = end - start;
            const durationHours = Math.floor(durationMs / (1000 * 60 * 60));
            const durationMinutes = Math.floor((durationMs % (1000 * 60 * 60)) / (1000 * 60));
            document.getElementById('previewDuration').textContent = durationHours > 0 ? `${durationHours}h${durationMinutes}min` : `${durationMinutes}min`;
            document.getElementById('previewSection').classList.remove('hidden');
          }
        }

        function updateCalendarHeader() {
          const monthNames = ['Janeiro','Fevereiro','Março','Abril','Maio','Junho','Julho','Agosto','Setembro','Outubro','Novembro','Dezembro'];
          document.getElementById('currentMonthYear').textContent = `${monthNames[calendarState.currentMonth]} ${calendarState.currentYear}`;
        }

        function changeCalendarMonth(delta) {
          let newMonth = calendarState.currentMonth + delta;
          let newYear = calendarState.currentYear;
          if (newMonth < 0) { newMonth = 11; newYear--; }
          else if (newMonth > 11) { newMonth = 0; newYear++; }
          calendarState.currentMonth = newMonth;
          calendarState.currentYear = newYear;
          generateCalendar();
        }

        function generateCalendar() {
          const dayCalendar = document.getElementById('dayCalendar');
          const year = calendarState.currentYear;
          const month = calendarState.currentMonth;
          const firstDay = new Date(year, month, 1);
          const lastDay = new Date(year, month + 1, 0);
          const firstDayOfWeek = firstDay.getDay();
          let html = '';
          for (let i = 0; i < firstDayOfWeek; i++) html += `<div class="h-8"></div>`;
          for (let day = 1; day <= lastDay.getDate(); day++) {
            const dateStr = `${year}-${String(month + 1).padStart(2, '0')}-${String(day).padStart(2, '0')}`;
            const isSelected = calendarState.selectedDates.has(dateStr);
            const today = new Date();
            const isToday = year === today.getFullYear() && month === today.getMonth() && day === today.getDate();
            html += `<button type="button" class="day-selector h-8 flex items-center justify-center rounded-lg border text-sm ${isToday ? 'calendar-day-today' : 'border-gray-300 hover:border-indigo-300'} ${isSelected ? 'selected bg-indigo-500 text-white border-indigo-600' : ''}" onclick="toggleDaySelection(${day}, '${dateStr}')" title="${dateStr}">${day}</button>`;
          }
          dayCalendar.innerHTML = html;
          updateCalendarHeader();
          updateSelectedDaysPreview();
        }

        function toggleDaySelection(day, dateStr) {
          if (calendarState.selectedDates.has(dateStr)) calendarState.selectedDates.delete(dateStr);
          else calendarState.selectedDates.add(dateStr);
          document.getElementById('recurringDays').value = JSON.stringify(Array.from(calendarState.selectedDates));
          generateCalendar();
        }

        function updateSelectedDaysPreview() {
          const selectedDaysList = document.getElementById('selectedDaysList');
          const totalSelectedDays = document.getElementById('totalSelectedDays');
          if (calendarState.selectedDates.size === 0) {
            selectedDaysList.textContent = 'Nenhum dia selecionado';
            totalSelectedDays.textContent = '';
          } else {
            const daysArray = Array.from(calendarState.selectedDates).sort();
            const formattedDates = daysArray.map(dateStr => new Date(dateStr).toLocaleDateString('pt-BR', { day: '2-digit', month: '2-digit', year: 'numeric' }));
            selectedDaysList.textContent = 'Dias: ' + formattedDates.join(', ');
            totalSelectedDays.textContent = `${daysArray.length} dia(s) selecionado(s)`;
          }
        }

        function toggleMultipleDays(type) {
          const multipleDaysOptions = document.getElementById('multipleDaysOptions');
          const recurrenceType = document.getElementById('recurrenceType');
          if (type === 'multiple_days') {
            multipleDaysOptions.classList.remove('hidden');
            recurrenceType.value = 'multiple_days';
            state.isMultipleDays = true;
          } else {
            multipleDaysOptions.classList.add('hidden');
            recurrenceType.value = 'single';
            state.isMultipleDays = false;
            calendarState.selectedDates.clear();
            document.getElementById('recurringDays').value = '[]';
            updateSelectedDaysPreview();
          }
        }

        async function saveProgram() {
          const saveBtn = document.getElementById('saveProgramBtn');
          const originalText = saveBtn.innerHTML;
          saveBtn.innerHTML = '<i class="fas fa-spinner fa-spin mr-2"></i>Salvando...';
          saveBtn.disabled = true;
          const form = document.getElementById('programForm');
          const formData = new FormData(form);
          try {
            const data = {};
            formData.forEach((value, key) => { data[key] = value; });
            if (!data.create_new_channel && !data.channel_id) throw new Error('Selecione um canal ou crie um novo');
            if (data.recurrence_type === 'multiple_days') {
              const days = JSON.parse(data.recurring_days || '[]');
              if (days.length === 0) throw new Error('Selecione pelo menos um dia para criar múltiplos programas');
            }
            const response = await fetch('', {
              method: 'POST',
              headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
              body: new URLSearchParams({ action: 'save_program', ...data })
            });
            const result = await response.json();
            if (result.success) {
              if (result.is_multiple_days && result.program_ids && result.program_ids.length > 1) {
                showSuccess(`${result.program_ids.length} programas criados para os dias selecionados!`);
              } else {
                showSuccess(result.message);
              }
              closeProgramModal();
              setTimeout(() => { loadPrograms(); loadStats(); loadChannels(); }, 1000);
            } else {
              document.getElementById('formErrors').textContent = result.message;
              showError(result.message);
            }
          } catch (error) {
            document.getElementById('formErrors').textContent = error.message;
            showError(error.message);
          } finally {
            saveBtn.innerHTML = originalText;
            saveBtn.disabled = false;
          }
        }

        function editProgram(programId) { openProgramModal(programId); }

        async function duplicateProgram(programId) {
          try {
            const response = await fetch('', {
              method: 'POST',
              headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
              body: new URLSearchParams({ action: 'get_program', id: programId })
            });
            const data = await response.json();
            if (data.success) {
              openProgramModal();
              setTimeout(() => {
                const program = data.program;
                document.getElementById('title').value = program.title;
                document.getElementById('subtitle').value = program.subtitle || '';
                document.getElementById('category').value = program.category || '';
                document.getElementById('episodeNum').value = program.episode_num || '';
                document.getElementById('description').value = program.description || '';
                const tomorrow = new Date();
                tomorrow.setDate(tomorrow.getDate() + 1);
                const tomorrowStr = tomorrow.toISOString().split('T')[0];
                document.getElementById('startDate').value = tomorrowStr;
                document.getElementById('startTime').value = program.start_time;
                document.getElementById('endDate').value = tomorrowStr;
                document.getElementById('endTime').value = program.end_time;
                if (program.channel_id) {
                  state.selectedChannel = { id: program.channel_id, name: program.channel_name };
                  document.getElementById('channelId').value = program.channel_id;
                  showChannelSection('existing');
                  updateChannelSelect();
                }
                updatePreview();
                showSuccess('Dados do programa copiados! Ajuste as informações e salve.');
              }, 300);
            }
          } catch (error) { showError('Erro ao duplicar programa: ' + error.message); }
        }

        async function deleteProgram(programId, programTitle) {
          const result = await Swal.fire({
            title: 'Excluir Programa?',
            html: `Tem certeza que deseja excluir o programa <strong>"${programTitle}"</strong>?`,
            icon: 'warning', showCancelButton: true, confirmButtonColor: '#d33', cancelButtonColor: '#3085d6',
            confirmButtonText: 'Sim, excluir!', cancelButtonText: 'Cancelar'
          });
          if (!result.isConfirmed) return;
          try {
            const response = await fetch('', {
              method: 'POST',
              headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
              body: new URLSearchParams({ action: 'delete_program', id: programId })
            });
            const data = await response.json();
            if (data.success) { showSuccess(data.message); state.selectedPrograms.delete(programId); loadPrograms(); loadStats(); }
            else showError(data.message);
          } catch (error) { showError('Erro ao excluir programa: ' + error.message); }
        }

        function toggleProgramSelection(programId, selected) {
          if (selected) state.selectedPrograms.add(programId);
          else state.selectedPrograms.delete(programId);
        }

        async function bulkDeletePrograms() {
          const count = state.selectedPrograms.size;
          if (count === 0) { showWarning('Nenhum programa selecionado'); return; }
          const result = await Swal.fire({
            title: 'Excluir Programas?',
            html: `Tem certeza que deseja excluir <strong>${count} programa(s)</strong> selecionado(s)?`,
            icon: 'warning', showCancelButton: true, confirmButtonColor: '#d33', cancelButtonColor: '#3085d6',
            confirmButtonText: 'Sim, excluir!', cancelButtonText: 'Cancelar'
          });
          if (!result.isConfirmed) return;
          try {
            const response = await fetch('', {
              method: 'POST',
              headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
              body: new URLSearchParams({ action: 'bulk_delete', ids: JSON.stringify(Array.from(state.selectedPrograms)) })
            });
            const data = await response.json();
            if (data.success) { showSuccess(data.message); state.selectedPrograms.clear(); loadPrograms(); loadStats(); }
            else showError(data.message);
          } catch (error) { showError('Erro ao excluir programas: ' + error.message); }
        }

        function openQuickChannelModal(isEdit = false, channelData = null) {
          const modal = document.getElementById('quickChannelModal');
          const title = document.getElementById('quickChannelModalTitle');
          const btnText = document.getElementById('saveQuickChannelText');
          const btnIcon = document.getElementById('saveQuickChannelIcon');
          const idInput = document.getElementById('quickChannelId');
          idInput.value = '';
          document.getElementById('quickChannelName').value = '';
          document.getElementById('quickChannelIconUrl').value = '';
          if (isEdit && channelData) {
            title.textContent = 'Editar Canal';
            btnText.textContent = 'Salvar Alterações';
            btnIcon.className = 'fas fa-save mr-2';
            idInput.value = channelData.id;
            idInput.disabled = true;
            idInput.classList.add('bg-gray-100', 'cursor-not-allowed');
            document.getElementById('quickChannelName').value = channelData.name;
            document.getElementById('quickChannelIconUrl').value = channelData.icon || '';
          } else {
            title.textContent = 'Criar Novo Canal';
            btnText.textContent = 'Criar Canal';
            btnIcon.className = 'fas fa-plus mr-2';
            idInput.disabled = false;
            idInput.classList.remove('bg-gray-100', 'cursor-not-allowed');
          }
          modal.classList.remove('hidden');
        }

        function closeQuickChannelModal() { document.getElementById('quickChannelModal').classList.add('hidden'); }

        async function saveQuickChannel() {
          const id = document.getElementById('quickChannelId').value.trim() ||
            (document.getElementById('quickChannelName').value.trim().toLowerCase().replace(/\s+/g, '.'));
          const name = document.getElementById('quickChannelName').value.trim();
          const iconUrl = document.getElementById('quickChannelIconUrl').value.trim();
          const isEdit = document.getElementById('quickChannelId').disabled;
          if (!name) { showError('Preencha o Nome do canal'); return; }
          try {
            const formData = new FormData();
            formData.append('channel_id', id);
            formData.append('name', name);
            formData.append('display_name', name);
            formData.append('icon_url', iconUrl);
            formData.append('action', isEdit ? 'update_channel' : 'create_channel');
            const response = await fetch('', { method: 'POST', body: formData });
            const data = await response.json();
            if (data.success) {
              showSuccess(data.message);
              closeQuickChannelModal();
              loadChannels();
              loadStats();
              if (state.selectedChannel && state.selectedChannel.id === id) onSidebarChannelSelect(id, name, iconUrl);
            } else showError(data.message);
          } catch (error) { showError('Erro ao salvar canal: ' + error.message); }
        }

        async function executeCleanup(mode, forceChannelId = null) {
          let confirmMsg = '';
          let date = document.getElementById('cleanupDate').value;
          const channelId = forceChannelId;
          const channelText = channelId ? 'para o canal selecionado' : 'para TODOS os canais (Limpeza Global)';
          switch (mode) {
            case 'past': confirmMsg = `Tem certeza que deseja apagar os dias ANTERIORES a hoje ${channelText}?`; break;
            case 'today': confirmMsg = `Tem certeza que deseja apagar a programação de HOJE ${channelText}?`; break;
            case 'tomorrow': confirmMsg = `Tem certeza que deseja apagar a programação de AMANHÃ ${channelText}?`; break;
            case 'specific':
              if (!date) { showError('Selecione uma data'); return; }
              confirmMsg = `Tem certeza que deseja apagar a programação de ${date} ${channelText}?`;
              break;
            case 'all': confirmMsg = `ATENÇÃO! ISSO APAGARÁ TODA A PROGRAMAÇÃO ${channelText}. Tem certeza absoluta?`; break;
          }
          const result = await Swal.fire({
            title: 'Confirmação de Limpeza', html: confirmMsg, icon: 'warning', showCancelButton: true,
            confirmButtonColor: '#d33', cancelButtonColor: '#3085d6', confirmButtonText: 'Sim, Apagar!', cancelButtonText: 'Cancelar'
          });
          if (result.isConfirmed) {
            try {
              document.getElementById('toolsModal').classList.add('hidden');
              const formData = new FormData();
              formData.append('action', 'delete_programs');
              formData.append('mode', mode);
              if (date) formData.append('date', date);
              if (channelId) formData.append('channel_id', channelId);
              const response = await fetch('', { method: 'POST', body: formData });
              const data = await response.json();
              if (data.success) { showSuccess(data.message); loadPrograms(); loadStats(); }
              else showError(data.message);
            } catch (error) { showError('Erro ao executar limpeza: ' + error.message); }
          }
        }

        function openChannelCleanupModal() {
          if (!state.selectedChannel) return;
          window.cleanupTargetChannel = state.selectedChannel.id;
          const modalTitle = document.querySelector('#toolsModal h3');
          if (modalTitle) modalTitle.innerHTML = `<i class="fas fa-eraser mr-2"></i> Limpar Canal: ${state.selectedChannel.name}`;
          const alertMsg = document.getElementById('cleanupAlertMessage');
          if (alertMsg) {
            alertMsg.innerHTML = `<i class="fas fa-info-circle text-blue-500 mr-2"></i> <strong>Atenção:</strong> Você está limpando programas APENAS para o canal <strong>${state.selectedChannel.name}</strong>. Esta ação é irreversível.`;
            alertMsg.className = "text-blue-700 mb-4 bg-blue-50 p-3 rounded border-l-4 border-blue-400 text-sm";
          }
          document.querySelectorAll('#toolsModal button[onclick^="executeCleanup"]').forEach(btn => {
            const modeMatch = btn.getAttribute('onclick').match(/'([^']+)'/);
            if (modeMatch) {
              const mode = modeMatch[1];
              btn.onclick = () => executeCleanup(mode, state.selectedChannel.id);
            }
          });
          document.getElementById('toolsModal').classList.remove('hidden');
        }

        function openGlobalToolsModal() {
          window.cleanupTargetChannel = null;
          const modalTitle = document.querySelector('#toolsModal h3');
          if (modalTitle) modalTitle.innerHTML = `<i class="fas fa-trash-alt mr-2"></i> Limpeza Avançada (GLOBAL)`;
          const alertMsg = document.getElementById('cleanupAlertMessage');
          if (alertMsg) {
            alertMsg.innerHTML = `<i class="fas fa-exclamation-triangle text-yellow-500 mr-2"></i> <strong>Atenção:</strong> Estas ações são irreversíveis. Verifique o filtro de canal antes de executar. Se nenhum canal estiver selecionado no filtro principal, a ação afetará TODOS os canais.`;
            alertMsg.className = "text-gray-600 mb-4 bg-yellow-50 p-3 rounded border-l-4 border-yellow-400 text-sm";
          }
          document.querySelectorAll('#toolsModal button').forEach(btn => {
            const onclickAttr = btn.getAttribute('onclick');
            if (onclickAttr && onclickAttr.includes('executeCleanup')) {
              const match = onclickAttr.match(/'([^']+)'/);
              if (match) { const mode = match[1]; btn.onclick = () => executeCleanup(mode, null); }
            }
          });
          document.getElementById('toolsModal').classList.remove('hidden');
        }

        function closeEditChannelModal() { document.getElementById('editChannelModal').classList.add('hidden'); }

        async function saveChannelEdits() {
          const form = document.getElementById('editChannelForm');
          const formData = new FormData(form);
          formData.append('action', 'update_channel');
          try {
            const response = await fetch('', { method: 'POST', body: formData });
            const data = await response.json();
            if (data.success) { showSuccess(data.message); closeEditChannelModal(); loadChannels().then(() => { loadPrograms(); }); }
            else showError(data.message);
          } catch (error) { showError('Erro ao atualizar canal: ' + error.message); }
        }

        async function confirmDeleteAllChannels() {
          const filteredChannels = state.currentFilteredChannels || state.channels;
          const count = filteredChannels.length;
          const searchVal = document.getElementById('sidebarChannelSearch')?.value || '';
          const progFilter = document.getElementById('sidebarProgramFilter')?.value || 'all';
          const isFiltered = searchVal !== '' || progFilter !== 'all';
          const contextText = isFiltered ? `os <strong>${count} canais filtrados</strong>` : `<strong>TODOS os ${count} canais</strong>`;
          const result = await Swal.fire({
            title: isFiltered ? 'APAGAR FILTRADOS?' : 'PERIGO: EXCLUIR TUDO?',
            html: `Isso apagará ${contextText} e <strong>TODA A PROGRAMAÇÃO</strong> associada.<br><br><strong>Tem certeza absoluta?</strong>`,
            icon: 'warning', showCancelButton: true, confirmButtonColor: '#d33', cancelButtonColor: '#3085d6',
            confirmButtonText: 'SIM, APAGAR!', cancelButtonText: 'Cancelar'
          });
          if (result.isConfirmed) {
            if (!isFiltered) {
              const secondResult = await Swal.fire({
                title: 'Tem certeza absoluta?', text: "Você vai perder TODOS os dados do EPG. Digite 'APAGAR' para confirmar.",
                input: 'text', inputValidator: (value) => { if (value !== 'APAGAR') return 'Você precisa digitar APAGAR para confirmar!' },
                icon: 'warning', showCancelButton: true, confirmButtonColor: '#d33', confirmButtonText: 'APAGAR AGORA'
              });
              if (!secondResult.isConfirmed) return;
            }
            try {
              const formData = new FormData();
              formData.append('action', 'delete_all_channels');
              if (isFiltered) { const ids = filteredChannels.map(c => c.id); formData.append('ids', JSON.stringify(ids)); }
              const response = await fetch('', { method: 'POST', body: formData });
              const data = await response.json();
              if (data.success) { showSuccess(data.message); loadChannels(); loadPrograms(); loadStats(); }
              else showError(data.message);
            } catch (error) { showError('Erro ao limpar sistema: ' + error.message); }
          }
        }

        function editChannel(id, name, icon) { openQuickChannelModal(true, { id, name, icon }); }

        async function deleteChannel(id, name) {
          const result = await Swal.fire({
            title: 'Excluir Canal?',
            html: `Tem certeza que deseja excluir o canal <strong>${name}</strong>?<br><span class="text-red-500 text-sm">Isso excluirá também todos os programas deste canal!</span>`,
            icon: 'warning', showCancelButton: true, confirmButtonColor: '#d33', cancelButtonColor: '#3085d6',
            confirmButtonText: 'Sim, excluir!', cancelButtonText: 'Cancelar'
          });
          if (!result.isConfirmed) return;
          try {
            const formData = new FormData();
            formData.append('action', 'delete_channel');
            formData.append('channel_id', id);
            const response = await fetch('', { method: 'POST', body: formData });
            const data = await response.json();
            if (data.success) {
              showSuccess(data.message);
              if (state.selectedChannel && state.selectedChannel.id === id) {
                state.selectedChannel = null;
                document.getElementById('selectedChannelHeader').classList.add('hidden');
                document.getElementById('availableDaysContainer').innerHTML = '';
                state.programs = [];
                updateProgramsList();
              }
              loadChannels();
              loadStats();
            } else showError(data.message);
          } catch (error) { showError('Erro ao excluir canal: ' + error.message); }
        }

        function escapeHtml(text) {
          if (!text) return '';
          const div = document.createElement('div');
          div.textContent = text;
          return div.innerHTML;
        }

        function showSuccess(message) {
          Swal.fire({ icon: 'success', title: 'Sucesso!', text: message, toast: true, position: 'top-end', showConfirmButton: false, timer: 3000, timerProgressBar: true });
        }

        function showError(message) {
          Swal.fire({ icon: 'error', title: 'Erro!', html: message, toast: true, position: 'top-end', showConfirmButton: false, timer: 3000, timerProgressBar: true });
        }

        function showWarning(message) {
          Swal.fire({ icon: 'warning', title: 'Atenção!', text: message, toast: true, position: 'top-end', showConfirmButton: false, timer: 3000, timerProgressBar: true });
        }
      </script>

    </div>
  </div>
</main>
