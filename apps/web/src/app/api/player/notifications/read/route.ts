import {NextRequest} from "next/server";import{forwardPlayer}from"@/lib/player-api";
export function POST(request:NextRequest){return forwardPlayer(request,"account/notifications/read","POST")}
