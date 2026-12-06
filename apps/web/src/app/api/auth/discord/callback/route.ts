import { NextRequest, NextResponse } from "next/server";

const apiBase = process.env.API_URL ?? process.env.NEXT_PUBLIC_API_URL ?? "http://127.0.0.1:8000/api";

function websiteUrl(request: NextRequest, path: string) {
  const configuredOrigin = process.env.NEXT_PUBLIC_SITE_URL ?? process.env.FRONTEND_URL;
  if (configuredOrigin) return new URL(path, configuredOrigin);
  const forwardedHost = request.headers.get("x-forwarded-host");
  const forwardedProtocol = request.headers.get("x-forwarded-proto")?.split(",")[0];
  if (forwardedHost) return new URL(path, `${forwardedProtocol ?? "https"}://${forwardedHost}`);
  return new URL(path, request.nextUrl.origin);
}

export async function GET(request: NextRequest) {
  const code = request.nextUrl.searchParams.get("code");
  const state = request.nextUrl.searchParams.get("state");
  const error = request.nextUrl.searchParams.get("error");
  if (error || !code || !state) return NextResponse.redirect(websiteUrl(request, "/account?error=discord-cancelled"));

  try {
    const response = await fetch(`${apiBase}/v1/auth/discord/callback`, {
      method: "POST",
      headers: { Accept: "application/json", "Content-Type": "application/json" },
      body: JSON.stringify({ code, state }),
      cache: "no-store",
    });
    const payload = await response.json();
    if (!response.ok || !payload.data?.token) throw new Error(payload.message ?? "Discord authentication failed.");
    const outgoing = NextResponse.redirect(websiteUrl(request, "/account?connected=1"));
    outgoing.cookies.set("pcr_player_token", payload.data.token, { httpOnly: true, sameSite: "lax", secure: process.env.NODE_ENV === "production", path: "/", maxAge: 60 * 60 * 24 * 30 });
    return outgoing;
  } catch (error) {
    console.error("Discord OAuth callback failed:", error instanceof Error ? error.message : "Unknown error");
    return NextResponse.redirect(websiteUrl(request, "/account?error=discord-failed"));
  }
}
