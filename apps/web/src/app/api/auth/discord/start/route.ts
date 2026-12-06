import { NextRequest, NextResponse } from "next/server";

const apiBase = process.env.API_URL ?? process.env.NEXT_PUBLIC_API_URL ?? "http://127.0.0.1:8000/api";

export const instant = false;

function websiteUrl(request: NextRequest, path: string) {
  const configuredOrigin = process.env.NEXT_PUBLIC_SITE_URL ?? process.env.FRONTEND_URL;
  if (configuredOrigin) return new URL(path, configuredOrigin);
  const forwardedHost = request.headers.get("x-forwarded-host");
  const forwardedProtocol = request.headers.get("x-forwarded-proto")?.split(",")[0];
  if (forwardedHost) return new URL(path, `${forwardedProtocol ?? "https"}://${forwardedHost}`);
  return new URL(path, request.nextUrl.origin);
}

export async function GET(request: NextRequest) {
  try {
    const response = await fetch(`${apiBase}/v1/auth/discord/redirect`, { headers: { Accept: "application/json" }, cache: "no-store" });
    const payload = await response.json();
    if (!response.ok || !payload.data?.authorization_url) throw new Error("Discord OAuth is unavailable.");
    return NextResponse.redirect(payload.data.authorization_url);
  } catch (error) {
    const message = error instanceof Error ? error.message : "Unknown error";
    if (!message.includes("During prerendering")) console.error("Discord OAuth start failed:", message);
    return NextResponse.redirect(websiteUrl(request, "/account?error=discord-unavailable"));
  }
}
