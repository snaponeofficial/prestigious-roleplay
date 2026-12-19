"use client";

import { BookOpenCheck, ChevronDown, FileText, Gamepad2, Home, Landmark, Menu, MessageCircle, Newspaper, Radio, Search, ShieldCheck, Trophy, UserRound, UsersRound, X } from "lucide-react";
import Image from "next/image";
import Link from "next/link";
import { usePathname } from "next/navigation";
import { Suspense, useEffect, useRef, useState, type KeyboardEvent, type ReactNode } from "react";
import { MobileCityStatus } from "@/components/mobile-city-status";
import { fivemConnectUrl } from "@/lib/site-links";
import { SiteNotifications } from "@/components/site-notifications";

const cityLinks = [
  { label: "Getting started", description: "Controls, commands and first steps", href: "/getting-started", icon: BookOpenCheck },
  { label: "Server status", description: "Live population and uptime", href: "/server/status", icon: Radio },
  { label: "Player directory", description: "Meet public citizens", href: "/players", icon: UserRound },
  { label: "City rankings", description: "Verified leaderboards", href: "/leaderboards", icon: Trophy },
] as const;
const communityLinks = [
  { label: "Community hub", description: "Everything happening in PCR", href: "/community", icon: UsersRound },
  { label: "Events & applications", description: "Get involved in the city", href: "/community/events", icon: Landmark },
  { label: "City gallery", description: "Community photos, clips and stories", href: "/community/gallery", icon: Newspaper },
  { label: "Staff team", description: "Meet the people behind PCR", href: "/community/staff", icon: ShieldCheck },
] as const;
const updateLinks = [
  { label: "Announcements", description: "Official city bulletins", href: "/announcements", icon: Newspaper },
  { label: "Patch notes", description: "Features, improvements and fixes", href: "/patch-notes", icon: FileText },
] as const;
const discordUrl = process.env.NEXT_PUBLIC_DISCORD_INVITE_URL ?? "/community";

export function SiteHeader() {
  return <Suspense fallback={<div className="h-[74px] border-b border-white/[.08] bg-[#08080d] xl:h-[78px]"/>}><SiteHeaderContent/></Suspense>;
}

function SiteHeaderContent() {
  const pathname = usePathname();
  const [open, setOpen] = useState(false);
  return <header className="fixed inset-x-0 top-0 z-50 border-b border-white/[.08] bg-[#08080d]/90 shadow-[0_12px_40px_rgba(0,0,0,.22)] backdrop-blur-2xl">
    <div className="shell flex h-[74px] items-center gap-5 xl:h-[78px]">
      <Link href="/" className="flex shrink-0 items-center gap-3" aria-label="Prestigious City Reborn home">
        <span className="relative h-11 w-13 overflow-hidden rounded-xl border border-pink-400/20 shadow-[0_0_24px_rgba(236,72,153,.12)]"><Image src="/prestigious-city-reborn.png" alt="" fill className="object-cover" sizes="52px"/></span>
        <span className="hidden leading-tight sm:block"><b className="font-display text-sm uppercase tracking-[.14em]">Prestigious City</b><small className="mt-1 block text-[10px] font-bold uppercase tracking-[.38em] text-pink-400">Reborn</small></span>
      </Link>
      <nav className="ml-auto hidden items-center gap-1 xl:flex" aria-label="Main navigation">
        <NavLink href="/" active={pathname==="/"}><Home size={15}/>Home</NavLink>
        <Dropdown label="Discover" links={cityLinks} active={["/getting-started","/server","/players","/leaderboards"].some(path=>pathname.startsWith(path))}/>
        <Dropdown label="Community" links={communityLinks} active={pathname.startsWith("/community")}/>
        <NavLink href="/rules" active={pathname.startsWith("/rules")}>RP Rules</NavLink>
        <Dropdown label="Updates" links={updateLinks} active={pathname.startsWith("/announcements")||pathname.startsWith("/patch-notes")}/>
        <NavLink href="/donations" active={pathname.startsWith("/donations")}>Support</NavLink>
      </nav>
      <div className="ml-auto hidden items-center gap-2 xl:flex 2xl:ml-4">
        <a href={discordUrl} className="button button-quiet hidden 2xl:inline-flex"><MessageCircle size={17}/>Discord</a>
        <button type="button" onClick={()=>window.dispatchEvent(new Event("pcr:open-command-center"))} className="icon-button" aria-label="Search website" title="Search · ⌘K"><Search size={18}/></button>
        <a href={fivemConnectUrl} className="button button-primary button-small"><Gamepad2 size={17}/>Play now</a>
        <SiteNotifications/>
        <Link href="/account" className={`icon-button ${pathname.startsWith("/account")?"!border-pink-400/50 !bg-pink-500/10 !text-pink-300":""}`} aria-label="Player account"><UserRound size={18}/></Link>
      </div>
      <button onClick={()=>setOpen(!open)} className="icon-button ml-auto xl:hidden" aria-expanded={open} aria-controls="mobile-navigation" aria-label={open?"Close navigation":"Open navigation"}>{open?<X/>:<Menu/>}</button>
    </div>
    {open&&<div id="mobile-navigation" className="max-h-[calc(100vh-74px)] overflow-y-auto border-t border-white/[.08] bg-[#0b0a11]/98 px-4 py-5 shadow-2xl xl:hidden"><nav className="mx-auto grid max-w-3xl gap-5"><MobileCityStatus/>
      <MobileGroup title="Main"><MobileLink href="/" icon={<Home size={17}/>} close={()=>setOpen(false)}>Home</MobileLink><MobileLink href="/rules" icon={<ShieldCheck size={17}/>} close={()=>setOpen(false)}>RP Rules</MobileLink><MobileLink href="/donations" icon={<Landmark size={17}/>} close={()=>setOpen(false)}>Support the city</MobileLink></MobileGroup>
      <div className="grid gap-5 sm:grid-cols-2"><MobileGroup title="Discover">{cityLinks.map(item=><MobileLink key={item.href} href={item.href} icon={<item.icon size={17}/>} close={()=>setOpen(false)}>{item.label}</MobileLink>)}</MobileGroup><MobileGroup title="Community & updates">{[...communityLinks,...updateLinks].map(item=><MobileLink key={item.href} href={item.href} icon={<item.icon size={17}/>} close={()=>setOpen(false)}>{item.label}</MobileLink>)}</MobileGroup></div>
      <div className="grid grid-cols-2 gap-3 border-t border-white/10 pt-5"><a href={fivemConnectUrl} className="button button-primary"><Gamepad2 size={17}/>Play now</a><button type="button" onClick={()=>{setOpen(false);window.dispatchEvent(new Event("pcr:open-command-center"));}} className="button button-secondary"><Search size={17}/>Search</button><a href={discordUrl} className="button button-secondary"><MessageCircle size={17}/>Discord</a><Link onClick={()=>setOpen(false)} href="/account" className="button button-quiet"><UserRound size={17}/>My account</Link></div>
    </nav></div>}
  </header>;
}

function NavLink({href,active,children}:{href:string;active:boolean;children:ReactNode}){return <Link href={href} className={`site-nav-item ${active?"site-nav-item-active":""}`}>{children}</Link>}
function Dropdown({label,links,active}:{label:string;links:readonly {label:string;description:string;href:string;icon:typeof Radio}[];active:boolean}){
  const[open,setOpen]=useState(false);const root=useRef<HTMLDivElement>(null);const panel=useRef<HTMLDivElement>(null);
  useEffect(()=>{const outside=(event:PointerEvent)=>{if(!root.current?.contains(event.target as Node))setOpen(false)};const escape=(event:globalThis.KeyboardEvent)=>{if(event.key==="Escape")setOpen(false)};document.addEventListener("pointerdown",outside);document.addEventListener("keydown",escape);return()=>{document.removeEventListener("pointerdown",outside);document.removeEventListener("keydown",escape)}},[]);
  function keys(event:KeyboardEvent<HTMLButtonElement>){if(event.key==="ArrowDown"){event.preventDefault();setOpen(true);window.setTimeout(()=>panel.current?.querySelector<HTMLAnchorElement>("a")?.focus(),0)}}
  return <div ref={root} className="relative" onMouseEnter={()=>setOpen(true)} onMouseLeave={()=>setOpen(false)} onBlur={event=>{if(!event.currentTarget.contains(event.relatedTarget))setOpen(false)}}><button type="button" onClick={()=>setOpen(value=>!value)} onKeyDown={keys} className={`site-nav-item ${active?"site-nav-item-active":""} ${open?"!bg-white/[.045] !text-white":""}`} aria-haspopup="menu" aria-expanded={open}>{label}<ChevronDown size={14} className={`transition duration-200 ${open?"rotate-180 text-pink-300":""}`}/></button><div ref={panel} className={`absolute left-1/2 top-full z-50 w-[360px] -translate-x-1/2 pt-3 transition duration-200 ${open?"visible translate-y-0 opacity-100":"invisible translate-y-2 opacity-0"}`}><div className="overflow-hidden rounded-2xl border border-white/10 bg-[#111019]/98 p-2 shadow-[0_28px_90px_rgba(0,0,0,.72)] ring-1 ring-pink-400/[.06] backdrop-blur-2xl" role="menu" aria-label={`${label} navigation`}><div className="px-3 pb-2 pt-1 text-[9px] font-bold uppercase tracking-[.22em] text-zinc-700">Explore {label}</div>{links.map(item=><Link onClick={()=>setOpen(false)} role="menuitem" key={item.href} href={item.href} className="group/item flex gap-3 rounded-xl border border-transparent p-3 outline-none transition hover:border-pink-400/10 hover:bg-pink-500/[.08] focus:border-pink-400/25 focus:bg-pink-500/[.08]"><span className="grid size-11 shrink-0 place-items-center rounded-xl border border-pink-400/15 bg-pink-500/[.08] text-pink-300 transition group-hover/item:scale-105 group-hover/item:border-pink-400/30"><item.icon size={18}/></span><span className="min-w-0 flex-1"><b className="block text-sm text-zinc-100">{item.label}</b><small className="mt-1 block text-xs leading-5 text-zinc-500">{item.description}</small></span><span className="self-center text-zinc-700 transition group-hover/item:translate-x-0.5 group-hover/item:text-pink-300">→</span></Link>)}</div></div></div>
}
function MobileGroup({title,children}:{title:string;children:ReactNode}){return <div><p className="mb-2 px-2 text-[10px] font-bold uppercase tracking-[.22em] text-zinc-700">{title}</p><div className="grid gap-1">{children}</div></div>}
function MobileLink({href,icon,close,children}:{href:string;icon:ReactNode;close:()=>void;children:ReactNode}){return <Link href={href} onClick={close} className="flex items-center gap-3 rounded-xl border border-transparent px-3 py-3 text-sm font-semibold text-zinc-300 transition hover:border-white/10 hover:bg-white/[.04] hover:text-pink-200"><span className="text-pink-400">{icon}</span>{children}</Link>}
