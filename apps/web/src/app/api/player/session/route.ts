import { NextRequest, NextResponse } from "next/server";

const apiBase = process.env.API_URL ?? process.env.NEXT_PUBLIC_API_URL ?? "http://127.0.0.1:8000/api";

export async function DELETE(request: NextRequest) {
  const token = request.cookies.get("pcr_player_token")?.value;
  if (token) await fetch(`${apiBase}/v1/auth/logout`, { method: "POST", headers: { Accept: "application/json", Authorization: `Bearer ${token}` }, cache: "no-store" }).catch(() => null);
  const response = NextResponse.json({ message: "Signed out." });
  response.cookies.delete("pcr_player_token");
  return response;
}
