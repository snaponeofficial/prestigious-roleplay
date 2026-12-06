"use client";

import { useMutation, useQuery, useQueryClient } from "@tanstack/react-query";
import { ArrowLeft, LoaderCircle, Send } from "lucide-react";
import Link from "next/link";
import { FormEvent, useState } from "react";
import { SiteFooter } from "@/components/site-footer";
import { SiteHeader } from "@/components/site-header";

type TicketMessage = { id: number; message: string; created_at: string; user: { name: string } | null };
type Ticket = { public_id: string; subject: string; category: string; status: string; messages: TicketMessage[] };

export function TicketClient({ id }: { id: string }) {
  const queryClient = useQueryClient();
  const [error, setError] = useState("");
  const query = useQuery({
    queryKey: ["support-ticket", id],
    queryFn: async (): Promise<Ticket> => {
      const response = await fetch(`/api/player/support/${id}`, { cache: "no-store" });
      if (!response.ok) throw new Error("unavailable");
      return (await response.json()).data;
    },
    retry: false,
  });
  const reply = useMutation({
    mutationFn: async (message: string) => {
      const response = await fetch(`/api/player/support/${id}`, { method: "POST", headers: { "Content-Type": "application/json" }, body: JSON.stringify({ message }) });
      if (!response.ok) throw new Error("Your reply could not be sent.");
    },
    onSuccess: () => queryClient.invalidateQueries({ queryKey: ["support-ticket", id] }),
  });
  function submit(event: FormEvent<HTMLFormElement>) {
    event.preventDefault(); setError(""); const form = event.currentTarget;
    reply.mutate(String(new FormData(form).get("message") ?? ""), { onSuccess: () => form.reset(), onError: (submissionError) => setError(submissionError.message) });
  }
  const closed = query.data ? ["resolved", "closed"].includes(query.data.status) : false;
  return <main><SiteHeader /><section className="page-hero"><div className="shell"><Link href="/support" className="inline-flex items-center gap-2 text-sm text-zinc-500 transition hover:text-pink-300"><ArrowLeft size={16} /> All tickets</Link>{query.data && <><p className="section-kicker mt-8">{query.data.category.replaceAll("_", " ")} · {query.data.public_id.slice(0, 8)}</p><div className="mt-3 flex flex-wrap items-center justify-between gap-4"><h1 className="font-display text-4xl font-semibold">{query.data.subject}</h1><span className="rounded-full bg-white/5 px-4 py-2 text-xs capitalize text-zinc-400">{query.data.status.replaceAll("_", " ")}</span></div></>}</div></section><section className="section shell max-w-4xl">{query.isPending ? <div className="grid min-h-80 place-items-center"><LoaderCircle className="animate-spin text-pink-400" /></div> : query.isError ? <div className="empty-panel text-red-400">This ticket is unavailable.</div> : <><div className="space-y-4">{query.data?.messages.map((message) => <article key={message.id} className="rounded-xl border border-white/10 bg-[#13111b] p-5"><div className="flex items-center justify-between gap-4"><p className="font-semibold">{message.user?.name ?? "Support team"}</p><time className="text-xs text-zinc-600">{new Date(message.created_at).toLocaleString()}</time></div><p className="mt-4 whitespace-pre-wrap text-sm leading-7 text-zinc-400">{message.message}</p></article>)}</div>{closed ? <div className="empty-panel mt-6"><p className="text-zinc-500">This conversation is closed.</p></div> : <form onSubmit={submit} className="mt-6 rounded-xl border border-white/10 bg-[#13111b] p-5"><label className="text-sm text-zinc-400">Reply<textarea name="message" required minLength={2} rows={5} className="admin-input resize-y" /></label>{error && <p className="mt-3 text-sm text-red-400">{error}</p>}<button disabled={reply.isPending} className="button button-primary mt-4">{reply.isPending ? <LoaderCircle className="animate-spin" size={17} /> : <Send size={17} />} Send reply</button></form>}</>}</section><SiteFooter /></main>;
}
