import Image from "next/image";
import Link from "next/link";
import { Ambulance, ArrowUpRight, BookOpen, BriefcaseBusiness, Bug, CarFront, CheckCircle2, Gamepad2, HeartHandshake, Megaphone, MessageCircle, Radio, ShieldCheck, Sparkles, Users, Wrench } from "lucide-react";
import { SiteFooter } from "@/components/site-footer";
import { SiteHeader } from "@/components/site-header";
import { CityPulseStrip } from "@/components/city-pulse-strip";
import { LatestPatchSpotlight } from "@/components/latest-patch-spotlight";
import { HomeCityNow } from "@/components/home-city-now";

const values = [[ShieldCheck,"Serious Roleplay","Stories with consequence"],[Gamepad2,"Fair & Balanced","Gameplay built for everyone"],[Users,"Active Staff","Support when it matters"],[Wrench,"Always Evolving","Continuous development"]] as const;
const rules = [[ShieldCheck,"General Rules","The standards every citizen follows."],[BookOpen,"Roleplay Guidelines","Build believable, collaborative stories."],[Gamepad2,"Combat Rules","Keep conflict fair and intentional."],[Users,"Criminal Roleplay","High stakes, clear boundaries."],[Bug,"Fair Play & Exploits","Protect the city and its community."],[CheckCircle2,"Penalties & Appeals","Understand enforcement and review."]] as const;

export default function Home() {
  const discordUrl=process.env.NEXT_PUBLIC_DISCORD_INVITE_URL??"/community";
  return <main>
    <SiteHeader />
    <section className="hero relative isolate overflow-hidden border-b border-white/10">
      <Image src="/community/pcr-citizens-hero.webp" alt="Citizens and public service teams of Prestigious City" fill priority className="object-cover object-[62%_center]" sizes="100vw" />
      <div className="absolute inset-0 bg-[linear-gradient(90deg,rgba(7,7,12,.98)_0%,rgba(7,7,12,.92)_25%,rgba(7,7,12,.53)_44%,rgba(7,7,12,.05)_69%)]" />
      <div className="absolute inset-0 bg-[linear-gradient(0deg,#09090e_0%,transparent_35%,rgba(9,9,14,.22)_100%)]" />
      <div className="absolute inset-y-0 left-[42%] hidden w-px bg-gradient-to-b from-transparent via-pink-300/20 to-transparent lg:block"/>
      <div className="shell relative flex min-h-[760px] items-center pb-24 pt-36 lg:min-h-[820px] lg:pt-32">
        <div className="max-w-[650px]">
          <div className="eyebrow mb-6 border-pink-300/25 bg-black/25 backdrop-blur-md"><Sparkles size={14}/> Official Filipino FiveM community</div>
          <p className="mb-3 text-sm font-semibold uppercase tracking-[.32em] text-pink-300">Prestigious City Reborn</p>
          <h1 className="font-display text-5xl font-bold uppercase leading-[.91] tracking-[-.055em] sm:text-7xl lg:text-[5.7rem]">Live the story.<br/><span className="text-gradient">Own the city.</span></h1>
          <p className="mt-7 max-w-xl text-lg leading-8 text-zinc-300">Build a name, find your people, and shape a living Filipino city where every character leaves a legacy.</p>
          <div className="mt-9 flex flex-wrap gap-3"><Link className="button button-primary" href="/server/status"><Gamepad2 size={18}/> Join the city</Link><a className="button button-secondary" href={discordUrl}><MessageCircle size={18}/> Join Discord</a></div>
          <div className="mt-12 grid max-w-2xl gap-5 border-t border-white/15 pt-6 sm:grid-cols-2 lg:grid-cols-4">
            {values.map(([Icon,title,copy])=><div key={title} className="flex gap-3"><Icon className="mt-0.5 shrink-0 text-pink-400" size={18}/><div><p className="text-sm font-semibold text-white">{title}</p><p className="mt-1 text-xs leading-5 text-zinc-500">{copy}</p></div></div>)}
          </div>
        </div>
      </div>
      <div className="absolute bottom-6 right-6 hidden items-center gap-3 rounded-2xl border border-white/10 bg-black/45 px-4 py-3 shadow-2xl backdrop-blur-xl xl:flex"><span className="grid size-9 place-items-center rounded-xl bg-pink-500/15 text-pink-300"><Users size={17}/></span><div><p className="text-xs font-semibold text-white">One city. Endless identities.</p><p className="mt-0.5 text-[10px] uppercase tracking-[.16em] text-zinc-500">Create yours today</p></div></div>
    </section>
    <CityPulseStrip/>
    <section className="section shell"><div className="grid overflow-hidden rounded-[1.75rem] border border-white/10 bg-[#13111b] shadow-[0_30px_90px_rgba(0,0,0,.28)] lg:grid-cols-[1.15fr_.85fr]">
      <div className="relative min-h-[420px] overflow-hidden border-b border-white/10 lg:min-h-[590px] lg:border-b-0 lg:border-r"><Image src="/community/life-in-prestigious-city.webp" alt="Everyday stories unfolding across Prestigious City" fill className="object-cover object-center transition duration-700 hover:scale-[1.02]" sizes="(max-width:1024px) 100vw, 58vw"/><div className="absolute inset-0 bg-gradient-to-t from-black/80 via-transparent to-transparent"/><div className="absolute inset-x-0 bottom-0 p-7 sm:p-9"><p className="text-xs font-bold uppercase tracking-[.22em] text-pink-300">Life in Prestigious City</p><p className="mt-3 max-w-xl font-display text-2xl font-semibold sm:text-3xl">The best stories happen between the missions.</p></div></div>
      <div className="flex flex-col justify-center p-7 sm:p-10 lg:p-12"><p className="section-kicker">Choose your path</p><h2 className="mt-4 font-display text-4xl font-semibold tracking-[-.035em] sm:text-5xl">A city built for real roleplay.</h2><p className="mt-5 leading-7 text-zinc-400">Serve the public, build a business, master a trade, or simply become part of the neighborhood. Your identity is more than a job title—it is the story other citizens remember.</p><div className="mt-8 space-y-3"><StoryPath icon={Ambulance} title="Serve the community" text="Police, EMS, legal, and public service careers."/><StoryPath icon={BriefcaseBusiness} title="Build an empire" text="Own businesses, lead organizations, and grow your reputation."/><StoryPath icon={CarFront} title="Live the street culture" text="Custom cars, crews, mechanics, nightlife, and city events."/></div><div className="mt-8 flex flex-wrap gap-3"><Link href="/players" className="button button-primary">Meet the citizens <ArrowUpRight size={16}/></Link><Link href="/community" className="button button-secondary">Explore community</Link></div></div>
    </div></section>
    <section className="section shell reveal"><div className="section-heading"><div><p className="section-kicker">City right now</p><h2>Stories already in motion.</h2><p>Real updates, events, citizens, and community leaders—directly from the city.</p></div><Link href="/announcements" className="text-link">All city updates <ArrowUpRight size={16}/></Link></div><HomeCityNow/></section>
    <section className="section shell"><div className="section-heading"><div><p className="section-kicker">City development</p><h2>Latest patch notes</h2></div><Link href="/patch-notes" className="text-link">View version history <ArrowUpRight size={16}/></Link></div>
      <LatestPatchSpotlight/>
    </section>
    <section className="section border-y border-white/10 bg-[#0d0c13]"><div className="shell"><div className="section-heading"><div><p className="section-kicker">Know the standard</p><h2>Roleplay rules</h2><p>Clear expectations make better stories for everyone.</p></div><Link href="/rules" className="text-link">Browse all rules <ArrowUpRight size={16}/></Link></div><div className="grid gap-4 md:grid-cols-2 lg:grid-cols-3">{rules.map(([Icon,title,copy])=><Link href="/rules" key={title} className="rule-card group"><Icon size={22}/><div><h3>{title}</h3><p>{copy}</p></div><ArrowUpRight className="ml-auto opacity-30 transition group-hover:opacity-100" size={17}/></Link>)}</div><p className="mt-6 text-sm text-zinc-600">Official rule text will be imported from the community documentation; these cards are navigation labels only.</p></div></section>
    <section className="section shell"><div className="section-heading"><div><p className="section-kicker">Start your story</p><h2>Four steps to the city</h2></div></div><div className="grid gap-px overflow-hidden rounded-xl border border-white/10 bg-white/10 md:grid-cols-4">{[[MessageCircle,"Join our Discord","Meet the community and read the onboarding guide."],[Radio,"Install FiveM","Get the official FiveM client ready for connection."],[Gamepad2,"Connect to the city","Use the verified connection link when the city is live."],[Users,"Create your character","Build a grounded identity and begin your legacy."]].map(([Icon,title,copy],index)=>{const StepIcon=Icon as typeof MessageCircle;return <div className="bg-[#13111b] p-7" key={title as string}><span className="text-xs font-semibold text-pink-400">0{index+1}</span><StepIcon className="mt-10 text-zinc-500" size={26}/><h3 className="mt-5 font-display text-lg font-semibold">{title as string}</h3><p className="mt-2 text-sm leading-6 text-zinc-500">{copy as string}</p></div>})}</div></section>
    <section id="community" className="section shell pt-0"><div className="community-card relative overflow-hidden p-8 sm:p-12 lg:p-16"><div className="relative z-10 max-w-2xl"><p className="section-kicker">Built by the community</p><h2 className="mt-3 font-display text-4xl font-semibold sm:text-5xl">Support the city’s next chapter.</h2><p className="mt-5 max-w-xl leading-7 text-zinc-300">Help fund infrastructure, development, and community events through secure community support packages.</p><div className="mt-8 flex flex-wrap gap-3"><Link href="/donations" className="button button-primary"><HeartHandshake size={18}/> Support the city</Link><Link href="/announcements" className="button button-secondary">Community updates</Link></div></div><Megaphone className="absolute -bottom-16 right-4 h-64 w-64 rotate-[-8deg] text-white/[.035] sm:right-16"/></div></section>
    <SiteFooter/>
  </main>;
}

function StoryPath({icon:Icon,title,text}:{icon:typeof Ambulance;title:string;text:string}){return <div className="flex gap-4 rounded-xl border border-white/[.08] bg-black/15 p-4 transition hover:border-pink-400/20 hover:bg-pink-500/[.035]"><span className="grid size-11 shrink-0 place-items-center rounded-xl border border-pink-400/15 bg-pink-500/[.08] text-pink-300"><Icon size={20}/></span><div><h3 className="font-semibold text-zinc-100">{title}</h3><p className="mt-1 text-sm leading-6 text-zinc-500">{text}</p></div></div>}

