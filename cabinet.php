<?php
require_once 'config.php';

if (!isLoggedIn()) {
    header('Location: login.php');
    exit;
}

// Включаем отображение ошибок для отладки
error_reporting(E_ALL);
ini_set('display_errors', 0);
ini_set('log_errors', 1);

$db = getDB();
if (!$db) {
    die("Ошибка подключения к базе данных");
}

$user_id = getUserId();
if (!$user_id) {
    header('Location: login.php');
    exit;
}

// Проверяем наличие таблицы submit_releases
$has_submit_table = false;
$submitted_releases = [];

try {
    $check_table = $db->query("SHOW TABLES LIKE 'submit_releases'");
    $has_submit_table = $check_table && $check_table->num_rows > 0;
    
    // Получаем отправленные релизы пользователя
    if ($has_submit_table) {
        $stmt = $db->prepare("SELECT * FROM submit_releases WHERE user_id = ? ORDER BY created_at DESC");
        if ($stmt) {
            $stmt->bind_param("i", $user_id);
            $stmt->execute();
            $result = $stmt->get_result();
            while ($row = $result->fetch_assoc()) {
                $submitted_releases[] = $row;
            }
            $stmt->close();
        } else {
            error_log("Error preparing statement: " . $db->error);
        }
    }
} catch (Exception $e) {
    error_log("Error in cabinet.php: " . $e->getMessage());
    $has_submit_table = false;
    $submitted_releases = [];
}

// Статистика (используем совместимый код вместо стрелочных функций)
$stats = [
    'total' => count($submitted_releases),
    'pending' => 0,
    'approved' => 0,
    'rejected' => 0,
    'published' => 0
];

foreach ($submitted_releases as $release) {
    $status = $release['status'] ?? 'pending';
    if ($status === 'pending') {
        $stats['pending']++;
    } elseif ($status === 'approved') {
        $stats['approved']++;
    } elseif ($status === 'rejected') {
        $stats['rejected']++;
    } elseif ($status === 'published') {
        $stats['published']++;
    }
}
?>
<!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Личный кабинет - CXRNER LINK</title>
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
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 15px;
            margin-bottom: 10px;
            background: linear-gradient(135deg, #c084fc, #9333ea);
            -webkit-background-clip: text;
            background-clip: text;
            -webkit-text-fill-color: transparent;
        }
        .page-header-actions {
            display: flex;
            gap: 15px;
            justify-content: center;
            margin-top: 20px;
        }
        .btn {
            padding: 12px 24px;
            background: linear-gradient(135deg, #9333ea, #7e22ce);
            color: white;
            border: none;
            border-radius: 12px;
            text-decoration: none;
            font-weight: 600;
            display: inline-flex;
            align-items: center;
            gap: 8px;
            transition: transform 0.2s;
        }
        .btn:hover {
            transform: translateY(-2px);
        }
        .btn-secondary {
            background: transparent;
            border: 2px solid rgba(147, 51, 234, 0.3);
            color: #c084fc;
        }
        .stats-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 20px;
            margin-bottom: 30px;
        }
        .stat-card {
            background: rgba(26, 22, 37, 0.95);
            border-radius: 16px;
            padding: 25px;
            border: 1px solid rgba(147, 51, 234, 0.2);
            text-align: center;
            backdrop-filter: blur(20px);
            transition: all 0.3s ease;
        }
        .stat-card:hover {
            transform: translateY(-5px);
            border-color: rgba(147, 51, 234, 0.4);
            box-shadow: 0 10px 30px rgba(147, 51, 234, 0.15);
        }
        .stat-value {
            font-size: 2.5rem;
            font-weight: 700;
            margin-bottom: 8px;
        }
        .stat-label {
            color: #a1a1aa;
            font-size: 0.9rem;
        }
        .releases-section {
            background: rgba(26, 22, 37, 0.95);
            border-radius: 24px;
            padding: 30px;
            border: 1px solid rgba(147, 51, 234, 0.3);
            animation: fadeInUp 0.8s ease-out 0.4s both;
            backdrop-filter: blur(20px);
        }
        .releases-section h2 {
            color: #c084fc;
            margin-bottom: 25px;
            font-size: 1.8rem;
        }
        .releases-list {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(320px, 1fr));
            gap: 20px;
        }
        
        @media (max-width: 768px) {
            .releases-list {
                grid-template-columns: 1fr;
            }
        }
        .release-card {
            background: rgba(12, 10, 20, 0.6);
            border-radius: 16px;
            padding: 20px;
            border: 1px solid rgba(147, 51, 234, 0.2);
            transition: all 0.4s cubic-bezier(0.4, 0, 0.2, 1);
            backdrop-filter: blur(10px);
            position: relative;
            overflow: hidden;
        }
        .release-card::before {
            content: '';
            position: absolute;
            top: 0;
            left: -100%;
            width: 100%;
            height: 100%;
            background: linear-gradient(90deg, transparent, rgba(147, 51, 234, 0.1), transparent);
            transition: left 0.5s ease;
        }
        .release-card:hover::before {
            left: 100%;
        }
        .release-card:hover {
            border-color: rgba(147, 51, 234, 0.4);
            transform: translateY(-5px);
            box-shadow: 0 10px 30px rgba(147, 51, 234, 0.2);
        }
        .release-header {
            display: flex;
            justify-content: space-between;
            align-items: start;
            margin-bottom: 15px;
        }
        .release-title {
            font-size: 1.3rem;
            font-weight: 600;
            color: #f8fafc;
            margin-bottom: 5px;
        }
        .release-info {
            color: #a1a1aa;
            font-size: 0.9rem;
        }
        .status-badge {
            padding: 6px 14px;
            border-radius: 20px;
            font-size: 0.85rem;
            font-weight: 600;
        }
        .status-pending {
            background: rgba(255, 193, 7, 0.2);
            color: #ffc107;
        }
        .status-approved {
            background: rgba(76, 175, 80, 0.2);
            color: #4caf50;
        }
        .status-rejected {
            background: rgba(244, 67, 54, 0.2);
            color: #f44336;
        }
        .status-published {
            background: rgba(33, 150, 243, 0.2);
            color: #2196f3;
        }
        .release-details {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 15px;
            margin-top: 15px;
            padding-top: 15px;
            border-top: 1px solid rgba(147, 51, 234, 0.1);
        }
        .detail-item {
            display: flex;
            flex-direction: column;
            gap: 5px;
        }
        .detail-label {
            color: #71717a;
            font-size: 0.85rem;
        }
        .detail-value {
            color: #f8fafc;
            font-weight: 500;
        }
        .empty-state {
            text-align: center;
            padding: 60px 20px;
            color: #a1a1aa;
        }
        .empty-state i {
            font-size: 4rem;
            margin-bottom: 20px;
            opacity: 0.3;
        }
        @media (max-width: 768px) {
            .container { padding-top: 120px; }
            .page-header h1 { font-size: 2rem; }
            .page-header-actions {
                flex-direction: column;
                width: 100%;
            }
            .page-header-actions .btn {
                width: 100%;
            }
            .stats-grid {
                grid-template-columns: repeat(2, 1fr);
            }
            .releases-list {
                grid-template-columns: 1fr;
            }
            .release-details {
                grid-template-columns: 1fr !important;
            }
        }
        
        @media (max-width: 480px) {
            .stats-grid {
                grid-template-columns: 1fr;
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
                <a href="submit_release.php" class="nav-link"><i class="fas fa-paper-plane"></i> Отправить релиз</a>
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
            <h1><i class="fas fa-user-circle"></i> Личный кабинет</h1>
            <div class="page-header-actions">
                <a href="submit_release.php" class="btn">
                    <i class="fas fa-paper-plane"></i> Отправить релиз
                </a>
            </div>
        </div>
        
        <div class="stats-grid">
            <div class="stat-card">
                <div class="stat-value" style="color: #c084fc;"><?= $stats['total'] ?></div>
                <div class="stat-label">Всего релизов</div>
            </div>
            <div class="stat-card">
                <div class="stat-value" style="color: #ffc107;"><?= $stats['pending'] ?></div>
                <div class="stat-label">На модерации</div>
            </div>
            <div class="stat-card">
                <div class="stat-value" style="color: #4caf50;"><?= $stats['approved'] ?></div>
                <div class="stat-label">Одобрено</div>
            </div>
            <div class="stat-card">
                <div class="stat-value" style="color: #f44336;"><?= $stats['rejected'] ?></div>
                <div class="stat-label">Отклонено</div>
            </div>
            <div class="stat-card">
                <div class="stat-value" style="color: #2196f3;"><?= $stats['published'] ?></div>
                <div class="stat-label">Опубликовано</div>
            </div>
        </div>
        
        <!-- Change Password Section -->
        <div class="card" style="margin-bottom: 30px; padding: 25px; background: rgba(26, 22, 37, 0.95); border-radius: 16px; border: 1px solid rgba(147, 51, 234, 0.2);">
            <h2 style="color: var(--accent); margin-bottom: 20px; display: flex; align-items: center; gap: 10px;">
                <i class="fas fa-key"></i> Изменить пароль
            </h2>
            <form id="changePasswordForm" style="display: flex; flex-direction: column; gap: 15px;">
                <div style="display: flex; flex-direction: column; gap: 8px;">
                    <label style="color: var(--text-muted); font-size: 0.9rem;">Текущий пароль</label>
                    <input type="password" id="currentPassword" required style="padding: 12px; background: var(--secondary-light); border: 1px solid rgba(147, 51, 234, 0.2); border-radius: 8px; color: var(--text); font-size: 1rem;">
                </div>
                <div style="display: flex; flex-direction: column; gap: 8px;">
                    <label style="color: var(--text-muted); font-size: 0.9rem;">Новый пароль</label>
                    <input type="password" id="newPassword" required minlength="6" style="padding: 12px; background: var(--secondary-light); border: 1px solid rgba(147, 51, 234, 0.2); border-radius: 8px; color: var(--text); font-size: 1rem;">
                    <small style="color: var(--text-muted); font-size: 0.85rem;">Минимум 6 символов</small>
                </div>
                <div style="display: flex; flex-direction: column; gap: 8px;">
                    <label style="color: var(--text-muted); font-size: 0.9rem;">Подтвердите новый пароль</label>
                    <input type="password" id="confirmPassword" required minlength="6" style="padding: 12px; background: var(--secondary-light); border: 1px solid rgba(147, 51, 234, 0.2); border-radius: 8px; color: var(--text); font-size: 1rem;">
                </div>
                <button type="submit" class="btn" style="background: linear-gradient(135deg, #9333ea, #7e22ce); color: white; border: none; padding: 12px 24px; border-radius: 8px; cursor: pointer; font-weight: 600; font-size: 1rem; margin-top: 10px;">
                    <i class="fas fa-save"></i> Изменить пароль
                </button>
                <div id="passwordMessage" style="display: none; padding: 12px; border-radius: 8px; margin-top: 10px;"></div>
            </form>
        </div>
        
        <div class="releases-section">
            <h2><i class="fas fa-list"></i> Мои отправленные релизы</h2>
            
            <?php if (empty($submitted_releases)): ?>
                <div class="empty-state">
                    <i class="fas fa-inbox"></i>
                    <h3>У вас пока нет отправленных релизов</h3>
                    <p style="margin-top: 10px;">Отправьте свой первый релиз на модерацию!</p>
                    <a href="submit_release.php" class="btn" style="margin-top: 20px; display: inline-block;">
                        <i class="fas fa-paper-plane"></i> Отправить релиз
                    </a>
                </div>
            <?php else: ?>
                <div class="releases-list masonry-stagger">
                    <?php foreach ($submitted_releases as $release): ?>
                        <div class="release-card" data-masonry-item>
                            <div class="release-header">
                                <div>
                                    <div class="release-title"><?= htmlspecialchars($release['name']) ?></div>
                                    <div class="release-info">
                                        <i class="fas fa-music"></i> <?= htmlspecialchars($release['type']) ?> • 
                                        <i class="fas fa-calendar"></i> <?= date('d.m.Y', strtotime($release['date'])) ?>
                                    </div>
                                </div>
                                <span class="status-badge status-<?= $release['status'] ?>">
                                    <?php
                                    $status_text = [
                                        'pending' => '⏳ Ожидает',
                                        'approved' => '✅ Одобрено',
                                        'rejected' => '❌ Отклонено',
                                        'published' => '📢 Опубликовано'
                                    ];
                                    echo $status_text[$release['status']] ?? $release['status'];
                                    ?>
                                </span>
                            </div>
                            
                            <div class="release-details">
                                <div class="detail-item">
                                    <span class="detail-label">Артист</span>
                                    <span class="detail-value"><?= htmlspecialchars($release['nick']) ?></span>
                                </div>
                                <div class="detail-item">
                                    <span class="detail-label">Жанр</span>
                                    <span class="detail-value"><?= htmlspecialchars($release['genre']) ?></span>
                                </div>
                                <div class="detail-item">
                                    <span class="detail-label">Дата отправки</span>
                                    <span class="detail-value"><?= date('d.m.Y H:i', strtotime($release['created_at'])) ?></span>
                                </div>
                                <?php if ($release['status'] === 'rejected' && $release['reject_reason']): ?>
                                    <div class="detail-item" style="grid-column: 1 / -1;">
                                        <span class="detail-label">Причина отклонения</span>
                                        <span class="detail-value" style="color: #f44336;"><?= htmlspecialchars($release['reject_reason']) ?></span>
                                    </div>
                                <?php endif; ?>
                                <?php if ($release['moderator_comment']): ?>
                                    <div class="detail-item" style="grid-column: 1 / -1;">
                                        <span class="detail-label">Комментарий модератора</span>
                                        <span class="detail-value"><?= htmlspecialchars($release['moderator_comment']) ?></span>
                                    </div>
                                <?php endif; ?>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
        </div>
    </div>
    
    <script>
        // Change password form handler
        document.getElementById('changePasswordForm').addEventListener('submit', async function(e) {
            e.preventDefault();
            
            const currentPassword = document.getElementById('currentPassword').value;
            const newPassword = document.getElementById('newPassword').value;
            const confirmPassword = document.getElementById('confirmPassword').value;
            const messageDiv = document.getElementById('passwordMessage');
            const submitBtn = this.querySelector('button[type="submit"]');
            
            // Validation
            if (newPassword !== confirmPassword) {
                messageDiv.style.display = 'block';
                messageDiv.style.background = 'rgba(244, 67, 54, 0.1)';
                messageDiv.style.color = '#f44336';
                messageDiv.style.border = '1px solid rgba(244, 67, 54, 0.3)';
                messageDiv.innerHTML = '<i class="fas fa-exclamation-circle"></i> Новые пароли не совпадают';
                return;
            }
            
            if (newPassword.length < 6) {
                messageDiv.style.display = 'block';
                messageDiv.style.background = 'rgba(244, 67, 54, 0.1)';
                messageDiv.style.color = '#f44336';
                messageDiv.style.border = '1px solid rgba(244, 67, 54, 0.3)';
                messageDiv.innerHTML = '<i class="fas fa-exclamation-circle"></i> Пароль должен быть не менее 6 символов';
                return;
            }
            
            // Show loading
            const originalHTML = submitBtn.innerHTML;
            submitBtn.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Изменение...';
            submitBtn.disabled = true;
            messageDiv.style.display = 'none';
            
            try {
                const response = await fetch('./api/change_password.php', {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                    },
                    credentials: 'same-origin',
                    body: JSON.stringify({
                        current_password: currentPassword,
                        new_password: newPassword
                    })
                });
                
                const result = await response.json();
                
                if (result.success) {
                    messageDiv.style.display = 'block';
                    messageDiv.style.background = 'rgba(76, 175, 80, 0.1)';
                    messageDiv.style.color = '#4caf50';
                    messageDiv.style.border = '1px solid rgba(76, 175, 80, 0.3)';
                    messageDiv.innerHTML = '<i class="fas fa-check-circle"></i> ' + (result.message || 'Пароль успешно изменен');
                    
                    // Clear form
                    document.getElementById('currentPassword').value = '';
                    document.getElementById('newPassword').value = '';
                    document.getElementById('confirmPassword').value = '';
                } else {
                    messageDiv.style.display = 'block';
                    messageDiv.style.background = 'rgba(244, 67, 54, 0.1)';
                    messageDiv.style.color = '#f44336';
                    messageDiv.style.border = '1px solid rgba(244, 67, 54, 0.3)';
                    messageDiv.innerHTML = '<i class="fas fa-exclamation-circle"></i> ' + (result.error || 'Ошибка при изменении пароля');
                }
            } catch (e) {
                messageDiv.style.display = 'block';
                messageDiv.style.background = 'rgba(244, 67, 54, 0.1)';
                messageDiv.style.color = '#f44336';
                messageDiv.style.border = '1px solid rgba(244, 67, 54, 0.3)';
                messageDiv.innerHTML = '<i class="fas fa-exclamation-circle"></i> Ошибка соединения с сервером';
            } finally {
                submitBtn.innerHTML = originalHTML;
                submitBtn.disabled = false;
            }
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

