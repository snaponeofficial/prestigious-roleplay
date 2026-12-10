"use client";

import { useQuery } from "@tanstack/react-query";
import { Bell, LoaderCircle, Pin } from "lucide-react";
import Image from "next/image";
import { useEffect } from "react";
import { SiteFooter } from "@/components/site-footer";
import { SiteHeader } from "@/components/site-header";

type Item={id:number;title:string;category:string;excerpt:string|null;content:string;cover_image_url:string|null;is_pinned:boolean;published_at:string};

export default function AnnouncementsPage(){
  const query=useQuery({queryKey:["announcements"],queryFn:async()=>{const response=await fetch("/api/public/announcements",{cache:"no-store"});if(!response.ok)throw new Error("unavailable");return(await response.json()).data as Item[]}});
  useEffect(()=>{if(!query.data?.length||!window.location.hash)return;requestAnimationFrame(()=>document.getElementById(window.location.hash.slice(1))?.scrollIntoView())},[query.data]);
  return <main><SiteHeader/><section className="page-hero"><div className="shell"><p className="section-kicker">City bulletin</p><h1 className="mt-3 font-display text-5xl font-semibold">Announcements</h1><p className="mt-5 text-lg text-zinc-400">Official community news, events, recruitment, and maintenance updates.</p></div></section><section className="section shell">{query.isPending?<LoaderCircle className="mx-auto animate-spin text-pink-400"/>:query.data?.length?<div className="mx-auto grid max-w-5xl gap-6">{query.data.map(item=><article id={`announcement-${item.id}`} key={item.id} className="scroll-mt-28 overflow-hidden rounded-2xl border border-white/10 bg-gradient-to-br from-[#17131f] to-[#100f16] shadow-xl shadow-black/10">{item.cover_image_url&&<div className="relative aspect-[21/7]"><Image src={item.cover_image_url} alt="" fill unoptimized className="object-cover"/></div>}<div className="p-6 sm:p-8"><div className="flex flex-wrap items-center gap-3 text-xs font-semibold uppercase tracking-wider text-pink-400"><span>{item.category.replaceAll("_"," ")}</span>{item.is_pinned&&<span className="flex items-center gap-1 rounded-full bg-pink-500/10 px-2 py-1"><Pin size={11}/>Pinned</span>}<time className="ml-auto text-zinc-600">{new Date(item.published_at).toLocaleDateString("en-PH",{dateStyle:"long"})}</time></div><h2 className="mt-4 font-display text-2xl font-semibold sm:text-3xl">{item.title}</h2>{item.excerpt&&<p className="mt-3 text-lg leading-7 text-zinc-300">{item.excerpt}</p>}<p className="mt-6 whitespace-pre-wrap border-t border-white/[.07] pt-6 text-sm leading-7 text-zinc-500">{item.content}</p></div></article>)}</div>:<div className="empty-panel"><Bell className="mx-auto text-zinc-700"/><p className="mt-4 text-zinc-500">No announcements have been published.</p></div>}</section><SiteFooter/></main>
}
