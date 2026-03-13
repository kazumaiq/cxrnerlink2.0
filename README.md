# CXRNER MUSIC / CXRNER LINK

Независимый музыкальный лейбл и платформа для мульти-ссылок на релизы (стриминг, модерация, кабинет артиста).

## Структура проекта

- **`web/`** — основное приложение на **Next.js** (TypeScript), готово к деплою на **Vercel**.
  - Страницы: логин, регистрация, панель, кабинет, отправка релиза, публичные релизы, короткие ссылки `/r/[slug]`, donate, info, админ-заглушка.
  - API: авторизация (JWT в cookie), смена пароля, лента релизов, отправка на модерацию, трекинг кликов.
- **Корень** — legacy PHP (админка, модерация, Telegram и др.); при полном переходе на Vercel можно не использовать.
- **SQL** — скрипты схемы БД: `create_clicks_table.sql`, `create_submit_releases_table.sql` и т.д.

## Запуск (Next.js, Vercel)

1. Перейди в каталог приложения:
   ```bash
   cd web
   ```
2. Установи зависимости:
   ```bash
   npm install
   ```
3. Создай файл окружения (из примера):
   ```bash
   cp .env.example .env
   ```
   В `.env` укажи:
   - `DB_HOST`, `DB_USER`, `DB_PASSWORD`, `DB_NAME` — доступ к MySQL.
   - `JWT_SECRET` — произвольная длинная строка для сессий.
   - По желанию: `NEXT_PUBLIC_SITE_URL`, `TELEGRAM_BOT_TOKEN`, `MODERATION_CHAT_ID` для отправки заявок в Telegram.
4. Запуск в режиме разработки:
   ```bash
   npm run dev
   ```
   Открой http://localhost:3000
5. Сборка для продакшена:
   ```bash
   npm run build
   npm run start
   ```

## Деплой на Vercel

- Подключи репозиторий к Vercel и выбери **корневую папку проекта**.
- В настройках сборки укажи **Root Directory**: `web`.
- Добавь в Vercel те же переменные окружения, что и в `.env` (без коммита самого `.env`).

## PHP (legacy)

- Для работы оставшихся PHP-скриптов скопируй `config.example.php` в `config.php` и заполни учётные данные БД и `SITE_URL`.
- Файл `config.php` в репозиторий не попадает (см. `.gitignore`).

## Импорт на GitHub

- В корне настроен `.gitignore`: не коммитятся `node_modules/`, `.env`, `config.php`, `web/.next/`, `uploads/*`, служебные и IDE-файлы.
- После клонирования: создать `web/.env` из `web/.env.example`, при необходимости — `config.php` из `config.example.php`.

## Лицензия

Приватный проект. Все права у автора.
