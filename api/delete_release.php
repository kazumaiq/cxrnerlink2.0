<?php
// API для удаления релизов (только для админов)
require_once dirname(__DIR__) . '/config.php';

header('Content-Type: application/json; charset=utf-8');

// Проверка авторизации
if (!isLoggedIn()) {
    echo json_encode(['success' => false, 'error' => 'Не авторизован']);
    exit;
}

// Проверка прав администратора
if (!isAdmin()) {
    echo json_encode(['success' => false, 'error' => 'Доступ запрещен']);
    exit;
}

$db = getDB();
if (!$db) {
    echo json_encode(['success' => false, 'error' => 'Ошибка подключения к базе данных']);
    exit;
}

$input = json_decode(file_get_contents('php://input'), true);
$action = $input['action'] ?? $_POST['action'] ?? '';
$release_id = $input['release_id'] ?? $_POST['release_id'] ?? null;
$table = $input['table'] ?? $_POST['table'] ?? 'releases'; // 'releases' или 'submit_releases'

try {
    if ($action === 'delete_one') {
        // Удаление одного релиза
        if (!$release_id) {
            echo json_encode(['success' => false, 'error' => 'ID релиза не указан']);
            exit;
        }
        
        $id_field = ($table === 'submit_releases') ? 'id' : 'release_id';
        
        // Проверяем существование таблицы
        $check_table = $db->query("SHOW TABLES LIKE '$table'");
        if (!$check_table || $check_table->num_rows === 0) {
            echo json_encode(['success' => false, 'error' => 'Таблица не найдена']);
            exit;
        }
        
        $stmt = $db->prepare("DELETE FROM `$table` WHERE `$id_field` = ?");
        $stmt->bind_param("s", $release_id);
        
        if ($stmt->execute()) {
            $stmt->close();
            echo json_encode(['success' => true, 'message' => 'Релиз успешно удален']);
        } else {
            $stmt->close();
            echo json_encode(['success' => false, 'error' => 'Ошибка при удалении: ' . $db->error]);
        }
        
    } elseif ($action === 'delete_all') {
        // Удаление всех релизов из таблицы
        // Проверяем существование таблицы
        $check_table = $db->query("SHOW TABLES LIKE '$table'");
        if (!$check_table || $check_table->num_rows === 0) {
            echo json_encode(['success' => false, 'error' => 'Таблица не найдена']);
            exit;
        }
        
        // Получаем количество записей перед удалением
        $count_result = $db->query("SELECT COUNT(*) as count FROM `$table`");
        $count = $count_result->fetch_assoc()['count'];
        
        // Удаляем все записи
        if ($db->query("DELETE FROM `$table`")) {
            echo json_encode(['success' => true, 'message' => "Удалено релизов: $count"]);
        } else {
            echo json_encode(['success' => false, 'error' => 'Ошибка при удалении: ' . $db->error]);
        }
        
    } else {
        echo json_encode(['success' => false, 'error' => 'Неизвестное действие']);
    }
    
} catch (Exception $e) {
    error_log("Error in delete_release.php: " . $e->getMessage());
    echo json_encode(['success' => false, 'error' => 'Ошибка: ' . $e->getMessage()]);
}

