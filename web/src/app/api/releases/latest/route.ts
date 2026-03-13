import { NextResponse } from "next/server";
import { getDb } from "@/lib/db";

export async function GET(request: Request) {
  try {
    const url = new URL(request.url);
    const limit = Number(url.searchParams.get("limit") ?? "20") || 20;

    const db = getDb();

    // Проверяем наличие таблицы submit_releases, как в PHP get_latest_releases.php
    const [tables] = await db.query<any[]>(
      "SHOW TABLES LIKE 'submit_releases'",
    );
    if (!Array.isArray(tables) || tables.length === 0) {
      return NextResponse.json({ success: true, releases: [] });
    }

    const [rows] = await db.execute<
      {
        id: number;
        name: string;
        type: string;
        nick: string;
        genre: string;
        date: string;
        status: string;
        username: string | null;
        created_at: string;
      }[]
    >(
      "SELECT s.*, u.username FROM submit_releases s LEFT JOIN users u ON s.user_id = u.user_id ORDER BY s.created_at DESC LIMIT ?",
      [limit],
    );

    const releases = rows.map((row) => ({
      id: row.id,
      name: row.name,
      type: row.type,
      nick: row.nick,
      genre: row.genre,
      date: new Date(row.date).toLocaleDateString("ru-RU"),
      status: row.status,
      username: row.username ?? "Неизвестно",
      created_at: row.created_at,
    }));

    return NextResponse.json({ success: true, releases });
  } catch (e) {
    console.error("Error fetching latest releases", e);
    return NextResponse.json(
      { success: false, error: "Server error" },
      { status: 500 },
    );
  }
}

