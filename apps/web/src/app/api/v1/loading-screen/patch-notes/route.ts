import { proxyPublicJson, publicOptionsResponse } from "@/lib/public-api-proxy";

export async function GET(request: Request) {
  const query = new URL(request.url).search;

  return proxyPublicJson(`/v1/loading-screen/patch-notes${query}`, "public, max-age=60, stale-while-revalidate=300");
}

export function OPTIONS() {
  return publicOptionsResponse();
}
