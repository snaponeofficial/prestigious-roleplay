import { NextRequest } from "next/server";
import { forwardAdmin } from "@/lib/admin-api";
export function POST(request: NextRequest) { return forwardAdmin(request, "rules/sync-gitbook", "POST"); }
