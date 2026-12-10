"use client";

import { useQuery } from "@tanstack/react-query";
import { Award, CalendarDays, Clock3, LoaderCircle, ShieldCheck, Swords, UserRound } from "lucide-react";
import Image from "next/image";
import Link from "next/link";
import { useParams } from "next/navigation";
import { Suspense, type ReactNode } from "react";
import { SiteFooter } from "@/components/site-footer";
import { SiteHeader } from "@/components/site-header";

type Rank = { position: number; total: number } | null;
type PublicProfile = { id: number; character_name: string; avatar_url: string | null; playtime_seconds: number; kills: number | null; deaths: number | null; achievements: string[]; is_online: boolean; first_seen_at: string | null; last_active_at: string | null; profile_synced_at: string | null; ranks: { playtime: Rank; kills: Rank } };

async function loadProfile(id: string): Promise<PublicProfile> { const response = await fetch(`/api/public/players/${encodeURIComponent(id)}`, { cache: "no-store" }); if (!response.ok) throw new Error(response.status === 404 ? "not-found" : "unavailable"); return (await response.json()).data; }

export default function PublicPlayerProfilePage() {
  return <Suspense fallback={<main><SiteHeader /><div className="grid min-h-[80vh] place-items-center"><LoaderCircle className="animate-spin text-pink-400" /></div></main>}><PublicPlayerProfileContent /></Suspense>;
}

function PublicPlayerProfileContent() {
  const { id } = useParams<{ id: string }>();
  const query = useQuery({ queryKey: ["public-player", id], queryFn: () => loadProfile(id) });
  if (query.isPending) return <main><SiteHeader /><div className="grid min-h-[80vh] place-items-center"><LoaderCircle className="animate-spin text-pink-400" /></div></main>;
  if (query.isError) return <main><SiteHeader /><section className="grid min-h-[75vh] place-items-center p-6"><div className="text-center"><ShieldCheck className="mx-auto text-zinc-700" size={34} /><h1 className="mt-5 font-display text-3xl font-semibold">Profile unavailable</h1><p className="mt-3 text-zinc-500">This player profile is private or no longer exists.</p><Link href="/players" className="button button-primary mt-6">Return to players</Link></div></section><SiteFooter /></main>;
  const player = query.data;
  return <main><SiteHeader />
    <section className="relative overflow-hidden border-b border-white/10 pt-28"><div className="absolute inset-0 bg-[linear-gradient(90deg,rgba(9,9,14,.95),rgba(36,7,38,.65)),url('/prestigious-city-reborn.png')] bg-cover bg-center opacity-65" /><div className="shell relative flex min-h-72 items-end gap-5 pb-9 pt-16">{player.avatar_url ? <Image src={player.avatar_url} alt="" width={136} height={136} className="h-28 w-28 rounded-2xl border-4 border-[#111019] object-cover sm:h-36 sm:w-36" unoptimized /> : <span className="grid h-28 w-28 place-items-center rounded-2xl border-4 border-[#111019] bg-[#201827] text-pink-400 sm:h-36 sm:w-36"><UserRound size={44} /></span>}<div className="pb-2"><div className="flex items-center gap-2"><span className="rounded-full bg-pink-500/15 px-3 py-1 text-xs font-semibold uppercase tracking-wider text-pink-300">Public citizen</span><span className={`rounded-full px-3 py-1 text-xs ${player.is_online ? "bg-emerald-500/15 text-emerald-300" : "bg-black/30 text-zinc-400"}`}>{player.is_online ? "Online now" : "Offline"}</span></div><h1 className="mt-3 font-display text-4xl font-semibold sm:text-5xl">{player.character_name || "Unnamed Citizen"}</h1><p className="mt-2 text-sm text-zinc-300">Only information approved for public visibility is shown.</p></div></div></section>
    <section className="section shell"><div className="grid gap-5 md:grid-cols-2 xl:grid-cols-4"><Stat icon={Clock3} label="Play time" value={duration(player.playtime_seconds)} /><Stat icon={Swords} label="K/D ratio" value={ratio(player.kills, player.deaths)} /><Stat icon={Award} label="Achievements" value={player.achievements.length.toLocaleString("en-PH")} /><Stat icon={CalendarDays} label="Citizen since" value={date(player.first_seen_at)} /></div>
      <div className="mt-7 grid gap-7 lg:grid-cols-[1fr_22rem]"><section className="rounded-2xl border border-white/10 bg-[#13111b] p-6"><div className="flex items-center gap-3"><span className="grid h-11 w-11 place-items-center rounded-xl bg-pink-500/10 text-pink-300"><Award size={22} /></span><div><h2 className="font-display text-xl font-semibold">Achievements</h2><p className="mt-1 text-sm text-zinc-500">Public milestones earned in the city.</p></div></div>{player.achievements.length ? <div className="mt-6 grid gap-3 sm:grid-cols-2">{player.achievements.map((item, index) => <div key={`${item}-${index}`} className="flex items-center gap-3 rounded-xl border border-white/10 bg-white/[.025] p-4"><Award className="text-pink-300" size={19} /><span className="font-medium">{item}</span></div>)}</div> : <div className="mt-6 grid min-h-52 place-items-center rounded-xl border border-dashed border-white/10 text-center"><div><Award className="mx-auto text-zinc-700" /><p className="mt-3 text-sm text-zinc-500">No public achievements yet.</p></div></div>}</section>
        <aside className="space-y-5"><Info title="Public activity"><Row label="Status" value={player.is_online ? "Online now" : "Offline"} /><Row label="Last active" value={player.is_online ? "Online now" : dateTime(player.last_active_at)} /><Row label="Kills" value={number(player.kills)} /><Row label="Deaths" value={number(player.deaths)} /></Info><Info title="City ranks"><Row label="Playtime" value={rank(player.ranks.playtime)} /><Row label="Kills" value={rank(player.ranks.kills)} /></Info></aside>
      </div></section><SiteFooter /></main>;
}

function Stat({ icon: Icon, label, value }: { icon: typeof Clock3; label: string; value: string }) { return <div className="rounded-xl border border-white/10 bg-[#13111b] p-5"><Icon className="text-pink-400" size={20} /><p className="mt-4 text-xs uppercase tracking-wider text-zinc-600">{label}</p><p className="mt-2 font-display text-xl font-semibold">{value}</p></div>; }
function Info({ title, children }: { title: string; children: ReactNode }) { return <section className="overflow-hidden rounded-xl border border-white/10 bg-[#13111b]"><h2 className="border-b border-white/10 px-5 py-4 font-display text-lg font-semibold">{title}</h2><dl className="divide-y divide-white/[.06]">{children}</dl></section>; }
function Row({ label, value }: { label: string; value: string }) { return <div className="flex justify-between gap-4 px-5 py-3.5 text-sm"><dt className="text-zinc-600">{label}</dt><dd className="text-right text-zinc-300">{value}</dd></div>; }
function duration(seconds: number) { return `${Math.floor(seconds / 3600).toLocaleString("en-PH")}h ${Math.floor((seconds % 3600) / 60)}m`; }
function ratio(kills: number | null, deaths: number | null) { return kills === null || deaths === null ? "Not available" : (kills / Math.max(1, deaths)).toFixed(2); }
function number(value: number | null) { return value === null ? "Not available" : value.toLocaleString("en-PH"); }
function rank(value: Rank) { return value ? `#${value.position.toLocaleString("en-PH")} of ${value.total.toLocaleString("en-PH")}` : "Not ranked"; }
function date(value: string | null) { return value ? new Date(value).toLocaleDateString("en-PH", { timeZone: "Asia/Manila", year: "numeric", month: "short", day: "numeric" }) : "Not available"; }
function dateTime(value: string | null) { return value ? new Date(value).toLocaleString("en-PH", { timeZone: "Asia/Manila", dateStyle: "medium", timeStyle: "short" }) : "Not available"; }
