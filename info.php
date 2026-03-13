<?php
require_once 'config.php';
?>
<!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Информация про лейбл CXRNER MUSIC - CXRNER LINK</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Outfit:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="common-styles.css">
    <script src="https://cdnjs.cloudflare.com/ajax/libs/three.js/r128/three.min.js"></script>
    <script src="colorbends.js"></script>
    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; }
        body {
            font-family: 'Outfit', sans-serif;
            background: #0c0a14;
            color: #f8fafc;
            min-height: 100vh;
            position: relative;
            overflow-x: hidden;
        }
        body {
            padding-top: 0;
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
            max-width: 1400px;
            margin: 0 auto;
            position: relative;
            z-index: 1;
            padding: 20px;
            padding-top: 90px;
        }
        
        .page-header {
            text-align: center;
            margin-bottom: 40px;
            padding: 30px;
            background: rgba(26, 22, 37, 0.95);
            border-radius: 20px;
            border: 1px solid rgba(147, 51, 234, 0.3);
            backdrop-filter: blur(20px);
        }
        
        .page-header h1 {
            font-size: 2.5rem;
            font-weight: 800;
            background: linear-gradient(135deg, #c084fc, #9333ea);
            -webkit-background-clip: text;
            background-clip: text;
            -webkit-text-fill-color: transparent;
            margin-bottom: 10px;
        }
        
        .page-header p {
            color: #a1a1aa;
            font-size: 1.1rem;
        }
        
        .section {
            background: rgba(26, 22, 37, 0.95);
            border-radius: 20px;
            padding: 35px;
            margin-bottom: 30px;
            border: 1px solid rgba(147, 51, 234, 0.3);
            backdrop-filter: blur(20px);
        }
        
        .section-title {
            font-size: 2rem;
            font-weight: 700;
            color: #c084fc;
            margin-bottom: 25px;
            display: flex;
            align-items: center;
            gap: 12px;
        }
        
        .section-title i {
            font-size: 1.8rem;
        }
        
        .faq-item {
            margin-bottom: 15px;
            border: 1px solid rgba(147, 51, 234, 0.2);
            border-radius: 12px;
            overflow: hidden;
            background: rgba(12, 10, 20, 0.5);
            transition: all 0.3s ease;
        }
        
        .faq-item:hover {
            border-color: rgba(147, 51, 234, 0.4);
        }
        
        .faq-question {
            padding: 20px;
            cursor: pointer;
            display: flex;
            justify-content: space-between;
            align-items: center;
            font-weight: 600;
            color: #f8fafc;
            font-size: 1.1rem;
            transition: all 0.3s ease;
        }
        
        .faq-question:hover {
            background: rgba(147, 51, 234, 0.1);
        }
        
        .faq-question.active {
            color: #c084fc;
        }
        
        .faq-icon {
            transition: transform 0.3s ease;
            color: #c084fc;
            font-size: 1.2rem;
        }
        
        .faq-item.active .faq-icon {
            transform: rotate(180deg);
        }
        
        .faq-answer {
            max-height: 0;
            overflow: hidden;
            transition: max-height 0.3s ease, padding 0.3s ease;
            padding: 0 20px;
        }
        
        .faq-item.active .faq-answer {
            max-height: 1000px;
            padding: 0 20px 20px 20px;
        }
        
        .faq-answer-content {
            color: #a1a1aa;
            line-height: 1.8;
            font-size: 1rem;
        }
        
        .faq-answer-content ul {
            margin-left: 20px;
            margin-top: 10px;
        }
        
        .faq-answer-content li {
            margin-bottom: 8px;
        }
        
        .faq-answer-content strong {
            color: #c084fc;
        }
        
        .promo-steps {
            display: flex;
            flex-direction: column;
            gap: 25px;
        }
        
        .promo-step {
            background: rgba(12, 10, 20, 0.5);
            border: 1px solid rgba(147, 51, 234, 0.2);
            border-radius: 16px;
            padding: 25px;
            border-left: 4px solid #9333ea;
            transition: all 0.3s ease;
        }
        
        .promo-step:hover {
            border-color: rgba(147, 51, 234, 0.4);
            transform: translateX(5px);
        }
        
        .step-header {
            display: flex;
            align-items: center;
            gap: 15px;
            margin-bottom: 15px;
        }
        
        .step-number {
            font-size: 2rem;
            font-weight: 800;
            background: linear-gradient(135deg, #c084fc, #9333ea);
            -webkit-background-clip: text;
            background-clip: text;
            -webkit-text-fill-color: transparent;
            min-width: 50px;
        }
        
        .step-title {
            font-size: 1.3rem;
            font-weight: 700;
            color: #c084fc;
        }
        
        .step-content {
            color: #a1a1aa;
            line-height: 1.8;
            font-size: 1rem;
            margin-left: 65px;
        }
        
        .step-content ul {
            margin-left: 20px;
            margin-top: 10px;
        }
        
        .step-content li {
            margin-bottom: 8px;
        }
        
        .step-content strong {
            color: #c084fc;
        }
        
        .highlight-box {
            background: linear-gradient(135deg, rgba(147, 51, 234, 0.1), rgba(168, 85, 247, 0.1));
            border: 1px solid rgba(147, 51, 234, 0.3);
            border-radius: 12px;
            padding: 20px;
            margin: 20px 0;
        }
        
        .highlight-box h4 {
            color: #c084fc;
            font-size: 1.2rem;
            margin-bottom: 10px;
            display: flex;
            align-items: center;
            gap: 10px;
        }
        
        .highlight-box ul {
            margin-left: 20px;
            color: #a1a1aa;
        }
        
        .highlight-box li {
            margin-bottom: 8px;
        }
        
        .info-box {
            background: rgba(255, 193, 7, 0.1);
            border: 1px solid rgba(255, 193, 7, 0.3);
            border-radius: 12px;
            padding: 20px;
            margin: 20px 0;
            border-left: 4px solid #ffc107;
        }
        
        .info-box strong {
            color: #ffc107;
            display: block;
            margin-bottom: 10px;
            font-size: 1.1rem;
        }
        
        .info-box p {
            color: #a1a1aa;
            line-height: 1.8;
        }
        
        .back-link {
            display: inline-flex;
            align-items: center;
            gap: 10px;
            color: #c084fc;
            text-decoration: none;
            font-weight: 600;
            margin-bottom: 30px;
            padding: 12px 24px;
            background: rgba(147, 51, 234, 0.1);
            border: 1px solid rgba(147, 51, 234, 0.3);
            border-radius: 12px;
            transition: all 0.3s ease;
        }
        
        .back-link:hover {
            background: rgba(147, 51, 234, 0.2);
            transform: translateX(-5px);
        }
        
        @media (max-width: 768px) {
            .container {
                padding-top: 120px;
            }
            .page-header h1 {
                font-size: 1.8rem;
            }
            
            .section {
                padding: 20px;
            }
            
            .section-title {
                font-size: 1.5rem;
            }
            
            .step-content {
                margin-left: 0;
                margin-top: 15px;
            }
            
            .step-header {
                flex-direction: column;
                align-items: flex-start;
            }
        }
    </style>
</head>
<body>
    <div class="top-bar"></div>
    <header class="modern-header" id="mainHeader">
        <div class="modern-header-content">
            <button class="mobile-menu-toggle" id="mobileMenuToggle" onclick="toggleMobileMenu()">
                <i class="fas fa-bars" id="menuIcon"></i>
            </button>
            <a href="<?= isLoggedIn() ? 'panel.html' : 'home.php' ?>" class="logo-section">
                <div class="logo-icon"><i class="fas fa-link"></i></div>
                <span class="logo-text">CXRNER LINK</span>
            </a>
            <nav class="nav-menu" id="navMenu">
                <?php if (isLoggedIn()): ?>
                    <a href="panel.html" class="nav-link"><i class="fas fa-th-large"></i> Панель</a>
                    <a href="submit_release.php" class="nav-link"><i class="fas fa-paper-plane"></i> Отправить релиз</a>
                    <a href="cabinet.php" class="nav-link"><i class="fas fa-user-circle"></i> Кабинет</a>
                    <a href="info.php" class="btn-info">
                        <span class="btn-info-icon"><i class="fas fa-info-circle"></i></span>
                        <span class="btn-info-text">О лейбле</span>
                        <span class="btn-info-shine"></span>
                    </a>
                    <a href="donate.php" class="nav-link"><i class="fas fa-heart"></i> Поддержать</a>
                    <a href="logout.php" class="nav-btn-secondary"><i class="fas fa-sign-out-alt"></i> Выход</a>
                <?php else: ?>
                    <a href="home.php" class="nav-link"><i class="fas fa-home"></i> Главная</a>
                    <a href="login.php" class="nav-link"><i class="fas fa-sign-in-alt"></i> Вход</a>
                    <a href="register.php" class="nav-link"><i class="fas fa-user-plus"></i> Регистрация</a>
                    <a href="info.php" class="btn-info">
                        <span class="btn-info-icon"><i class="fas fa-info-circle"></i></span>
                        <span class="btn-info-text">О лейбле</span>
                        <span class="btn-info-shine"></span>
                    </a>
                    <a href="donate.php" class="nav-link"><i class="fas fa-heart"></i> Поддержать</a>
                <?php endif; ?>
            </nav>
        </div>
    </header>
    <div class="color-bends-container" id="colorBendsBg"></div>
    
    <div class="container">
        <a href="panel.html" class="back-link">
            <i class="fas fa-arrow-left"></i> Вернуться в панель
        </a>
        
        <div class="page-header">
            <h1><i class="fas fa-info-circle"></i> Информация про лейбл CXRNER MUSIC</h1>
            <p>Всё, что нужно знать о работе с лейблом</p>
        </div>
        
        <!-- Основной FAQ -->
        <div class="section">
            <h2 class="section-title">
                <i class="fas fa-question-circle"></i> Часто Задаваемые Вопросы (FAQ)
            </h2>
            
            <div class="faq-item">
                <div class="faq-question">
                    <span>1. Какой процент роялти?</span>
                    <i class="fas fa-chevron-down faq-icon"></i>
                </div>
                <div class="faq-answer">
                    <div class="faq-answer-content">
                        Мы работаем по системе <strong>70/30</strong> в пользу артиста.<br><br>
                        <strong>70%</strong> — ваши,<br>
                        <strong>30%</strong> — лейблу (работа, развитие, промо).
                    </div>
                </div>
            </div>
            
            <div class="faq-item">
                <div class="faq-question">
                    <span>2. С какими жанрами работает лейбл?</span>
                    <i class="fas fa-chevron-down faq-icon"></i>
                </div>
                <div class="faq-answer">
                    <div class="faq-answer-content">
                        Мы принимаем <strong>все жанры</strong> — никаких ограничений нет.
                    </div>
                </div>
            </div>
            
            <div class="faq-item">
                <div class="faq-question">
                    <span>3. Можно ли выпускаться в другом лейбле одновременно?</span>
                    <i class="fas fa-chevron-down faq-icon"></i>
                </div>
                <div class="faq-answer">
                    <div class="faq-answer-content">
                        Да, наш контракт <strong>не ограничивает</strong> релизы на других лейблах.
                    </div>
                </div>
            </div>
            
            <div class="faq-item">
                <div class="faq-question">
                    <span>4. Есть ли бесплатное промо?</span>
                    <i class="fas fa-chevron-down faq-icon"></i>
                </div>
                <div class="faq-answer">
                    <div class="faq-answer-content">
                        Да, лейбл делает бесплатную промо-подачу, если соблюдены условия:<br><br>
                        <strong>Условия:</strong>
                        <ul>
                            <li>релиз запланирован минимум за 3–4 недели;</li>
                            <li>качественная обложка;</li>
                            <li>хорошее звучание;</li>
                            <li>полностью готовый материал.</li>
                        </ul>
                        <br>
                        Если релиз не соответствует требованиям — промо не проводится.
                    </div>
                </div>
            </div>
            
            <div class="faq-item">
                <div class="faq-question">
                    <span>5. Требования к отгрузке релиза</span>
                    <i class="fas fa-chevron-down faq-icon"></i>
                </div>
                <div class="faq-answer">
                    <div class="faq-answer-content">
                        <ul>
                            <li>трек финальный и готов к выпуску;</li>
                            <li>обязательно предоставить скриншот проекта как подтверждение авторства.</li>
                        </ul>
                    </div>
                </div>
            </div>
            
            <div class="faq-item">
                <div class="faq-question">
                    <span>6. Можно ли получить нотку YouTube / верификацию TikTok?</span>
                    <i class="fas fa-chevron-down faq-icon"></i>
                </div>
                <div class="faq-answer">
                    <div class="faq-answer-content">
                        Да. Писать администрации:<br><br>
                        <strong>@kazumaiq</strong>
                    </div>
                </div>
            </div>
            
            <div class="faq-item">
                <div class="faq-question">
                    <span>7. Даты выплат за квартал</span>
                    <i class="fas fa-chevron-down faq-icon"></i>
                </div>
                <div class="faq-answer">
                    <div class="faq-answer-content">
                        <ul>
                            <li><strong>15 марта</strong> — за осень</li>
                            <li><strong>15 июня</strong> — за зиму</li>
                            <li><strong>15 сентября</strong> — за весну</li>
                            <li><strong>15 декабря</strong> — за лето</li>
                        </ul>
                    </div>
                </div>
            </div>
            
            <div class="faq-item">
                <div class="faq-question">
                    <span>8. Как залить трек через лейбл?</span>
                    <i class="fas fa-chevron-down faq-icon"></i>
                </div>
                <div class="faq-answer">
                    <div class="faq-answer-content">
                        Отправить релиз через бота:<br>
                        <strong>@CXNER_MUSIC_Bot</strong><br><br>
                        Или же через наш сайт:<br>
                        <strong>https://cxrnerlink.ct.ws/login.php</strong>
                    </div>
                </div>
            </div>
            
            <div class="faq-item">
                <div class="faq-question">
                    <span>9. Сколько длится модерация?</span>
                    <i class="fas fa-chevron-down faq-icon"></i>
                </div>
                <div class="faq-answer">
                    <div class="faq-answer-content">
                        До <strong>72 часов</strong>, обычно быстрее.
                    </div>
                </div>
            </div>
            
            <div class="faq-item">
                <div class="faq-question">
                    <span>10. За сколько дней ставить дату релиза?</span>
                    <i class="fas fa-chevron-down faq-icon"></i>
                </div>
                <div class="faq-answer">
                    <div class="faq-answer-content">
                        Минимум за <strong>5 дней</strong>, лучше больше.
                    </div>
                </div>
            </div>
        </div>
        
        <!-- Как работает промо -->
        <div class="section">
            <h2 class="section-title">
                <i class="fas fa-rocket"></i> Как работает промо: подробное объяснение
            </h2>
            
            <div class="promo-steps">
                <div class="promo-step">
                    <div class="step-header">
                        <div class="step-number">1️⃣</div>
                        <div class="step-title">Вы заранее отправляете релиз</div>
                    </div>
                    <div class="step-content">
                        Идеально: за <strong>7–14 дней</strong>, чтобы площадки успели рассмотреть трек.
                    </div>
                </div>
                
                <div class="promo-step">
                    <div class="step-header">
                        <div class="step-number">2️⃣</div>
                        <div class="step-title">Лейбл оформляет промо-подачу</div>
                    </div>
                    <div class="step-content">
                        Лейбл заполняет:
                        <ul>
                            <li>описание трека;</li>
                            <li>настроение/вайб;</li>
                            <li>ваши соцсети;</li>
                            <li>достижения;</li>
                            <li>планы на продвижение.</li>
                        </ul>
                        <br>
                        <strong>Важно:</strong> лейбл только отправляет форму, решения не принимает.
                    </div>
                </div>
                
                <div class="promo-step">
                    <div class="step-header">
                        <div class="step-number">3️⃣</div>
                        <div class="step-title">Трек рассматривают редакторы</div>
                    </div>
                    <div class="step-content">
                        Ваш релиз попадает в редакционную систему площадок.<br><br>
                        <div class="info-box">
                            <strong>❗ Редакция сама решает, будет трек в плейлистах или нет.</strong>
                            <p>Ни лейбл, ни артист не могут повлиять на решение.</p>
                        </div>
                        <br>
                        Проверяется:
                        <ul>
                            <li>качество музыки;</li>
                            <li>уникальность;</li>
                            <li>актуальность звучания;</li>
                            <li>активность артиста;</li>
                            <li>реакция слушателей.</li>
                        </ul>
                    </div>
                </div>
                
                <div class="promo-step">
                    <div class="step-header">
                        <div class="step-number">4️⃣</div>
                        <div class="step-title">Даже идеальная подача — не гарантия</div>
                    </div>
                    <div class="step-content">
                        Промо увеличивает шансы, но <strong>не гарантирует</strong> плейлистинг.
                    </div>
                </div>
                
                <div class="promo-step">
                    <div class="step-header">
                        <div class="step-number">5️⃣</div>
                        <div class="step-title">Алгоритмы работают в день релиза</div>
                    </div>
                    <div class="step-content">
                        Если трек слушают, сохраняют, дослушивают — он улетает выше.
                    </div>
                </div>
            </div>
            
            <div class="highlight-box">
                <h4><i class="fas fa-star"></i> Промо важно, потому что оно:</h4>
                <ul>
                    <li>показывает вас редакции;</li>
                    <li>повышает шансы на попадание в плейлисты;</li>
                    <li>делает релиз более заметным;</li>
                    <li>не гарантирует размещения — всё решает трек.</li>
                </ul>
            </div>
        </div>
        
        <!-- Дополнительные вопросы -->
        <div class="section">
            <h2 class="section-title">
                <i class="fas fa-plus-circle"></i> Дополнительные Часто Задаваемые Вопросы (FAQ)
            </h2>
            
            <div class="faq-item">
                <div class="faq-question">
                    <span>11. Можно ли менять данные релиза после отправки?</span>
                    <i class="fas fa-chevron-down faq-icon"></i>
                </div>
                <div class="faq-answer">
                    <div class="faq-answer-content">
                        Да, но только <strong>до момента модерации</strong>.
                    </div>
                </div>
            </div>
            
            <div class="faq-item">
                <div class="faq-question">
                    <span>12. Можно ли удалить релиз?</span>
                    <i class="fas fa-chevron-down faq-icon"></i>
                </div>
                <div class="faq-answer">
                    <div class="faq-answer-content">
                        Да, удаление выполняется через <strong>поддержку</strong>.
                    </div>
                </div>
            </div>
            
            <div class="faq-item">
                <div class="faq-question">
                    <span>13. Делает ли лейбл платное продвижение?</span>
                    <i class="fas fa-chevron-down faq-icon"></i>
                </div>
                <div class="faq-answer">
                    <div class="faq-answer-content">
                        Да, но это <strong>обсуждается индивидуально</strong>.
                    </div>
                </div>
            </div>
            
            <div class="faq-item">
                <div class="faq-question">
                    <span>14. Если мой релиз не прошёл модерацию — что делать?</span>
                    <i class="fas fa-chevron-down faq-icon"></i>
                </div>
                <div class="faq-answer">
                    <div class="faq-answer-content">
                        Вы получите <strong>причину отказа</strong>.<br>
                        Исправляете — отправляете повторно.
                    </div>
                </div>
            </div>
            
            <div class="faq-item">
                <div class="faq-question">
                    <span>15. Где смотреть статистику по прослушиваниям?</span>
                    <i class="fas fa-chevron-down faq-icon"></i>
                </div>
                <div class="faq-answer">
                    <div class="faq-answer-content">
                        Даём статистику <strong>по запросу</strong>.
                    </div>
                </div>
            </div>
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
                    density: isMobile ? 0.5 : 1,
                    speed: isMobile ? 0.3 : 0.5,
                    wireframe: false
                });
            }
            
            if (document.readyState === 'loading') {
                document.addEventListener('DOMContentLoaded', initColorBends);
            } else {
                initColorBends();
            }
        })();
        
        // FAQ Accordion
        document.querySelectorAll('.faq-question').forEach(question => {
            question.addEventListener('click', function() {
                const faqItem = this.parentElement;
                const isActive = faqItem.classList.contains('active');
                
                // Закрываем все остальные
                document.querySelectorAll('.faq-item').forEach(item => {
                    item.classList.remove('active');
                    item.querySelector('.faq-question').classList.remove('active');
                });
                
                // Открываем/закрываем текущий
                if (!isActive) {
                    faqItem.classList.add('active');
                    this.classList.add('active');
                }
            });
        });
        
        // Мобильное меню
        function toggleMobileMenu() {
            const navMenu = document.getElementById('navMenu');
            const toggleBtn = document.getElementById('mobileMenuToggle');
            const menuIcon = document.getElementById('menuIcon');
            
            navMenu.classList.toggle('active');
            toggleBtn.classList.toggle('active');
            
            if (navMenu.classList.contains('active')) {
                menuIcon.classList.remove('fa-bars');
                menuIcon.classList.add('fa-times');
            } else {
                menuIcon.classList.remove('fa-times');
                menuIcon.classList.add('fa-bars');
            }
        }
        
        // Закрытие меню при клике вне его
        document.addEventListener('click', function(event) {
            const navMenu = document.getElementById('navMenu');
            const toggleBtn = document.getElementById('mobileMenuToggle');
            
            if (window.innerWidth <= 768 && navMenu && toggleBtn) {
                if (!navMenu.contains(event.target) && !toggleBtn.contains(event.target)) {
                    navMenu.classList.remove('active');
                    toggleBtn.classList.remove('active');
                    const menuIcon = document.getElementById('menuIcon');
                    if (menuIcon) {
                        menuIcon.classList.remove('fa-times');
                        menuIcon.classList.add('fa-bars');
                    }
                }
            }
        });
        
        // Скрытие/показ хедера при скролле на мобильных
        let lastScrollTop = 0;
        const header = document.getElementById('mainHeader');
        
        if (window.innerWidth <= 768 && header) {
            window.addEventListener('scroll', function() {
                const scrollTop = window.pageYOffset || document.documentElement.scrollTop;
                
                if (scrollTop > lastScrollTop && scrollTop > 100) {
                    // Скролл вниз
                    header.classList.add('hidden');
                } else {
                    // Скролл вверх
                    header.classList.remove('hidden');
                }
                
                lastScrollTop = scrollTop <= 0 ? 0 : scrollTop;
            }, false);
        }
    </script>
</body>
</html>

