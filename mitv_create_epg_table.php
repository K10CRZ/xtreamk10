<?php
@ini_set('memory_limit', '128M');
@set_time_limit(60);

require_once(__DIR__ . '/api/controles/db.php');

header('Content-Type: application/json; charset=utf-8');

try {
    $conn = conectar_bd();
    if (!$conn) {
        throw new Exception('Falha ao conectar ao banco de dados.');
    }

    $sql = "CREATE TABLE IF NOT EXISTS epg_data (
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
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci";

    $conn->exec($sql);

    $count = 0;
    try {
        $stmt = $conn->query('SELECT COUNT(*) AS c FROM epg_data');
        $row = $stmt ? $stmt->fetch(PDO::FETCH_ASSOC) : null;
        if ($row && isset($row['c'])) {
            $count = (int)$row['c'];
        }
    } catch (Throwable $e) {
        $count = 0;
    }

    echo json_encode([
        'ok' => true,
        'table' => 'epg_data',
        'created_or_exists' => true,
        'rows' => $count,
    ], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_PRETTY_PRINT);
} catch (Throwable $e) {
    http_response_code(500);
    echo json_encode([
        'ok' => false,
        'error' => $e->getMessage(),
    ], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_PRETTY_PRINT);
}
