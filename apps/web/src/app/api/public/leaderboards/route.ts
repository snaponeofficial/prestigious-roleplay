import { NextRequest, NextResponse } from "next/server";

const apiBase = process.env.API_URL ?? process.env.NEXT_PUBLIC_API_URL ?? "http://127.0.0.1:8000/api";

export async function GET(request:NextRequest) {
  try {
    const season=request.nextUrl.searchParams.get("season");
    const response = await fetch(`${apiBase}/v1/leaderboards${season?`?season=${encodeURIComponent(season)}`:""}`, { headers: { Accept: "application/json" }, cache: "no-store" });
    return NextResponse.json(await response.json(), { status: response.status });
  } catch {
    return NextResponse.json({ message: "Leaderboard service unavailable." }, { status: 502 });
  }
}
