import { NextRequest } from "next/server";
import { forwardAdmin } from "@/lib/admin-api";
type Context={params:Promise<{id:string}>};
export async function PUT(request:NextRequest,{params}:Context){const{id}=await params;return forwardAdmin(request,`rules/categories/${id}`,"PUT")}
export async function DELETE(request:NextRequest,{params}:Context){const{id}=await params;return forwardAdmin(request,`rules/categories/${id}`,"DELETE")}
