import Image from "next/image";
import Link from "next/link";
import { ArrowUpRight, BookOpen, Bug, CheckCircle2, Gamepad2, HeartHandshake, Megaphone, MessageCircle, Radio, ShieldCheck, Sparkles, Users, Wrench } from "lucide-react";
import { SiteFooter } from "@/components/site-footer";
import { SiteHeader } from "@/components/site-header";
import { LiveStatusPanel } from "@/components/live-status-panel";

const values = [[ShieldCheck,"Serious Roleplay","Stories with consequence"],[Gamepad2,"Fair & Balanced","Gameplay built for everyone"],[Users,"Active Staff","Support when it matters"],[Wrench,"Always Evolving","Continuous development"]] as const;
const rules = [[ShieldCheck,"General Rules","The standards every citizen follows."],[BookOpen,"Roleplay Guidelines","Build believable, collaborative stories."],[Gamepad2,"Combat Rules","Keep conflict fair and intentional."],[Users,"Criminal Roleplay","High stakes, clear boundaries."],[Bug,"Fair Play & Exploits","Protect the city and its community."],[CheckCircle2,"Penalties & Appeals","Understand enforcement and review."]] as const;

export default function Home() {
  return <main>
    <SiteHeader />
    <section className="hero relative overflow-hidden border-b border-white/10">
      <Image src="/prestigious-city-reborn.png" alt="Prestigious City Reborn at sunset" fill priority className="object-cover object-center" sizes="100vw" />
      <div className="absolute inset-0 bg-[linear-gradient(90deg,rgba(9,9,14,.98)_0%,rgba(9,9,14,.72)_44%,rgba(9,9,14,.22)_72%,rgba(9,9,14,.70)_100%)]" />
      <div className="absolute inset-0 bg-[linear-gradient(0deg,#09090e_0%,transparent_42%,rgba(9,9,14,.2)_100%)]" />
      <div className="shell relative grid min-h-[720px] items-center gap-12 pb-20 pt-32 lg:grid-cols-[1.1fr_.74fr] lg:pt-28">
        <div className="max-w-3xl">
          <div className="eyebrow mb-6"><Sparkles size={14}/> Official Filipino FiveM community</div>
          <p className="mb-3 text-sm font-semibold uppercase tracking-[.32em] text-pink-300">Prestigious City Reborn</p>
          <h1 className="font-display text-5xl font-bold uppercase leading-[.94] tracking-[-.045em] sm:text-7xl lg:text-[5.35rem]">Your story.<br/><span className="text-gradient">Your city.</span><br/>Your legacy.</h1>
          <p className="mt-7 max-w-xl text-lg leading-8 text-zinc-300">A serious and immersive Filipino roleplay community where every decision shapes your story.</p>
          <div className="mt-9 flex flex-wrap gap-3"><Link className="button button-primary" href="/server/status"><Gamepad2 size={18}/> Join the city</Link><a className="button button-secondary" href="#community"><MessageCircle size={18}/> Join Discord</a></div>
          <div className="mt-12 grid max-w-2xl gap-5 border-t border-white/10 pt-6 sm:grid-cols-2 lg:grid-cols-4">
            {values.map(([Icon,title,copy])=><div key={title} className="flex gap-3"><Icon className="mt-0.5 shrink-0 text-pink-400" size={18}/><div><p className="text-sm font-semibold text-white">{title}</p><p className="mt-1 text-xs leading-5 text-zinc-500">{copy}</p></div></div>)}
          </div>
        </div>
        <LiveStatusPanel/>
      </div>
    </section>
    <section className="border-b border-white/10 bg-[#0d0c13]"><div className="shell grid divide-y divide-white/10 py-2 sm:grid-cols-3 sm:divide-x sm:divide-y-0 lg:grid-cols-6">{["Registered players","Online now","Peak players","Active characters","Server uptime","Next restart"].map(label=><div key={label} className="px-5 py-6 first:pl-0"><p className="text-xs uppercase tracking-[.16em] text-zinc-600">{label}</p><p className="mt-2 font-display text-xl font-semibold text-zinc-400">—</p></div>)}</div></section>
    <section className="section shell"><div className="section-heading"><div><p className="section-kicker">City development</p><h2>Latest patch notes</h2></div><Link href="/patch-notes" className="text-link">View version history <ArrowUpRight size={16}/></Link></div>
      <article className="feature-card grid overflow-hidden lg:grid-cols-[.82fr_1.18fr]"><div className="relative min-h-72 border-b border-white/10 lg:border-b-0 lg:border-r"><Image src="/prestigious-city-reborn.png" alt="Prestigious City skyline" fill className="object-cover" sizes="(max-width:1024px) 100vw, 40vw"/><div className="absolute inset-0 bg-gradient-to-t from-[#13111b] via-transparent to-transparent"/><span className="absolute left-6 top-6 rounded-md border border-pink-400/30 bg-pink-500/15 px-3 py-1 text-xs font-semibold uppercase tracking-wider text-pink-300">Preview</span></div><div className="flex flex-col justify-center p-7 sm:p-10 lg:p-14"><div className="flex flex-wrap gap-3 text-xs uppercase tracking-[.16em] text-zinc-500"><span>Version pending</span><span>•</span><span>Not yet published</span></div><h3 className="mt-5 font-display text-3xl font-semibold sm:text-4xl">The next chapter is being prepared.</h3><p className="mt-5 max-w-2xl leading-7 text-zinc-400">Official development updates will appear here after authorized staff publish the first release. No placeholder update is represented as deployed.</p><div className="mt-7"><Link href="/patch-notes" className="button button-secondary">Explore patch notes</Link></div></div></article>
    </section>
    <section className="section border-y border-white/10 bg-[#0d0c13]"><div className="shell"><div className="section-heading"><div><p className="section-kicker">Know the standard</p><h2>Roleplay rules</h2><p>Clear expectations make better stories for everyone.</p></div><Link href="/rules" className="text-link">Browse all rules <ArrowUpRight size={16}/></Link></div><div className="grid gap-4 md:grid-cols-2 lg:grid-cols-3">{rules.map(([Icon,title,copy])=><Link href="/rules" key={title} className="rule-card group"><Icon size={22}/><div><h3>{title}</h3><p>{copy}</p></div><ArrowUpRight className="ml-auto opacity-30 transition group-hover:opacity-100" size={17}/></Link>)}</div><p className="mt-6 text-sm text-zinc-600">Official rule text will be imported from the community documentation; these cards are navigation labels only.</p></div></section>
    <section className="section shell"><div className="section-heading"><div><p className="section-kicker">Start your story</p><h2>Four steps to the city</h2></div></div><div className="grid gap-px overflow-hidden rounded-xl border border-white/10 bg-white/10 md:grid-cols-4">{[[MessageCircle,"Join our Discord","Meet the community and read the onboarding guide."],[Radio,"Install FiveM","Get the official FiveM client ready for connection."],[Gamepad2,"Connect to the city","Use the verified connection link when the city is live."],[Users,"Create your character","Build a grounded identity and begin your legacy."]].map(([Icon,title,copy],index)=>{const StepIcon=Icon as typeof MessageCircle;return <div className="bg-[#13111b] p-7" key={title as string}><span className="text-xs font-semibold text-pink-400">0{index+1}</span><StepIcon className="mt-10 text-zinc-500" size={26}/><h3 className="mt-5 font-display text-lg font-semibold">{title as string}</h3><p className="mt-2 text-sm leading-6 text-zinc-500">{copy as string}</p></div>})}</div></section>
    <section id="community" className="section shell pt-0"><div className="community-card relative overflow-hidden p-8 sm:p-12 lg:p-16"><div className="relative z-10 max-w-2xl"><p className="section-kicker">Built by the community</p><h2 className="mt-3 font-display text-4xl font-semibold sm:text-5xl">Support the city’s next chapter.</h2><p className="mt-5 max-w-xl leading-7 text-zinc-300">Help fund infrastructure, development, and community events—with transparent reporting and policy-compliant support packages.</p><div className="mt-8 flex flex-wrap gap-3"><Link href="/donations" className="button button-primary"><HeartHandshake size={18}/> Support the city</Link><Link href="/transparency" className="button button-secondary">View transparency</Link></div></div><Megaphone className="absolute -bottom-16 right-4 h-64 w-64 rotate-[-8deg] text-white/[.035] sm:right-16"/></div></section>
    <SiteFooter/>
  </main>;
}

