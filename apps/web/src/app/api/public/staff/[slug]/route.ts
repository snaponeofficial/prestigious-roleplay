import { NextResponse } from "next/server";
const apiBase=process.env.API_URL??process.env.NEXT_PUBLIC_API_URL??"http://127.0.0.1:8000/api";
export async function GET(_request:Request,{params}:{params:Promise<{slug:string}>}){const{slug}=await params;try{const response=await fetch(`${apiBase}/v1/staff/${encodeURIComponent(slug)}`,{headers:{Accept:"application/json"},cache:"no-store"});return NextResponse.json(await response.json(),{status:response.status})}catch{return NextResponse.json({message:"Staff profile unavailable."},{status:503})}}
