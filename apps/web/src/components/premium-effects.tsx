"use client";

import {usePathname} from "next/navigation";
import {useEffect,useState} from "react";

const KEY="pcr-premium-effects-v1";

export function PremiumEffects(){
  const pathname=usePathname();const[enabled,setEnabled]=useState(true);
  useEffect(()=>{const timer=window.setTimeout(()=>setEnabled(window.localStorage.getItem(KEY)!=="off"),0);return()=>window.clearTimeout(timer)},[]);
  useEffect(()=>{document.documentElement.dataset.effects=enabled?"on":"off";window.localStorage.setItem(KEY,enabled?"on":"off")},[enabled]);
  useEffect(()=>{const toggle=()=>setEnabled(value=>!value);window.addEventListener("pcr:toggle-effects",toggle);return()=>window.removeEventListener("pcr:toggle-effects",toggle)},[]);
  useEffect(()=>{if(!enabled)return;let frame=0;const move=(event:PointerEvent)=>{cancelAnimationFrame(frame);frame=requestAnimationFrame(()=>{document.documentElement.style.setProperty("--cursor-x",`${event.clientX}px`);document.documentElement.style.setProperty("--cursor-y",`${event.clientY}px`)})};window.addEventListener("pointermove",move,{passive:true});return()=>{cancelAnimationFrame(frame);window.removeEventListener("pointermove",move)}},[enabled]);
  if(pathname.startsWith("/admin"))return null;
  return <div className="premium-effects" aria-hidden="true"><div className="cursor-aurora"/><div className="ambient-mesh"/><div className="cinematic-grain"/></div>;
}
