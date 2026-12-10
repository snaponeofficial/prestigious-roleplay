"use client";

import { useQuery } from "@tanstack/react-query";
import { Check, HeartHandshake, LoaderCircle, MessageCircle } from "lucide-react";
import Image from "next/image";
import { SiteFooter } from "@/components/site-footer";
import { SiteHeader } from "@/components/site-header";

type Package = { id:number; name:string; category:string; description:string; image_url:string|null; price_cents:number; currency:string; included_benefits:string[]|null; terms:string|null; slot_limit:number|null; slots_fulfilled:number };
type Response = { data:Package[]; meta:{donator_discord_invite_url:string|null} };

export default function DonationsPage() {
  const query = useQuery({ queryKey:["donation-packages"], queryFn:async()=>{ const response=await fetch("/api/public/donation-packages",{cache:"no-store"}); if(!response.ok) throw new Error("unavailable"); return response.json() as Promise<Response>; } });
  const invite = query.data?.meta.donator_discord_invite_url;
  return <main><SiteHeader/><section className="page-hero"><div className="shell"><p className="section-kicker">Support the city</p><h1 className="mt-3 font-display text-5xl font-semibold sm:text-6xl">Community support</h1><p className="mt-5 max-w-2xl text-lg leading-8 text-zinc-400">Browse the available support packages, then join our exclusive donator Discord server to contact management and complete your request.</p></div></section><section className="section shell">
    {query.isPending?<LoaderCircle className="mx-auto animate-spin text-pink-400"/>:query.data?.data.length?<div className="grid gap-6 md:grid-cols-2 xl:grid-cols-3">{query.data.data.map(item=><article key={item.id} className="overflow-hidden rounded-2xl border border-white/10 bg-[#13111b]">{item.image_url&&<div className="relative aspect-[16/9]"><Image src={item.image_url} alt="" fill unoptimized className="object-cover"/></div>}<div className="p-6"><p className="text-xs font-semibold uppercase tracking-widest text-pink-400">{item.category.replaceAll("_"," ")}</p><h2 className="mt-2 font-display text-2xl font-semibold">{item.name}</h2><p className="mt-3 min-h-12 text-sm leading-6 text-zinc-500">{item.description}</p><p className="mt-6 font-display text-3xl font-semibold">{new Intl.NumberFormat("en-PH",{style:"currency",currency:item.currency}).format(item.price_cents/100)}</p>{item.included_benefits?.length?<ul className="mt-5 grid gap-2">{item.included_benefits.map(benefit=><li key={benefit} className="flex gap-2 text-sm text-zinc-400"><Check size={16} className="mt-0.5 shrink-0 text-pink-400"/>{benefit}</li>)}</ul>:null}{item.slot_limit&&<p className="mt-5 text-xs text-zinc-600">{Math.max(0,item.slot_limit-item.slots_fulfilled)} slots remaining</p>}{invite?<a href={invite} target="_blank" rel="noopener noreferrer" className="button button-primary mt-6 w-full"><MessageCircle size={17}/>Join donator Discord</a>:<p className="mt-6 rounded-lg border border-amber-400/20 bg-amber-400/5 p-3 text-center text-sm text-amber-200">The donator Discord invite has not been configured.</p>}{item.terms&&<p className="mt-4 text-xs leading-5 text-zinc-600">{item.terms}</p>}</div></article>)}</div>:<div className="empty-panel"><HeartHandshake className="mx-auto text-pink-400"/><h2 className="mt-4 font-display text-2xl font-semibold">Packages are being prepared</h2><p className="mt-2 text-zinc-500">No support packages are available right now.</p></div>}
  </section><SiteFooter/></main>;
}
