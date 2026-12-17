import {NextRequest,NextResponse} from "next/server";

const apiBase=process.env.API_URL??process.env.NEXT_PUBLIC_API_URL??"http://127.0.0.1:8000/api";

export const instant=false;

function adminUrl(request:NextRequest,path:string){const origin=process.env.NEXT_PUBLIC_SITE_URL??process.env.FRONTEND_URL;if(origin)return new URL(path,origin);const host=request.headers.get("x-forwarded-host");const protocol=request.headers.get("x-forwarded-proto")?.split(",")[0];return new URL(path,host?`${protocol??"https"}://${host}`:request.nextUrl.origin)}

export async function GET(request:NextRequest){
  try{
    const response=await fetch(`${apiBase}/v1/auth/discord/redirect?purpose=admin`,{headers:{Accept:"application/json"},cache:"no-store"});
    const payload=await response.json();
    if(!response.ok||!payload.data?.authorization_url)throw new Error("Discord admin OAuth is unavailable.");
    return NextResponse.redirect(payload.data.authorization_url);
  }catch(error){
    const message=error instanceof Error?error.message:"Unknown error";
    if(!message.includes("During prerendering"))console.error("Discord admin OAuth start failed:",message);
    return NextResponse.redirect(adminUrl(request,"/admin?discord=unavailable"));
  }
}
