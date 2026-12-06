import { NextRequest, NextResponse } from "next/server";

const apiBase = process.env.API_URL ?? process.env.NEXT_PUBLIC_API_URL ?? "http://127.0.0.1:8000/api";

function token(request: NextRequest) { return request.cookies.get("pcr_player_token")?.value; }
export async function GET(request: NextRequest, { params }: { params: Promise<{ id: string }> }) {
  const accessToken = token(request); if (!accessToken) return NextResponse.json({ message: "Unauthenticated." }, { status: 401 });
  const { id } = await params; const response = await fetch(`${apiBase}/v1/support-tickets/${id}`, { headers: { Accept: "application/json", Authorization: `Bearer ${accessToken}` }, cache: "no-store" });
  return NextResponse.json(await response.json(), { status: response.status });
}
export async function POST(request: NextRequest, { params }: { params: Promise<{ id: string }> }) {
  const accessToken = token(request); if (!accessToken) return NextResponse.json({ message: "Unauthenticated." }, { status: 401 });
  const { id } = await params; const response = await fetch(`${apiBase}/v1/support-tickets/${id}/messages`, { method: "POST", headers: { Accept: "application/json", "Content-Type": "application/json", Authorization: `Bearer ${accessToken}` }, body: JSON.stringify(await request.json()), cache: "no-store" });
  return NextResponse.json(await response.json(), { status: response.status });
}
