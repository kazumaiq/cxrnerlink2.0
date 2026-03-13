import { NextResponse } from "next/server";
import { createAuthToken, setAuthCookie, validateUserPassword } from "@/lib/auth";

export async function POST(request: Request) {
  try {
    const body = await request.json();
    const username = String(body.username ?? "").trim();
    const password = String(body.password ?? "");

    if (!username || !password) {
      return NextResponse.json(
        { success: false, error: "Введите имя пользователя и пароль" },
        { status: 400 },
      );
    }

    const user = await validateUserPassword(username, password);
    if (!user) {
      return NextResponse.json(
        { success: false, error: "Неверное имя пользователя или пароль" },
        { status: 401 },
      );
    }

    const token = createAuthToken({
      userId: user.userId,
      username: user.username,
      isAdmin: user.isAdmin,
    });
    setAuthCookie(token);

    return NextResponse.json({
      success: true,
      isAdmin: user.isAdmin,
    });
  } catch (e) {
    console.error("Login error", e);
    return NextResponse.json(
      { success: false, error: "Ошибка при входе" },
      { status: 500 },
    );
  }
}

