import { NextRequest, NextResponse } from "next/server";

const apiBase = process.env.API_URL ?? process.env.NEXT_PUBLIC_API_URL ?? "http://localhost:8000/api";

export async function GET(request: NextRequest) {
  const range = request.nextUrl.searchParams.get("range") ?? "24h";
  try {
    const response = await fetch(`${apiBase}/v1/server/statistics?range=${encodeURIComponent(range)}`, { headers: { Accept: "application/json" }, cache: "no-store" });
    return NextResponse.json(await response.json(), { status: response.status });
  } catch {
    return NextResponse.json({ data: [], meta: { range }, message: "Statistics are unavailable." }, { status: 503 });
  }
}
