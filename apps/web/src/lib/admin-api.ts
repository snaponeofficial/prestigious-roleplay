import { NextRequest, NextResponse } from "next/server";

const apiBase = process.env.API_URL ?? process.env.NEXT_PUBLIC_API_URL ?? "http://127.0.0.1:8000/api";

export async function forwardAdmin(request: NextRequest, path: string, method: "GET" | "POST" | "PUT" | "PATCH" | "DELETE") {
  const token = request.cookies.get("pcr_admin_token")?.value;
  if (!token) return NextResponse.json({ message: "Unauthenticated." }, { status: 401 });
  try {
    const response = await fetch(`${apiBase}/v1/admin/${path}`, {
      method,
      headers: { Accept: "application/json", "Content-Type": "application/json", Authorization: `Bearer ${token}` },
      body: method === "POST" || method === "PUT" || method === "PATCH" ? JSON.stringify(await request.json()) : undefined,
      cache: "no-store",
    });
    if (response.status === 204) return new NextResponse(null, { status: 204 });
    return NextResponse.json(await response.json(), { status: response.status });
  } catch {
    return NextResponse.json({ message: "The administration API is unavailable." }, { status: 503 });
  }
}
