<?php
// Промежуточный прокси-сервис для отправки в Telegram
// Этот файл должен быть размещен на другом хостинге (cxrner.x10.network)
// который не блокирует Telegram API
// Автоматически закрепляет каждое новое сообщение в группе модерации

header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: POST');
header('Access-Control-Allow-Headers: Content-Type');

// Секретный ключ для защиты прокси
// ВАЖНО: Этот же ключ должен быть указан в api/telegram_send.php
$API_KEY = 'CXRNER_Proxy_2025_Secure_Key_12345!@#';

// Настройки Telegram (из основного проекта)
define('TELEGRAM_BOT_TOKEN', '7932680631:AAG3DW6gwg0Ccvuiq45aPVCSSWsOallp_Pk');
define('MODERATION_CHAT_ID', -1002117586464);

// Проверка метода запроса
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['success' => false, 'error' => 'Method not allowed']);
    exit;
}

// Получаем данные из JSON
$input = json_decode(file_get_contents('php://input'), true);

// Проверка API ключа
if (!isset($input['api_key']) || $input['api_key'] !== $API_KEY) {
    http_response_code(401);
    echo json_encode(['success' => false, 'error' => 'Unauthorized: Invalid API Key']);
    exit;
}

// Поддержка разных методов Telegram API
// Если передан telegram_url и telegram_data - используем их (для webhook)
// Иначе используем старый формат (message + keyboard)

if (isset($input['telegram_url']) && isset($input['telegram_data'])) {
    // Новый формат для разных методов API
    $url = $input['telegram_url'];
    $postData = $input['telegram_data'];
} elseif (isset($input['message'])) {
    // Старый формат для обратной совместимости
    $message = $input['message'];
    $keyboard = isset($input['keyboard']) ? $input['keyboard'] : null;
    
    $url = 'https://api.telegram.org/bot' . TELEGRAM_BOT_TOKEN . '/sendMessage';
    $postData = [
        'chat_id' => MODERATION_CHAT_ID,
        'text' => $message,
        'parse_mode' => 'HTML',
        'disable_web_page_preview' => true
    ];
    
    if ($keyboard) {
        $postData['reply_markup'] = json_encode($keyboard);
    }
} else {
    http_response_code(400);
    echo json_encode(['success' => false, 'error' => 'Invalid request: Missing message or telegram_url']);
    exit;
}

// Используем cURL для отправки
$ch = curl_init();
curl_setopt($ch, CURLOPT_URL, $url);
curl_setopt($ch, CURLOPT_POST, true);
curl_setopt($ch, CURLOPT_POSTFIELDS, http_build_query($postData));
curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, true);
curl_setopt($ch, CURLOPT_SSL_VERIFYHOST, 2);
curl_setopt($ch, CURLOPT_TIMEOUT, 30);
curl_setopt($ch, CURLOPT_CONNECTTIMEOUT, 10);

$response = curl_exec($ch);
$httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
$curlError = curl_error($ch);
curl_close($ch);

// Обработка ответа
if ($httpCode === 200 && $response) {
    $result = json_decode($response, true);
    if ($result && isset($result['ok']) && $result['ok']) {
        $message_id = $result['result']['message_id'] ?? 0;
        
        // Автоматически закрепляем сообщение в группе (только для sendMessage)
        if ($message_id > 0 && strpos($url, '/sendMessage') !== false) {
            $pinUrl = 'https://api.telegram.org/bot' . TELEGRAM_BOT_TOKEN . '/pinChatMessage';
            $pinData = [
                'chat_id' => MODERATION_CHAT_ID,
                'message_id' => $message_id,
                'disable_notification' => false
            ];
            
            $chPin = curl_init();
            curl_setopt($chPin, CURLOPT_URL, $pinUrl);
            curl_setopt($chPin, CURLOPT_POST, true);
            curl_setopt($chPin, CURLOPT_POSTFIELDS, http_build_query($pinData));
            curl_setopt($chPin, CURLOPT_RETURNTRANSFER, true);
            curl_setopt($chPin, CURLOPT_SSL_VERIFYPEER, true);
            curl_setopt($chPin, CURLOPT_SSL_VERIFYHOST, 2);
            curl_setopt($chPin, CURLOPT_TIMEOUT, 10);
            
            $pinResponse = curl_exec($chPin);
            $pinHttpCode = curl_getinfo($chPin, CURLINFO_HTTP_CODE);
            curl_close($chPin);
            
            if ($pinHttpCode === 200) {
                error_log("Telegram Proxy: Message pinned successfully (ID: $message_id)");
            } else {
                error_log("Telegram Proxy: Failed to pin message (ID: $message_id, HTTP: $pinHttpCode)");
            }
        }
        
        echo json_encode([
            'success' => true,
            'message_id' => $message_id
        ]);
    } else {
        http_response_code(500);
        echo json_encode([
            'success' => false,
            'error' => 'Telegram API error',
            'details' => $result
        ]);
    }
} else {
    http_response_code(500);
    echo json_encode([
        'success' => false,
        'error' => 'Connection error',
        'http_code' => $httpCode,
        'curl_error' => $curlError
    ]);
}
?>
