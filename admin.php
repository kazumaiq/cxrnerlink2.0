<?php
require_once 'config.php';

// Строгая проверка: только админы могут видеть админ панель
if (!isLoggedIn()) {
    header('Location: login.php');
    exit;
}

// Дополнительная проверка прав администратора
if (!isAdmin()) {
    // Если пользователь не админ, перенаправляем на панель пользователя
    header('Location: panel.html');
    exit;
}

// Дополнительная проверка в базе данных для безопасности
$db = getDB();
$user_id = getUserId();
$stmt = $db->prepare("SELECT is_admin FROM users WHERE user_id = ?");
$stmt->bind_param("i", $user_id);
$stmt->execute();
$result = $stmt->get_result();
$user = $result->fetch_assoc();
$stmt->close();

if (!$user || !$user['is_admin']) {
    // Если в базе данных пользователь не админ, перенаправляем
    header('Location: panel.html');
    exit;
}

// Проверяем наличие таблицы submit_releases
$has_submit_table = false;
$check_table = $db->query("SHOW TABLES LIKE 'submit_releases'");
if ($check_table && $check_table->num_rows > 0) {
    $has_submit_table = true;
}

// Get statistics
$stats = [
    'total_users' => $db->query("SELECT COUNT(*) as count FROM users")->fetch_assoc()['count'],
    'total_releases' => $db->query("SELECT COUNT(*) as count FROM releases")->fetch_assoc()['count'],
    'total_admins' => $db->query("SELECT COUNT(*) as count FROM users WHERE is_admin = 1")->fetch_assoc()['count']
];

if ($has_submit_table) {
    $stats['pending_submits'] = $db->query("SELECT COUNT(*) as count FROM submit_releases WHERE status = 'pending'")->fetch_assoc()['count'];
    $stats['total_submits'] = $db->query("SELECT COUNT(*) as count FROM submit_releases")->fetch_assoc()['count'];
    $stats['approved_submits'] = $db->query("SELECT COUNT(*) as count FROM submit_releases WHERE status = 'approved'")->fetch_assoc()['count'];
    $stats['rejected_submits'] = $db->query("SELECT COUNT(*) as count FROM submit_releases WHERE status = 'rejected'")->fetch_assoc()['count'];
} else {
    $stats['pending_submits'] = 0;
    $stats['total_submits'] = 0;
    $stats['approved_submits'] = 0;
    $stats['rejected_submits'] = 0;
}

// Get all users
$users_result = $db->query("SELECT user_id, username, email, is_admin, created_at FROM users ORDER BY created_at DESC");

// Get all releases
$releases_result = $db->query("SELECT r.*, u.username FROM releases r LEFT JOIN users u ON r.user_id = u.user_id ORDER BY r.created_at DESC LIMIT 50");

// Get submit releases (на модерации)
$submit_releases_result = null;
if ($has_submit_table) {
    $submit_releases_result = $db->query("SELECT s.*, u.username FROM submit_releases s LEFT JOIN users u ON s.user_id = u.user_id ORDER BY s.created_at DESC LIMIT 50");
}
?>
<!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Админ панель - CXRNER LINK</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Outfit:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="common-styles.css">
    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; }
        body {
            font-family: 'Outfit', sans-serif;
            background: linear-gradient(135deg, #0c0a14 0%, #1a1625 100%);
            color: #f8fafc;
            padding: 20px;
            min-height: 100vh;
            position: relative;
            overflow-x: hidden;
        }
        
        body::before {
            content: '';
            position: fixed;
            top: 0; left: 0; right: 0; bottom: 0;
            background: 
                radial-gradient(ellipse at 20% 20%, rgba(147, 51, 234, 0.15) 0%, transparent 50%),
                radial-gradient(ellipse at 80% 80%, rgba(168, 85, 247, 0.1) 0%, transparent 50%);
            pointer-events: none;
            z-index: 0;
        }
        
        .container {
            position: relative;
            z-index: 1;
            max-width: 1400px;
            margin: 0 auto;
        }
        
        .header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 30px;
            padding: 25px 35px;
            background: rgba(26, 22, 37, 0.95);
            border-radius: 24px;
            border: 1px solid rgba(147, 51, 234, 0.3);
            backdrop-filter: blur(20px);
            box-shadow: 0 20px 60px rgba(0, 0, 0, 0.5);
        }
        
        .header h1 {
            color: #c084fc;
            font-size: 2rem;
            font-weight: 700;
            display: flex;
            align-items: center;
            gap: 15px;
        }
        
        .header h1 i {
            font-size: 1.8rem;
            background: linear-gradient(135deg, #9333ea, #c084fc);
            -webkit-background-clip: text;
            background-clip: text;
            -webkit-text-fill-color: transparent;
        }
        
        .header-actions {
            display: flex;
            gap: 15px;
        }
        
        .stats {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
            gap: 25px;
            margin-bottom: 30px;
        }
        
        .stat-card {
            background: rgba(26, 22, 37, 0.95);
            padding: 30px;
            border-radius: 20px;
            border: 1px solid rgba(147, 51, 234, 0.3);
            backdrop-filter: blur(20px);
            box-shadow: 0 10px 40px rgba(0, 0, 0, 0.3);
            transition: all 0.3s ease;
            position: relative;
            overflow: hidden;
        }
        
        .stat-card::before {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            right: 0;
            height: 4px;
            background: linear-gradient(90deg, #9333ea, #c084fc);
        }
        
        .stat-card:hover {
            transform: translateY(-5px);
            border-color: rgba(147, 51, 234, 0.5);
            box-shadow: 0 15px 50px rgba(147, 51, 234, 0.2);
        }
        
        .stat-value {
            font-size: 3rem;
            font-weight: 800;
            background: linear-gradient(135deg, #c084fc, #9333ea);
            -webkit-background-clip: text;
            background-clip: text;
            -webkit-text-fill-color: transparent;
            margin-bottom: 10px;
        }
        
        .stat-label {
            color: #a1a1aa;
            font-size: 1rem;
            font-weight: 500;
        }
        
        .section {
            background: rgba(26, 22, 37, 0.95);
            padding: 35px;
            border-radius: 24px;
            border: 1px solid rgba(147, 51, 234, 0.3);
            backdrop-filter: blur(20px);
            box-shadow: 0 20px 60px rgba(0, 0, 0, 0.5);
            margin-bottom: 30px;
        }
        
        .section h2 {
            color: #c084fc;
            margin-bottom: 25px;
            font-size: 1.8rem;
            font-weight: 700;
            display: flex;
            align-items: center;
            gap: 12px;
        }
        
        .section h2 i {
            font-size: 1.5rem;
        }
        
        table {
            width: 100%;
            border-collapse: collapse;
        }
        
        thead {
            background: rgba(147, 51, 234, 0.1);
        }
        
        th, td {
            padding: 16px;
            text-align: left;
            border-bottom: 1px solid rgba(147, 51, 234, 0.1);
        }
        
        th {
            color: #c084fc;
            font-weight: 600;
            font-size: 0.95rem;
            text-transform: uppercase;
            letter-spacing: 0.5px;
        }
        
        tbody tr {
            transition: all 0.2s ease;
        }
        
        tbody tr:hover {
            background: rgba(147, 51, 234, 0.05);
        }
        
        td {
            color: #e4e4e7;
        }
        
        .btn {
            padding: 12px 24px;
            background: linear-gradient(135deg, #9333ea, #7e22ce);
            color: white;
            border: none;
            border-radius: 12px;
            cursor: pointer;
            text-decoration: none;
            display: inline-flex;
            align-items: center;
            gap: 8px;
            font-weight: 600;
            font-size: 0.95rem;
            transition: all 0.3s ease;
            box-shadow: 0 4px 15px rgba(147, 51, 234, 0.3);
        }
        
        .btn:hover {
            transform: translateY(-2px);
            box-shadow: 0 6px 20px rgba(147, 51, 234, 0.4);
        }
        
        .btn-danger {
            background: linear-gradient(135deg, #ef4444, #dc2626);
            box-shadow: 0 4px 15px rgba(239, 68, 68, 0.3);
        }
        
        .btn-danger:hover {
            box-shadow: 0 6px 20px rgba(239, 68, 68, 0.4);
        }
        
        /* Кнопка "О лейбле" в стиле "Кабинет" */
        .btn-info {
            position: relative;
            display: inline-flex;
            align-items: center;
            gap: 8px;
            padding: 10px 20px;
            background: linear-gradient(135deg, #8a5cff, #a855f7, #8a5cff);
            background-size: 200% 100%;
            color: white !important;
            border: none;
            border-radius: 10px;
            font-size: 0.9rem;
            font-weight: 600;
            font-family: 'Outfit', sans-serif;
            cursor: pointer;
            text-decoration: none !important;
            overflow: hidden;
            transition: all 0.3s ease;
            box-shadow: 0 6px 20px rgba(138, 92, 255, 0.4);
            z-index: 10;
        }
        
        .btn-info:hover {
            transform: translateY(-2px);
            box-shadow: 0 12px 35px rgba(138, 92, 255, 0.5);
            background-position: 100% 0;
        }
        
        .btn-info:active {
            transform: translateY(0);
        }
        
        .btn-info-icon {
            font-size: 1.1rem;
            display: flex;
            align-items: center;
            z-index: 2;
        }
        
        .btn-info-text {
            z-index: 2;
            position: relative;
        }
        
        .btn-info-shine {
            position: absolute;
            top: 0;
            left: -100%;
            width: 100%;
            height: 100%;
            background: linear-gradient(90deg, transparent, rgba(255, 255, 255, 0.3), transparent);
            transition: left 0.5s ease;
        }
        
        .btn-info:hover .btn-info-shine {
            left: 100%;
        }
        
        .header-actions .btn-info {
            text-decoration: none !important;
            position: relative;
            z-index: 10;
        }
        
        .btn-small {
            padding: 8px 16px;
            font-size: 0.85rem;
        }
        
        .badge {
            padding: 6px 12px;
            border-radius: 8px;
            font-size: 0.85rem;
            font-weight: 600;
            display: inline-block;
        }
        
        .badge-admin {
            background: linear-gradient(135deg, #9333ea, #7e22ce);
            color: white;
        }
        
        .badge-user {
            background: rgba(161, 161, 170, 0.2);
            color: #a1a1aa;
            border: 1px solid rgba(161, 161, 170, 0.3);
        }
        
        @media (max-width: 768px) {
            .header {
                flex-direction: column;
                gap: 20px;
                text-align: center;
            }
            
            .header-actions {
                width: 100%;
                justify-content: center;
            }
            
            .stats {
                grid-template-columns: 1fr;
            }
            
            .section {
                padding: 20px;
            }
            
            table {
                font-size: 0.9rem;
            }
            
            th, td {
                padding: 10px;
            }
        }
    </style>
</head>
<body>
    <div class="container">
        <div class="header">
            <h1><i class="fas fa-shield-alt"></i> Админ панель</h1>
            <div class="header-actions">
                <a href="panel.html" class="btn"><i class="fas fa-home"></i> Панель</a>
                <a href="info.php" class="btn-info">
                    <span class="btn-info-icon"><i class="fas fa-info-circle"></i></span>
                    <span class="btn-info-text">О лейбле</span>
                    <span class="btn-info-shine"></span>
                </a>
                <a href="logout.php" class="btn btn-danger"><i class="fas fa-sign-out-alt"></i> Выйти</a>
            </div>
        </div>
        
        <!-- Change Password Modal -->
        <div id="changePasswordModal" class="modal" style="display: none; position: fixed; z-index: 10000; left: 0; top: 0; width: 100%; height: 100%; overflow: auto; background-color: rgba(0, 0, 0, 0.8); backdrop-filter: blur(10px);">
            <div class="modal-content" style="background: rgba(26, 22, 37, 0.98); margin: 5% auto; padding: 30px; border-radius: 20px; border: 1px solid rgba(147, 51, 234, 0.3); box-shadow: 0 20px 60px rgba(0, 0, 0, 0.5); max-width: 500px; position: relative;">
                <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 20px; padding-bottom: 15px; border-bottom: 1px solid rgba(147, 51, 234, 0.2);">
                    <h2 style="color: #c084fc; margin: 0; font-size: 1.5rem;"><i class="fas fa-key"></i> Изменить пароль</h2>
                    <button onclick="closeChangePasswordModal()" style="background: none; border: none; color: #a1a1aa; font-size: 1.5rem; cursor: pointer; padding: 0; width: 30px; height: 30px; display: flex; align-items: center; justify-content: center;">&times;</button>
                </div>
                <div id="changePasswordContent">
                    <p style="color: #a1a1aa; margin-bottom: 20px;">Пользователь: <strong id="changePasswordUsername" style="color: #c084fc;"></strong></p>
                    <form id="adminChangePasswordForm" style="display: flex; flex-direction: column; gap: 15px;">
                        <div style="display: flex; flex-direction: column; gap: 8px;">
                            <label style="color: #a1a1aa; font-size: 0.9rem;">Новый пароль</label>
                            <input type="password" id="adminNewPassword" required minlength="6" style="padding: 12px; background: rgba(12, 10, 20, 0.5); border: 1px solid rgba(147, 51, 234, 0.2); border-radius: 8px; color: #f8fafc; font-size: 1rem;">
                            <small style="color: #a1a1aa; font-size: 0.85rem;">Минимум 6 символов</small>
                        </div>
                        <div style="display: flex; flex-direction: column; gap: 8px;">
                            <label style="color: #a1a1aa; font-size: 0.9rem;">Подтвердите пароль</label>
                            <input type="password" id="adminConfirmPassword" required minlength="6" style="padding: 12px; background: rgba(12, 10, 20, 0.5); border: 1px solid rgba(147, 51, 234, 0.2); border-radius: 8px; color: #f8fafc; font-size: 1rem;">
                        </div>
                        <button type="submit" class="btn" style="margin-top: 10px;">
                            <i class="fas fa-save"></i> Изменить пароль
                        </button>
                        <div id="adminPasswordMessage" style="display: none; padding: 12px; border-radius: 8px; margin-top: 10px;"></div>
                    </form>
                </div>
            </div>
        </div>
        
        <div class="stats">
            <div class="stat-card">
                <div class="stat-value"><?= $stats['total_users'] ?></div>
                <div class="stat-label"><i class="fas fa-users"></i> Всего пользователей</div>
            </div>
            <div class="stat-card">
                <div class="stat-value"><?= $stats['total_releases'] ?></div>
                <div class="stat-label"><i class="fas fa-music"></i> Всего релизов</div>
            </div>
            <div class="stat-card">
                <div class="stat-value"><?= $stats['total_admins'] ?></div>
                <div class="stat-label"><i class="fas fa-user-shield"></i> Администраторов</div>
            </div>
            <?php if ($has_submit_table): ?>
            <div class="stat-card" style="background: linear-gradient(135deg, rgba(255, 193, 7, 0.2), rgba(255, 152, 0, 0.2)); border-color: rgba(255, 193, 7, 0.3);">
                <div class="stat-value" style="color: #ffc107;"><?= $stats['pending_submits'] ?></div>
                <div class="stat-label"><i class="fas fa-hourglass-half"></i> На модерации</div>
            </div>
            <div class="stat-card">
                <div class="stat-value"><?= $stats['total_submits'] ?></div>
                <div class="stat-label"><i class="fas fa-list"></i> Всего заявок</div>
            </div>
            <div class="stat-card" style="background: linear-gradient(135deg, rgba(76, 175, 80, 0.2), rgba(56, 142, 60, 0.2)); border-color: rgba(76, 175, 80, 0.3);">
                <div class="stat-value" style="color: #4caf50;"><?= $stats['approved_submits'] ?></div>
                <div class="stat-label"><i class="fas fa-check-circle"></i> Одобрено</div>
            </div>
            <div class="stat-card" style="background: linear-gradient(135deg, rgba(244, 67, 54, 0.2), rgba(211, 47, 47, 0.2)); border-color: rgba(244, 67, 54, 0.3);">
                <div class="stat-value" style="color: #f44336;"><?= $stats['rejected_submits'] ?></div>
                <div class="stat-label"><i class="fas fa-times-circle"></i> Отклонено</div>
            </div>
            <?php endif; ?>
            <?php if ($stats['total_clicks'] > 0): ?>
            <div class="stat-card" style="background: linear-gradient(135deg, rgba(33, 150, 243, 0.2), rgba(25, 118, 210, 0.2)); border-color: rgba(33, 150, 243, 0.3);">
                <div class="stat-value" style="color: #2196f3;"><?= $stats['total_clicks'] ?></div>
                <div class="stat-label"><i class="fas fa-mouse-pointer"></i> Всего переходов</div>
            </div>
            <?php endif; ?>
            <div class="stat-card" style="background: linear-gradient(135deg, rgba(156, 39, 176, 0.2), rgba(123, 31, 162, 0.2)); border-color: rgba(156, 39, 176, 0.3);">
                <div class="stat-value" style="color: #9c27b0;"><?= $stats['releases_per_user'] ?></div>
                <div class="stat-label"><i class="fas fa-user-music"></i> Пользователей с релизами</div>
            </div>
            <div class="stat-card" style="background: linear-gradient(135deg, rgba(0, 188, 212, 0.2), rgba(0, 151, 167, 0.2)); border-color: rgba(0, 188, 212, 0.3);">
                <div class="stat-value" style="color: #00bcd4;"><?= $stats['recent_users'] ?></div>
                <div class="stat-label"><i class="fas fa-user-plus"></i> Новых за 7 дней</div>
            </div>
            <div class="stat-card" style="background: linear-gradient(135deg, rgba(76, 175, 80, 0.2), rgba(56, 142, 60, 0.2)); border-color: rgba(76, 175, 80, 0.3);">
                <div class="stat-value" style="color: #4caf50;"><?= $stats['recent_releases'] ?></div>
                <div class="stat-label"><i class="fas fa-calendar-plus"></i> Релизов за 7 дней</div>
            </div>
        </div>
        
        <?php if ($has_submit_table && $submit_releases_result): ?>
        <div class="section">
            <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 20px;">
                <h2 style="margin: 0;"><i class="fas fa-hourglass-half"></i> Релизы на модерации</h2>
                <button onclick="deleteAllReleases('submit_releases')" class="btn" style="background: linear-gradient(135deg, #f44336, #d32f2f); color: white; border: none; padding: 10px 20px; border-radius: 8px; cursor: pointer; font-weight: 600;">
                    <i class="fas fa-trash-alt"></i> Удалить все
                </button>
            </div>
            <div style="overflow-x: auto;">
                <table>
                    <thead>
                        <tr>
                            <th>ID</th>
                            <th>Тип</th>
                            <th>Название</th>
                            <th>Артист</th>
                            <th>Дата релиза</th>
                            <th>Пользователь</th>
                            <th>Статус</th>
                            <th>Дата отправки</th>
                            <th>Действия</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php 
                        $submit_releases_result->data_seek(0);
                        while ($submit = $submit_releases_result->fetch_assoc()): ?>
                            <tr>
                                <td><code style="color: #a1a1aa; font-size: 0.85rem;">#<?= $submit['id'] ?></code></td>
                                <td><span class="badge <?= $submit['type'] === 'сингл' ? 'badge-user' : 'badge-admin' ?>"><?= htmlspecialchars($submit['type']) ?></span></td>
                                <td><strong><?= htmlspecialchars($submit['name']) ?></strong></td>
                                <td><?= htmlspecialchars($submit['nick']) ?></td>
                                <td><?= date('d.m.Y', strtotime($submit['date'])) ?></td>
                                <td><?= htmlspecialchars($submit['username'] ?? 'N/A') ?></td>
                                <td>
                                    <?php
                                    $status_badges = [
                                        'pending' => '<span class="badge" style="background: rgba(255, 193, 7, 0.2); color: #ffc107;">⏳ Ожидает</span>',
                                        'approved' => '<span class="badge" style="background: rgba(76, 175, 80, 0.2); color: #4caf50;">✅ Одобрено</span>',
                                        'rejected' => '<span class="badge" style="background: rgba(244, 67, 54, 0.2); color: #f44336;">❌ Отклонено</span>',
                                        'published' => '<span class="badge" style="background: rgba(33, 150, 243, 0.2); color: #2196f3;">📢 Опубликовано</span>'
                                    ];
                                    echo $status_badges[$submit['status']] ?? $submit['status'];
                                    ?>
                                </td>
                                <td><?= date('d.m.Y H:i', strtotime($submit['created_at'])) ?></td>
                                <td>
                                    <div style="display: flex; gap: 8px; flex-wrap: wrap;">
                                        <button onclick="viewSubmitDetails(<?= $submit['id'] ?>)" class="btn btn-small">
                                            <i class="fas fa-eye"></i> Детали
                                        </button>
                                        <button onclick="deleteRelease(<?= $submit['id'] ?>, 'submit_releases')" class="btn btn-small" style="background: linear-gradient(135deg, #f44336, #d32f2f);">
                                            <i class="fas fa-trash"></i> Удалить
                                        </button>
                                    </div>
                                </td>
                            </tr>
                        <?php endwhile; ?>
                    </tbody>
                </table>
            </div>
        </div>
        <?php endif; ?>
        
        <div class="section">
            <h2><i class="fas fa-users"></i> Пользователи</h2>
            <div style="overflow-x: auto;">
                <table>
                    <thead>
                        <tr>
                            <th>ID</th>
                            <th>Имя</th>
                            <th>Email</th>
                            <th>Роль</th>
                            <th>Дата регистрации</th>
                            <th>Действия</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php 
                        // Сбрасываем указатель результата для повторного использования
                        $users_result->data_seek(0);
                        while ($user = $users_result->fetch_assoc()): 
                        ?>
                            <tr>
                                <td><?= $user['user_id'] ?></td>
                                <td><strong><?= htmlspecialchars($user['username']) ?></strong></td>
                                <td><?= htmlspecialchars($user['email']) ?></td>
                                <td>
                                    <span class="badge <?= $user['is_admin'] ? 'badge-admin' : 'badge-user' ?>">
                                        <?= $user['is_admin'] ? '<i class="fas fa-crown"></i> Админ' : '<i class="fas fa-user"></i> Пользователь' ?>
                                    </span>
                                </td>
                                <td><?= date('d.m.Y H:i', strtotime($user['created_at'])) ?></td>
                                <td>
                                    <button onclick="changeUserPassword(<?= $user['user_id'] ?>, '<?= htmlspecialchars($user['username'], ENT_QUOTES) ?>')" 
                                            class="btn btn-small" 
                                            style="background: linear-gradient(135deg, #9333ea, #7e22ce); color: white; border: none; padding: 6px 12px; border-radius: 6px; cursor: pointer; font-size: 0.85rem; font-weight: 600;">
                                        <i class="fas fa-key"></i> Изменить пароль
                                    </button>
                                </td>
                            </tr>
                        <?php endwhile; ?>
                    </tbody>
                </table>
            </div>
        </div>
        
        <div class="section">
            <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 20px;">
                <h2 style="margin: 0;"><i class="fas fa-music"></i> Релизы</h2>
                <button onclick="deleteAllReleases('releases')" class="btn" style="background: linear-gradient(135deg, #f44336, #d32f2f); color: white; border: none; padding: 10px 20px; border-radius: 8px; cursor: pointer; font-weight: 600;">
                    <i class="fas fa-trash-alt"></i> Удалить все
                </button>
            </div>
            <div style="overflow-x: auto;">
                <table>
                    <thead>
                        <tr>
                            <th>ID</th>
                            <th>Артист</th>
                            <th>Название</th>
                            <th>Пользователь</th>
                            <th>Дата</th>
                            <th>Действия</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php while ($release = $releases_result->fetch_assoc()): ?>
                            <tr>
                                <td><code style="color: #a1a1aa; font-size: 0.85rem;"><?= htmlspecialchars(substr($release['release_id'], 0, 20)) ?>...</code></td>
                                <td><strong><?= htmlspecialchars($release['artist']) ?></strong></td>
                                <td><?= htmlspecialchars($release['title']) ?></td>
                                <td><?= htmlspecialchars($release['username'] ?? 'N/A') ?></td>
                                <td><?= date('d.m.Y H:i', strtotime($release['created_at'])) ?></td>
                                <td>
                                    <div style="display: flex; gap: 8px; flex-wrap: wrap;">
                                        <?php
                                        $release_link = 'release.php?id=' . $release['release_id'];
                                        if (isset($release['slug']) && isset($release['short_id'])) {
                                            $release_link = 'r/' . $release['slug'] . '-' . $release['short_id'];
                                        }
                                        ?>
                                        <a href="<?= $release_link ?>" target="_blank" class="btn btn-small">
                                            <i class="fas fa-external-link-alt"></i> Открыть
                                        </a>
                                        <button onclick="deleteRelease('<?= $release['release_id'] ?>', 'releases')" class="btn btn-small" style="background: linear-gradient(135deg, #f44336, #d32f2f);">
                                            <i class="fas fa-trash"></i> Удалить
                                        </button>
                                    </div>
                                </td>
                            </tr>
                        <?php endwhile; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
    
    <!-- Модальное окно для деталей релиза -->
    <div id="submitModal" style="display: none; position: fixed; top: 0; left: 0; width: 100%; height: 100%; background: rgba(0, 0, 0, 0.8); z-index: 1000; align-items: center; justify-content: center;">
        <div style="background: rgba(26, 22, 37, 0.95); border-radius: 20px; padding: 30px; max-width: 600px; width: 90%; max-height: 80vh; overflow-y: auto; border: 1px solid rgba(147, 51, 234, 0.3);">
            <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 20px;">
                <h2 style="color: #c084fc; margin: 0;">Детали релиза</h2>
                <button onclick="closeSubmitModal()" style="background: none; border: none; color: #a1a1aa; font-size: 24px; cursor: pointer;">&times;</button>
            </div>
            <div id="submitDetails" style="color: #f8fafc;"></div>
        </div>
    </div>
    
    <script>
        async function viewSubmitDetails(id) {
            const modal = document.getElementById('submitModal');
            const details = document.getElementById('submitDetails');
            
            try {
                const response = await fetch('api/get_submit_details.php?id=' + id);
                const data = await response.json();
                
                if (data.success) {
                    const submit = data.submit;
                    let html = '<div style="line-height: 1.8;">';
                    html += '<p><strong>Тип:</strong> ' + escapeHtml(submit.type) + '</p>';
                    html += '<p><strong>Название:</strong> ' + escapeHtml(submit.name) + '</p>';
                    html += '<p><strong>Ник:</strong> ' + escapeHtml(submit.nick) + '</p>';
                    html += '<p><strong>ФИО:</strong> ' + escapeHtml(submit.fio) + '</p>';
                    html += '<p><strong>Дата релиза:</strong> ' + escapeHtml(submit.date) + '</p>';
                    html += '<p><strong>Версия:</strong> ' + escapeHtml(submit.version || '-') + '</p>';
                    html += '<p><strong>Жанр:</strong> ' + escapeHtml(submit.genre) + '</p>';
                    html += '<p><strong>Ссылка:</strong> <a href="' + escapeHtml(submit.link) + '" target="_blank" style="color: #c084fc;">' + escapeHtml(submit.link) + '</a></p>';
                    html += '<p><strong>Мат:</strong> ' + escapeHtml(submit.mat) + '</p>';
                    if (submit.promo) html += '<p><strong>Промо:</strong> ' + escapeHtml(submit.promo) + '</p>';
                    if (submit.comment) html += '<p><strong>Комментарий:</strong> ' + escapeHtml(submit.comment) + '</p>';
                    if (submit.tracklist) html += '<p><strong>Трек-лист:</strong><br>' + escapeHtml(submit.tracklist).replace(/\\n/g, '<br>') + '</p>';
                    html += '<p><strong>Telegram:</strong> ' + escapeHtml(submit.tg) + '</p>';
                    html += '<p><strong>Статус:</strong> ' + escapeHtml(submit.status) + '</p>';
                    if (submit.reject_reason) html += '<p><strong>Причина отклонения:</strong> ' + escapeHtml(submit.reject_reason) + '</p>';
                    if (submit.moderator_comment) html += '<p><strong>Комментарий модератора:</strong> ' + escapeHtml(submit.moderator_comment) + '</p>';
                    html += '</div>';
                    details.innerHTML = html;
                } else {
                    details.innerHTML = '<p style="color: #ff4444;">Ошибка загрузки данных</p>';
                }
            } catch (e) {
                details.innerHTML = '<p style="color: #ff4444;">Ошибка: ' + e.message + '</p>';
            }
            
            modal.style.display = 'flex';
        }
        
        function closeSubmitModal() {
            document.getElementById('submitModal').style.display = 'none';
        }
        
        function escapeHtml(text) {
            const div = document.createElement('div');
            div.textContent = text;
            return div.innerHTML;
        }
        
        // Закрытие по клику вне модального окна
        document.getElementById('submitModal').addEventListener('click', function(e) {
            if (e.target === this) {
                closeSubmitModal();
            }
        });
        
        // Change password functions
        let currentChangePasswordUserId = null;
        
        function changeUserPassword(userId, username) {
            currentChangePasswordUserId = userId;
            document.getElementById('changePasswordUsername').textContent = username;
            document.getElementById('adminNewPassword').value = '';
            document.getElementById('adminConfirmPassword').value = '';
            document.getElementById('adminPasswordMessage').style.display = 'none';
            document.getElementById('changePasswordModal').style.display = 'block';
        }
        
        function closeChangePasswordModal() {
            document.getElementById('changePasswordModal').style.display = 'none';
            currentChangePasswordUserId = null;
        }
        
        // Закрытие модального окна изменения пароля при клике вне его
        document.getElementById('changePasswordModal').addEventListener('click', function(e) {
            if (e.target === this) {
                closeChangePasswordModal();
            }
        });
        
        // Form submit handler для изменения пароля
        document.getElementById('adminChangePasswordForm').addEventListener('submit', async function(e) {
            e.preventDefault();
            
            const newPassword = document.getElementById('adminNewPassword').value;
            const confirmPassword = document.getElementById('adminConfirmPassword').value;
            const messageDiv = document.getElementById('adminPasswordMessage');
            const submitBtn = this.querySelector('button[type="submit"]');
            
            if (newPassword !== confirmPassword) {
                messageDiv.style.display = 'block';
                messageDiv.style.background = 'rgba(244, 67, 54, 0.1)';
                messageDiv.style.color = '#f44336';
                messageDiv.style.border = '1px solid rgba(244, 67, 54, 0.3)';
                messageDiv.innerHTML = '<i class="fas fa-exclamation-circle"></i> Пароли не совпадают';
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
            
            const originalHTML = submitBtn.innerHTML;
            submitBtn.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Изменение...';
            submitBtn.disabled = true;
            messageDiv.style.display = 'none';
            
            try {
                const response = await fetch('./api/admin_change_password.php', {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                    },
                    credentials: 'same-origin',
                    body: JSON.stringify({
                        user_id: currentChangePasswordUserId,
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
                    document.getElementById('adminNewPassword').value = '';
                    document.getElementById('adminConfirmPassword').value = '';
                    
                    // Close modal after 2 seconds
                    setTimeout(() => {
                        closeChangePasswordModal();
                    }, 2000);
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
        
        // Функция удаления одного релиза
        async function deleteRelease(releaseId, table) {
            const tableName = table === 'submit_releases' ? 'релизов на модерации' : 'релизов';
            const confirmMessage = `Вы уверены, что хотите удалить этот релиз из таблицы "${tableName}"?`;
            
            if (!confirm(confirmMessage)) {
                return;
            }
            
            try {
                const response = await fetch('api/delete_release.php', {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                    },
                    body: JSON.stringify({
                        action: 'delete_one',
                        release_id: releaseId,
                        table: table
                    })
                });
                
                const data = await response.json();
                
                if (data.success) {
                    alert('Релиз успешно удален!');
                    location.reload(); // Перезагружаем страницу для обновления списка
                } else {
                    alert('Ошибка при удалении: ' + (data.error || 'Неизвестная ошибка'));
                }
            } catch (error) {
                console.error('Error:', error);
                alert('Ошибка при удалении: ' + error.message);
            }
        }
        
        // Функция удаления всех релизов
        async function deleteAllReleases(table) {
            const tableName = table === 'submit_releases' ? 'релизов на модерации' : 'релизов';
            const confirmMessage = `⚠️ ВНИМАНИЕ! ⚠️\n\nВы уверены, что хотите удалить ВСЕ релизы из таблицы "${tableName}"?\n\nЭто действие нельзя отменить!`;
            
            if (!confirm(confirmMessage)) {
                return;
            }
            
            // Двойное подтверждение для безопасности
            const doubleConfirm = confirm('Вы действительно хотите удалить ВСЕ релизы? Это действие необратимо!');
            if (!doubleConfirm) {
                return;
            }
            
            try {
                const response = await fetch('api/delete_release.php', {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                    },
                    body: JSON.stringify({
                        action: 'delete_all',
                        table: table
                    })
                });
                
                const data = await response.json();
                
                if (data.success) {
                    alert('✅ ' + data.message);
                    location.reload(); // Перезагружаем страницу для обновления списка
                } else {
                    alert('Ошибка при удалении: ' + (data.error || 'Неизвестная ошибка'));
                }
            } catch (error) {
                console.error('Error:', error);
                alert('Ошибка при удалении: ' + error.message);
            }
        }
    </script>
</body>
</html>
