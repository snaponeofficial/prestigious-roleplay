import { proxyPublicJson, publicOptionsResponse } from "@/lib/public-api-proxy";

export async function GET() {
  return proxyPublicJson("/v1/prestigious", "public, max-age=30, stale-while-revalidate=120");
}

export function OPTIONS() {
  return publicOptionsResponse();
}
