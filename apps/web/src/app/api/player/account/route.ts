import { NextRequest, NextResponse } from "next/server";

const apiBase = process.env.API_URL ?? process.env.NEXT_PUBLIC_API_URL ?? "http://127.0.0.1:8000/api";

export async function GET(request: NextRequest) {
  const token = request.cookies.get("pcr_player_token")?.value;
  if (!token) return NextResponse.json({ message: "Unauthenticated." }, { status: 401 });
  try {
    const response = await fetch(`${apiBase}/v1/account`, { headers: { Accept: "application/json", Authorization: `Bearer ${token}` }, cache: "no-store" });
    return NextResponse.json(await response.json(), { status: response.status });
  } catch {
    return NextResponse.json({ message: "The account service is unavailable." }, { status: 503 });
  }
}
