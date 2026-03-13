-- Создание таблицы для отслеживания переходов по ссылкам
-- Выполните этот SQL в phpMyAdmin вашего Infinity Free аккаунта

CREATE TABLE IF NOT EXISTS `release_clicks` (
    `id` INT AUTO_INCREMENT PRIMARY KEY,
    `release_id` VARCHAR(255) NOT NULL,
    `platform` VARCHAR(50) NOT NULL,
    `clicked_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    `ip_address` VARCHAR(45),
    `user_agent` TEXT,
    INDEX `idx_release_id` (`release_id`),
    INDEX `idx_platform` (`platform`),
    INDEX `idx_clicked_at` (`clicked_at`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Добавляем поле clicks в таблицу releases для быстрого подсчета (опционально)
ALTER TABLE `releases` 
ADD COLUMN IF NOT EXISTS `total_clicks` INT DEFAULT 0 AFTER `platform_links`;

