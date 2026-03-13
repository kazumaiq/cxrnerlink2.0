<?php
require_once dirname(__DIR__) . '/config.php';
header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');

if (!isLoggedIn()) {
    echo json_encode(['success' => false, 'error' => 'Not authenticated']);
    exit;
}

$db = getDB();
$user_id = getUserId();

// Проверяем, есть ли поля slug и short_id
$check_columns = $db->query("SHOW COLUMNS FROM releases LIKE 'slug'");
$has_slug = $check_columns->num_rows > 0;

if ($has_slug) {
    $stmt = $db->prepare("SELECT release_id, slug, short_id, artist, title, created_at FROM releases WHERE user_id = ? ORDER BY created_at DESC");
} else {
    $stmt = $db->prepare("SELECT release_id, artist, title, created_at FROM releases WHERE user_id = ? ORDER BY created_at DESC");
}
$stmt->bind_param("i", $user_id);
$stmt->execute();
$result = $stmt->get_result();

$releases = [];
while ($row = $result->fetch_assoc()) {
    $release = [
        'release_id' => $row['release_id'],
        'artist' => $row['artist'],
        'title' => $row['title'],
        'created_at' => $row['created_at']
    ];
    
    // Добавляем slug и short_id, если они есть
    if (isset($row['slug'])) {
        $release['slug'] = $row['slug'];
    }
    if (isset($row['short_id'])) {
        $release['short_id'] = $row['short_id'];
    }
    
    $releases[] = $release;
}

echo json_encode(['success' => true, 'releases' => $releases]);
$stmt->close();
?>

