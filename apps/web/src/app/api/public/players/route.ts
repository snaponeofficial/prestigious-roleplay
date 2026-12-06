import { NextRequest, NextResponse } from "next/server";

const apiBase = process.env.API_URL ?? process.env.NEXT_PUBLIC_API_URL ?? "http://localhost:8000/api";

export async function GET(request: NextRequest) {
  try {
    const response = await fetch(`${apiBase}/v1/players?${request.nextUrl.searchParams.toString()}`, { headers: { Accept: "application/json" }, cache: "no-store" });
    return NextResponse.json(await response.json(), { status: response.status });
  } catch {
    return NextResponse.json({ data: [], message: "The player directory is unavailable." }, { status: 503 });
  }
}
