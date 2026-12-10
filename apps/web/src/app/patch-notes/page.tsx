"use client";

import { useQuery } from "@tanstack/react-query";
import { CheckCircle2, FileText, LoaderCircle } from "lucide-react";
import Image from "next/image";
import { useEffect } from "react";
import { SiteFooter } from "@/components/site-footer";
import { SiteHeader } from "@/components/site-header";

type Note={id:number;version:string;title:string;summary:string;content:string;cover_image_url:string|null;deployment_status:string;published_at:string};

export default function PatchNotesPage(){
  const query=useQuery({queryKey:["patch-notes"],queryFn:async()=>{const response=await fetch("/api/public/patch-notes",{cache:"no-store"});if(!response.ok)throw new Error("unavailable");return(await response.json()).data as Note[]}});
  useEffect(()=>{if(!query.data?.length||!window.location.hash)return;requestAnimationFrame(()=>document.getElementById(window.location.hash.slice(1))?.scrollIntoView())},[query.data]);
  return <main><SiteHeader/><section className="page-hero"><div className="shell"><p className="section-kicker">Development updates</p><h1 className="mt-3 font-display text-5xl font-semibold">Patch notes</h1><p className="mt-5 text-lg text-zinc-400">Confirmed changes, fixes, and additions arriving in the city.</p></div></section><section className="section shell">{query.isPending?<LoaderCircle className="mx-auto animate-spin text-pink-400"/>:query.data?.length?<div className="mx-auto grid max-w-5xl gap-6">{query.data.map(note=><article id={`patch-${note.id}`} key={note.id} className="scroll-mt-28 overflow-hidden rounded-2xl border border-white/10 bg-gradient-to-br from-[#17131f] to-[#100f16] shadow-xl shadow-black/10">{note.cover_image_url&&<div className="relative aspect-[21/7]"><Image src={note.cover_image_url} alt="" fill unoptimized className="object-cover"/></div>}<div className="p-6 sm:p-8"><div className="flex flex-wrap items-center gap-3"><span className="rounded-md border border-purple-400/20 bg-purple-400/10 px-3 py-1 font-mono text-sm font-semibold text-purple-300">v{note.version}</span><span className="flex items-center gap-1.5 text-xs font-semibold uppercase tracking-wider text-emerald-400"><CheckCircle2 size={13}/>{note.deployment_status.replaceAll("_"," ")}</span><time className="ml-auto text-xs text-zinc-600">{new Date(note.published_at).toLocaleDateString("en-PH",{dateStyle:"long"})}</time></div><h2 className="mt-5 font-display text-2xl font-semibold sm:text-3xl">{note.title}</h2><p className="mt-3 text-lg leading-7 text-zinc-300">{note.summary}</p><p className="mt-6 whitespace-pre-wrap border-t border-white/[.07] pt-6 text-sm leading-7 text-zinc-500">{note.content}</p></div></article>)}</div>:<div className="empty-panel"><FileText className="mx-auto text-zinc-700"/><p className="mt-4 text-zinc-500">No patch notes have been published.</p></div>}</section><SiteFooter/></main>
}
