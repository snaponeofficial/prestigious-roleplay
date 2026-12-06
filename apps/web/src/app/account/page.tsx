"use client";

import { useQuery, useQueryClient } from "@tanstack/react-query";
import { Clock3, Gamepad2, LoaderCircle, LogOut, MessageCircle, RefreshCw, ShieldCheck, UserRound } from "lucide-react";
import Image from "next/image";
import Link from "next/link";
import { useRouter } from "next/navigation";
import { SiteFooter } from "@/components/site-footer";
import { SiteHeader } from "@/components/site-header";

type Character = { id: number; first_name: string | null; last_name: string | null; occupation: string | null; playtime_seconds: number; last_active_at: string | null };
type Account = { name: string; profile: { display_name: string | null; avatar_url: string | null } | null; characters: Character[]; ticket_counts: { open: number; total: number } };

async function loadAccount(): Promise<Account> {
  const response = await fetch("/api/player/account", { cache: "no-store" });
  if (!response.ok) throw new Error(response.status === 401 ? "unauthenticated" : "unavailable");
  return (await response.json()).data;
}

export default function AccountPage() {
  const queryClient = useQueryClient();
  const router = useRouter();
  const account = useQuery({ queryKey: ["player-account"], queryFn: loadAccount, retry: false });
  async function logout() {
    await fetch("/api/player/session", { method: "DELETE" });
    queryClient.clear();
    router.refresh();
  }
  if (account.isPending) return <div className="grid min-h-screen place-items-center bg-[#09090e]"><LoaderCircle className="animate-spin text-pink-400" /></div>;
  if (account.error?.message === "unauthenticated") return <main><SiteHeader /><section className="grid min-h-[82vh] place-items-center bg-[radial-gradient(circle_at_50%_10%,#2a102a,#09090e_48%)] p-5 pt-28"><div className="w-full max-w-lg rounded-2xl border border-white/10 bg-[#13111b]/95 p-8 text-center"><MessageCircle className="mx-auto text-pink-400" size={34} /><h1 className="mt-5 font-display text-3xl font-semibold">Your player account</h1><p className="mt-4 leading-7 text-zinc-500">Sign in with Discord to automatically find your FiveM characters, support tickets, and account notifications.</p><Link href="/api/auth/discord/start" prefetch={false} className="button button-primary mt-7 w-full"><MessageCircle size={18} /> Continue with Discord</Link><p className="mt-4 text-xs leading-5 text-zinc-700">Only your basic Discord identity and community membership are requested.</p></div></section><SiteFooter /></main>;
  if (account.isError || !account.data) return <main className="grid min-h-screen place-items-center bg-[#09090e] text-red-400">The account service is unavailable.</main>;
  const data = account.data;
  return <main><SiteHeader /><section className="page-hero"><div className="shell flex flex-wrap items-end justify-between gap-6"><div className="flex items-center gap-5">{data.profile?.avatar_url ? <Image src={data.profile.avatar_url} alt="" width={80} height={80} className="rounded-xl object-cover" unoptimized /> : <span className="grid h-20 w-20 place-items-center rounded-xl bg-pink-500/10 text-pink-400"><UserRound size={32} /></span>}<div><p className="section-kicker">Verified player account</p><h1 className="mt-2 font-display text-4xl font-semibold">{data.profile?.display_name ?? data.name}</h1></div></div><button onClick={logout} className="button button-secondary"><LogOut size={17} /> Sign out</button></div></section><section className="section shell"><div className="grid gap-5 md:grid-cols-3"><Stat icon={Gamepad2} label="Linked characters" value={data.characters.length} /><Stat icon={ShieldCheck} label="Discord status" value="Verified" /><Stat icon={MessageCircle} label="Open tickets" value={data.ticket_counts.open} /></div><div className="mt-8 grid gap-8 lg:grid-cols-[1.2fr_.8fr]"><section className="rounded-xl border border-white/10 bg-[#13111b] p-6"><h2 className="font-display text-xl font-semibold">Your characters</h2>{data.characters.length ? <div className="mt-5 divide-y divide-white/10">{data.characters.map((character) => <div key={character.id} className="flex items-center justify-between gap-4 py-5"><div><p className="font-semibold">{[character.first_name, character.last_name].filter(Boolean).join(" ") || "Unnamed character"}</p><p className="mt-1 text-sm text-zinc-600">{character.occupation ?? "No occupation"}</p></div><p className="flex items-center gap-2 text-sm text-zinc-500"><Clock3 size={15} />{Math.floor(character.playtime_seconds / 3600)}h</p></div>)}</div> : <div className="mt-5 rounded-lg border border-dashed border-white/10 p-6 text-center"><p className="text-sm leading-6 text-zinc-500">No synchronized character was found. Join the FiveM server once with Discord running, select your character, then refresh this page.</p></div>}</section><section className="rounded-xl border border-white/10 bg-[#13111b] p-6"><ShieldCheck className="text-pink-400" /><h2 className="mt-5 font-display text-xl font-semibold">Automatic account linking</h2><p className="mt-3 text-sm leading-6 text-zinc-500">Your Discord login is matched to the Discord identifier reported by the signed FiveM server. No link code or character identifier is required.</p><p className="mt-3 text-sm leading-6 text-zinc-500">Your profile picture comes from the stored game/R2 profile. Discord avatars are not used.</p><button onClick={() => queryClient.invalidateQueries({ queryKey: ["player-account"] })} className="button button-primary mt-6 w-full"><RefreshCw size={17} /> Refresh characters</button><Link href="/support" className="button button-secondary mt-3 w-full">Open support center</Link></section></div></section><SiteFooter /></main>;
}

function Stat({ icon: Icon, label, value }: { icon: typeof Gamepad2; label: string; value: string | number }) {
  return <div className="rounded-xl border border-white/10 bg-[#13111b] p-6"><Icon className="text-pink-400" size={20} /><p className="mt-5 text-sm text-zinc-500">{label}</p><p className="mt-2 font-display text-2xl font-semibold">{value}</p></div>;
}
