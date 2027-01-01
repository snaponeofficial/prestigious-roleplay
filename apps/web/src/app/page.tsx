import Image from "next/image";
import Link from "next/link";
import { Ambulance, ArrowRight, ArrowUpRight, BookOpen, BriefcaseBusiness, CarFront, CheckCircle2, Gamepad2, HeartHandshake, MessageCircle, Radio, ShieldCheck, Sparkles, Users, Wrench } from "lucide-react";
import { SiteFooter } from "@/components/site-footer";
import { SiteHeader } from "@/components/site-header";
import { CityPulseStrip } from "@/components/city-pulse-strip";
import { LatestPatchSpotlight } from "@/components/latest-patch-spotlight";
import { HomeCityNow } from "@/components/home-city-now";
import { fivemConnectUrl } from "@/lib/site-links";

const values = [[ShieldCheck,"Serious Roleplay","Stories with consequence"],[Gamepad2,"Fair & Balanced","Gameplay built for everyone"],[Users,"Active Staff","Support when it matters"],[Wrench,"Always Evolving","Continuous development"]] as const;
const rules = [[ShieldCheck,"General standards","The essentials every citizen needs before entering the city."],[BookOpen,"Roleplay guidelines","Build believable, collaborative stories that include everyone."],[Gamepad2,"Combat and conflict","Keep every confrontation intentional, fair, and story-driven."]] as const;
const steps = [
  [MessageCircle,"Join our Discord","Meet the community and complete onboarding.","/community"],
  [Radio,"Install FiveM","Prepare the official client for connection.","https://fivem.net"],
  [Gamepad2,"Enter the city","Launch FiveM and connect directly to Prestigious City.",fivemConnectUrl],
  [Users,"Create your legacy","Build a grounded character and begin your story.","/account"],
] as const;

export default function Home() {
  const discordUrl=process.env.NEXT_PUBLIC_DISCORD_INVITE_URL??"/community";
  return <main className="home-page">
    <div className="home-ambient" aria-hidden="true"><span/><span/><span/><i/><i/><i/></div>
    <SiteHeader />
    <section className="hero relative isolate overflow-hidden border-b border-white/10">
      <Image src="/community/pcr-citizens-hero.webp" alt="Citizens and public service teams of Prestigious City" fill priority className="hero-backdrop object-cover object-[62%_center]" sizes="100vw" />
      <div className="absolute inset-0 bg-[linear-gradient(90deg,rgba(7,7,12,.99)_0%,rgba(7,7,12,.92)_24%,rgba(7,7,12,.64)_42%,rgba(7,7,12,.16)_72%)]" />
      <div className="absolute inset-0 bg-[linear-gradient(0deg,#09090e_0%,transparent_35%,rgba(9,9,14,.22)_100%)]" />
      <div className="hero-atmosphere" aria-hidden="true"><span/><span/><span/></div>
      <div className="shell relative flex min-h-[690px] items-center pb-20 pt-32 lg:min-h-[740px] lg:pt-28">
        <div className="hero-copy max-w-[650px]">
          <div className="eyebrow mb-6 border-amber-300/25 bg-black/25 text-amber-200 backdrop-blur-md"><Sparkles size={14}/> Official Filipino FiveM community</div>
          <p className="mb-3 text-sm font-semibold uppercase tracking-[.32em] text-amber-300">Dynasty City · Est. 2027</p>
          <h1 className="font-display text-5xl font-bold uppercase leading-[.88] tracking-[-.065em] sm:text-7xl lg:text-[6.3rem]">This is<br/><span className="text-gradient">our city.</span></h1>
          <p className="mt-7 max-w-xl text-lg leading-8 text-zinc-300">Our people. Our rules. Our home. Build a name, find your people, and shape the next great Filipino roleplay story.</p>
          <div className="mt-9 flex flex-wrap gap-3"><a className="button button-primary" href={fivemConnectUrl}><Gamepad2 size={18}/> Join the city</a><a className="button button-secondary" href={discordUrl}><MessageCircle size={18}/> Join Discord</a></div>
          <div className="mt-10 grid max-w-2xl gap-4 border-t border-white/15 pt-6 sm:grid-cols-2 lg:grid-cols-4">
            {values.map(([Icon,title,copy])=><div key={title} className="flex gap-3 rounded-xl bg-black/10 p-2 backdrop-blur-[2px]"><Icon className="mt-0.5 shrink-0 text-pink-400" size={18}/><div><p className="text-sm font-semibold text-white">{title}</p><p className="mt-1 text-xs leading-5 text-zinc-400">{copy}</p></div></div>)}
          </div>
        </div>
      </div>
    </section>
    <CityPulseStrip/>
    <section className="section shell reveal"><div className="interactive-panel grid overflow-hidden rounded-[1.75rem] border border-white/10 bg-[#13111b] shadow-[0_30px_90px_rgba(0,0,0,.28)] lg:grid-cols-[1.15fr_.85fr]">
      <div className="relative min-h-[390px] overflow-hidden border-b border-white/10 lg:min-h-[510px] lg:border-b-0 lg:border-r"><Image src="/community/life-in-prestigious-city.webp" alt="Everyday stories unfolding across Prestigious City" fill className="object-cover object-center transition duration-700 hover:scale-[1.02]" sizes="(max-width:1024px) 100vw, 58vw"/><div className="absolute inset-0 bg-gradient-to-t from-black/85 via-transparent to-transparent"/><div className="absolute inset-x-0 bottom-0 p-7 sm:p-9"><p className="text-xs font-bold uppercase tracking-[.22em] text-pink-300">Life in Prestigious City</p><p className="mt-3 max-w-xl font-display text-2xl font-semibold sm:text-3xl">The best stories happen between the missions.</p></div></div>
      <div className="flex flex-col justify-center p-7 sm:p-9 lg:p-10"><p className="section-kicker">Choose your path</p><h2 className="mt-4 font-display text-4xl font-semibold tracking-[-.035em] sm:text-5xl">A city built for real roleplay.</h2><p className="mt-4 leading-7 text-zinc-300">Serve the public, build a business, master a trade, or become part of the neighborhood. Your identity becomes the story citizens remember.</p><div className="mt-6 space-y-3"><StoryPath icon={Ambulance} title="Serve the community" text="Police, EMS, legal, and public service careers."/><StoryPath icon={BriefcaseBusiness} title="Build an empire" text="Own businesses, lead organizations, and grow your reputation."/><StoryPath icon={CarFront} title="Live the street culture" text="Custom cars, crews, mechanics, nightlife, and city events."/></div><div className="mt-7 flex flex-wrap gap-3"><Link href="/players" className="button button-primary">Meet the citizens <ArrowUpRight size={16}/></Link><Link href="/community" className="button button-secondary">Explore community</Link></div></div>
    </div></section>
    <section className="section shell reveal"><div className="section-heading"><div><p className="section-kicker">City right now</p><h2>Stories already in motion.</h2><p>Real updates, events, citizens, and community leaders—directly from the city.</p></div><Link href="/announcements" className="text-link">All city updates <ArrowUpRight size={16}/></Link></div><HomeCityNow/></section>
    <section className="section shell reveal"><div className="section-heading"><div><p className="section-kicker">City development</p><h2>Latest patch notes</h2></div><Link href="/patch-notes" className="text-link">View version history <ArrowUpRight size={16}/></Link></div>
      <LatestPatchSpotlight/>
    </section>
    <section className="section rules-band reveal border-y border-white/10 bg-[#0d0c13]"><div className="shell"><div className="section-heading"><div><p className="section-kicker">Know the standard</p><h2>Roleplay rules</h2><p>Know the essentials, respect every story, and keep the city fair.</p></div><Link href="/rules" className="text-link">Read the complete rulebook <ArrowUpRight size={16}/></Link></div><div className="grid gap-4 lg:grid-cols-3">{rules.map(([Icon,title,copy],index)=><Link href="/rules" key={title} className="rule-card group"><span className="rule-card-number">0{index+1}</span><Icon size={22}/><div><h3>{title}</h3><p>{copy}</p></div><ArrowUpRight className="ml-auto opacity-30 transition group-hover:opacity-100" size={17}/></Link>)}</div></div></section>
    <section className="section shell reveal"><div className="section-heading"><div><p className="section-kicker">Start your story</p><h2>Four steps to the city</h2><p>Everything you need to begin, from Discord to your first character.</p></div><Link href="/getting-started" className="text-link">Open the new player guide <ArrowUpRight size={16}/></Link></div><div className="onboarding-line grid overflow-hidden rounded-2xl border border-white/10 md:grid-cols-4">{steps.map(([Icon,title,copy,href],index)=>{const destination=index===0?discordUrl:href;return <Link className="onboarding-step group" href={destination} key={title} target={destination.startsWith("http")?"_blank":undefined} rel={destination.startsWith("http")?"noreferrer":undefined}><span className="onboarding-number">0{index+1}</span><span className="onboarding-icon"><Icon size={23}/></span><h3>{title}</h3><p>{copy}</p><span className="mt-5 inline-flex items-center gap-2 text-xs font-bold text-pink-300 opacity-70 transition group-hover:opacity-100">Continue <ArrowRight size={14}/></span></Link>})}</div></section>
    <section id="community" className="section shell reveal pt-0"><div className="community-card interactive-panel relative grid overflow-hidden p-8 sm:p-10 lg:grid-cols-[1.2fr_.8fr] lg:gap-12 lg:p-12"><div className="relative z-10 max-w-2xl"><p className="section-kicker">Built by the community</p><h2 className="mt-3 font-display text-4xl font-semibold sm:text-5xl">Support the city’s next chapter.</h2><p className="mt-5 max-w-xl leading-7 text-zinc-300">Help fund reliable infrastructure, continued development, and memorable community experiences.</p><div className="mt-7 flex flex-wrap gap-3"><Link href="/donations" className="button button-primary"><HeartHandshake size={18}/> Explore support packages</Link><Link href="/announcements" className="button button-secondary">Community updates</Link></div></div><div className="relative z-10 mt-9 grid gap-3 sm:grid-cols-3 lg:mt-0 lg:grid-cols-1">{["Reliable city infrastructure","Continuous features and improvements","Community events and experiences"].map(item=><div className="flex items-center gap-3 rounded-xl border border-white/10 bg-black/15 px-4 py-3 text-sm font-semibold text-zinc-200" key={item}><span className="grid size-8 shrink-0 place-items-center rounded-lg bg-pink-500/10 text-pink-300"><CheckCircle2 size={16}/></span>{item}</div>)}</div></div></section>
    <SiteFooter/>
  </main>;
}

function StoryPath({icon:Icon,title,text}:{icon:typeof Ambulance;title:string;text:string}){return <div className="story-path flex gap-4 rounded-xl border border-white/[.08] bg-black/15 p-4 hover:-translate-y-0.5 hover:border-pink-400/20 hover:bg-pink-500/[.035]"><span className="grid size-11 shrink-0 place-items-center rounded-xl border border-pink-400/15 bg-pink-500/[.08] text-pink-300"><Icon size={20}/></span><div><h3 className="font-semibold text-zinc-100">{title}</h3><p className="mt-1 text-sm leading-6 text-zinc-400">{text}</p></div></div>}

