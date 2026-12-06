import { NextRequest, NextResponse } from "next/server";

const apiBase = process.env.API_URL ?? process.env.NEXT_PUBLIC_API_URL ?? "http://127.0.0.1:8000/api";

export async function GET(request: NextRequest) {
  const code = request.nextUrl.searchParams.get("code");
  const state = request.nextUrl.searchParams.get("state");
  const error = request.nextUrl.searchParams.get("error");
  if (error || !code || !state) return NextResponse.redirect(new URL("/account?error=discord-cancelled", request.url));

  try {
    const response = await fetch(`${apiBase}/v1/auth/discord/callback`, {
      method: "POST",
      headers: { Accept: "application/json", "Content-Type": "application/json" },
      body: JSON.stringify({ code, state }),
      cache: "no-store",
    });
    const payload = await response.json();
    if (!response.ok || !payload.data?.token) throw new Error(payload.message ?? "Discord authentication failed.");
    const outgoing = NextResponse.redirect(new URL("/account?connected=1", request.url));
    outgoing.cookies.set("pcr_player_token", payload.data.token, { httpOnly: true, sameSite: "lax", secure: process.env.NODE_ENV === "production", path: "/", maxAge: 60 * 60 * 24 * 30 });
    return outgoing;
  } catch {
    return NextResponse.redirect(new URL("/account?error=discord-failed", request.url));
  }
}
