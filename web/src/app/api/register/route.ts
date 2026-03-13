import { NextResponse } from "next/server";
import { getDb } from "@/lib/db";
import bcrypt from "bcryptjs";

export async function POST(request: Request) {
  try {
    const body = await request.json();
    const username = String(body.username ?? "").trim();
    const email = String(body.email ?? "").trim();
    const password = String(body.password ?? "");
    const confirmPassword = String(body.confirm_password ?? "");

    if (!username || !email || !password) {
      return NextResponse.json(
        { success: false, error: "Все поля обязательны для заполнения" },
        { status: 400 },
      );
    }
    if (password !== confirmPassword) {
      return NextResponse.json(
        { success: false, error: "Пароли не совпадают" },
        { status: 400 },
      );
    }
    if (password.length < 6) {
      return NextResponse.json(
        { success: false, error: "Пароль должен быть не менее 6 символов" },
        { status: 400 },
      );
    }

    const db = getDb();

    const [existing] = await db.execute<[{ count: number }]>(
      "SELECT COUNT(*) as count FROM users WHERE username = ? OR email = ?",
      [username, email],
    );
    if (existing[0]?.count > 0) {
      return NextResponse.json(
        {
          success: false,
          error: "Пользователь с таким именем или email уже существует",
        },
        { status: 400 },
      );
    }

    const hash = await bcrypt.hash(password, 10);
    await db.execute(
      "INSERT INTO users (username, email, password_hash) VALUES (?, ?, ?)",
      [username, email, hash],
    );

    return NextResponse.json({
      success: true,
      message: "Регистрация успешна! Теперь вы можете войти.",
    });
  } catch (e) {
    console.error("Register error", e);
    return NextResponse.json(
      { success: false, error: "Ошибка при регистрации" },
      { status: 500 },
    );
  }
}

