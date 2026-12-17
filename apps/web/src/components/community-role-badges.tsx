import {BriefcaseBusiness,Crown,Gem,Heart,Medal,ShieldCheck,Sparkles,UserRound,UsersRound} from "lucide-react";

export type CommunityRole={name:string;slug:string};

const badges={
  "platinum-tier":{label:"Platinum VIP",icon:Gem,order:10,public:true,style:"border-cyan-200/35 bg-gradient-to-r from-cyan-300/15 via-slate-100/10 to-fuchsia-300/15 text-cyan-100 shadow-[0_0_22px_rgba(103,232,249,.12)]"},
  "gold-tier":{label:"Gold VIP",icon:Crown,order:20,public:true,style:"border-amber-300/35 bg-gradient-to-r from-amber-300/15 to-yellow-500/10 text-amber-200 shadow-[0_0_22px_rgba(251,191,36,.1)]"},
  "bronze-tier":{label:"Bronze VIP",icon:Medal,order:30,public:true,style:"border-orange-400/30 bg-orange-400/10 text-orange-200"},
  "business-owner":{label:"Business Owner",icon:BriefcaseBusiness,order:40,public:true,style:"border-violet-400/30 bg-violet-400/10 text-violet-200"},
  donator:{label:"Donator",icon:Heart,order:50,public:true,style:"border-pink-400/30 bg-pink-500/10 text-pink-200"},
  citizen:{label:"Citizen",icon:UsersRound,order:60,public:true,style:"border-sky-400/25 bg-sky-400/10 text-sky-200"},
  administrator:{label:"Administrator",icon:ShieldCheck,order:70,public:false,style:"border-red-400/25 bg-red-400/10 text-red-200"},
  "content-manager":{label:"Staff",icon:Sparkles,order:80,public:false,style:"border-fuchsia-400/25 bg-fuchsia-400/10 text-fuchsia-200"},
  moderator:{label:"Moderator",icon:ShieldCheck,order:90,public:false,style:"border-indigo-400/25 bg-indigo-400/10 text-indigo-200"},
  "support-staff":{label:"Support Staff",icon:ShieldCheck,order:100,public:false,style:"border-emerald-400/25 bg-emerald-400/10 text-emerald-200"},
  player:{label:"Verified Player",icon:UserRound,order:110,public:false,style:"border-[#5865f2]/25 bg-[#5865f2]/10 text-[#c5c9ff]"},
} as const;

export function CommunityRoleBadges({roles,includeStaff=false,className=""}:{roles:CommunityRole[];includeStaff?:boolean;className?:string}){
  const visible=roles.map(role=>({role,config:badges[role.slug as keyof typeof badges]})).filter(item=>item.config&&(includeStaff||item.config.public)).sort((a,b)=>a.config.order-b.config.order);
  if(!visible.length)return null;
  return <div className={`flex flex-wrap gap-2 ${className}`}>{visible.map(({role,config})=>{const Icon=config.icon;return <span key={role.slug} title={role.name} className={`inline-flex items-center gap-1.5 rounded-full border px-3 py-1.5 text-[10px] font-black uppercase tracking-[.1em] backdrop-blur-sm ${config.style}`}><Icon size={12}/>{config.label}</span>})}</div>;
}
