import { NextResponse } from "next/server";
import { getDb } from "@/lib/db";

export async function POST(request: Request) {
  try {
    const body = await request.json();
    const releaseId = String(body.release_id ?? "");
    const platform = String(body.platform ?? "");

    if (!releaseId || !platform) {
      return NextResponse.json(
        { success: false, error: "Invalid data" },
        { status: 400 },
      );
    }

    const db = getDb();

    // Проверяем наличие таблицы release_clicks (как в PHP-версии)
    await db.query("CREATE TABLE IF NOT EXISTS `release_clicks` (\n" +
      " `id` INT AUTO_INCREMENT PRIMARY KEY,\n" +
      " `release_id` VARCHAR(255) NOT NULL,\n" +
      " `platform` VARCHAR(50) NOT NULL,\n" +
      " `clicked_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,\n" +
      " `ip_address` VARCHAR(45),\n" +
      " `user_agent` TEXT,\n" +
      " INDEX `idx_release_id` (`release_id`),\n" +
      " INDEX `idx_platform` (`platform`),\n" +
      " INDEX `idx_clicked_at` (`clicked_at`)\n" +
      ") ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");

    const ip =
      // standard header name in Node/Next
      (request.headers.get("x-forwarded-for")?.split(",")[0].trim() ||
        request.headers.get("x-real-ip") ||
        "") ?? "";
    const ua = request.headers.get("user-agent") ?? "";

    await db.execute(
      "INSERT INTO release_clicks (release_id, platform, ip_address, user_agent) VALUES (?, ?, ?, ?)",
      [releaseId, platform, ip, ua],
    );

    // Пытаемся инкрементировать total_clicks, если поле существует
    const [columns] = await db.query<any[]>(
      "SHOW COLUMNS FROM releases LIKE 'total_clicks'",
    );
    if (Array.isArray(columns) && columns.length > 0) {
      await db.execute(
        "UPDATE releases SET total_clicks = total_clicks + 1 WHERE release_id = ?",
        [releaseId],
      );
    }

    return NextResponse.json({ success: true });
  } catch (e) {
    console.error("Error tracking click", e);
    return NextResponse.json(
      { success: false, error: "Server error" },
      { status: 500 },
    );
  }
}

