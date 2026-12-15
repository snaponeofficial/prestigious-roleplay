import {NextRequest} from "next/server";import{forwardPlayer}from"@/lib/player-api";
export async function PATCH(request:NextRequest,{params}:{params:Promise<{id:string}>}){const{id}=await params;return forwardPlayer(request,`account/characters/${id}/privacy`,"PATCH")}
