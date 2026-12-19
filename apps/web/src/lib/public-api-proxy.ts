const apiBase = process.env.API_URL ?? process.env.NEXT_PUBLIC_API_URL ?? "http://127.0.0.1:8000/api";

const corsHeaders = {
  "Access-Control-Allow-Headers": "Accept, Content-Type",
  "Access-Control-Allow-Methods": "GET, OPTIONS",
  "Access-Control-Allow-Origin": "*",
  "X-Content-Type-Options": "nosniff",
};

export async function proxyPublicJson(path: string, cacheControl: string) {
  try {
    const upstream = await fetch(`${apiBase}${path}`, {
      headers: { Accept: "application/json" },
      cache: "no-store",
      signal: AbortSignal.timeout(8_000),
    });
    const contentType = upstream.headers.get("content-type") ?? "";

    if (!contentType.includes("application/json")) {
      throw new Error("The upstream API did not return JSON.");
    }

    return Response.json(await upstream.json(), {
      status: upstream.status,
      headers: { ...corsHeaders, "Cache-Control": cacheControl },
    });
  } catch {
    return Response.json(
      {
        data: null,
        error: {
          code: "CITY_API_UNAVAILABLE",
          message: "The Prestigious City information service is temporarily unavailable.",
        },
      },
      {
        status: 503,
        headers: { ...corsHeaders, "Cache-Control": "no-store" },
      },
    );
  }
}

export function publicOptionsResponse() {
  return new Response(null, { status: 204, headers: corsHeaders });
}
