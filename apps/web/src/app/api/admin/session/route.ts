import { NextRequest, NextResponse } from "next/server";

const apiBase = process.env.API_URL ?? process.env.NEXT_PUBLIC_API_URL ?? "http://localhost:8000/api";
const cookieName = "pcr_admin_token";

export async function POST(request: NextRequest) {
  const response = await fetch(`${apiBase}/v1/auth/login`, {
    method: "POST",
    headers: { "Content-Type": "application/json", Accept: "application/json" },
    body: JSON.stringify(await request.json()),
    cache: "no-store",
  });
  const payload = await response.json();

  if (!response.ok) return NextResponse.json(payload, { status: response.status });

  const outgoing = NextResponse.json({ data: { user: payload.data.user } });
  outgoing.cookies.set(cookieName, payload.data.token, {
    httpOnly: true,
    sameSite: "strict",
    secure: process.env.NODE_ENV === "production",
    path: "/",
    maxAge: 60 * 60 * 8,
  });
  return outgoing;
}

export async function DELETE(request: NextRequest) {
  const token = request.cookies.get(cookieName)?.value;
  if (token) {
    await fetch(`${apiBase}/v1/auth/logout`, { method: "POST", headers: { Accept: "application/json", Authorization: `Bearer ${token}` }, cache: "no-store" }).catch(() => null);
  }
  const outgoing = NextResponse.json({ message: "Signed out." });
  outgoing.cookies.delete(cookieName);
  return outgoing;
}
