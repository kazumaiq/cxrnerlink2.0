-- Добавление поля slug для коротких ссылок
-- Выполните этот SQL в phpMyAdmin

ALTER TABLE `releases` 
ADD COLUMN `slug` VARCHAR(255) NULL AFTER `release_id`,
ADD COLUMN `short_id` VARCHAR(10) NULL AFTER `slug`,
ADD UNIQUE KEY `slug` (`slug`),
ADD UNIQUE KEY `short_id` (`short_id`);

