<?php
require_once dirname(__DIR__) . '/config.php';
header('Content-Type: application/json; charset=utf-8');

if (!isLoggedIn() || !isAdmin()) {
    echo json_encode(['success' => false, 'error' => 'Not authenticated']);
    exit;
}

$id = intval($_GET['id'] ?? 0);

if ($id <= 0) {
    echo json_encode(['success' => false, 'error' => 'Invalid ID']);
    exit;
}

$db = getDB();

// Проверяем наличие таблицы
$check_table = $db->query("SHOW TABLES LIKE 'submit_releases'");
if (!$check_table || $check_table->num_rows === 0) {
    echo json_encode(['success' => false, 'error' => 'Table not found']);
    exit;
}

$stmt = $db->prepare("SELECT * FROM submit_releases WHERE id = ?");
$stmt->bind_param("i", $id);
$stmt->execute();
$result = $stmt->get_result();

if ($result->num_rows === 0) {
    echo json_encode(['success' => false, 'error' => 'Not found']);
    exit;
}

$submit = $result->fetch_assoc();
$stmt->close();

// Преобразуем дату в читаемый формат
$submit['date'] = date('d.m.Y', strtotime($submit['date']));

echo json_encode(['success' => true, 'submit' => $submit], JSON_UNESCAPED_UNICODE);
?>

