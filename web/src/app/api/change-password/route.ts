import { NextResponse } from "next/server";
import { getDb } from "@/lib/db";
import { getAuthFromRequest } from "@/lib/auth";
import bcrypt from "bcryptjs";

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
    const currentPassword = String(body.current_password ?? "");
    const newPassword = String(body.new_password ?? "");

    if (!currentPassword || !newPassword) {
      return NextResponse.json(
        { success: false, error: "Invalid data" },
        { status: 400 },
      );
    }

    if (newPassword.length < 6) {
      return NextResponse.json(
        {
          success: false,
          error: "Новый пароль должен быть не менее 6 символов",
        },
        { status: 400 },
      );
    }

    const db = getDb();

    const [rows] = await db.execute<
      { password_hash: string }[]
    >("SELECT password_hash FROM users WHERE user_id = ? LIMIT 1", [
      auth.userId,
    ]);

    const user = rows[0];
    if (!user) {
      return NextResponse.json(
        { success: false, error: "User not found" },
        { status: 404 },
      );
    }

    const ok = await bcrypt.compare(currentPassword, user.password_hash);
    if (!ok) {
      return NextResponse.json(
        { success: false, error: "Неверный текущий пароль" },
        { status: 400 },
      );
    }

    const newHash = await bcrypt.hash(newPassword, 10);
    await db.execute("UPDATE users SET password_hash = ? WHERE user_id = ?", [
      newHash,
      auth.userId,
    ]);

    return NextResponse.json({
      success: true,
      message: "Пароль успешно изменен",
    });
  } catch (e) {
    console.error("Change password error", e);
    return NextResponse.json(
      { success: false, error: "Ошибка при изменении пароля" },
      { status: 500 },
    );
  }
}

