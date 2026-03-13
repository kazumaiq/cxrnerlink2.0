-- Создание таблицы для отправленных релизов
-- Выполните этот SQL в phpMyAdmin вашего Infinity Free аккаунта

CREATE TABLE IF NOT EXISTS `submit_releases` (
    `id` INT AUTO_INCREMENT PRIMARY KEY,
    `user_id` INT NOT NULL,
    `type` VARCHAR(50) NOT NULL,
    `name` VARCHAR(255) NOT NULL,
    `nick` VARCHAR(255) NOT NULL,
    `fio` VARCHAR(255) NOT NULL,
    `date` DATE NOT NULL,
    `version` VARCHAR(255),
    `genre` VARCHAR(255) NOT NULL,
    `link` TEXT NOT NULL,
    `mat` VARCHAR(10) NOT NULL,
    `promo` TEXT,
    `comment` TEXT,
    `tg` VARCHAR(255) NOT NULL,
    `tracklist` TEXT,
    `status` ENUM('pending', 'approved', 'rejected', 'published') DEFAULT 'pending',
    `telegram_message_id` BIGINT,
    `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (`user_id`) REFERENCES `users`(`user_id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

