"use client";

import { useQuery, useQueryClient } from "@tanstack/react-query";
import { Award, BriefcaseBusiness, Building2, Car, Gamepad2, LoaderCircle, LogOut, MessageCircle, RefreshCw, Skull, Swords, UserRound, WalletCards } from "lucide-react";
import Image from "next/image";
import Link from "next/link";
import { useRouter } from "next/navigation";
import { useState, type ReactNode } from "react";
import { SiteFooter } from "@/components/site-footer";
import { SiteHeader } from "@/components/site-header";

type Rank = { position: number; total: number } | null;
type Character = {
  id: number; character_name: string; occupation: string | null; avatar_url: string | null; playtime_seconds: number;
  wealth: number | null; wanted_points: number | null; cash_balance: number | null; bank_balance: number | null;
  kills: number | null; deaths: number | null; properties: string[] | null; vehicles: string[] | null;
  achievements: string[] | null; is_public: boolean; is_online: boolean; first_seen_at: string | null;
  last_active_at: string | null; profile_synced_at: string | null;
  ranks: { playtime: Rank; kills: Rank; wealth: Rank };
};
type Account = { name: string; profile: { display_name: string | null; avatar_url: string | null } | null; characters: Character[]; ticket_counts: { open: number; total: number } };
type Tab = "achievements" | "properties" | "vehicles";

async function loadAccount(): Promise<Account> {
  const response = await fetch("/api/player/account", { cache: "no-store" });
  if (!response.ok) throw new Error(response.status === 401 ? "unauthenticated" : "unavailable");
  return (await response.json()).data;
}

export default function AccountPage() {
  const queryClient = useQueryClient();
  const router = useRouter();
  const account = useQuery({ queryKey: ["player-account"], queryFn: loadAccount, retry: false });
  const [selectedId, setSelectedId] = useState<number | null>(null);
  const [tab, setTab] = useState<Tab>("achievements");
  async function logout() { await fetch("/api/player/session", { method: "DELETE" }); queryClient.clear(); router.refresh(); }

  if (account.isPending) return <div className="grid min-h-screen place-items-center bg-[#09090e]"><LoaderCircle className="animate-spin text-pink-400" /></div>;
  if (account.error?.message === "unauthenticated") return <main><SiteHeader /><section className="grid min-h-[82vh] place-items-center bg-[radial-gradient(circle_at_50%_10%,#2a102a,#09090e_48%)] p-5 pt-28"><div className="w-full max-w-lg rounded-2xl border border-white/10 bg-[#13111b]/95 p-8 text-center"><MessageCircle className="mx-auto text-pink-400" size={34} /><h1 className="mt-5 font-display text-3xl font-semibold">Your player account</h1><p className="mt-4 leading-7 text-zinc-500">Sign in with Discord to automatically find your FiveM characters, support tickets, and private account information.</p><Link href="/api/auth/discord/start" prefetch={false} className="button button-primary mt-7 w-full"><MessageCircle size={18} /> Continue with Discord</Link><p className="mt-4 text-xs leading-5 text-zinc-700">Only your basic Discord identity and community membership are requested.</p></div></section><SiteFooter /></main>;
  if (account.isError || !account.data) return <main className="grid min-h-screen place-items-center bg-[#09090e] text-red-400">The account service is unavailable.</main>;

  const data = account.data;
  const character = data.characters.find((item) => item.id === selectedId) ?? data.characters[0];
  return <main><SiteHeader />
    <section className="relative overflow-hidden border-b border-white/10 pt-28"><div className="absolute inset-0 bg-[linear-gradient(90deg,rgba(9,9,14,.96),rgba(32,8,35,.68)),url('/prestigious-city-reborn.png')] bg-cover bg-center opacity-70" /><div className="shell relative flex min-h-64 flex-wrap items-end justify-between gap-7 pb-8 pt-14"><div className="flex items-end gap-5">{character?.avatar_url ? <Image src={character.avatar_url} alt="" width={128} height={128} className="h-28 w-28 rounded-2xl border-4 border-[#111019] object-cover shadow-2xl sm:h-32 sm:w-32" unoptimized /> : <span className="grid h-28 w-28 place-items-center rounded-2xl border-4 border-[#111019] bg-[#201827] text-pink-400 sm:h-32 sm:w-32"><UserRound size={42} /></span>}<div className="pb-2"><div className="flex flex-wrap items-center gap-2"><span className="rounded-full bg-pink-500/15 px-3 py-1 text-xs font-semibold uppercase tracking-wider text-pink-300">Private profile</span>{character && <span className={`rounded-full px-3 py-1 text-xs ${character.is_online ? "bg-emerald-500/15 text-emerald-300" : "bg-black/30 text-zinc-400"}`}>{character.is_online ? "Online now" : "Offline"}</span>}</div><h1 className="mt-3 font-display text-4xl font-semibold sm:text-5xl">{character?.character_name || data.profile?.display_name || data.name}</h1><p className="mt-2 text-zinc-300">Visible only to you and authorized staff.</p></div></div><button onClick={logout} className="button button-secondary"><LogOut size={17} /> Sign out</button></div></section>
    <section className="section shell">{data.characters.length > 1 && <div className="mb-6 flex flex-wrap gap-2">{data.characters.map((item) => <button key={item.id} onClick={() => setSelectedId(item.id)} className={`rounded-lg border px-4 py-2 text-sm ${character?.id === item.id ? "border-pink-400 bg-pink-500/10 text-pink-200" : "border-white/10 bg-white/[.03] text-zinc-400"}`}>{item.character_name || `Character ${item.id}`}</button>)}</div>}
      {!character ? <div className="empty-panel"><Gamepad2 className="mx-auto text-zinc-700" /><h2 className="mt-4 font-display text-xl font-semibold">No synchronized character</h2><p className="mt-2 text-zinc-500">Join the FiveM server with Discord running, select a character, then refresh this page.</p><button onClick={() => queryClient.invalidateQueries({ queryKey: ["player-account"] })} className="button button-primary mt-6"><RefreshCw size={17} /> Refresh characters</button></div> : <div className="grid gap-6 xl:grid-cols-[22rem_1fr]">
        <aside className="space-y-5"><Panel title="Character details"><Detail label="Occupation" value={character.occupation ?? "Not synchronized"} /><Detail label="First joined" value={formatDate(character.first_seen_at)} /><Detail label="Last active" value={character.is_online ? "Online now" : formatDate(character.last_active_at)} /><Detail label="Play time" value={duration(character.playtime_seconds)} /><Detail label="Public profile" value={character.is_public ? "Enabled" : "Private"} /></Panel><Panel title="Private finances"><Detail label="Cash" value={money(character.cash_balance)} /><Detail label="Bank" value={money(character.bank_balance)} /><Detail label="Total wealth" value={money(character.wealth)} /><Detail label="Wanted points" value={nullableNumber(character.wanted_points)} /></Panel><Panel title="Performance"><Detail label="Kills" value={nullableNumber(character.kills)} /><Detail label="Deaths" value={nullableNumber(character.deaths)} /><Detail label="K/D ratio" value={ratio(character.kills, character.deaths)} /><Detail label="Playtime rank" value={rank(character.ranks.playtime)} /><Detail label="Kills rank" value={rank(character.ranks.kills)} /></Panel></aside>
        <div className="space-y-6"><div className="grid gap-4 sm:grid-cols-2 xl:grid-cols-4"><Stat icon={BriefcaseBusiness} label="Occupation" value={character.occupation ?? "Unknown"} /><Stat icon={WalletCards} label="Total wealth" value={money(character.wealth)} /><Stat icon={Skull} label="Wanted" value={nullableNumber(character.wanted_points)} /><Stat icon={Swords} label="K/D ratio" value={ratio(character.kills, character.deaths)} /></div>
          <section className="overflow-hidden rounded-2xl border border-white/10 bg-[#13111b]"><div className="flex overflow-x-auto border-b border-white/10">{([["achievements", Award, "Achievements"], ["properties", Building2, "Properties"], ["vehicles", Car, "Vehicles"]] as const).map(([key, Icon, label]) => <button key={key} onClick={() => setTab(key)} className={`flex min-w-40 flex-1 items-center justify-center gap-2 px-5 py-4 text-sm font-semibold ${tab === key ? "border-b-2 border-pink-400 bg-pink-500/10 text-pink-300" : "text-zinc-500 hover:text-zinc-200"}`}><Icon size={17} />{label}</button>)}</div><ProfileList tab={tab} items={character[tab]} /></section>
          <section className="rounded-2xl border border-white/10 bg-[linear-gradient(135deg,#17131f,#0f0e15)] p-6"><div className="flex flex-wrap items-center justify-between gap-5"><div><h2 className="font-display text-xl font-semibold">Character synchronization</h2><p className="mt-2 text-sm text-zinc-500">Optional stats depend on the data keys configured in <span className="text-zinc-300">pr_websync</span>. Missing fields are never guessed.</p>{character.profile_synced_at && <p className="mt-2 text-xs text-zinc-600">Last profile sync: {formatDate(character.profile_synced_at)}</p>}</div><button onClick={() => queryClient.invalidateQueries({ queryKey: ["player-account"] })} className="button button-primary"><RefreshCw size={17} /> Refresh profile</button></div></section>
        </div></div>}
    </section><SiteFooter /></main>;
}

function Panel({ title, children }: { title: string; children: ReactNode }) { return <section className="overflow-hidden rounded-xl border border-white/10 bg-[#13111b]"><h2 className="border-b border-white/10 px-5 py-4 font-display text-lg font-semibold">{title}</h2><dl className="divide-y divide-white/[.06]">{children}</dl></section>; }
function Detail({ label, value }: { label: string; value: string }) { return <div className="flex items-center justify-between gap-4 px-5 py-3.5 text-sm"><dt className="text-zinc-600">{label}</dt><dd className="text-right text-zinc-300">{value}</dd></div>; }
function Stat({ icon: Icon, label, value }: { icon: typeof Gamepad2; label: string; value: string }) { return <div className="rounded-xl border border-white/10 bg-[#13111b] p-5"><Icon className="text-pink-400" size={19} /><p className="mt-4 text-xs uppercase tracking-wider text-zinc-600">{label}</p><p className="mt-2 truncate font-display text-xl font-semibold">{value}</p></div>; }
function ProfileList({ tab, items }: { tab: Tab; items: string[] | null }) { const Icon = tab === "achievements" ? Award : tab === "properties" ? Building2 : Car; return <div className="min-h-80 p-6">{items === null ? <Empty icon={Icon} text={`${capitalize(tab)} have not been synchronized by the game server yet.`} /> : items.length === 0 ? <Empty icon={Icon} text={`No ${tab} recorded for this character.`} /> : <div className="grid gap-3 sm:grid-cols-2 xl:grid-cols-3">{items.map((item, index) => <div key={`${item}-${index}`} className="flex items-center gap-3 rounded-xl border border-white/10 bg-white/[.025] p-4"><span className="grid h-10 w-10 shrink-0 place-items-center rounded-lg bg-pink-500/10 text-pink-300"><Icon size={19} /></span><p className="font-medium text-zinc-200">{item}</p></div>)}</div>}</div>; }
function Empty({ icon: Icon, text }: { icon: typeof Award; text: string }) { return <div className="grid min-h-64 place-items-center text-center"><div><Icon className="mx-auto text-zinc-700" size={30} /><p className="mt-4 max-w-sm text-sm leading-6 text-zinc-500">{text}</p></div></div>; }
function money(value: number | null) { return value === null ? "Not synchronized" : `₱${value.toLocaleString("en-PH")}`; }
function nullableNumber(value: number | null) { return value === null ? "Not synchronized" : value.toLocaleString("en-PH"); }
function duration(seconds: number) { const hours = Math.floor(seconds / 3600); const minutes = Math.floor((seconds % 3600) / 60); return `${hours.toLocaleString("en-PH")}h ${minutes}m`; }
function ratio(kills: number | null, deaths: number | null) { return kills === null || deaths === null ? "Not synchronized" : (kills / Math.max(1, deaths)).toFixed(2); }
function rank(value: Rank) { return value ? `${value.position.toLocaleString("en-PH")} / ${value.total.toLocaleString("en-PH")}` : "Not ranked"; }
function formatDate(value: string | null) { return value ? new Date(value).toLocaleString("en-PH", { timeZone: "Asia/Manila", dateStyle: "medium", timeStyle: "short" }) : "Not synchronized"; }
function capitalize(value: string) { return value.charAt(0).toUpperCase() + value.slice(1); }
