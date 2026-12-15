import { NextRequest, NextResponse } from "next/server";

const apiBase = process.env.API_URL ?? process.env.NEXT_PUBLIC_API_URL ?? "http://127.0.0.1:8000/api";

export async function forwardPlayer(request: NextRequest, path: string, method: "GET" | "POST" | "PATCH") {
  const token = request.cookies.get("pcr_player_token")?.value;
  if (!token) return NextResponse.json({ message: "Unauthenticated." }, { status: 401 });
  try {
    const response = await fetch(`${apiBase}/v1/${path}`, {
      method,
      headers: { Accept: "application/json", "Content-Type": "application/json", Authorization: `Bearer ${token}` },
      body: method === "GET" ? undefined : JSON.stringify(await request.json().catch(() => ({}))),
      cache: "no-store",
    });
    return response.status === 204 ? new NextResponse(null, { status: 204 }) : NextResponse.json(await response.json(), { status: response.status });
  } catch {
    return NextResponse.json({ message: "The player service is unavailable." }, { status: 503 });
  }
}
