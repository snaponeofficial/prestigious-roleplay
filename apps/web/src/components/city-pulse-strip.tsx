"use client";

import { useQuery } from "@tanstack/react-query";
import { Activity, Clock3, Radio, RefreshCw, Server, Users } from "lucide-react";

type ServerStatus = {
  state?: string;
  players_online?: number;
  max_players?: number;
  peak_players_24h?: number;
  uptime_seconds?: number;
  last_heartbeat_at?: string | null;
};

async function loadCityPulse() {
  const [statusResponse, playersResponse] = await Promise.all([
    fetch("/api/public/server/status", { cache: "no-store" }),
    fetch("/api/public/players?page=1", { cache: "no-store" }),
  ]);
  const statusPayload = await statusResponse.json();
  const playersPayload = playersResponse.ok ? await playersResponse.json() : {};
  return { status: (statusPayload.data ?? {}) as ServerStatus, citizens: Number(playersPayload.total ?? playersPayload.meta?.total ?? 0) };
}

function duration(seconds?: number) {
  if (!seconds) return "—";
  const days = Math.floor(seconds / 86400);
  const hours = Math.floor((seconds % 86400) / 3600);
  return days ? `${days}d ${hours}h` : `${hours}h ${Math.floor((seconds % 3600) / 60)}m`;
}

export function CityPulseStrip() {
  const query = useQuery({ queryKey: ["home-city-pulse"], queryFn: loadCityPulse, refetchInterval: 60_000 });
  const status = query.data?.status;
  const online = status?.state === "online";
  const items = [
    { label: "Public citizens", value: query.data ? query.data.citizens.toLocaleString("en-PH") : "—", icon: Users },
    { label: "Online now", value: status ? `${status.players_online ?? 0} / ${status.max_players ?? "—"}` : "—", icon: Radio, live: online },
    { label: "24-hour peak", value: status?.peak_players_24h?.toLocaleString("en-PH") ?? "—", icon: Activity },
    { label: "Server capacity", value: status?.max_players?.toLocaleString("en-PH") ?? "—", icon: Server },
    { label: "Current uptime", value: duration(status?.uptime_seconds), icon: Clock3 },
    { label: "Data refresh", value: query.isFetching ? "Syncing" : "Every 60s", icon: RefreshCw },
  ];

  return <section className="border-b border-white/[.08] bg-[#0d0c13]">
    <div className="shell grid grid-cols-2 divide-x divide-y divide-white/[.08] py-px sm:grid-cols-3 lg:grid-cols-6 lg:divide-y-0">
      {items.map(({ label, value, icon: Icon, live }) => <div key={label} className={`group relative min-w-0 bg-[#0d0c13] px-4 py-5 transition hover:bg-white/[.025] sm:px-5 ${live?"bg-emerald-400/[.025]":""}`}>
        <div className="flex items-center gap-2 text-[10px] font-bold uppercase tracking-[.17em] text-zinc-400"><Icon size={13} className={live ? "text-emerald-400" : "text-pink-400"}/>{label}</div>
        <div className="mt-2 flex items-center gap-2"><p className="truncate font-display text-xl font-semibold text-zinc-100">{value}</p>{live && <span className="size-1.5 shrink-0 rounded-full bg-emerald-400 shadow-[0_0_10px_#34d399]"/>}</div>
      </div>)}
    </div>
  </section>;
}
