import { NextResponse } from "next/server";
import { getAuthFromRequest } from "@/lib/auth";
import { getDb } from "@/lib/db";

export async function GET() {
  const auth = getAuthFromRequest();
  if (!auth) {
    return NextResponse.json(
      { success: false, error: "Not authenticated" },
      { status: 401 },
    );
  }

  try {
    const db = getDb();
    const [tables] = await db.query<any[]>("SHOW TABLES LIKE 'submit_releases'");
    if (!Array.isArray(tables) || tables.length === 0) {
      return NextResponse.json({ success: true, releases: [] });
    }

    const [rows] = await db.execute<
      {
        id: number;
        user_id: number;
        type: string;
        name: string;
        nick: string;
        fio: string;
        date: string;
        version: string | null;
        genre: string;
        link: string;
        mat: string;
        promo: string | null;
        comment: string | null;
        tg: string;
        tracklist: string | null;
        status: string;
        reject_reason?: string | null;
        moderator_comment?: string | null;
        created_at: string;
      }[]
    >(
      "SELECT id, user_id, type, name, nick, fio, date, version, genre, link, mat, promo, comment, tg, tracklist, status, created_at FROM submit_releases WHERE user_id = ? ORDER BY created_at DESC",
      [auth.userId],
    );

    const releases = rows.map((row) => ({
      id: row.id,
      type: row.type,
      name: row.name,
      nick: row.nick,
      fio: row.fio,
      date: new Date(row.date).toLocaleDateString("ru-RU"),
      version: row.version,
      genre: row.genre,
      link: row.link,
      mat: row.mat,
      promo: row.promo,
      comment: row.comment,
      tg: row.tg,
      tracklist: row.tracklist,
      status: row.status,
      created_at: row.created_at,
      reject_reason: (row as { reject_reason?: string | null }).reject_reason ?? null,
      moderator_comment: (row as { moderator_comment?: string | null }).moderator_comment ?? null,
    }));

    return NextResponse.json({ success: true, releases });
  } catch (e) {
    console.error("cabinet submitted", e);
    return NextResponse.json(
      { success: false, error: "Server error" },
      { status: 500 },
    );
  }
}
