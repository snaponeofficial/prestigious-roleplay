"use client";

import { useMutation, useQuery, useQueryClient } from "@tanstack/react-query";
import { LifeBuoy, LoaderCircle, MessageCircle, Plus } from "lucide-react";
import Link from "next/link";
import { FormEvent, useState } from "react";
import { SiteFooter } from "@/components/site-footer";
import { SiteHeader } from "@/components/site-header";

type Ticket = { id: number; public_id: string; category: string; status: string; subject: string; description: string };

async function loadTickets(): Promise<{ data: Ticket[] }> {
  const response = await fetch("/api/player/support", { cache: "no-store" });
  if (!response.ok) throw new Error(response.status === 401 ? "unauthenticated" : "unavailable");
  return response.json();
}

export default function SupportPage() {
  const queryClient = useQueryClient();
  const query = useQuery({ queryKey: ["support-tickets"], queryFn: loadTickets, retry: false });
  const [error, setError] = useState("");
  const create = useMutation({
    mutationFn: async (payload: Record<string, FormDataEntryValue>) => {
      const response = await fetch("/api/player/support", { method: "POST", headers: { "Content-Type": "application/json" }, body: JSON.stringify(payload) });
      if (!response.ok) throw new Error("Ticket could not be created.");
      return response.json();
    },
    onSuccess: () => queryClient.invalidateQueries({ queryKey: ["support-tickets"] }),
  });
  function submit(event: FormEvent<HTMLFormElement>) {
    event.preventDefault(); setError(""); const form = event.currentTarget;
    create.mutate(Object.fromEntries(new FormData(form).entries()), { onSuccess: () => form.reset(), onError: (submissionError) => setError(submissionError.message) });
  }
  return <main><SiteHeader /><section className="page-hero"><div className="shell"><p className="section-kicker">Private assistance</p><h1 className="mt-3 font-display text-5xl font-semibold">Support center</h1><p className="mt-5 max-w-2xl text-lg leading-8 text-zinc-400">Create and track private requests with the authorized community support team.</p></div></section><section className="section shell">
    {query.isPending ? <div className="grid min-h-80 place-items-center"><LoaderCircle className="animate-spin text-pink-400" /></div>
      : query.error?.message === "unauthenticated" ? <div className="empty-panel"><MessageCircle className="mx-auto text-pink-400" /><h2 className="mt-4 font-display text-2xl font-semibold">Discord sign-in required</h2><p className="mt-3 text-zinc-500">Support conversations are private and attached to your verified account.</p><Link href="/account" className="button button-primary mt-6">Sign in to continue</Link></div>
      : query.isError ? <div className="empty-panel text-red-400">The support service is unavailable.</div>
      : <div className="grid gap-8 lg:grid-cols-[.8fr_1.2fr]"><form onSubmit={submit} className="h-fit rounded-xl border border-white/10 bg-[#13111b] p-6"><div className="flex items-center gap-3"><Plus className="text-pink-400" size={20} /><h2 className="font-display text-xl font-semibold">New ticket</h2></div><label className="mt-5 block text-sm text-zinc-400">Category<select name="category" className="admin-input" defaultValue="general"><option value="general">General support</option><option value="player_report">Player report</option><option value="bug_report">Bug report</option><option value="ban_appeal">Ban appeal</option><option value="donation">Donation concern</option><option value="account">Account concern</option></select></label><Field label="Subject" name="subject" /><label className="mt-4 block text-sm text-zinc-400">Description<textarea name="description" required minLength={20} rows={7} className="admin-input resize-y" /></label>{error && <p className="mt-4 text-sm text-red-400">{error}</p>}<button disabled={create.isPending} className="button button-primary mt-6 w-full">{create.isPending ? <LoaderCircle className="animate-spin" size={17} /> : <LifeBuoy size={17} />} Submit ticket</button></form><section><h2 className="font-display text-xl font-semibold">Your tickets</h2>{query.data?.data.length ? <div className="mt-5 space-y-3">{query.data.data.map((ticket) => <article key={ticket.id} className="rounded-xl border border-white/10 bg-[#13111b] p-5"><div className="flex flex-wrap items-start justify-between gap-3"><div><p className="text-xs uppercase tracking-wider text-pink-400">{ticket.category.replaceAll("_", " ")} · {ticket.public_id.slice(0, 8)}</p><h3 className="mt-2 font-display text-lg font-semibold">{ticket.subject}</h3></div><span className="rounded-full bg-white/5 px-3 py-1 text-xs capitalize text-zinc-400">{ticket.status.replaceAll("_", " ")}</span></div><p className="mt-3 line-clamp-2 text-sm leading-6 text-zinc-500">{ticket.description}</p><Link href={`/support/${ticket.id}`} className="mt-4 inline-flex text-sm font-semibold text-pink-400 transition hover:text-pink-300">View conversation →</Link></article>)}</div> : <div className="empty-panel mt-5"><p className="text-zinc-500">You have no support tickets.</p></div>}</section></div>}
  </section><SiteFooter /></main>;
}

function Field({ label, name }: { label: string; name: string }) {
  return <label className="mt-4 block text-sm text-zinc-400">{label}<input name={name} required className="admin-input" /></label>;
}
