<?php
require_once dirname(__DIR__) . '/config.php';
header('Content-Type: application/json; charset=utf-8');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: GET');
header('Access-Control-Allow-Headers: Content-Type');

// Проверка сессии
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

if (!isLoggedIn()) {
    echo json_encode(['success' => false, 'error' => 'Not authenticated']);
    exit;
}

$release_id = $_GET['release_id'] ?? '';
$slug = $_GET['slug'] ?? '';
$short_id = $_GET['short_id'] ?? '';
$user_id = getUserId();

if (empty($release_id) && (empty($slug) || empty($short_id))) {
    echo json_encode(['success' => false, 'error' => 'Release ID or slug+short_id is required']);
    exit;
}

$db = getDB();
if (!$db) {
    echo json_encode(['success' => false, 'error' => 'Database connection failed']);
    exit;
}

try {
    // Определяем release_id, если передан slug+short_id
    if (empty($release_id) && !empty($slug) && !empty($short_id)) {
        $check_columns = $db->query("SHOW COLUMNS FROM releases LIKE 'slug'");
        $has_slug = $check_columns->num_rows > 0;
        
        if ($has_slug) {
            $stmt = $db->prepare("SELECT release_id FROM releases WHERE slug = ? AND short_id = ? AND user_id = ?");
            $stmt->bind_param("ssi", $slug, $short_id, $user_id);
        } else {
            echo json_encode(['success' => false, 'error' => 'Slug not supported']);
            exit;
        }
    } else {
        // Проверяем, что релиз принадлежит пользователю
        $stmt = $db->prepare("SELECT release_id FROM releases WHERE release_id = ? AND user_id = ?");
        $stmt->bind_param("si", $release_id, $user_id);
    }
    
    $stmt->execute();
    $result = $stmt->get_result();
    
    if ($result->num_rows === 0) {
        echo json_encode(['success' => false, 'error' => 'Release not found or access denied']);
        $stmt->close();
        exit;
    }
    
    // Получаем release_id из результата
    $row = $result->fetch_assoc();
    $actual_release_id = $row['release_id'];
    $stmt->close();
    
    // Проверяем, существует ли таблица release_clicks
    $table_check = $db->query("SHOW TABLES LIKE 'release_clicks'");
    if ($table_check->num_rows === 0) {
        echo json_encode([
            'success' => true,
            'total_clicks' => 0,
            'clicks_by_platform' => [],
            'recent_clicks' => []
        ]);
        exit;
    }
    
    // Получаем общее количество кликов
    $stmt = $db->prepare("SELECT COUNT(*) as total FROM release_clicks WHERE release_id = ?");
    $stmt->bind_param("s", $actual_release_id);
    $stmt->execute();
    $result = $stmt->get_result();
    $total_clicks = $result->fetch_assoc()['total'] ?? 0;
    $stmt->close();
    
    // Получаем клики по платформам
    $stmt = $db->prepare("SELECT platform, COUNT(*) as count FROM release_clicks WHERE release_id = ? GROUP BY platform ORDER BY count DESC");
    $stmt->bind_param("s", $actual_release_id);
    $stmt->execute();
    $result = $stmt->get_result();
    
    $clicks_by_platform = [];
    while ($row = $result->fetch_assoc()) {
        $clicks_by_platform[$row['platform']] = (int)$row['count'];
    }
    $stmt->close();
    
    // Получаем последние клики (последние 20)
    $stmt = $db->prepare("SELECT platform, clicked_at, ip_address FROM release_clicks WHERE release_id = ? ORDER BY clicked_at DESC LIMIT 20");
    $stmt->bind_param("s", $actual_release_id);
    $stmt->execute();
    $result = $stmt->get_result();
    
    $recent_clicks = [];
    while ($row = $result->fetch_assoc()) {
        $recent_clicks[] = [
            'platform' => $row['platform'],
            'clicked_at' => $row['clicked_at'],
            'ip_address' => $row['ip_address']
        ];
    }
    $stmt->close();
    
    echo json_encode([
        'success' => true,
        'total_clicks' => (int)$total_clicks,
        'clicks_by_platform' => $clicks_by_platform,
        'recent_clicks' => $recent_clicks
    ], JSON_UNESCAPED_UNICODE);
    
} catch (Exception $e) {
    error_log("Error getting release stats: " . $e->getMessage());
    echo json_encode(['success' => false, 'error' => $e->getMessage()], JSON_UNESCAPED_UNICODE);
}
?>

