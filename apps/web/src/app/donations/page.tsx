"use client";

import { useQuery } from "@tanstack/react-query";
import { Check, HeartHandshake, LoaderCircle, MessageCircle } from "lucide-react";
import Image from "next/image";
import { SiteFooter } from "@/components/site-footer";
import { SiteHeader } from "@/components/site-header";

type Package = { id:number; name:string; category:string; description:string; image_url:string|null; price_cents:number; currency:string; included_benefits:string[]|null; terms:string|null; slot_limit:number|null; slots_fulfilled:number };
type Response = { data:Package[]; meta:{donator_discord_invite_url:string|null} };

const categoryLabels:Record<string,string> = {
  prestigious_vip:"Prestigious VIP",
  custom_clothing_cosmetics:"Custom Clothing & Cosmetics",
  mechanic_business:"Mechanic Business",
  illegal_product_businesses:"Illegal Product Businesses",
  other_businesses:"Other Businesses",
  exclusive_mansion:"Exclusive Mansion",
  exclusive_vehicles:"Exclusive Vehicles",
};

const money = (item:Package) => new Intl.NumberFormat("en-PH",{style:"currency",currency:item.currency,maximumFractionDigits:0}).format(item.price_cents/100);

export default function DonationsPage() {
  const query = useQuery({ queryKey:["donation-packages"], queryFn:async()=>{ const response=await fetch("/api/public/donation-packages",{cache:"no-store"}); if(!response.ok) throw new Error("unavailable"); return response.json() as Promise<Response>; } });
  const invite = query.data?.meta.donator_discord_invite_url;
  const groups = Object.entries(Object.groupBy(query.data?.data??[],item=>item.category));

  return <main><SiteHeader/><section className="page-hero"><div className="shell"><p className="section-kicker">Support the city</p><h1 className="mt-3 font-display text-5xl font-semibold sm:text-6xl">Community support</h1><p className="mt-5 max-w-2xl text-lg leading-8 text-zinc-400">Choose a category, review the package details, then join our exclusive donator Discord to check availability and contact management.</p></div></section><section className="section shell">
    {query.isPending?<LoaderCircle className="mx-auto animate-spin text-pink-400"/>:groups.length?<><nav aria-label="Donation categories" className="mb-12 flex flex-wrap gap-2">{groups.map(([category,items])=><a key={category} href={`#${category}`} className="rounded-full border border-white/10 bg-white/[.03] px-4 py-2 text-sm text-zinc-300 transition hover:border-pink-400/50 hover:text-pink-300">{categoryLabels[category]??category.replaceAll("_"," ")} <span className="ml-1 text-zinc-600">{items?.length??0}</span></a>)}</nav><div className="space-y-16">{groups.map(([category,items])=><section id={category} key={category} className="scroll-mt-28"><div className="mb-6 flex items-end justify-between gap-4 border-b border-white/10 pb-4"><div><p className="section-kicker">Package category</p><h2 className="mt-2 font-display text-3xl font-semibold sm:text-4xl">{categoryLabels[category]??category.replaceAll("_"," ")}</h2></div><p className="text-sm text-zinc-600">{items?.length??0} packages</p></div><div className="grid gap-6 md:grid-cols-2 xl:grid-cols-3">{items?.map(item=><PackageCard key={item.id} item={item} invite={invite}/>)}</div></section>)}</div></>:<div className="empty-panel"><HeartHandshake className="mx-auto text-pink-400"/><h2 className="mt-4 font-display text-2xl font-semibold">Packages are being prepared</h2><p className="mt-2 text-zinc-500">No support packages are available right now.</p></div>}
  </section><SiteFooter/></main>;
}

function PackageCard({item,invite}:{item:Package;invite:string|null|undefined}) {
  const priceLabel = item.category==="prestigious_vip"?"per month":item.category.includes("business")||item.category==="exclusive_mansion"?"one-time acquisition":"one-time";
  return <article className="flex h-full flex-col overflow-hidden rounded-2xl border border-white/10 bg-[#13111b]">{item.image_url&&<div className="relative aspect-[16/9]"><Image src={item.image_url} alt="" fill unoptimized className="object-cover"/></div>}<div className="flex flex-1 flex-col p-6"><h3 className="font-display text-2xl font-semibold">{item.name}</h3><p className="mt-3 text-sm leading-6 text-zinc-500">{item.description}</p><p className="mt-6 font-display text-3xl font-semibold text-white">{money(item)} <span className="font-sans text-xs font-medium uppercase tracking-wider text-zinc-500">{priceLabel}</span></p>{item.included_benefits?.length?<ul className="mt-5 grid gap-2">{item.included_benefits.map(benefit=><li key={benefit} className="flex gap-2 text-sm leading-5 text-zinc-400"><Check size={16} className="mt-0.5 shrink-0 text-pink-400"/>{benefit}</li>)}</ul>:null}{item.slot_limit&&<p className="mt-5 text-xs font-semibold uppercase tracking-wider text-amber-300">{Math.max(0,item.slot_limit-item.slots_fulfilled)} of {item.slot_limit} slots remaining</p>}<div className="mt-auto pt-6">{invite?<a href={invite} target="_blank" rel="noopener noreferrer" className="button button-primary w-full"><MessageCircle size={17}/>Inquire on Discord</a>:<p className="rounded-lg border border-amber-400/20 bg-amber-400/5 p-3 text-center text-sm text-amber-200">The donator Discord invite has not been configured.</p>}{item.terms&&<details className="mt-4 text-xs leading-5 text-zinc-600"><summary className="cursor-pointer text-zinc-400">Terms and conditions</summary><p className="mt-2">{item.terms}</p></details>}</div></div></article>;
}
