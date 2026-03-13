import { NextResponse } from "next/server";
import { getAuthFromRequest } from "@/lib/auth";
import { getDb } from "@/lib/db";

function parseDateDDMMYYYY(str: string): string | null {
  const m = str.trim().match(/^(\d{2})\.(\d{2})\.(\d{4})$/);
  if (!m) return null;
  const [, d, mo, y] = m;
  return `${y}-${mo}-${d}`;
}

export async function POST(request: Request) {
  const auth = getAuthFromRequest();
  if (!auth) {
    return NextResponse.json(
      { success: false, error: "Not authenticated" },
      { status: 401 },
    );
  }

  try {
    const body = await request.json();
    const type = String(body.type ?? "").trim();
    const name = String(body.name ?? "").trim();
    const nick = String(body.nick ?? "").trim();
    const fio = String(body.fio ?? "").trim();
    const dateStr = String(body.date ?? "").trim();
    const version = body.version != null ? String(body.version).trim() : null;
    const genre = String(body.genre ?? "").trim();
    const link = String(body.link ?? "").trim();
    const mat = String(body.mat ?? "Нет").trim();
    const promo = body.promo != null ? String(body.promo).trim() : null;
    const comment = body.comment != null ? String(body.comment).trim() : null;
    const tg = String(body.tg ?? "").trim();
    const tracklist = body.tracklist != null ? String(body.tracklist).trim() : null;

    if (!type || !name || !nick || !fio || !dateStr || !genre || !link || !tg) {
      return NextResponse.json(
        { success: false, error: "Заполните все обязательные поля" },
        { status: 400 },
      );
    }

    const dateDb = parseDateDDMMYYYY(dateStr);
    if (!dateDb) {
      return NextResponse.json(
        { success: false, error: "Неверный формат даты. Используйте: ДД.ММ.ГГГГ" },
        { status: 400 },
      );
    }

    const minDays = type === "сингл" ? 5 : 7;
    const releaseDate = new Date(dateDb);
    const minDate = new Date();
    minDate.setDate(minDate.getDate() + minDays);
    if (releaseDate < minDate) {
      return NextResponse.json(
        {
          success: false,
          error: `Дата релиза должна быть минимум через ${minDays} дней`,
        },
        { status: 400 },
      );
    }

    const db = getDb();
    const [tables] = await db.query<any[]>("SHOW TABLES LIKE 'submit_releases'");
    if (!Array.isArray(tables) || tables.length === 0) {
      return NextResponse.json(
        { success: false, error: "Таблица submit_releases не найдена" },
        { status: 500 },
      );
    }

    const [result] = await db.execute(
      "INSERT INTO submit_releases (user_id, type, name, nick, fio, date, version, genre, link, mat, promo, comment, tg, tracklist, status) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, 'pending')",
      [
        auth.userId,
        type,
        name,
        nick,
        fio,
        dateDb,
        version || null,
        genre,
        link,
        mat,
        promo || null,
        comment || null,
        tg,
        tracklist || null,
      ],
    );

    const insertResult = result as { insertId?: number };
    const insertId = insertResult.insertId ?? 0;

    const token = process.env.TELEGRAM_BOT_TOKEN;
    const chatId = process.env.MODERATION_CHAT_ID;
    if (token && chatId) {
      const dateDisplay = dateStr;
      const message =
        "❄️ <b>НОВАЯ АНКЕТА!</b>\n\n" +
        `От: @${auth.username}\n` +
        `ID: <code>${auth.userId}</code>\n` +
        `Тип: ${type}\n\n` +
        `• <b>Название:</b> ${escapeHtml(name)}\n` +
        `• <b>Ник:</b> ${escapeHtml(nick)}\n` +
        `• <b>ФИО:</b> ${escapeHtml(fio)}\n` +
        `• <b>Дата:</b> ${dateDisplay}\n` +
        (version ? `• <b>Версия:</b> ${escapeHtml(version)}\n` : "") +
        `• <b>Жанр:</b> ${escapeHtml(genre)}\n` +
        `• <b>Ссылка:</b> ${escapeHtml(link)}\n` +
        `• <b>Мат:</b> ${escapeHtml(mat)}\n` +
        (promo ? `• <b>Промо:</b> ${escapeHtml(promo)}\n` : "") +
        (comment ? `• <b>Комментарий:</b> ${escapeHtml(comment)}\n` : "") +
        `• <b>Telegram:</b> ${escapeHtml(tg)}\n` +
        (tracklist ? `• <b>Трек-лист:</b> ${escapeHtml(tracklist)}\n` : "");

      try {
        await fetch(
          `https://api.telegram.org/bot${token}/sendMessage`,
          {
            method: "POST",
            headers: { "Content-Type": "application/json" },
            body: JSON.stringify({
              chat_id: chatId,
              text: message,
              parse_mode: "HTML",
            }),
          },
        );
      } catch (e) {
        console.error("Telegram send error:", e);
      }
    }

    return NextResponse.json({
      success: true,
      message: "Релиз успешно отправлен на модерацию! Ожидайте 12–72 часа.",
      insertId,
    });
  } catch (e) {
    console.error("submit-release error", e);
    return NextResponse.json(
      { success: false, error: "Ошибка сервера" },
      { status: 500 },
    );
  }
}

function escapeHtml(s: string): string {
  return s
    .replace(/&/g, "&amp;")
    .replace(/</g, "&lt;")
    .replace(/>/g, "&gt;")
    .replace(/"/g, "&quot;");
}
