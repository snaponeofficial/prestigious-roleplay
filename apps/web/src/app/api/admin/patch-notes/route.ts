import { NextRequest, NextResponse } from "next/server";
const apiBase=process.env.API_URL??process.env.NEXT_PUBLIC_API_URL??"http://127.0.0.1:8000/api";
async function forward(request:NextRequest,method:"GET"|"POST"){const token=request.cookies.get("pcr_admin_token")?.value;if(!token)return NextResponse.json({message:"Unauthenticated."},{status:401});try{const response=await fetch(`${apiBase}/v1/admin/patch-notes`,{method,headers:{Accept:"application/json","Content-Type":"application/json",Authorization:`Bearer ${token}`},body:method==="POST"?JSON.stringify(await request.json()):undefined,cache:"no-store"});return NextResponse.json(response.status===204?null:await response.json(),{status:response.status})}catch{return NextResponse.json({message:"Patch notes API unavailable."},{status:503})}}
export function GET(request:NextRequest){return forward(request,"GET")}
export function POST(request:NextRequest){return forward(request,"POST")}
