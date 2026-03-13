<?php
// Webhook для обработки callback от Telegram кнопок
require_once dirname(__DIR__) . '/config.php';

define('TELEGRAM_BOT_TOKEN', '7932680631:AAG3DW6gwg0Ccvuiq45aPVCSSWsOallp_Pk');
define('MODERATION_CHAT_ID', -1002117586464);
define('PROXY_URL', 'http://cxrner.x10.network/telegram_proxy.php'); // Используем HTTP для обхода проблем с SSL
define('PROXY_API_KEY', 'CXRNER_Proxy_2025_Secure_Key_12345!@#');

// Получаем данные от Telegram
$content = file_get_contents('php://input');
$update = json_decode($content, true);

// Если нет данных - просто отвечаем OK
if (!$update) {
    http_response_code(200);
    echo 'OK';
    exit;
}

// Обработка callback_query (нажатие на кнопку)
if (isset($update['callback_query'])) {
    $callback = $update['callback_query'];
    $data = $callback['data'];
    $message = $callback['message'];
    $chat_id = $message['chat']['id'];
    $message_id = $message['message_id'];
    $user = $callback['from'];

    // Парсим callback_data: approve_123 или reject_123 (где 123 - submit_id)
    if (preg_match('/^(approve|reject)_(\d+)$/', $data, $matches)) {
        $action = $matches[1]; // 'approve' или 'reject'
        $submit_id = (int)$matches[2];
        
        $db = getDB();
        if (!$db) {
            error_log("Telegram webhook: Database connection failed");
            sendCallbackAnswer($callback['id'], 'Ошибка подключения к базе данных');
            exit;
        }
        
        // Получаем информацию о релизе
        $stmt = $db->prepare("SELECT * FROM submit_releases WHERE id = ?");
        $stmt->bind_param("i", $submit_id);
        $stmt->execute();
        $result = $stmt->get_result();
        $release = $result->fetch_assoc();
        $stmt->close();
        
        if (!$release) {
            sendCallbackAnswer($callback['id'], 'Релиз не найден');
            exit;
        }
        
        // Проверяем, не обработан ли уже релиз
        if ($release['status'] !== 'pending') {
            sendCallbackAnswer($callback['id'], 'Релиз уже обработан');
            exit;
        }
        
        // Запрашиваем комментарий у модератора
        $moderator_username = $user['username'] ?? $user['first_name'] ?? 'Модератор';
        
        // Отправляем сообщение с запросом комментария
        $request_text = $action === 'approve' 
            ? "✅ <b>Одобрение релиза</b>\n\nРелиз: <b>" . htmlspecialchars($release['name']) . "</b>\n\nПожалуйста, введите комментарий (или отправьте /skip для пропуска):"
            : "❌ <b>Отклонение релиза</b>\n\nРелиз: <b>" . htmlspecialchars($release['name']) . "</b>\n\nПожалуйста, укажите причину отклонения:";
        
        // Сохраняем состояние ожидания комментария
        $state_file = __DIR__ . '/moderation_states.json';
        $states = [];
        if (file_exists($state_file)) {
            $states = json_decode(file_get_contents($state_file), true) ?: [];
        }
        
        // Сохраняем оригинальный текст сообщения для последующего обновления
        $original_message_text = $message['text'] ?? '';
        
        $states[$user['id']] = [
            'action' => $action,
            'submit_id' => $submit_id,
            'message_id' => $message_id,
            'original_text' => $original_message_text,
            'timestamp' => time()
        ];
        file_put_contents($state_file, json_encode($states));
        
        // Отправляем запрос комментария через прокси
        sendMessageViaProxy($chat_id, $request_text, null);
        
        sendCallbackAnswer($callback['id'], 'Введите комментарий...');
    } else {
        // Неизвестный callback_data
        sendCallbackAnswer($callback['id'], 'Неизвестная команда');
    }
}

// Обработка текстового сообщения (комментарий от модератора)
if (isset($update['message']) && isset($update['message']['text'])) {
    $text = $update['message']['text'];
    $user_id = $update['message']['from']['id'];
    $chat_id = $update['message']['chat']['id'];
    
    // Проверяем, что сообщение из группы модерации
    if ($chat_id != MODERATION_CHAT_ID) {
        http_response_code(200);
        echo 'OK';
        exit;
    }
    
    $state_file = __DIR__ . '/moderation_states.json';
    if (file_exists($state_file)) {
        $states = json_decode(file_get_contents($state_file), true) ?: [];
        
        if (isset($states[$user_id])) {
            $state = $states[$user_id];
            
            // Проверяем, не устарело ли состояние (больше 5 минут)
            if (time() - $state['timestamp'] > 300) {
                unset($states[$user_id]);
                file_put_contents($state_file, json_encode($states));
                sendMessageViaProxy($chat_id, 'Время ожидания истекло. Начните заново.', null);
                exit;
            }
            
            $action = $state['action'];
            $submit_id = $state['submit_id'];
            $message_id = $state['message_id'];
            
            // Пропуск комментария
            if (strtolower(trim($text)) === '/skip') {
                $comment = null;
            } else {
                $comment = trim($text);
            }
            
            // Обновляем статус в БД
            $db = getDB();
            $new_status = $action === 'approve' ? 'approved' : 'rejected';
            
            $stmt = $db->prepare("UPDATE submit_releases SET status = ?, moderator_comment = ?, updated_at = NOW() WHERE id = ?");
            $stmt->bind_param("ssi", $new_status, $comment, $submit_id);
            $stmt->execute();
            $stmt->close();
            
            // Удаляем состояние
            unset($states[$user_id]);
            file_put_contents($state_file, json_encode($states));
            
            // Обновляем сообщение в группе
            $release = $db->query("SELECT * FROM submit_releases WHERE id = $submit_id")->fetch_assoc();
            $status_emoji = $new_status === 'approved' ? '✅' : '❌';
            $status_text = $new_status === 'approved' ? 'ОДОБРЕН' : 'ОТКЛОНЕН';
            
            // Используем оригинальный текст из состояния или формируем заново
            $original_text = $state['original_text'] ?? '';
            if (empty($original_text)) {
                // Если нет оригинального текста, формируем заново
                $original_text = "❄️ <b>НОВАЯ АНКЕТА!</b>\n\n";
                $original_text .= "От: @" . ($release['nick'] ?? 'нет') . "\n";
                $original_text .= "ID: <code>" . ($release['user_id'] ?? '') . "</code>\n";
                $original_text .= "Тип: " . htmlspecialchars($release['type'] ?? '') . "\n\n";
                $original_text .= "• <b>Название:</b> " . htmlspecialchars($release['name'] ?? '') . "\n";
            }
            
            $updated_text = $original_text . "\n\n" . $status_emoji . " <b>СТАТУС: {$status_text}</b>";
            if ($comment) {
                $updated_text .= "\n💬 <b>Комментарий:</b> " . htmlspecialchars($comment);
            }
            
            // Обновляем сообщение через прокси
            editMessageViaProxy($chat_id, $message_id, $updated_text);
            
            // Отправляем подтверждение
            $confirm_text = $new_status === 'approved' 
                ? "✅ Релиз одобрен!" 
                : "❌ Релиз отклонен!";
            if ($comment) {
                $confirm_text .= "\n💬 Комментарий сохранен.";
            }
            sendMessageViaProxy($chat_id, $confirm_text, null);
        }
    }
}

http_response_code(200);
echo 'OK';

// Функция для отправки ответа на callback
function sendCallbackAnswer($callback_id, $text) {
    $url = 'https://api.telegram.org/bot' . TELEGRAM_BOT_TOKEN . '/answerCallbackQuery';
    $data = [
        'callback_query_id' => $callback_id,
        'text' => $text,
        'show_alert' => false
    ];
    
    sendViaProxy($url, $data);
}

// Функция для отправки сообщения через прокси
function sendMessageViaProxy($chat_id, $text, $keyboard) {
    $url = 'https://api.telegram.org/bot' . TELEGRAM_BOT_TOKEN . '/sendMessage';
    $data = [
        'chat_id' => $chat_id,
        'text' => $text,
        'parse_mode' => 'HTML',
        'disable_web_page_preview' => true
    ];
    
    if ($keyboard) {
        $data['reply_markup'] = json_encode($keyboard);
    }
    
    sendViaProxy($url, $data);
}

// Функция для редактирования сообщения через прокси
function editMessageViaProxy($chat_id, $message_id, $text) {
    $url = 'https://api.telegram.org/bot' . TELEGRAM_BOT_TOKEN . '/editMessageText';
    $data = [
        'chat_id' => $chat_id,
        'message_id' => $message_id,
        'text' => $text,
        'parse_mode' => 'HTML',
        'disable_web_page_preview' => true
    ];
    
    sendViaProxy($url, $data);
}

// Функция для отправки через прокси
function sendViaProxy($url, $data) {
    $proxyData = [
        'api_key' => PROXY_API_KEY,
        'telegram_url' => $url,
        'telegram_data' => $data
    ];
    
    $ch = curl_init();
    curl_setopt($ch, CURLOPT_URL, PROXY_URL);
    curl_setopt($ch, CURLOPT_POST, true);
    curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($proxyData));
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
    curl_setopt($ch, CURLOPT_HTTPHEADER, ['Content-Type: application/json']);
    curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, false);
    curl_setopt($ch, CURLOPT_SSL_VERIFYHOST, false); // Отключаем проверку имени хоста в SSL
    curl_setopt($ch, CURLOPT_TIMEOUT, 30);
    
    curl_exec($ch);
    curl_close($ch);
}

