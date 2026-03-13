<?php
require_once dirname(__DIR__) . '/config.php';
header('Content-Type: application/json; charset=utf-8');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: POST');
header('Access-Control-Allow-Headers: Content-Type');

// Проверка сессии
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

if (!isAdmin()) {
    echo json_encode(['success' => false, 'error' => 'Access denied. Admin privileges required.']);
    exit;
}

$data = json_decode(file_get_contents('php://input'), true);

if (!$data || !isset($data['user_id']) || !isset($data['new_password'])) {
    echo json_encode(['success' => false, 'error' => 'Invalid data']);
    exit;
}

$target_user_id = (int)$data['user_id'];
$new_password = $data['new_password'];

if (strlen($new_password) < 6) {
    echo json_encode(['success' => false, 'error' => 'Пароль должен быть не менее 6 символов']);
    exit;
}

$db = getDB();
if (!$db) {
    echo json_encode(['success' => false, 'error' => 'Database connection failed']);
    exit;
}

try {
    // Проверяем, что пользователь существует
    $stmt = $db->prepare("SELECT user_id, username FROM users WHERE user_id = ?");
    $stmt->bind_param("i", $target_user_id);
    $stmt->execute();
    $result = $stmt->get_result();
    
    if ($result->num_rows === 0) {
        echo json_encode(['success' => false, 'error' => 'User not found']);
        $stmt->close();
        exit;
    }
    
    $target_user = $result->fetch_assoc();
    $stmt->close();
    
    // Обновляем пароль
    $new_password_hash = password_hash($new_password, PASSWORD_DEFAULT);
    $stmt = $db->prepare("UPDATE users SET password_hash = ? WHERE user_id = ?");
    $stmt->bind_param("si", $new_password_hash, $target_user_id);
    
    if ($stmt->execute()) {
        error_log("Admin " . getUserId() . " changed password for user " . $target_user_id . " (" . $target_user['username'] . ")");
        echo json_encode(['success' => true, 'message' => 'Пароль пользователя успешно изменен']);
    } else {
        throw new Exception('Failed to update password: ' . $stmt->error);
    }
    
    $stmt->close();
    
} catch (Exception $e) {
    error_log("Error changing user password: " . $e->getMessage());
    echo json_encode(['success' => false, 'error' => 'Ошибка при изменении пароля: ' . $e->getMessage()], JSON_UNESCAPED_UNICODE);
}
?>

