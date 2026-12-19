import {NextRequest} from "next/server";
import {forwardAdmin} from "@/lib/admin-api";

type Context={params:Promise<{path:string[]}>};
async function run(request:NextRequest,context:Context,method:"POST"|"PUT"|"PATCH"|"DELETE"){const{path}=await context.params;return forwardAdmin(request,`discord/automations/${path.join("/")}`,method)}
export function POST(request:NextRequest,context:Context){return run(request,context,"POST")}
export function PUT(request:NextRequest,context:Context){return run(request,context,"PUT")}
export function PATCH(request:NextRequest,context:Context){return run(request,context,"PATCH")}
export function DELETE(request:NextRequest,context:Context){return run(request,context,"DELETE")}
