// Vercel Serverless Function для прокси Telegram API
// Разместите этот файл в папке api/ на Vercel

export default async function handler(req, res) {
    // Разрешаем только POST запросы
    if (req.method !== 'POST') {
        return res.status(405).json({ success: false, error: 'Method not allowed' });
    }

    // Секретный ключ для защиты
    const API_KEY = 'CXRNER_Proxy_2025_Secure_Key_12345!@#';
    
    // Проверка API ключа
    const receivedKey = req.body.api_key;
    if (receivedKey !== API_KEY) {
        return res.status(401).json({ success: false, error: 'Unauthorized: Invalid API Key' });
    }

    // Настройки Telegram
    const TELEGRAM_BOT_TOKEN = '7932680631:AAG3DW6gwg0Ccvuiq45aPVCSSWsOallp_Pk';
    const MODERATION_CHAT_ID = -1002117586464;

    try {
        let url, postData;

        // Поддержка разных методов Telegram API
        if (req.body.telegram_url && req.body.telegram_data) {
            // Новый формат для разных методов API
            url = req.body.telegram_url;
            postData = req.body.telegram_data;
        } else if (req.body.message) {
            // Старый формат для обратной совместимости
            const message = req.body.message;
            const keyboard = req.body.keyboard || null;
            
            url = `https://api.telegram.org/bot${TELEGRAM_BOT_TOKEN}/sendMessage`;
            postData = {
                chat_id: MODERATION_CHAT_ID,
                text: message,
                parse_mode: 'HTML',
                disable_web_page_preview: true
            };
            
            if (keyboard) {
                postData.reply_markup = JSON.stringify(keyboard);
            }
        } else {
            return res.status(400).json({ success: false, error: 'Invalid request: Missing message or telegram_url' });
        }

        // Отправляем запрос в Telegram API
        const response = await fetch(url, {
            method: 'POST',
            headers: {
                'Content-Type': 'application/x-www-form-urlencoded',
            },
            body: new URLSearchParams(postData).toString()
        });

        const result = await response.json();

        if (result.ok) {
            const message_id = result.result?.message_id || 0;
            
            // Автоматически закрепляем сообщение (только для sendMessage)
            if (message_id > 0 && url.includes('/sendMessage')) {
                try {
                    const pinUrl = `https://api.telegram.org/bot${TELEGRAM_BOT_TOKEN}/pinChatMessage`;
                    await fetch(pinUrl, {
                        method: 'POST',
                        headers: {
                            'Content-Type': 'application/x-www-form-urlencoded',
                        },
                        body: new URLSearchParams({
                            chat_id: MODERATION_CHAT_ID,
                            message_id: message_id,
                            disable_notification: false
                        }).toString()
                    });
                } catch (pinError) {
                    console.error('Error pinning message:', pinError);
                }
            }
            
            return res.status(200).json({
                success: true,
                message_id: message_id
            });
        } else {
            return res.status(500).json({
                success: false,
                error: 'Telegram API error',
                details: result
            });
        }
    } catch (error) {
        console.error('Proxy error:', error);
        return res.status(500).json({
            success: false,
            error: 'Connection error',
            details: error.message
        });
    }
}

