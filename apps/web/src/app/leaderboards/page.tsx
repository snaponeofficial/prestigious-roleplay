"use client";

import { useQuery } from "@tanstack/react-query";
import { Clock3, Crown, LoaderCircle, Medal, ShieldCheck, Skull, Swords, Trophy, UserRound, type LucideIcon } from "lucide-react";
import Image from "next/image";
import Link from "next/link";
import { SiteFooter } from "@/components/site-footer";
import { SiteHeader } from "@/components/site-header";

type Entry = {
  rank: number;
  character_id: number;
  character_name: string;
  avatar_url: string | null;
  value: number;
  synchronized_at: string | null;
};
type Leaderboards = {
  data: { richest?: Entry[]; most_wanted?: Entry[]; most_active?: Entry[]; top_killers?: Entry[] };
  meta: { last_synchronized_at: string | null; privacy: string };
};

const categories: Array<{ key: keyof Leaderboards["data"]; title: string; description: string; icon: LucideIcon; accent: string; format: (value: number) => string }> = [
  { key: "richest", title: "Richest Citizens", description: "Cash and bank balance reported by the city server.", icon: Crown, accent: "text-amber-300", format: (value) => `₱${value.toLocaleString("en-PH")}` },
  { key: "most_wanted", title: "Most Wanted", description: "Public wanted points from the configured justice system.", icon: Skull, accent: "text-red-300", format: (value) => `${value.toLocaleString("en-PH")} pts` },
  { key: "most_active", title: "Most Active", description: "Verified character playtime accumulated in the city.", icon: Clock3, accent: "text-pink-300", format: (value) => `${Math.floor(value / 3600).toLocaleString("en-PH")}h` },
  { key: "top_killers", title: "Top Killers", description: "Verified player-versus-player eliminations recorded by the standalone combat tracker.", icon: Swords, accent: "text-fuchsia-300", format: (value) => `${value.toLocaleString("en-PH")} kills` },
];

async function loadLeaderboards(): Promise<Leaderboards> {
  const response = await fetch("/api/public/leaderboards", { cache: "no-store" });
  if (!response.ok) throw new Error("unavailable");
  return response.json();
}

export default function LeaderboardsPage() {
  const query = useQuery({ queryKey: ["leaderboards"], queryFn: loadLeaderboards, refetchInterval: 60000 });
  return <main>
    <SiteHeader />
    <section className="page-hero"><div className="shell">
      <p className="section-kicker">City rankings</p>
      <div className="mt-3 flex flex-wrap items-end justify-between gap-6"><div><h1 className="font-display text-5xl font-semibold tracking-tight sm:text-6xl">Leaderboards</h1><p className="mt-5 max-w-2xl text-lg leading-8 text-zinc-400">See the citizens making their mark across Prestigious City. Rankings use verified server data and include only public profiles.</p></div><div className="flex items-center gap-3 rounded-xl border border-white/10 bg-white/[.03] px-5 py-4 text-sm text-zinc-400"><Trophy className="text-amber-300" size={22} /><div><p className="font-semibold text-zinc-200">Server verified</p><p className="mt-1 text-xs text-zinc-600">Refreshes every minute</p></div></div></div>
    </div></section>
    <section className="section shell">
      {query.isPending ? <div className="grid min-h-96 place-items-center"><LoaderCircle className="animate-spin text-pink-400" size={28} /></div> : query.isError ? <div className="empty-panel"><p className="text-red-400">The city rankings are currently unavailable.</p></div> : <>
        <div className="grid gap-6 xl:grid-cols-2 2xl:grid-cols-4">{categories.filter((category) => query.data.data[category.key] !== undefined).map((category) => <LeaderboardCard key={category.key} title={category.title} description={category.description} icon={category.icon} accent={category.accent} format={category.format} entries={query.data.data[category.key] ?? []} />)}</div>
        <div className="mt-8 flex flex-col items-start justify-between gap-3 rounded-xl border border-white/10 bg-[#111019] p-5 text-sm text-zinc-500 sm:flex-row sm:items-center"><p className="flex items-center gap-2"><ShieldCheck size={17} className="text-pink-400" />{query.data.meta.privacy}</p><p>{query.data.meta.last_synchronized_at ? `Last server sync ${new Date(query.data.meta.last_synchronized_at).toLocaleString("en-PH", { timeZone: "Asia/Manila" })}` : "Waiting for the first leaderboard sync"}</p></div>
      </>}
    </section>
    <SiteFooter />
  </main>;
}

function LeaderboardCard({ title, description, icon: Icon, accent, format, entries }: { title: string; description: string; icon: LucideIcon; accent: string; format: (value: number) => string; entries: Entry[] }) {
  return <section className="overflow-hidden rounded-2xl border border-white/10 bg-[linear-gradient(145deg,#17131f,#0e0d14)] shadow-2xl shadow-black/20"><header className="border-b border-white/10 p-6"><div className="flex items-center gap-3"><span className={`grid h-11 w-11 place-items-center rounded-xl bg-white/5 ${accent}`}><Icon size={22} /></span><div><h2 className="font-display text-xl font-semibold">{title}</h2><p className="mt-1 text-sm leading-5 text-zinc-500">{description}</p></div></div></header>{entries.length ? <ol className="divide-y divide-white/[.07]">{entries.map((entry) => <li key={entry.character_id} className={`grid grid-cols-[2rem_3rem_1fr_auto] items-center gap-3 px-5 py-4 ${entry.rank <= 3 ? "bg-white/[.025]" : ""}`}><Rank rank={entry.rank} />{entry.avatar_url ? <Image src={entry.avatar_url} alt="" width={48} height={48} className="h-12 w-12 rounded-xl object-cover" unoptimized /> : <span className="grid h-12 w-12 place-items-center rounded-xl bg-pink-500/10 text-pink-400"><UserRound size={20} /></span>}<Link href={`/players/${entry.character_id}`} className="min-w-0"><p className="truncate font-semibold text-zinc-100 hover:text-pink-300">{entry.character_name || "Unnamed Citizen"}</p><p className="mt-1 text-xs text-zinc-600">View profile</p></Link><p className={`text-right font-display text-base font-semibold ${entry.rank === 1 ? accent : "text-zinc-300"}`}>{format(entry.value)}</p></li>)}</ol> : <div className="grid min-h-72 place-items-center p-8 text-center"><div><Medal className="mx-auto text-zinc-700" size={28} /><p className="mt-4 text-sm leading-6 text-zinc-500">No public citizens have qualifying data yet.</p></div></div>}</section>;
}

function Rank({ rank }: { rank: number }) {
  const style = rank === 1 ? "bg-amber-400/15 text-amber-300" : rank === 2 ? "bg-zinc-300/10 text-zinc-300" : rank === 3 ? "bg-orange-500/10 text-orange-300" : "text-zinc-600";
  return <span className={`grid h-8 w-8 place-items-center rounded-full text-sm font-bold ${style}`}>{rank}</span>;
}
