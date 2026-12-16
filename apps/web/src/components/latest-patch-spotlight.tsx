"use client";

import { useQuery } from "@tanstack/react-query";
import { ArrowUpRight, CalendarDays, LoaderCircle, Sparkles } from "lucide-react";
import Image from "next/image";
import Link from "next/link";

type PatchNote = { id: number; slug: string; version: string; title: string; summary?: string | null; cover_image_url?: string | null; deployment_status?: string | null; published_at?: string | null };

async function loadLatestPatch(): Promise<PatchNote | null> {
  const response = await fetch("/api/public/patch-notes", { cache: "no-store" });
  if (!response.ok) return null;
  const payload = await response.json();
  const notes = Array.isArray(payload.data) ? payload.data : payload.data?.data;
  return notes?.[0] ?? null;
}

export function LatestPatchSpotlight() {
  const query = useQuery({ queryKey: ["home-latest-patch"], queryFn: loadLatestPatch, staleTime: 60_000 });
  if (query.isPending) return <div className="feature-card grid min-h-80 place-items-center"><LoaderCircle className="animate-spin text-pink-400" size={28}/></div>;
  const note = query.data;

  return <article className="feature-card group grid overflow-hidden lg:grid-cols-[.86fr_1.14fr]">
    <div className="relative min-h-72 overflow-hidden border-b border-white/10 lg:border-b-0 lg:border-r">
      <Image src={note?.cover_image_url || "/prestigious-city-reborn.png"} alt={note?.title || "Prestigious City development"} fill className="object-cover transition duration-700 group-hover:scale-[1.025]" sizes="(max-width:1024px) 100vw, 42vw" unoptimized={Boolean(note?.cover_image_url)}/>
      <div className="absolute inset-0 bg-gradient-to-t from-[#111019] via-black/10 to-transparent"/>
      <span className="absolute left-6 top-6 inline-flex items-center gap-2 rounded-full border border-pink-400/30 bg-[#120d17]/80 px-3 py-1.5 text-[10px] font-bold uppercase tracking-[.17em] text-pink-300 backdrop-blur"><Sparkles size={12}/>{note ? "Latest release" : "Development desk"}</span>
    </div>
    <div className="flex flex-col justify-center p-7 sm:p-10 lg:p-14">
      {note ? <>
        <div className="flex flex-wrap items-center gap-3 text-[10px] font-bold uppercase tracking-[.17em] text-zinc-500"><span className="rounded-full border border-pink-400/20 bg-pink-400/[.08] px-3 py-1 text-pink-300">Version {note.version}</span>{note.published_at && <span className="inline-flex items-center gap-1.5"><CalendarDays size={13}/>{new Date(note.published_at).toLocaleDateString("en-PH", { year: "numeric", month: "long", day: "numeric", timeZone: "Asia/Manila" })}</span>}</div>
        <h3 className="mt-5 font-display text-3xl font-semibold tracking-[-.025em] sm:text-4xl">{note.title}</h3>
        <p className="mt-5 max-w-2xl leading-7 text-zinc-400">{note.summary || "Explore the latest fixes, improvements, and new experiences now live in Prestigious City."}</p>
        <div className="mt-7"><Link href={`/patch-notes/${note.slug}`} className="button button-secondary">Read release notes <ArrowUpRight size={16}/></Link></div>
      </> : <>
        <p className="text-xs font-bold uppercase tracking-[.17em] text-pink-300">Next release in preparation</p>
        <h3 className="mt-5 font-display text-3xl font-semibold sm:text-4xl">The city’s next chapter is taking shape.</h3>
        <p className="mt-5 max-w-2xl leading-7 text-zinc-400">Verified development updates will appear here as soon as the team publishes a release.</p>
        <div className="mt-7"><Link href="/patch-notes" className="button button-secondary">Explore patch notes</Link></div>
      </>}
    </div>
  </article>;
}
