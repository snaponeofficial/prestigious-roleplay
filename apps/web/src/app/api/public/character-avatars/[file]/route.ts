import { NextResponse } from "next/server";

const apiBase = process.env.API_URL ?? process.env.NEXT_PUBLIC_API_URL ?? "http://127.0.0.1:8000/api";

export async function GET(_: Request, { params }: { params: Promise<{ file: string }> }) {
  const { file } = await params;
  if (!/^[a-f0-9]{32}\.(png|jpg)$/.test(file)) return NextResponse.json({ message: "Not found." }, { status: 404 });
  try {
    const response = await fetch(`${apiBase}/v1/character-avatars/${file}`, { cache: "no-store" });
    if (!response.ok) return NextResponse.json({ message: "Not found." }, { status: response.status });
    return new NextResponse(await response.arrayBuffer(), { status: 200, headers: { "Content-Type": response.headers.get("content-type") ?? "image/jpeg", "Cache-Control": response.headers.get("cache-control") ?? "public, max-age=86400" } });
  } catch {
    return NextResponse.json({ message: "Avatar unavailable." }, { status: 503 });
  }
}
