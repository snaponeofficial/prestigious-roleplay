import { NextRequest } from "next/server";
import { forwardAdmin } from "@/lib/admin-api";

export function GET(request: NextRequest) { return forwardAdmin(request, "users", "GET"); }
export function POST(request: NextRequest) { return forwardAdmin(request, "users", "POST"); }
