import { NextRequest, NextResponse } from "next/server";

const apiBase = process.env.API_URL ?? process.env.NEXT_PUBLIC_API_URL ?? "http://127.0.0.1:8000/api";

export async function GET(request: NextRequest) {
  try {
    const response = await fetch(`${apiBase}/v1/auth/discord/redirect`, { headers: { Accept: "application/json" }, cache: "no-store" });
    const payload = await response.json();
    if (!response.ok || !payload.data?.authorization_url) throw new Error("Discord OAuth is unavailable.");
    return NextResponse.redirect(payload.data.authorization_url);
  } catch {
    return NextResponse.redirect(new URL("/account?error=discord-unavailable", request.url));
  }
}
