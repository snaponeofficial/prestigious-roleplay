import {NextRequest,NextResponse} from "next/server";

const apiBase=process.env.API_URL??process.env.NEXT_PUBLIC_API_URL??"http://127.0.0.1:8000/api";

function adminUrl(request:NextRequest,path:string){const origin=process.env.NEXT_PUBLIC_SITE_URL??process.env.FRONTEND_URL;if(origin)return new URL(path,origin);const host=request.headers.get("x-forwarded-host");const protocol=request.headers.get("x-forwarded-proto")?.split(",")[0];return new URL(path,host?`${protocol??"https"}://${host}`:request.nextUrl.origin)}

export async function GET(request:NextRequest){
  const code=request.nextUrl.searchParams.get("code");const state=request.nextUrl.searchParams.get("state");const error=request.nextUrl.searchParams.get("error");
  if(error||!code||!state)return NextResponse.redirect(adminUrl(request,"/admin?discord=cancelled"));
  try{
    const response=await fetch(`${apiBase}/v1/auth/discord/callback`,{method:"POST",headers:{Accept:"application/json","Content-Type":"application/json"},body:JSON.stringify({code,state}),cache:"no-store"});
    const payload=await response.json();
    if(response.status===403)return NextResponse.redirect(adminUrl(request,"/admin?discord=unauthorized"));
    if(!response.ok||!payload.data?.token||payload.data.purpose!=="admin"||!payload.data.can_access_admin)throw new Error(payload.message??"Discord admin authentication failed.");
    const outgoing=NextResponse.redirect(adminUrl(request,"/admin?discord=connected"));
    outgoing.cookies.set("pcr_admin_token",payload.data.token,{httpOnly:true,sameSite:"strict",secure:process.env.NODE_ENV==="production",path:"/",maxAge:60*60*8});
    return outgoing;
  }catch(error){
    console.error("Discord admin OAuth callback failed:",error instanceof Error?error.message:"Unknown error");
    return NextResponse.redirect(adminUrl(request,"/admin?discord=failed"));
  }
}
