import { NextRequest, NextResponse } from "next/server";

const apiBase = process.env.API_URL ?? process.env.NEXT_PUBLIC_API_URL ?? "http://localhost:8000/api";

export async function DELETE(request: NextRequest, { params }: { params: Promise<{ id: string }> }) {
  const token = request.cookies.get("pcr_admin_token")?.value;
  if (!token) return NextResponse.json({ message: "Unauthenticated." }, { status: 401 });
  const { id } = await params;
  const response = await fetch(`${apiBase}/v1/admin/announcements/${id}`, { method: "DELETE", headers: { Accept: "application/json", Authorization: `Bearer ${token}` }, cache: "no-store" });
  return response.status === 204 ? new NextResponse(null, { status: 204 }) : NextResponse.json(await response.json(), { status: response.status });
}
