"use client";

import { useQuery } from "@tanstack/react-query";
import { CarFront, Check, ChevronDown, Crown, HeartHandshake, House, LoaderCircle, MessageCircle, Shirt, ShoppingBag, Skull, Store, Wrench } from "lucide-react";
import type { LucideIcon } from "lucide-react";
import Image from "next/image";
import { useState } from "react";
import { SiteFooter } from "@/components/site-footer";
import { SiteHeader } from "@/components/site-header";

type Package = { id:number; name:string; category:string; description:string; image_url:string|null; price_cents:number; currency:string; included_benefits:string[]|null; terms:string|null; slot_limit:number|null; slots_fulfilled:number };
type Response = { data:Package[]; meta:{donator_discord_invite_url:string|null} };
type CategoryMeta = { label:string; shortLabel:string; description:string; icon:LucideIcon };

const categories:Record<string,CategoryMeta> = {
  prestigious_vip:{label:"Prestigious VIP",shortLabel:"VIP",description:"Monthly tiers with city perks, bonus rewards, and exclusive Discord recognition.",icon:Crown},
  custom_clothing_cosmetics:{label:"Custom Clothing & Cosmetics",shortLabel:"Clothing",description:"Made-to-order hair, clothing, accessories, tattoos, and cosmetic assets.",icon:Shirt},
  mechanic_business:{label:"Mechanic Business",shortLabel:"Mechanic",description:"A complete mechanic operation with the core systems and resources needed to open.",icon:Wrench},
  illegal_product_businesses:{label:"Illegal Product Businesses",shortLabel:"Illegal Products",description:"Limited-slot product operations with configurable crafting and product mechanics.",icon:Skull},
  other_businesses:{label:"Other Businesses",shortLabel:"Businesses",description:"Ready-to-run tattoo and food business packages with essential city systems.",icon:Store},
  exclusive_mansion:{label:"Exclusive Mansion",shortLabel:"Mansion",description:"A private custom property package with personal storage, garage, and access.",icon:House},
  exclusive_vehicles:{label:"Exclusive Vehicles",shortLabel:"Vehicles",description:"Limited and animated vehicle packages with custom plates and cosmetic upgrades.",icon:CarFront},
};

const categoryOrder = Object.keys(categories);
const money = (item:Package) => new Intl.NumberFormat("en-PH",{style:"currency",currency:item.currency,maximumFractionDigits:0}).format(item.price_cents/100);

export default function DonationsPage() {
  const [selected,setSelected] = useState("prestigious_vip");
  const query = useQuery({ queryKey:["donation-packages"], queryFn:async()=>{ const response=await fetch("/api/public/donation-packages",{cache:"no-store"}); if(!response.ok) throw new Error("unavailable"); return response.json() as Promise<Response>; } });
  const packages = query.data?.data??[];
  const grouped = packages.reduce<Record<string,Package[]>>((result,item)=>{(result[item.category]??=[]).push(item);return result;},{});
  const availableCategories = [...categoryOrder.filter(category=>grouped[category]?.length),...Object.keys(grouped).filter(category=>!categoryOrder.includes(category))];
  const activeCategory = availableCategories.includes(selected)?selected:availableCategories[0];
  const activePackages = activeCategory?grouped[activeCategory]??[]:[];
  const activeMeta = categoryMeta(activeCategory);
  const ActiveIcon = activeMeta.icon;
  const invite = query.data?.meta.donator_discord_invite_url;

  return <main><SiteHeader/>
    <section className="page-hero"><div className="shell"><div className="max-w-3xl"><p className="section-kicker">Prestigious support catalog</p><h1 className="mt-3 font-display text-5xl font-semibold tracking-tight sm:text-6xl">Choose your package.</h1><p className="mt-5 max-w-2xl text-lg leading-8 text-zinc-400">Explore official city packages without handling payments on the website. Select what you need, review the details, and speak directly with management in our donator Discord.</p><div className="mt-7 flex flex-wrap gap-2 text-xs font-semibold uppercase tracking-wider text-zinc-400"><span className="rounded-full border border-white/10 bg-white/[.04] px-3 py-2">{query.isPending?"Loading catalog":`${packages.length} packages`}</span><span className="rounded-full border border-white/10 bg-white/[.04] px-3 py-2">{query.isPending?"Organized categories":`${availableCategories.length} categories`}</span><span className="rounded-full border border-pink-400/20 bg-pink-400/[.07] px-3 py-2 text-pink-300">Discord-assisted</span></div></div></div></section>
    <section className="section shell">
      {query.isPending?<div className="grid min-h-80 place-items-center"><LoaderCircle className="animate-spin text-pink-400"/></div>:query.isError?<EmptyState title="Catalog unavailable" description="The support catalog could not be loaded. Please try again shortly."/>:!packages.length?<EmptyState title="Packages are being prepared" description="No support packages are available right now."/>:<div className="grid items-start gap-8 lg:grid-cols-[260px_minmax(0,1fr)]">
        <aside className="lg:sticky lg:top-28"><div className="mb-3 flex items-center gap-2 px-1 text-xs font-semibold uppercase tracking-[.18em] text-zinc-600"><ShoppingBag size={14}/>Categories</div><div className="flex gap-2 overflow-x-auto pb-2 lg:grid lg:overflow-visible">{availableCategories.map(category=>{const meta=categoryMeta(category);const Icon=meta.icon;const active=category===activeCategory;return <button type="button" key={category} aria-pressed={active} onClick={()=>setSelected(category)} className={`flex min-w-max items-center gap-3 rounded-xl border px-4 py-3 text-left text-sm transition lg:w-full ${active?"border-pink-400/45 bg-gradient-to-r from-pink-500/15 to-purple-500/10 text-white shadow-[0_12px_35px_rgba(236,72,153,.08)]":"border-white/[.08] bg-white/[.025] text-zinc-400 hover:border-white/20 hover:text-white"}`}><span className={`grid size-9 place-items-center rounded-lg ${active?"bg-pink-400/15 text-pink-300":"bg-white/[.04] text-zinc-500"}`}><Icon size={17}/></span><span className="font-semibold">{meta.shortLabel}</span><span className="ml-auto text-xs text-zinc-600">{grouped[category]?.length??0}</span></button>})}</div>{invite&&<a href={invite} target="_blank" rel="noopener noreferrer" className="button button-secondary mt-4 hidden w-full lg:inline-flex"><MessageCircle size={17}/>Donator Discord</a>}</aside>
        <div className="min-w-0"><header className="mb-7 overflow-hidden rounded-2xl border border-white/10 bg-[radial-gradient(circle_at_90%_0%,rgba(236,72,153,.14),transparent_38%),linear-gradient(145deg,#17131f,#100f16)] p-6 sm:p-8"><div className="flex items-start gap-4"><span className="grid size-12 shrink-0 place-items-center rounded-xl border border-pink-400/20 bg-pink-400/10 text-pink-300"><ActiveIcon size={23}/></span><div><p className="text-xs font-semibold uppercase tracking-[.18em] text-pink-400">Selected category</p><h2 className="mt-2 font-display text-3xl font-semibold tracking-tight sm:text-4xl">{activeMeta.label}</h2><p className="mt-3 max-w-2xl text-sm leading-6 text-zinc-400 sm:text-base">{activeMeta.description}</p></div></div></header><div className={`grid gap-5 ${activePackages.length===1?"max-w-2xl":"md:grid-cols-2 xl:grid-cols-3"}`}>{activePackages.map(item=><PackageCard key={item.id} item={item} invite={invite}/>)}</div></div>
      </div>}
    </section><SiteFooter/></main>;
}

function categoryMeta(category:string|undefined):CategoryMeta {
  return categories[category??""]??{label:(category??"Support Packages").replaceAll("_"," "),shortLabel:(category??"Packages").replaceAll("_"," "),description:"Official city support packages.",icon:HeartHandshake};
}

function PackageCard({item,invite}:{item:Package;invite:string|null|undefined}) {
  const benefits=item.included_benefits??[];
  const preview=benefits.slice(0,3);
  const priceLabel=item.category==="prestigious_vip"?"per month":item.category.includes("business")||item.category==="exclusive_mansion"?"acquisition":"one-time";
  const slots=item.slot_limit?Math.max(0,item.slot_limit-item.slots_fulfilled):null;
  return <article className="group flex h-full flex-col overflow-hidden rounded-2xl border border-white/10 bg-gradient-to-b from-[#17141f] to-[#100f16] transition hover:-translate-y-0.5 hover:border-pink-400/30 hover:shadow-[0_20px_55px_rgba(0,0,0,.28)]">{item.image_url&&<div className="relative aspect-[16/9] overflow-hidden"><Image src={item.image_url} alt="" fill unoptimized className="object-cover transition duration-500 group-hover:scale-[1.02]"/></div>}<div className="flex flex-1 flex-col p-5 sm:p-6"><div className="flex items-start justify-between gap-3"><h3 className="font-display text-xl font-semibold leading-tight text-white">{item.name}</h3>{slots!==null&&<span className="shrink-0 rounded-full border border-amber-300/20 bg-amber-300/[.08] px-2.5 py-1 text-[10px] font-bold uppercase tracking-wider text-amber-200">{slots} left</span>}</div><div className="mt-5 flex items-end gap-2"><p className="font-display text-3xl font-semibold tracking-tight text-white">{money(item)}</p><span className="pb-1 text-[10px] font-semibold uppercase tracking-wider text-zinc-600">{priceLabel}</span></div>{preview.length?<ul className="mt-5 grid gap-2.5 border-t border-white/[.07] pt-5">{preview.map(benefit=><li key={benefit} className="flex gap-2.5 text-sm leading-5 text-zinc-400"><Check size={15} className="mt-0.5 shrink-0 text-pink-400"/><span>{benefit}</span></li>)}</ul>:null}{(benefits.length>3||item.terms)&&<details className="mt-4 border-t border-white/[.07] pt-4 text-sm text-zinc-400"><summary className="flex cursor-pointer list-none items-center justify-between font-semibold text-zinc-300 marker:content-none">Full package details <ChevronDown size={16}/></summary>{benefits.length>3&&<ul className="mt-4 grid gap-2.5">{benefits.slice(3).map(benefit=><li key={benefit} className="flex gap-2.5 text-xs leading-5"><Check size={14} className="mt-0.5 shrink-0 text-pink-400"/>{benefit}</li>)}</ul>}{item.terms&&<p className="mt-4 border-t border-white/[.07] pt-4 text-xs leading-5 text-zinc-600">{item.terms}</p>}</details>}<div className="mt-auto pt-6">{invite?<a href={invite} target="_blank" rel="noopener noreferrer" className="button button-primary w-full"><MessageCircle size={17}/>Request this package</a>:<p className="rounded-lg border border-amber-400/20 bg-amber-400/5 p-3 text-center text-sm text-amber-200">Discord invite not configured.</p>}</div></div></article>;
}

function EmptyState({title,description}:{title:string;description:string}) {
  return <div className="empty-panel"><HeartHandshake className="mx-auto text-pink-400"/><h2 className="mt-4 font-display text-2xl font-semibold">{title}</h2><p className="mt-2 text-zinc-500">{description}</p></div>;
}
