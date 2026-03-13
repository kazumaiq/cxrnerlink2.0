<!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Поддержать проект - CXRNER MUSIC</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Outfit:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">
    <script src="https://cdnjs.cloudflare.com/ajax/libs/three.js/r128/three.min.js"></script>
    <script src="colorbends.js"></script>
    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; }
        body {
            font-family: 'Outfit', sans-serif;
            background: #0c0a14;
            color: #f8fafc;
            min-height: 100vh;
            padding: 20px;
            position: relative;
            overflow-x: hidden;
        }
        .color-bends-container {
            position: fixed;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            z-index: 0;
            pointer-events: none;
        }
        .container {
            max-width: 900px;
            margin: 0 auto;
            position: relative;
            z-index: 1;
        }
        .header {
            text-align: center;
            margin-bottom: 40px;
            padding: 30px 20px;
        }
        .header h1 {
            font-size: 2.5rem;
            color: #c084fc;
            margin-bottom: 15px;
            font-weight: 700;
        }
        .header p {
            font-size: 1.1rem;
            color: #a1a1aa;
            line-height: 1.6;
        }
        .donate-section {
            background: rgba(26, 22, 37, 0.95);
            border-radius: 24px;
            padding: 40px;
            border: 1px solid rgba(147, 51, 234, 0.3);
            backdrop-filter: blur(20px);
            margin-bottom: 30px;
        }
        .donate-intro {
            text-align: center;
            margin-bottom: 40px;
        }
        .donate-intro h2 {
            font-size: 1.8rem;
            color: #c084fc;
            margin-bottom: 15px;
        }
        .donate-intro p {
            font-size: 1.1rem;
            color: #a1a1aa;
            line-height: 1.8;
        }
        .payment-methods {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(280px, 1fr));
            gap: 20px;
            margin-bottom: 30px;
        }
        .payment-card {
            background: rgba(12, 10, 20, 0.5);
            border-radius: 16px;
            padding: 25px;
            border: 1px solid rgba(147, 51, 234, 0.2);
            transition: all 0.3s ease;
        }
        .payment-card:hover {
            border-color: rgba(147, 51, 234, 0.5);
            transform: translateY(-2px);
        }
        .payment-icon {
            font-size: 2.5rem;
            margin-bottom: 15px;
            color: #c084fc;
        }
        .payment-title {
            font-size: 1.2rem;
            font-weight: 600;
            margin-bottom: 10px;
            color: #f8fafc;
        }
        .payment-details {
            color: #a1a1aa;
            font-size: 0.95rem;
            margin-bottom: 15px;
            word-break: break-all;
        }
        .copy-btn {
            background: linear-gradient(135deg, #9333ea, #7e22ce);
            color: white;
            border: none;
            border-radius: 8px;
            padding: 8px 16px;
            cursor: pointer;
            font-size: 0.9rem;
            font-weight: 600;
            transition: transform 0.2s;
            width: 100%;
        }
        .copy-btn:hover {
            transform: translateY(-2px);
        }
        .copy-btn.copied {
            background: #4caf50;
        }
        .footer-message {
            text-align: center;
            padding: 30px 20px;
            background: rgba(26, 22, 37, 0.95);
            border-radius: 24px;
            border: 1px solid rgba(147, 51, 234, 0.3);
        }
        .footer-message p {
            font-size: 1.1rem;
            color: #a1a1aa;
            line-height: 1.8;
            margin-bottom: 15px;
        }
        .footer-message .highlight {
            color: #c084fc;
            font-weight: 600;
        }
        .back-link {
            display: inline-flex;
            align-items: center;
            gap: 8px;
            color: #c084fc;
            text-decoration: none;
            margin-bottom: 30px;
            transition: opacity 0.2s;
        }
        .back-link:hover {
            opacity: 0.8;
        }
        @media (max-width: 768px) {
            .header h1 { font-size: 2rem; }
            .donate-section { padding: 25px; }
            .payment-methods { grid-template-columns: 1fr; }
        }
    </style>
</head>
<body>
    <div class="color-bends-container" id="colorBendsBg"></div>
    <div class="container">
        <a href="panel.html" class="back-link">
            <i class="fas fa-arrow-left"></i> Вернуться в панель
        </a>
        
        <div class="header">
            <h1>💜 Поддержать CXRNER MUSIC</h1>
            <p>Мы не просим — но будем благодарны каждому, кто решит вложиться в развитие проекта</p>
        </div>
        
        <div class="donate-section">
            <div class="donate-intro">
                <h2>Хочешь нас поддержать?</h2>
                <p>Любая сумма — это не просто цифры.<br>Это — звук, свет, сцена и движение вперёд.</p>
            </div>
            
            <div class="payment-methods">
                <div class="payment-card">
                    <div class="payment-icon">💳</div>
                    <div class="payment-title">Карта MIR</div>
                    <div class="payment-details" id="mir-card">2200 7004 9056 2443</div>
                    <button class="copy-btn" onclick="copyToClipboard('mir-card', this)">
                        <i class="fas fa-copy"></i> Копировать
                    </button>
                </div>
                
                <div class="payment-card">
                    <div class="payment-icon">💳</div>
                    <div class="payment-title">Карта VISA</div>
                    <div class="payment-details" id="visa-card">4177 4901 8116 9097</div>
                    <button class="copy-btn" onclick="copyToClipboard('visa-card', this)">
                        <i class="fas fa-copy"></i> Копировать
                    </button>
                </div>
                
                <div class="payment-card">
                    <div class="payment-icon">💰</div>
                    <div class="payment-title">Boosty</div>
                    <div class="payment-details" id="boosty-link">https://boosty.to/cxrnermusic/donate</div>
                    <button class="copy-btn" onclick="copyToClipboard('boosty-link', this)">
                        <i class="fas fa-copy"></i> Копировать
                    </button>
                </div>
                
                <div class="payment-card">
                    <div class="payment-icon">📈</div>
                    <div class="payment-title">Крипта (USDT TRC20)</div>
                    <div class="payment-details" id="crypto-address">TW5awCiuhfpAoLGvu1WXXWzKHbgEEDbv1x</div>
                    <button class="copy-btn" onclick="copyToClipboard('crypto-address', this)">
                        <i class="fas fa-copy"></i> Копировать
                    </button>
                </div>
            </div>
        </div>
        
        <div class="footer-message">
            <p>🎧 <span class="highlight">Любая сумма</span> — это не просто цифры.</p>
            <p>Это — звук, свет, сцена и движение вперёд.</p>
            <p style="margin-top: 20px; font-size: 1.2rem; color: #c084fc;">
                Спасибо, что вы с нами.<br>
                <strong>— CXRNER MUSIC 💜</strong>
            </p>
        </div>
    </div>
    
    <script>
        // ColorBends фон
        (function() {
            function initColorBends() {
                const container = document.getElementById('colorBendsBg');
                if (!container) return;
                
                if (typeof THREE === 'undefined' || typeof ColorBends === 'undefined') {
                    container.style.background = 'linear-gradient(135deg, rgba(255, 92, 122, 0.1), rgba(138, 92, 255, 0.1), rgba(0, 255, 209, 0.1))';
                    return;
                }
                
                const isMobile = window.innerWidth <= 768;
                
                new ColorBends(container, {
                    colors: ["#ff5c7a", "#8a5cff", "#00ffd1"],
                    rotation: 30,
                    speed: isMobile ? 0.2 : 0.3,
                    scale: isMobile ? 1.0 : 1.2,
                    frequency: isMobile ? 1.2 : 1.4,
                    warpStrength: isMobile ? 1.0 : 1.2,
                    mouseInfluence: isMobile ? 0.5 : 0.8,
                    parallax: isMobile ? 0.3 : 0.6,
                    noise: isMobile ? 0.05 : 0.08,
                    transparent: false,
                    autoRotate: 0
                });
            }
            
            if (document.readyState === 'loading') {
                document.addEventListener('DOMContentLoaded', initColorBends);
            } else {
                initColorBends();
            }
        })();
        
        function copyToClipboard(elementId, button) {
            const element = document.getElementById(elementId);
            const text = element.textContent.trim();
            
            navigator.clipboard.writeText(text).then(() => {
                const originalText = button.innerHTML;
                button.innerHTML = '<i class="fas fa-check"></i> Скопировано!';
                button.classList.add('copied');
                
                setTimeout(() => {
                    button.innerHTML = originalText;
                    button.classList.remove('copied');
                }, 2000);
            }).catch(err => {
                console.error('Ошибка копирования:', err);
                alert('Не удалось скопировать. Скопируйте вручную: ' + text);
            });
        }
    </script>
</body>
</html>

