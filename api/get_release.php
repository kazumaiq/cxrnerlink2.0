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

if (empty($release_id) && (empty($slug) || empty($short_id))) {
    echo json_encode(['success' => false, 'error' => 'Invalid parameters']);
    exit;
}

$db = getDB();
$user_id = getUserId();

// Проверяем, есть ли поля slug и short_id
$check_columns = $db->query("SHOW COLUMNS FROM releases LIKE 'slug'");
$has_slug = $check_columns->num_rows > 0;

try {
    if ($has_slug && !empty($slug) && !empty($short_id)) {
        $stmt = $db->prepare("SELECT release_id, slug, short_id, artist, title, upc, cover_image, platform_links FROM releases WHERE slug = ? AND short_id = ? AND user_id = ?");
        $stmt->bind_param("ssi", $slug, $short_id, $user_id);
    } else {
        $stmt = $db->prepare("SELECT release_id, artist, title, upc, cover_image, platform_links FROM releases WHERE release_id = ? AND user_id = ?");
        $stmt->bind_param("si", $release_id, $user_id);
    }
    
    $stmt->execute();
    $result = $stmt->get_result();
    
    if ($result->num_rows === 0) {
        echo json_encode(['success' => false, 'error' => 'Release not found or access denied']);
        $stmt->close();
        exit;
    }
    
    $release = $result->fetch_assoc();
    $stmt->close();
    
    // Декодируем platform_links
    $platform_links = json_decode($release['platform_links'] ?? '{}', true);
    
    $response = [
        'success' => true,
        'release' => [
            'release_id' => $release['release_id'],
            'artist' => $release['artist'],
            'title' => $release['title'],
            'upc' => $release['upc'] ?? '',
            'cover_image' => $release['cover_image'] ?? '',
            'platform_links' => $platform_links
        ]
    ];
    
    if ($has_slug && isset($release['slug']) && isset($release['short_id'])) {
        $response['release']['slug'] = $release['slug'];
        $response['release']['short_id'] = $release['short_id'];
    }
    
    echo json_encode($response, JSON_UNESCAPED_UNICODE);
    
} catch (Exception $e) {
    error_log("Error getting release: " . $e->getMessage());
    echo json_encode(['success' => false, 'error' => 'Database error: ' . $e->getMessage()], JSON_UNESCAPED_UNICODE);
}
?>

