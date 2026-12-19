"use client";

import { useQuery } from "@tanstack/react-query";
import { BookOpen, BookOpenCheck, Camera, Gamepad2, HeartHandshake, Home, Newspaper, Radio, Search, ShieldCheck, Sparkles, Trophy, UserRound, UsersRound, X, type LucideIcon } from "lucide-react";
import Link from "next/link";
import { usePathname, useRouter } from "next/navigation";
import { useEffect, useMemo, useRef, useState } from "react";
import { fivemConnectUrl } from "@/lib/site-links";

type Status = { state?: string; players_online?: number; max_players?: number; is_stale?: boolean };
type Destination = { label: string; description: string; href: string; icon: LucideIcon; keywords: string };

const destinations: Destination[] = [
  { label: "Home", description: "Return to the city landing page", href: "/", icon: Home, keywords: "landing start" },
  { label: "Getting started", description: "New player controls, commands and onboarding", href: "/getting-started", icon: BookOpenCheck, keywords: "new player beginner controls commands keybind guide" },
  { label: "Server status", description: "Population, uptime and restart details", href: "/server/status", icon: Radio, keywords: "online players heartbeat" },
  { label: "Player directory", description: "Browse public citizen profiles", href: "/players", icon: UsersRound, keywords: "citizen character profile" },
  { label: "Leaderboards", description: "Wealth, wanted, playtime and combat ranks", href: "/leaderboards", icon: Trophy, keywords: "ranking kills wealth wanted" },
  { label: "RP rules", description: "Read the official city standards", href: "/rules", icon: BookOpen, keywords: "guidelines roleplay combat" },
  { label: "Announcements", description: "Official bulletins and city news", href: "/announcements", icon: Newspaper, keywords: "updates news bulletin" },
  { label: "Community", description: "Events, organizations and staff", href: "/community", icon: ShieldCheck, keywords: "events staff applications organizations" },
  { label: "City gallery", description: "Community photos, videos and stories", href: "/community/gallery", icon: Camera, keywords: "media screenshots clips photos" },
  { label: "Support the city", description: "Browse official donation packages", href: "/donations", icon: HeartHandshake, keywords: "store vip package donation" },
  { label: "My account", description: "Characters, notifications and privacy", href: "/account", icon: UserRound, keywords: "profile login discord privacy" },
];

async function loadStatus(): Promise<Status> {
  const response = await fetch("/api/public/server/status", { cache: "no-store" });
  if (!response.ok) return {};
  return (await response.json()).data ?? {};
}

export function openCommandCenter() {
  window.dispatchEvent(new Event("pcr:open-command-center"));
}

export function SiteCommandCenter() {
  const pathname = usePathname();
  const router = useRouter();
  const inputRef = useRef<HTMLInputElement>(null);
  const [open, setOpen] = useState(false);
  const [search, setSearch] = useState("");
  const status = useQuery({ queryKey: ["global-server-status"], queryFn: loadStatus, refetchInterval: 30_000 });
  const live = status.data?.state === "online" && !status.data?.is_stale;
  const results = useMemo(() => {
    const term = search.trim().toLowerCase();
    return term ? destinations.filter((item) => `${item.label} ${item.description} ${item.keywords}`.toLowerCase().includes(term)) : destinations;
  }, [search]);

  useEffect(() => {
    const show = () => { setSearch(""); setOpen(true); };
    const keyboard = (event: KeyboardEvent) => {
      if ((event.metaKey || event.ctrlKey) && event.key.toLowerCase() === "k") { event.preventDefault(); setOpen((value) => !value); }
      if (event.key === "/" && !isTyping(event.target)) { event.preventDefault(); setOpen(true); }
      if (event.key === "Escape") setOpen(false);
    };
    window.addEventListener("pcr:open-command-center", show);
    window.addEventListener("keydown", keyboard);
    return () => { window.removeEventListener("pcr:open-command-center", show); window.removeEventListener("keydown", keyboard); };
  }, []);

  useEffect(() => {
    if (!open) return;
    const previousOverflow = document.body.style.overflow;
    document.body.style.overflow = "hidden";
    window.setTimeout(() => inputRef.current?.focus(), 30);
    return () => { document.body.style.overflow = previousOverflow; };
  }, [open]);

  if (pathname.startsWith("/admin")) return null;

  function go(href: string) { setOpen(false); router.push(href); }

  return <>
    <nav className="fixed inset-x-3 bottom-3 z-50 grid h-16 grid-cols-4 rounded-2xl border border-white/10 bg-[#0b0a10]/95 p-1 shadow-[0_18px_55px_rgba(0,0,0,.65)] backdrop-blur-2xl md:hidden" aria-label="Mobile quick navigation">
      <MobileItem href="/" label="Home" icon={Home} active={pathname === "/"}/>
      <MobileItem href="/players" label="Players" icon={UsersRound} active={pathname.startsWith("/players")}/>
      <a href={fivemConnectUrl} className="relative flex flex-col items-center justify-center gap-1 rounded-xl bg-gradient-to-br from-pink-500 to-fuchsia-700 text-[10px] font-bold text-white shadow-lg"><Gamepad2 size={19}/><span>Play</span><i className={`absolute right-2 top-2 size-1.5 rounded-full ${live?"bg-emerald-300 shadow-[0_0_8px_#6ee7b7]":"bg-amber-300"}`}/></a>
      <MobileItem href="/account" label="Account" icon={UserRound} active={pathname.startsWith("/account")}/>
    </nav>

    {open && <div className="fixed inset-0 z-[100] bg-black/80 p-3 backdrop-blur-md sm:p-8" role="dialog" aria-modal="true" aria-label="Site navigation search" onMouseDown={(event) => { if (event.target === event.currentTarget) setOpen(false); }}>
      <div className="mx-auto mt-[8vh] w-full max-w-2xl overflow-hidden rounded-3xl border border-white/10 bg-[#111019] shadow-[0_40px_140px_rgba(0,0,0,.8)]">
        <div className="flex items-center gap-3 border-b border-white/10 p-4 sm:p-5"><Search className="shrink-0 text-pink-400" size={20}/><input ref={inputRef} value={search} onChange={(event) => setSearch(event.target.value)} onKeyDown={(event) => { if (event.key === "Enter" && results[0]) go(results[0].href); }} className="min-w-0 flex-1 bg-transparent text-base text-white outline-none placeholder:text-zinc-600" placeholder="Search the city…"/><kbd className="hidden rounded-md border border-white/10 bg-white/[.04] px-2 py-1 text-[10px] text-zinc-500 sm:block">ESC</kbd><button onClick={() => setOpen(false)} className="icon-button sm:hidden" aria-label="Close search"><X size={17}/></button></div>
        <div className="flex items-center justify-between border-b border-white/[.07] bg-black/15 px-5 py-3 text-xs text-zinc-500"><span className="flex items-center gap-2"><i className={`size-2 rounded-full ${live?"bg-emerald-400":"bg-amber-300"}`}/>{live?`${status.data?.players_online ?? 0} / ${status.data?.max_players ?? "—"} citizens online`:"City connection unavailable"}</span><a href={fivemConnectUrl} className="font-bold text-pink-300">Launch FiveM</a></div>
        <div className="max-h-[55vh] overflow-y-auto p-2">{results.length ? results.map(({ label, description, href, icon: Icon }) => <button key={href} onClick={() => go(href)} className="group flex w-full items-center gap-4 rounded-2xl p-3 text-left transition hover:bg-pink-500/[.08] sm:p-4"><span className="grid size-11 shrink-0 place-items-center rounded-xl border border-pink-400/15 bg-pink-500/[.07] text-pink-300"><Icon size={19}/></span><span className="min-w-0 flex-1"><b className="block text-sm text-zinc-100">{label}</b><small className="mt-1 block truncate text-xs text-zinc-500">{description}</small></span><span className="text-zinc-700 transition group-hover:text-pink-300">↗</span></button>) : <div className="grid min-h-48 place-items-center text-sm text-zinc-600">No city destination matches “{search}”.</div>}</div>
        <div className="flex items-center justify-between border-t border-white/[.07] px-5 py-3 text-[10px] uppercase tracking-[.14em] text-zinc-700"><button type="button" onClick={()=>window.dispatchEvent(new Event("pcr:toggle-effects"))} className="flex items-center gap-1.5 transition hover:text-pink-300"><Sparkles size={12}/>Toggle effects</button><span>Press Enter to open</span></div>
      </div>
    </div>}
  </>;
}

function MobileItem({ href, label, icon: Icon, active }: { href: string; label: string; icon: LucideIcon; active: boolean }) {
  return <Link href={href} className={`flex flex-col items-center justify-center gap-1 rounded-xl text-[10px] font-semibold ${active?"bg-pink-500/10 text-pink-300":"text-zinc-500"}`}><Icon size={18}/><span>{label}</span></Link>;
}

function isTyping(target: EventTarget | null) {
  return target instanceof HTMLInputElement || target instanceof HTMLTextAreaElement || target instanceof HTMLSelectElement || (target instanceof HTMLElement && target.isContentEditable);
}
