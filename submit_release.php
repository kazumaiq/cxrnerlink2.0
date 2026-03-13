<?php
require_once 'config.php';

if (!isLoggedIn()) {
    header('Location: login.php');
    exit;
}

$error = '';
$success = '';

// Включаем отображение ошибок для отладки (удалите в продакшене)
error_reporting(E_ALL);
ini_set('display_errors', 0); // Не показываем ошибки пользователю, но логируем
ini_set('log_errors', 1);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    error_log("Submit release: POST request received");
    $type = $_POST['type'] ?? '';
    $name = trim($_POST['name'] ?? '');
    $nick = trim($_POST['nick'] ?? '');
    $fio = trim($_POST['fio'] ?? '');
    $date = trim($_POST['date'] ?? '');
    $version = trim($_POST['version'] ?? '');
    $genre = trim($_POST['genre'] ?? '');
    $link = trim($_POST['link'] ?? '');
    $mat = $_POST['mat'] ?? 'Нет';
    $promo = trim($_POST['promo'] ?? '');
    $comment = trim($_POST['comment'] ?? '');
    $tg = trim($_POST['tg'] ?? '');
    $tracklist = trim($_POST['tracklist'] ?? '');
    
    if (empty($name) || empty($nick) || empty($fio) || empty($date) || empty($genre) || empty($link) || empty($tg)) {
        $error = 'Заполните все обязательные поля';
    } else {
        // Преобразуем дату из ДД.ММ.ГГГГ в YYYY-MM-DD для базы данных
        try {
            $date_parts = explode('.', $date);
            if (count($date_parts) === 3) {
                $date_db = $date_parts[2] . '-' . $date_parts[1] . '-' . $date_parts[0];
                $date_obj = new DateTime($date_db);
                $min_days = $type === 'сингл' ? 5 : 7;
                $min_date = new DateTime('+' . $min_days . ' days');
                
                if ($date_obj < $min_date) {
                    $error = "Дата релиза должна быть минимум через {$min_days} дней";
                } else {
                    // Отправляем в Telegram
                    try {
                        error_log("Submit release: Attempting to require telegram_send.php");
                        $telegram_file = __DIR__ . '/api/telegram_send.php';
                        
                        if (!file_exists($telegram_file)) {
                            throw new Exception('Файл api/telegram_send.php не найден по пути: ' . $telegram_file);
                        }
                        
                        require_once $telegram_file;
                        
                        if (!function_exists('sendToModeration')) {
                            throw new Exception('Функция sendToModeration не найдена в файле api/telegram_send.php');
                        }
                        
                        error_log("Submit release: Calling sendToModeration with user_id: " . getUserId());
                        
                        $result = sendToModeration([
                            'type' => $type,
                            'name' => $name,
                            'nick' => $nick,
                            'fio' => $fio,
                            'date' => $date_db, // Для базы данных
                            'date_display' => $date, // Для отображения
                            'version' => $version ?: 'Оригинал',
                            'genre' => $genre,
                            'link' => $link,
                            'mat' => $mat,
                            'promo' => $promo,
                            'comment' => $comment,
                            'tg' => $tg,
                            'tracklist' => $tracklist,
                            'user_id' => getUserId(),
                            'username' => $_SESSION['username'] ?? 'Unknown'
                        ]);
                        
                        error_log("Submit release: Result from sendToModeration: " . json_encode($result));
                        
                        if ($result && isset($result['success']) && $result['success']) {
                            $success = 'Релиз успешно отправлен на модерацию! Ожидайте 12-72 часа.';
                            if (isset($result['warning'])) {
                                $success .= ' ' . $result['warning'];
                            }
                            // Очищаем форму
                            $_POST = [];
                        } else {
                            $error_msg = $result['error'] ?? 'Неизвестная ошибка';
                            $error = 'Ошибка при отправке: ' . $error_msg;
                            error_log("Submit release error: " . $error_msg);
                            if (isset($result['debug'])) {
                                error_log("Submit release debug: " . $result['debug']);
                            }
                        }
                    } catch (Exception $e) {
                        $error = 'Ошибка: ' . $e->getMessage();
                        error_log("Submit release exception: " . $e->getMessage());
                        error_log("Submit release stack trace: " . $e->getTraceAsString());
                    } catch (Error $e) {
                        $error = 'Критическая ошибка: ' . $e->getMessage();
                        error_log("Submit release fatal error: " . $e->getMessage());
                        error_log("Submit release stack trace: " . $e->getTraceAsString());
                    }
                }
            } else {
                $error = 'Неверный формат даты. Используйте: ДД.ММ.ГГГГ';
            }
        } catch (Exception $e) {
            $error = 'Неверный формат даты. Используйте: ДД.ММ.ГГГГ';
        }
    }
}
?>
<!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Отправить релиз - CXRNER LINK</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Outfit:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="common-styles.css">
    <script src="https://cdnjs.cloudflare.com/ajax/libs/three.js/r128/three.min.js"></script>
    <script src="https://cdnjs.cloudflare.com/ajax/libs/gsap/3.12.2/gsap.min.js"></script>
    <script src="colorbends.js"></script>
    <script src="masonry-stagger.js"></script>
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
            animation: fadeInUp 0.8s ease-out;
        }
        .page-header h1 {
            color: #c084fc;
            font-size: 2.5rem;
            margin-bottom: 10px;
            background: linear-gradient(135deg, #c084fc, #9333ea);
            -webkit-background-clip: text;
            background-clip: text;
            -webkit-text-fill-color: transparent;
        }
        .page-header a {
            color: #c084fc;
            text-decoration: none;
            display: inline-flex;
            align-items: center;
            gap: 8px;
            margin-top: 10px;
            transition: all 0.3s ease;
        }
        .page-header a:hover {
            color: #9333ea;
            transform: translateX(-5px);
        }
        .form-card {
            background: rgba(26, 22, 37, 0.95);
            border-radius: 20px;
            padding: 40px;
            border: 1px solid rgba(147, 51, 234, 0.2);
            backdrop-filter: blur(20px);
            animation: fadeInUp 0.8s ease-out 0.2s both;
        }
        .form-group {
            margin-bottom: 25px;
        }
        label {
            display: block;
            margin-bottom: 8px;
            color: #a1a1aa;
            font-weight: 500;
        }
        .required {
            color: #ff4444;
        }
        input[type="text"],
        textarea,
        select {
            width: 100%;
            padding: 14px;
            background: #0c0a14;
            border: 2px solid rgba(147, 51, 234, 0.2);
            border-radius: 12px;
            color: #f8fafc;
            font-size: 16px;
            font-family: inherit;
        }
        input:focus, textarea:focus, select:focus {
            outline: none;
            border-color: #9333ea;
        }
        textarea {
            min-height: 100px;
            resize: vertical;
        }
        .radio-group {
            display: flex;
            gap: 20px;
            margin-top: 10px;
        }
        .radio-option {
            display: flex;
            align-items: center;
            gap: 8px;
        }
        .radio-option input[type="radio"] {
            width: auto;
        }
        .btn {
            width: 100%;
            padding: 16px;
            background: linear-gradient(135deg, #9333ea, #7e22ce);
            color: white;
            border: none;
            border-radius: 12px;
            font-size: 18px;
            font-weight: 600;
            cursor: pointer;
            margin-top: 20px;
            transition: transform 0.2s;
        }
        .btn:hover {
            transform: translateY(-2px);
        }
        .error {
            color: #ff4444;
            margin-bottom: 20px;
            padding: 15px;
            background: rgba(255, 68, 68, 0.1);
            border-radius: 12px;
            border: 1px solid rgba(255, 68, 68, 0.3);
        }
        .success {
            color: #10b981;
            margin-bottom: 20px;
            padding: 15px;
            background: rgba(16, 185, 129, 0.1);
            border-radius: 12px;
            border: 1px solid rgba(16, 185, 129, 0.3);
        }
        .help-text {
            font-size: 0.9rem;
            color: #71717a;
            margin-top: 5px;
        }
        @media (max-width: 768px) {
            .container {
                padding-top: 120px;
            }
            .form-card {
                padding: 20px;
            }
            .page-header h1 {
                font-size: 2rem;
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
            <a href="panel.html" class="logo-section">
                <div class="logo-icon"><i class="fas fa-link"></i></div>
                <span class="logo-text">CXRNER LINK</span>
            </a>
            <nav class="nav-menu" id="navMenu">
                <a href="panel.html" class="nav-link"><i class="fas fa-th-large"></i> Панель</a>
                <a href="cabinet.php" class="nav-link"><i class="fas fa-user-circle"></i> Кабинет</a>
                <a href="info.php" class="btn-info">
                    <span class="btn-info-icon"><i class="fas fa-info-circle"></i></span>
                    <span class="btn-info-text">О лейбле</span>
                    <span class="btn-info-shine"></span>
                </a>
                <a href="donate.php" class="nav-link"><i class="fas fa-heart"></i> Поддержать</a>
                <a href="logout.php" class="nav-btn-secondary"><i class="fas fa-sign-out-alt"></i> Выход</a>
            </nav>
        </div>
    </header>
    <div class="color-bends-container" id="colorBendsBg"></div>
    <div class="container">
        <div class="page-header">
            <h1><i class="fas fa-paper-plane"></i> Отправить релиз</h1>
            <a href="panel.html"><i class="fas fa-arrow-left"></i> Вернуться в панель</a>
        </div>
        
        <div class="form-card">
            <?php if ($error): ?>
                <div class="error"><i class="fas fa-exclamation-circle"></i> <?= htmlspecialchars($error) ?></div>
            <?php endif; ?>
            <?php if ($success): ?>
                <div class="success"><i class="fas fa-check-circle"></i> <?= htmlspecialchars($success) ?></div>
            <?php endif; ?>
            
            <form method="POST">
                <div class="form-group">
                    <label>Тип релиза <span class="required">*</span></label>
                    <div class="radio-group">
                        <div class="radio-option">
                            <input type="radio" name="type" value="сингл" id="type_single" required>
                            <label for="type_single">Сингл</label>
                        </div>
                        <div class="radio-option">
                            <input type="radio" name="type" value="альбом" id="type_album" required>
                            <label for="type_album">Альбом</label>
                        </div>
                    </div>
                </div>
                
                <div class="form-group">
                    <label>Название релиза <span class="required">*</span></label>
                    <input type="text" name="name" value="<?= htmlspecialchars($_POST['name'] ?? '') ?>" required placeholder="Например: Tokyo Rain">
                </div>
                
                <div class="form-group">
                    <label>Ник исполнителя(ей) <span class="required">*</span></label>
                    <input type="text" name="nick" value="<?= htmlspecialchars($_POST['nick'] ?? '') ?>" required placeholder="Например: MAKIZM">
                </div>
                
                <div class="form-group">
                    <label>ФИО исполнителя(ей) <span class="required">*</span></label>
                    <input type="text" name="fio" value="<?= htmlspecialchars($_POST['fio'] ?? '') ?>" required placeholder="Например: Иванов Иван">
                    <div class="help-text">Для альбома: укажите через запятую</div>
                </div>
                
                <div class="form-group">
                    <label>Дата релиза <span class="required">*</span></label>
                    <input type="text" name="date" value="<?= htmlspecialchars($_POST['date'] ?? '') ?>" required placeholder="ДД.ММ.ГГГГ" pattern="\d{2}\.\d{2}\.\d{4}">
                    <div class="help-text">Формат: ДД.ММ.ГГГГ (например: 25.12.2025). Минимум через 5 дней для сингла, 7 дней для альбома</div>
                </div>
                
                <div class="form-group">
                    <label>Версия релиза</label>
                    <input type="text" name="version" value="<?= htmlspecialchars($_POST['version'] ?? '') ?>" placeholder="Slowed, Speed Up. Если нет — напишите: -">
                    <div class="help-text">Если нет версии, укажите: -</div>
                </div>
                
                <div class="form-group">
                    <label>Жанр релиза <span class="required">*</span></label>
                    <input type="text" name="genre" value="<?= htmlspecialchars($_POST['genre'] ?? '') ?>" required placeholder="Например: Phonk, Trap">
                </div>
                
                <div class="form-group">
                    <label>Ссылка на файлы <span class="required">*</span></label>
                    <input type="text" name="link" value="<?= htmlspecialchars($_POST['link'] ?? '') ?>" required placeholder="Yandex/Google Диск">
                    <div class="help-text">В архиве: WAV 16/24 бит, 44100 Гц, обложка 3000x3000 JPG, скриншот проекта</div>
                </div>
                
                <div class="form-group">
                    <label>Есть ли ненормативная лексика? <span class="required">*</span></label>
                    <div class="radio-group">
                        <div class="radio-option">
                            <input type="radio" name="mat" value="Да" id="mat_yes" required>
                            <label for="mat_yes">Да</label>
                        </div>
                        <div class="radio-option">
                            <input type="radio" name="mat" value="Нет" id="mat_no" checked required>
                            <label for="mat_no">Нет</label>
                        </div>
                    </div>
                </div>
                
                <div class="form-group" id="tracklist_group" style="display: none;">
                    <label>Трек-лист альбома</label>
                    <textarea name="tracklist" placeholder="1. Track 1&#10;2. Track 2"><?= htmlspecialchars($_POST['tracklist'] ?? '') ?></textarea>
                </div>
                
                <div class="form-group">
                    <label>Промо текст (необязательно)</label>
                    <textarea name="promo" placeholder="Краткое описание релиза"><?= htmlspecialchars($_POST['promo'] ?? '') ?></textarea>
                </div>
                
                <div class="form-group">
                    <label>Комментарий для модератора (необязательно)</label>
                    <textarea name="comment" placeholder="Дополнительная информация"><?= htmlspecialchars($_POST['comment'] ?? '') ?></textarea>
                </div>
                
                <div class="form-group">
                    <label>Ваш Telegram для связи <span class="required">*</span></label>
                    <input type="text" name="tg" value="<?= htmlspecialchars($_POST['tg'] ?? '') ?>" required placeholder="@username">
                </div>
                
                <button type="submit" class="btn">
                    <i class="fas fa-paper-plane"></i> Отправить на модерацию
                </button>
            </form>
        </div>
    </div>
    
    <script>
        // Показываем/скрываем трек-лист в зависимости от типа
        document.querySelectorAll('input[name="type"]').forEach(radio => {
            radio.addEventListener('change', function() {
                document.getElementById('tracklist_group').style.display = this.value === 'альбом' ? 'block' : 'none';
            });
        });
        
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
        
        // GSAP анимации при загрузке
        if (typeof gsap !== 'undefined') {
            gsap.from('.page-header', { duration: 0.8, y: -30, opacity: 0, ease: 'power3.out' });
            gsap.from('.form-card', { duration: 0.8, y: 30, opacity: 0, delay: 0.2, ease: 'power3.out' });
            
            // Анимация полей формы
            gsap.from('.form-group', { 
                duration: 0.5, 
                x: -20, 
                opacity: 0, 
                stagger: 0.05, 
                delay: 0.4, 
                ease: 'power2.out' 
            });
        }
        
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

