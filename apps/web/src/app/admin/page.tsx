"use client";

import { useQuery, useQueryClient } from "@tanstack/react-query";
import { Activity, ArrowUpRight, Bell, BookOpen, CircleDollarSign, FileText, LayoutDashboard, LoaderCircle, LogOut, Radio, Settings, ShieldCheck, TicketCheck, UserCog, Users, UsersRound } from "lucide-react";
import Image from "next/image";
import Link from "next/link";
import { FormEvent, useState } from "react";

type DashboardData = { registered_players: number; online_players: number | null; open_tickets: number; published_announcements: number; draft_patch_notes: number; server_state: string; recent_activity: Array<{ id: number; action: string; created_at: string }> };

async function loadDashboard(): Promise<DashboardData> {
  const response = await fetch("/api/admin/dashboard", { cache: "no-store" });
  if (!response.ok) throw new Error(response.status === 401 ? "unauthenticated" : "unavailable");
  return (await response.json()).data;
}

export default function AdminPage() {
  const client = useQueryClient();
  const dashboard = useQuery({ queryKey: ["admin-dashboard"], queryFn: loadDashboard, retry: false });
  const [error, setError] = useState("");
  const [submitting, setSubmitting] = useState(false);

  async function login(event: FormEvent<HTMLFormElement>) {
    event.preventDefault(); setError(""); setSubmitting(true);
    const values = new FormData(event.currentTarget);
    const response = await fetch("/api/admin/session", { method: "POST", headers: { "Content-Type": "application/json" }, body: JSON.stringify({ email: values.get("email"), password: values.get("password"), device_name: "admin-dashboard" }) });
    if (!response.ok) { setError("The email or password is incorrect."); setSubmitting(false); return; }
    await client.invalidateQueries({ queryKey: ["admin-dashboard"] }); setSubmitting(false);
  }

  async function logout() { await fetch("/api/admin/session", { method: "DELETE" }); client.setQueryData(["admin-dashboard"], undefined); await client.invalidateQueries({ queryKey: ["admin-dashboard"] }); }

  if (dashboard.isPending) return <div className="grid min-h-screen place-items-center bg-[#09090e]"><LoaderCircle className="animate-spin text-pink-400"/></div>;
  if (dashboard.error?.message === "unauthenticated") return <AdminLogin onSubmit={login} submitting={submitting} error={error}/>;
  if (dashboard.isError || !dashboard.data) return <AdminLogin onSubmit={login} submitting={submitting} error="The API is unavailable. Start Laravel on port 8000 and try again."/>;

  const data = dashboard.data;
  const stats = [[Users,"Registered players",data.registered_players],[Radio,"Players online",data.online_players ?? "—"],[TicketCheck,"Open tickets",data.open_tickets],[Bell,"Announcements",data.published_announcements],[FileText,"Draft patch notes",data.draft_patch_notes],[Activity,"Server state",data.server_state]] as const;

  return <main className="min-h-screen bg-[#0b0a10] text-zinc-100 lg:grid lg:grid-cols-[260px_1fr]">
    <aside className="border-b border-white/10 bg-[#0f0d15] p-5 lg:min-h-screen lg:border-b-0 lg:border-r"><div className="flex items-center gap-3"><span className="relative h-11 w-14 overflow-hidden rounded-md"><Image src="/prestigious-city-reborn.png" alt="" fill className="object-cover" sizes="56px"/></span><div><b className="font-display text-sm">PCR Admin</b><p className="text-xs text-zinc-600">Management console</p></div></div><nav className="mt-9 grid gap-1"><AdminLink icon={LayoutDashboard} label="Overview" href="/admin" active/><p className="mb-2 mt-6 px-3 text-[11px] font-semibold uppercase tracking-[.16em] text-zinc-700">Community</p><AdminLink icon={UsersRound} label="Community systems" href="/admin/community"/><AdminLink icon={ShieldCheck} label="Staff profiles" href="/admin/staff"/><AdminLink icon={UserCog} label="Staff accounts" href="/admin/users"/><p className="mb-2 mt-6 px-3 text-[11px] font-semibold uppercase tracking-[.16em] text-zinc-700">Content</p><AdminLink icon={Bell} label="Announcements" href="/admin/announcements"/><AdminLink icon={FileText} label="Patch notes" href="/admin/patch-notes"/><AdminLink icon={BookOpen} label="RP rules" href="/admin/rules"/><p className="mb-2 mt-6 px-3 text-[11px] font-semibold uppercase tracking-[.16em] text-zinc-700">Operations</p><AdminLink icon={CircleDollarSign} label="Finance" href="/admin/finance"/><AdminLink icon={Settings} label="Settings" href="/admin/settings"/></nav></aside>
    <div><header className="flex items-center justify-between border-b border-white/10 px-6 py-5 sm:px-10"><div><p className="text-sm text-zinc-500">Administration</p><h1 className="font-display text-xl font-semibold">Dashboard overview</h1></div><button onClick={logout} className="button button-secondary"><LogOut size={16}/> Sign out</button></header><section className="p-6 sm:p-10"><div className="grid gap-4 md:grid-cols-2 xl:grid-cols-3">{stats.map(([Icon,label,value])=><div key={label} className="group rounded-xl border border-white/10 bg-[#13111b] p-6 transition hover:border-pink-400/20"><div className="flex items-center justify-between"><p className="text-sm text-zinc-500">{label}</p><Icon size={18} className="text-pink-400"/></div><p className="mt-5 font-display text-3xl font-semibold capitalize tabular-nums">{value}</p><div className="mt-5 h-1 overflow-hidden rounded-full bg-white/[.05]"><div className="h-full rounded-full bg-gradient-to-r from-pink-500 to-fuchsia-500 transition-all group-hover:w-full" style={{width:typeof value==="number"?`${Math.max(8,Math.min(100,value))}%`:"35%"}}/></div></div>)}</div><div className="mt-8 grid gap-6 xl:grid-cols-[1fr_340px]"><div className="rounded-xl border border-white/10 bg-[#13111b] p-6"><h2 className="font-display text-lg font-semibold">Recent administrative activity</h2><p className="mt-1 text-sm text-zinc-600">Latest audited changes across management tools.</p>{data.recent_activity.length ? <div className="mt-5 divide-y divide-white/10">{data.recent_activity.map(item=><div key={item.id} className="flex justify-between gap-4 py-4 text-sm"><span className="capitalize">{item.action.replaceAll("."," ")}</span><span className="shrink-0 text-xs text-zinc-600">{new Date(item.created_at).toLocaleString("en-PH")}</span></div>)}</div>:<p className="mt-4 text-sm text-zinc-600">No administrative actions have been recorded yet.</p>}</div><div className="rounded-xl border border-white/10 bg-[linear-gradient(145deg,#19131f,#100e15)] p-6"><p className="text-xs font-bold uppercase tracking-[.18em] text-pink-300">Quick publish</p><h2 className="mt-2 font-display text-xl font-semibold">Keep the city informed.</h2><p className="mt-2 text-sm leading-6 text-zinc-500">Create content, review community systems, or update the support catalog.</p><div className="mt-5 grid gap-2"><QuickLink href="/admin/announcements" label="New announcement"/><QuickLink href="/admin/patch-notes" label="Publish patch notes"/><QuickLink href="/admin/community" label="Manage events"/><QuickLink href="/admin/finance" label="Edit support packages"/></div></div></div></section></div>
  </main>;
}

function AdminLogin({onSubmit,submitting,error}:{onSubmit:(event:FormEvent<HTMLFormElement>)=>void;submitting:boolean;error:string}){return <main className="grid min-h-screen place-items-center bg-[radial-gradient(circle_at_50%_0%,#2a102a,#09090e_45%)] p-5"><form onSubmit={onSubmit} className="w-full max-w-md rounded-2xl border border-white/10 bg-[#13111b]/95 p-8 shadow-2xl"><div className="relative mx-auto h-24 w-36 overflow-hidden rounded-lg"><Image src="/prestigious-city-reborn.png" alt="Prestigious City Reborn" fill className="object-cover" sizes="144px"/></div><h1 className="mt-7 text-center font-display text-2xl font-semibold">Administration</h1><p className="mt-2 text-center text-sm text-zinc-500">Authorized staff access only</p><label className="mt-8 block text-sm text-zinc-400">Email<input name="email" type="email" required autoComplete="username" className="mt-2 w-full rounded-lg border border-white/10 bg-[#0b0a10] px-4 py-3 text-white outline-none focus:border-pink-500"/></label><label className="mt-4 block text-sm text-zinc-400">Password<input name="password" type="password" required autoComplete="current-password" className="mt-2 w-full rounded-lg border border-white/10 bg-[#0b0a10] px-4 py-3 text-white outline-none focus:border-pink-500"/></label>{error&&<p className="mt-4 text-sm text-red-400">{error}</p>}<button disabled={submitting} className="button button-primary mt-6 w-full">{submitting?<LoaderCircle className="animate-spin" size={18}/>:<ShieldCheck size={18}/>} Sign in securely</button></form></main>}
function AdminLink({icon:Icon,label,active=false,href}:{icon:typeof LayoutDashboard;label:string;active?:boolean;href?:string}){const className=`flex items-center gap-3 rounded-lg px-3 py-2.5 text-sm ${active?"bg-pink-500/10 text-pink-300":href?"text-zinc-500 hover:bg-white/5 hover:text-zinc-300":"text-zinc-600"}`;return href?<Link className={className} href={href}><Icon size={17}/>{label}</Link>:<span className={className}><Icon size={17}/>{label}</span>}
function QuickLink({href,label}:{href:string;label:string}){return <Link href={href} className="flex items-center justify-between rounded-lg border border-white/[.07] bg-white/[.025] px-4 py-3 text-sm font-semibold text-zinc-300 transition hover:border-pink-400/25 hover:text-pink-200">{label}<ArrowUpRight size={15}/></Link>}
