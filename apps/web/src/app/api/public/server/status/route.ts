import { NextResponse } from "next/server";

const apiBase = process.env.API_URL ?? process.env.NEXT_PUBLIC_API_URL ?? "http://localhost:8000/api";

export async function GET() {
  try {
    const response = await fetch(`${apiBase}/v1/server/status`, { headers: { Accept: "application/json" }, cache: "no-store" });
    return NextResponse.json(await response.json(), { status: response.status });
  } catch {
    return NextResponse.json({ data: { state: "unknown", is_stale: true, message: "The server status service is unavailable." } }, { status: 503 });
  }
}
