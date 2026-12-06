"use client";

import { useQuery } from "@tanstack/react-query";
import { ArrowUpRight, Clock3, Gamepad2, LoaderCircle } from "lucide-react";
import Link from "next/link";

type Status = { state:string; players_online:number|null; max_players:number|null; peak_players_24h:number|null; uptime_seconds:number|null; next_restart_at:string|null; last_heartbeat_at:string|null; is_stale:boolean; message?:string };

async function getStatus():Promise<Status>{const response=await fetch("/api/public/server/status",{cache:"no-store"});const payload=await response.json();return payload.data}

export function LiveStatusPanel(){
  const query=useQuery({queryKey:["server-status"],queryFn:getStatus,refetchInterval:30_000});
  const status=query.data;
  const live=status&&!status.is_stale&&status.state==="online";
  return <div className="status-panel lg:justify-self-end"><div className="flex items-start justify-between"><div><p className="section-kicker">Live city status</p><h2 className="mt-2 font-display text-2xl font-semibold">City heartbeat</h2></div><span className={`status-badge ${live?"!border-green-500/30 !bg-green-500/10 !text-green-300":""}`}><span className={live?"!bg-green-500 !shadow-green-500":""}/>{query.isPending?"Checking":live?"Online":status?.state??"Unknown"}</span></div><div className="my-7 flex items-end justify-between border-y border-white/10 py-6"><div><p className="text-sm text-zinc-500">Players in city</p><p className="mt-1 font-display text-4xl font-semibold tabular-nums">{status?.players_online??"—"} <span className="text-lg text-zinc-600">/ {status?.max_players??"—"}</span></p></div><div className="text-right"><p className="text-sm text-zinc-500">Server state</p><p className={`mt-2 flex items-center gap-2 font-semibold ${live?"text-green-400":"text-amber-300"}`}>{query.isPending?<LoaderCircle className="animate-spin" size={16}/>:live?<Gamepad2 size={16}/>:<Clock3 size={16}/>} {live?"Accepting players":status?.is_stale?"Awaiting sync":status?.state??"Unavailable"}</p></div></div><div className="space-y-4 text-sm"><Info label="Peak · 24 hours" value={status?.peak_players_24h?.toString()??"Unavailable"}/><Info label="Server uptime" value={formatDuration(status?.uptime_seconds)}/><Info label="Next restart" value={formatDate(status?.next_restart_at)}/><Info label="Last synchronized" value={formatDate(status?.last_heartbeat_at)}/></div><Link href="/server/status" className="button button-primary mt-7 w-full">View server status <ArrowUpRight size={18}/></Link>{status?.message&&<p className="mt-4 text-center text-xs leading-5 text-zinc-600">{status.message}</p>}</div>
}

function Info({label,value}:{label:string;value:string}){return <div className="flex items-center justify-between gap-4"><span className="text-zinc-500">{label}</span><span className="text-right font-medium text-zinc-300">{value}</span></div>}
function formatDuration(seconds:number|null|undefined){if(seconds==null)return"Unavailable";const hours=Math.floor(seconds/3600);const minutes=Math.floor((seconds%3600)/60);return`${hours}h ${minutes}m`}
function formatDate(value:string|null|undefined){if(!value)return"Not scheduled";return new Date(value).toLocaleString("en-PH",{timeZone:"Asia/Manila",dateStyle:"medium",timeStyle:"short"})}
