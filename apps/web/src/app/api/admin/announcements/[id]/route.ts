import { NextRequest, NextResponse } from "next/server";

const apiBase = process.env.API_URL ?? process.env.NEXT_PUBLIC_API_URL ?? "http://localhost:8000/api";

async function forward(request: NextRequest, { params }: { params: Promise<{ id: string }> }, method: "PATCH" | "DELETE") {
  const token = request.cookies.get("pcr_admin_token")?.value;
  if (!token) return NextResponse.json({ message: "Unauthenticated." }, { status: 401 });
  const { id } = await params;
  const response = await fetch(`${apiBase}/v1/admin/announcements/${id}`, { method, headers: { Accept: "application/json", "Content-Type": "application/json", Authorization: `Bearer ${token}` }, body: method === "PATCH" ? JSON.stringify(await request.json()) : undefined, cache: "no-store" });
  return response.status === 204 ? new NextResponse(null, { status: 204 }) : NextResponse.json(await response.json(), { status: response.status });
}
export function PATCH(request:NextRequest,context:{params:Promise<{id:string}>}){return forward(request,context,"PATCH")}
export function DELETE(request:NextRequest,context:{params:Promise<{id:string}>}){return forward(request,context,"DELETE")}
