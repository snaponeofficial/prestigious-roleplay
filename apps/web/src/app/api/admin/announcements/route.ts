import { NextRequest, NextResponse } from "next/server";

const apiBase = process.env.API_URL ?? process.env.NEXT_PUBLIC_API_URL ?? "http://localhost:8000/api";

async function forward(request: NextRequest, method: "GET" | "POST") {
  const token = request.cookies.get("pcr_admin_token")?.value;
  if (!token) return NextResponse.json({ message: "Unauthenticated." }, { status: 401 });

  const response = await fetch(`${apiBase}/v1/admin/announcements`, {
    method,
    headers: { Accept: "application/json", "Content-Type": "application/json", Authorization: `Bearer ${token}` },
    body: method === "POST" ? JSON.stringify(await request.json()) : undefined,
    cache: "no-store",
  });
  return NextResponse.json(response.status === 204 ? null : await response.json(), { status: response.status });
}

export function GET(request: NextRequest) { return forward(request, "GET"); }
export function POST(request: NextRequest) { return forward(request, "POST"); }
