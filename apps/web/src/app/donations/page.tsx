"use client";

import { useQuery } from "@tanstack/react-query";
import {
  ArrowUpRight,
  BadgeCheck,
  CarFront,
  Check,
  ChevronDown,
  Crown,
  Gem,
  HeartHandshake,
  House,
  LoaderCircle,
  MessageCircle,
  PackageOpen,
  Search,
  ShieldCheck,
  Shirt,
  Skull,
  Sparkles,
  Store,
  Wrench,
} from "lucide-react";
import type { LucideIcon } from "lucide-react";
import Image from "next/image";
import { useState } from "react";
import { SiteFooter } from "@/components/site-footer";
import { SiteHeader } from "@/components/site-header";

type Package = {
  id: number;
  name: string;
  category: string;
  description: string;
  image_url: string | null;
  price_cents: number;
  currency: string;
  included_benefits: string[] | null;
  terms: string | null;
  slot_limit: number | null;
  slots_fulfilled: number;
};

type Response = { data: Package[]; meta: { donator_discord_invite_url: string | null } };
type CategoryMeta = { label: string; shortLabel: string; description: string; icon: LucideIcon };

const categories: Record<string, CategoryMeta> = {
  prestigious_vip: { label: "Prestigious VIP", shortLabel: "VIP", description: "Monthly tiers with city perks, bonus rewards, and exclusive Discord recognition.", icon: Crown },
  custom_clothing_cosmetics: { label: "Custom Clothing & Cosmetics", shortLabel: "Clothing", description: "Made-to-order hair, clothing, accessories, tattoos, and cosmetic assets.", icon: Shirt },
  mechanic_business: { label: "Mechanic Business", shortLabel: "Mechanic", description: "A complete mechanic operation with the core systems and resources needed to open.", icon: Wrench },
  illegal_product_businesses: { label: "Illegal Product Businesses", shortLabel: "Illegal Products", description: "Limited-slot product operations with configurable crafting and product mechanics.", icon: Skull },
  other_businesses: { label: "Other Businesses", shortLabel: "Businesses", description: "Ready-to-run tattoo and food business packages with essential city systems.", icon: Store },
  exclusive_mansion: { label: "Exclusive Mansion", shortLabel: "Mansion", description: "A private custom property package with personal storage, garage, and access.", icon: House },
  exclusive_vehicles: { label: "Exclusive Vehicles", shortLabel: "Vehicles", description: "Limited and animated vehicle packages with custom plates and cosmetic upgrades.", icon: CarFront },
};

const categoryOrder = Object.keys(categories);
const money = (item: Package) => new Intl.NumberFormat("en-PH", { style: "currency", currency: item.currency, maximumFractionDigits: 0 }).format(item.price_cents / 100);

export default function DonationsPage() {
  const [selected, setSelected] = useState("prestigious_vip");
  const [search, setSearch] = useState("");
  const query = useQuery({
    queryKey: ["donation-packages"],
    queryFn: async () => {
      const response = await fetch("/api/public/donation-packages", { cache: "no-store" });
      if (!response.ok) throw new Error("unavailable");
      return response.json() as Promise<Response>;
    },
  });

  const packages = query.data?.data ?? [];
  const grouped = packages.reduce<Record<string, Package[]>>((result, item) => {
    (result[item.category] ??= []).push(item);
    return result;
  }, {});
  const availableCategories = [...categoryOrder.filter((category) => grouped[category]?.length), ...Object.keys(grouped).filter((category) => !categoryOrder.includes(category))];
  const activeCategory = availableCategories.includes(selected) ? selected : availableCategories[0];
  const activeMeta = categoryMeta(activeCategory);
  const ActiveIcon = activeMeta.icon;
  const invite = query.data?.meta.donator_discord_invite_url;
  const activePackages = (activeCategory ? grouped[activeCategory] ?? [] : []).filter((item) => {
    const term = search.trim().toLowerCase();
    return !term || item.name.toLowerCase().includes(term) || item.description.toLowerCase().includes(term) || item.included_benefits?.some((benefit) => benefit.toLowerCase().includes(term));
  });

  return <main>
    <SiteHeader />
    <section className="relative isolate overflow-hidden border-b border-white/[.08] pb-12 pt-32 sm:pb-14 sm:pt-36">
      <div className="absolute inset-0 -z-20 bg-[#09090e]"/>
      <div className="absolute inset-0 -z-10 bg-[radial-gradient(circle_at_65%_20%,rgba(236,72,153,.16),transparent_26%),radial-gradient(circle_at_95%_80%,rgba(147,51,234,.13),transparent_30%)]"/>
      <div className="absolute inset-x-0 bottom-0 -z-10 h-px bg-gradient-to-r from-transparent via-pink-400/40 to-transparent"/>
      <div className="shell">
        <p className="section-kicker">Prestigious City support catalog</p>
        <div className="mt-6 grid items-end gap-10 lg:grid-cols-[.8fr_1.2fr]">
          <h1 className="font-display text-5xl font-semibold uppercase leading-[.9] tracking-[-.055em] sm:text-7xl lg:text-[5.5rem]">The prestigious<br/><span className="store-outline-text">store.</span></h1>
          <div className="lg:pb-2"><p className="max-w-2xl text-lg leading-8 text-zinc-300">Discover official city packages, exclusive assets, businesses, vehicles, and VIP experiences. Choose your collection and request directly through the Donator Discord.</p><div className="mt-6 flex flex-wrap gap-2"><span className="rounded-full border border-white/10 bg-white/[.04] px-3 py-2 text-xs font-bold uppercase tracking-[.14em] text-zinc-400">{query.isPending?"Loading":`${packages.length} packages`}</span><span className="rounded-full border border-pink-400/20 bg-pink-400/[.07] px-3 py-2 text-xs font-bold uppercase tracking-[.14em] text-pink-300">Discord assisted</span></div></div>
        </div>
        {!query.isPending&&availableCategories.length>0&&<div className="mt-12 flex gap-2 overflow-x-auto border-t border-white/[.08] pt-6">{availableCategories.map((category)=>{const meta=categoryMeta(category);const active=category===activeCategory;return <button type="button" key={category} onClick={()=>{setSelected(category);setSearch("");}} className={`min-w-max rounded-xl border px-5 py-3 text-sm font-bold transition ${active?"border-pink-300/60 bg-pink-500/15 text-pink-200 shadow-[0_0_30px_rgba(236,72,153,.09)]":"border-white/10 bg-[#111019] text-zinc-400 hover:border-white/20 hover:text-white"}`}>{meta.shortLabel}</button>})}</div>}
      </div>
    </section>

    <section className="shell py-12 sm:py-16">
      {query.isPending ? <div className="grid min-h-80 place-items-center"><LoaderCircle className="animate-spin text-pink-400"/></div> : query.isError ? <EmptyState title="Catalog unavailable" description="The support catalog could not be loaded. Please try again shortly."/> : !packages.length ? <EmptyState title="Packages are being prepared" description="No support packages are available right now."/> : <div>
        <div className="flex flex-col gap-5 border-b border-white/[.08] pb-7 sm:flex-row sm:items-end sm:justify-between">
          <div className="flex items-start gap-4"><span className="grid size-12 shrink-0 place-items-center rounded-xl border border-pink-400/20 bg-pink-400/10 text-pink-300"><ActiveIcon size={22}/></span><div><p className="section-kicker">Current collection</p><h2 className="mt-1 font-display text-3xl font-semibold">{activeMeta.label}</h2><p className="mt-2 max-w-2xl text-sm leading-6 text-zinc-400">{activeMeta.description}</p></div></div>
          <div className="flex flex-col gap-3 sm:items-end"><label className="relative block w-full sm:w-80"><Search className="absolute left-3.5 top-1/2 -translate-y-1/2 text-zinc-500" size={17}/><input value={search} onChange={(event) => setSearch(event.target.value)} className="h-12 w-full rounded-xl border border-white/10 bg-[#111019] pl-10 pr-4 text-sm text-white outline-none transition placeholder:text-zinc-600 focus:border-pink-400/50" placeholder="Search this collection…" aria-label="Search support packages"/></label>{invite&&<a href={invite} target="_blank" rel="noopener noreferrer" className="inline-flex items-center gap-2 text-xs font-bold text-pink-300">Donator Discord <ArrowUpRight size={14}/></a>}</div>
        </div>
        <div className="my-6 flex items-center justify-between"><p className="text-sm text-zinc-500"><span className="font-semibold text-zinc-200">{activePackages.length}</span> {activePackages.length===1?"package":"packages"} available</p><div className="flex items-center gap-2 text-xs text-zinc-500"><ShieldCheck size={15} className="text-emerald-400"/>Management verified</div></div>
        {activePackages.length ? <div className={`grid gap-6 ${activePackages.length === 1 ? "max-w-2xl" : "md:grid-cols-2 xl:grid-cols-3"}`}>{activePackages.map((item, index) => <PackageCard key={item.id} item={item} invite={invite} featured={/gold|premium/i.test(item.name) || (activePackages.length > 2 && index === 1)}/>)}</div> : <EmptyState title="No matching packages" description="Try a different search or choose another collection."/>}
      </div>}
    </section>

    <section className="border-y border-white/[.08] bg-[#0d0c13] py-14">
      <div className="shell"><div className="mb-8"><p className="section-kicker">Simple and transparent</p><h2 className="mt-3 font-display text-3xl font-semibold sm:text-4xl">How package requests work</h2></div><div className="grid gap-4 md:grid-cols-3"><ProcessStep number="01" icon={PackageOpen} title="Choose your package" copy="Review the benefits, terms, availability, and pricing published by management."/><ProcessStep number="02" icon={MessageCircle} title="Request through Discord" copy="Open the exclusive Donator Discord and tell the team which package you selected."/><ProcessStep number="03" icon={BadgeCheck} title="Get verified and fulfilled" copy="Management confirms the request and coordinates delivery directly with you."/></div></div>
    </section>
    <SiteFooter/>
  </main>;
}

function categoryMeta(category: string | undefined): CategoryMeta {
  return categories[category ?? ""] ?? { label: (category ?? "Support Packages").replaceAll("_", " "), shortLabel: (category ?? "Packages").replaceAll("_", " "), description: "Official city support packages.", icon: HeartHandshake };
}

function PackageCard({ item, invite, featured }: { item: Package; invite: string | null | undefined; featured: boolean }) {
  const benefits = item.included_benefits ?? [];
  const preview = benefits.slice(0, 4);
  const priceLabel = item.category === "prestigious_vip" ? "per month" : item.category.includes("business") || item.category === "exclusive_mansion" ? "acquisition" : "one-time";
  const slots = item.slot_limit ? Math.max(0, item.slot_limit - item.slots_fulfilled) : null;
  const MetaIcon = categoryMeta(item.category).icon;

  return <article className={`group relative flex h-full flex-col overflow-hidden rounded-2xl border bg-gradient-to-b from-[#18141f] to-[#100f16] transition duration-300 hover:-translate-y-1 hover:shadow-[0_24px_70px_rgba(0,0,0,.34)] ${featured ? "border-pink-400/35 shadow-[0_18px_55px_rgba(236,72,153,.08)]" : "border-white/10 hover:border-pink-400/30"}`}>
    {featured && <span className="absolute right-3 top-3 z-20 inline-flex items-center gap-1.5 rounded-full border border-pink-300/25 bg-[#160e19]/90 px-3 py-1.5 text-[10px] font-bold uppercase tracking-[.14em] text-pink-200 backdrop-blur"><Sparkles size={11}/>Featured</span>}
    <div className="relative aspect-[16/10] overflow-hidden border-b border-white/[.08]">
      {item.image_url ? <Image src={item.image_url} alt={item.name} fill unoptimized className="object-cover transition duration-700 group-hover:scale-[1.035]" sizes="(max-width:768px) 100vw, (max-width:1280px) 50vw, 33vw"/> : <PackageArtwork icon={MetaIcon} name={item.name}/>}
      <div className="absolute inset-0 bg-gradient-to-t from-[#131019] via-transparent to-black/5"/>
      <span className="absolute bottom-4 left-4 rounded-full border border-white/10 bg-black/45 px-3 py-1.5 text-[10px] font-bold uppercase tracking-[.14em] text-zinc-200 backdrop-blur-md">{categoryMeta(item.category).shortLabel}</span>
    </div>
    <div className="flex flex-1 flex-col p-5 sm:p-6">
      <div className="flex items-start justify-between gap-3"><div><h3 className="font-display text-2xl font-semibold leading-tight text-white">{item.name}</h3>{item.description && <p className="mt-2 line-clamp-2 text-sm leading-6 text-zinc-400">{item.description}</p>}</div>{slots !== null && <span className="shrink-0 rounded-full border border-amber-300/20 bg-amber-300/[.08] px-2.5 py-1 text-[10px] font-bold uppercase tracking-wider text-amber-200">{slots} left</span>}</div>
      <div className="mt-5 flex items-end gap-2 border-y border-white/[.07] py-4"><p className="font-display text-3xl font-semibold tracking-tight text-white">{money(item)}</p><span className="pb-1 text-[10px] font-bold uppercase tracking-wider text-zinc-500">{priceLabel}</span></div>
      {preview.length ? <ul className="mt-5 grid gap-3">{preview.map((benefit) => <li key={benefit} className="flex gap-2.5 text-sm leading-5 text-zinc-300"><span className="mt-0.5 grid size-5 shrink-0 place-items-center rounded-full bg-pink-400/10 text-pink-300"><Check size={12}/></span><span>{benefit}</span></li>)}</ul> : null}
      {(benefits.length > 4 || item.terms) && <details className="group/details mt-5 border-t border-white/[.07] pt-4 text-sm text-zinc-400"><summary className="flex cursor-pointer list-none items-center justify-between font-semibold text-zinc-200 marker:content-none">Full package details <ChevronDown className="transition group-open/details:rotate-180" size={16}/></summary>{benefits.length > 4 && <ul className="mt-4 grid gap-2.5">{benefits.slice(4).map((benefit) => <li key={benefit} className="flex gap-2.5 text-xs leading-5"><Check size={14} className="mt-0.5 shrink-0 text-pink-400"/>{benefit}</li>)}</ul>}{item.terms && <p className="mt-4 border-t border-white/[.07] pt-4 text-xs leading-5 text-zinc-500">{item.terms}</p>}</details>}
      <div className="mt-auto pt-6">{invite ? <a href={invite} target="_blank" rel="noopener noreferrer" className="button button-primary w-full"><MessageCircle size={17}/>Request package <ArrowUpRight size={15}/></a> : <p className="rounded-lg border border-amber-400/20 bg-amber-400/5 p-3 text-center text-sm text-amber-200">Discord invite not configured.</p>}</div>
    </div>
  </article>;
}

function PackageArtwork({ icon: Icon, name }: { icon: LucideIcon; name: string }) {
  return <div className="absolute inset-0 grid place-items-center bg-[radial-gradient(circle_at_50%_35%,rgba(236,72,153,.28),transparent_34%),linear-gradient(145deg,#2b122a,#100d17)]"><div className="absolute inset-0 opacity-20 [background-image:linear-gradient(rgba(255,255,255,.04)_1px,transparent_1px),linear-gradient(90deg,rgba(255,255,255,.04)_1px,transparent_1px)] [background-size:28px_28px]"/><div className="relative grid size-24 place-items-center rounded-3xl border border-pink-300/20 bg-black/20 text-pink-200 shadow-[0_0_60px_rgba(236,72,153,.18)]"><Icon size={42}/></div><p className="absolute bottom-4 right-4 max-w-[55%] truncate text-right text-[10px] font-bold uppercase tracking-[.18em] text-white/25">{name}</p></div>;
}

function ProcessStep({ number, icon: Icon, title, copy }: { number: string; icon: LucideIcon; title: string; copy: string }) {
  return <div className="relative overflow-hidden rounded-2xl border border-white/[.08] bg-[#13111b] p-6"><span className="absolute -bottom-4 right-3 font-display text-7xl font-bold text-white/[.025]">{number}</span><div className="flex items-center gap-3"><span className="grid size-11 place-items-center rounded-xl border border-pink-400/15 bg-pink-400/[.08] text-pink-300"><Icon size={20}/></span><span className="text-xs font-bold tracking-[.18em] text-pink-400">{number}</span></div><h3 className="mt-5 font-display text-xl font-semibold">{title}</h3><p className="mt-2 text-sm leading-6 text-zinc-400">{copy}</p></div>;
}

function EmptyState({ title, description }: { title: string; description: string }) {
  return <div className="empty-panel"><Gem className="mx-auto text-pink-400"/><h2 className="mt-4 font-display text-2xl font-semibold">{title}</h2><p className="mt-2 text-zinc-400">{description}</p></div>;
}
