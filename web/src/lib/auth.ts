import type { NextRequest } from "next/server";
import { cookies } from "next/headers";
import jwt from "jsonwebtoken";
import { getDb } from "./db";
import bcrypt from "bcryptjs";

type JwtPayload = {
  userId: number;
  username: string;
  isAdmin: boolean;
};

const JWT_SECRET = process.env.JWT_SECRET || "change-me-in-env";
const COOKIE_NAME = "cxrner_auth";

export async function validateUserPassword(
  usernameOrEmail: string,
  password: string,
) {
  const db = getDb();
  const [rows] = await db.execute<
    { user_id: number; username: string; password_hash: string; is_admin: 0 | 1 }[]
  >(
    "SELECT user_id, username, password_hash, is_admin FROM users WHERE username = ? OR email = ? LIMIT 1",
    [usernameOrEmail, usernameOrEmail],
  );

  const user = rows[0];
  if (!user) return null;

  const ok = await bcrypt.compare(password, user.password_hash);
  if (!ok) return null;

  return {
    userId: user.user_id,
    username: user.username,
    isAdmin: user.is_admin === 1,
  };
}

export function createAuthToken(payload: JwtPayload) {
  return jwt.sign(payload, JWT_SECRET, { expiresIn: "1d" });
}

export function setAuthCookie(token: string) {
  cookies().set(COOKIE_NAME, token, {
    httpOnly: true,
    sameSite: "lax",
    secure: true,
    path: "/",
    maxAge: 60 * 60 * 24,
  });
}

export function clearAuthCookie() {
  cookies().delete(COOKIE_NAME);
}

export function getAuthFromRequest(_req?: NextRequest) {
  const cookie = cookies().get(COOKIE_NAME)?.value;
  if (!cookie) return null;

  try {
    const decoded = jwt.verify(cookie, JWT_SECRET) as JwtPayload;
    return decoded;
  } catch {
    return null;
  }
}

