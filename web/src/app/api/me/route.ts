import { NextResponse } from "next/server";
import { getAuthFromRequest } from "@/lib/auth";

export async function GET() {
  const auth = getAuthFromRequest();
  if (!auth) {
    return NextResponse.json({ loggedIn: false });
  }
  return NextResponse.json({
    loggedIn: true,
    username: auth.username,
    isAdmin: auth.isAdmin,
  });
}
