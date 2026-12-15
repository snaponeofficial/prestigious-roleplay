import {NextRequest} from "next/server";import{forwardPlayer}from"@/lib/player-api";
export async function POST(request:NextRequest,{params}:{params:Promise<{id:string}>}){const{id}=await params;return forwardPlayer(request,`community/surveys/${id}/vote`,"POST")}
