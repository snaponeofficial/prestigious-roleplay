"use client";

import { ChevronDown, ChevronUp, ListMusic, Pause, Play, Repeat2, Shuffle, SkipBack, SkipForward, Volume2, VolumeX } from "lucide-react";
import Image from "next/image";
import { usePathname } from "next/navigation";
import { useEffect, useRef, useState } from "react";

const TRACK_URL = "/audio/prestlegacy.mp3";
const DEFAULT_VOLUME = 0.5;
const VOLUME_STORAGE_KEY = "pcr-music-volume-v2";
const PLAYBACK_STORAGE_KEY = "pcr-music-playback-v1";

export function CityMusicPlayer() {
  const pathname = usePathname();
  const audioRef = useRef<HTMLAudioElement>(null);
  const autoStartPending = useRef(true);
  const [playing, setPlaying] = useState(false);
  const [muted, setMuted] = useState(false);
  const [volume, setVolume] = useState(DEFAULT_VOLUME);
  const [currentTime, setCurrentTime] = useState(0);
  const [duration, setDuration] = useState(0);
  const [expanded, setExpanded] = useState(false);

  useEffect(() => {
    const audio = audioRef.current;
    if (!audio) return;

    const savedValue = window.localStorage.getItem(VOLUME_STORAGE_KEY);
    const savedVolume = savedValue === null ? Number.NaN : Number(savedValue);
    const nextVolume = Number.isFinite(savedVolume) && savedVolume >= 0 && savedVolume <= 1 ? savedVolume : DEFAULT_VOLUME;
    setVolume(nextVolume);
    audio.volume = nextVolume;
    const savedPlayback = window.localStorage.getItem(PLAYBACK_STORAGE_KEY);

    if (savedPlayback === "paused") {
      autoStartPending.current = false;
      return;
    }

    const unlockAudio = () => {
      if (!autoStartPending.current || pathname.startsWith("/admin")) return;
      audio.muted = false;
      setMuted(false);
      void audio.play().then(() => {
        autoStartPending.current = false;
        setPlaying(true);
      }).catch(() => undefined);
    };

    void audio.play().then(() => {
      autoStartPending.current = false;
      setPlaying(true);
    }).catch(() => {
      // Start muted when the browser rejects audible autoplay, then restore
      // the configured volume during the visitor's first interaction.
      audio.muted = true;
      setMuted(true);
      void audio.play().then(() => setPlaying(true)).catch(() => undefined);
    });
    document.addEventListener("pointerdown", unlockAudio, { capture: true });
    document.addEventListener("keydown", unlockAudio, { capture: true });
    return () => {
      document.removeEventListener("pointerdown", unlockAudio, { capture: true });
      document.removeEventListener("keydown", unlockAudio, { capture: true });
    };
  }, [pathname]);

  useEffect(() => {
    const audio = audioRef.current;
    if (!audio || !pathname.startsWith("/admin")) return;
    audio.pause();
    setPlaying(false);
  }, [pathname]);

  if (pathname.startsWith("/admin")) return <audio ref={audioRef} src={TRACK_URL} loop preload="auto"/>;

  function togglePlayback() {
    const audio = audioRef.current;
    if (!audio) return;
    autoStartPending.current = false;
    if (audio.paused) {
      window.localStorage.setItem(PLAYBACK_STORAGE_KEY, "playing");
      void audio.play().then(() => setPlaying(true));
    } else {
      audio.pause();
      setPlaying(false);
      window.localStorage.setItem(PLAYBACK_STORAGE_KEY, "paused");
    }
  }

  function changeVolume(nextVolume: number) {
    const audio = audioRef.current;
    if (!audio) return;
    audio.volume = nextVolume;
    audio.muted = false;
    setVolume(nextVolume);
    setMuted(false);
    window.localStorage.setItem(VOLUME_STORAGE_KEY, String(nextVolume));
  }

  function toggleMute() {
    const audio = audioRef.current;
    if (!audio) return;
    audio.muted = !audio.muted;
    setMuted(audio.muted);
  }

  function seek(nextTime: number) {
    const audio = audioRef.current;
    if (!audio) return;
    audio.currentTime = nextTime;
    setCurrentTime(nextTime);
  }

  function restart() {
    const audio = audioRef.current;
    if (!audio) return;
    audio.currentTime = 0;
    setCurrentTime(0);
    if (audio.paused) {
      window.localStorage.setItem(PLAYBACK_STORAGE_KEY, "playing");
      void audio.play();
    }
  }

  return <>
    <audio
      ref={audioRef}
      src={TRACK_URL}
      autoPlay
      loop
      playsInline
      preload="auto"
      onPlay={() => setPlaying(true)}
      onPause={() => setPlaying(false)}
      onTimeUpdate={(event) => setCurrentTime(event.currentTarget.currentTime)}
      onLoadedMetadata={(event) => setDuration(event.currentTarget.duration)}
    />
    <aside className={`fixed inset-x-3 bottom-20 z-40 overflow-hidden rounded-2xl border border-pink-300/15 bg-[#090b12]/95 shadow-[0_24px_70px_rgba(0,0,0,.62),0_0_34px_rgba(236,72,153,.08)] backdrop-blur-2xl transition-all duration-300 sm:bottom-5 sm:left-5 sm:right-auto sm:w-[370px] ${expanded?"":"sm:w-[350px]"}`} aria-label="Background music player">
      {expanded && <div className="border-b border-white/[.08] p-4">
        <div className="relative aspect-square overflow-hidden rounded-2xl border border-pink-300/15 bg-[radial-gradient(circle_at_50%_30%,rgba(236,72,153,.22),transparent_42%),#0d0c13]">
          <Image src="/prestigious-city-reborn.png" alt="Prestigious City Reborn" fill className="object-cover" sizes="338px"/>
          <div className="absolute inset-0 bg-gradient-to-t from-black/70 via-transparent to-transparent"/>
          <div className="absolute inset-x-0 bottom-0 p-5"><p className="font-display text-2xl font-semibold">Prestlegacy</p><p className="mt-1 text-sm text-zinc-400">Prestigious City Reborn OST</p></div>
        </div>
        <div className="mt-5">
          <input className="music-slider w-full" type="range" min={0} max={duration || 0} step={0.1} value={Math.min(currentTime, duration || 0)} onChange={(event) => seek(Number(event.target.value))} aria-label="Track progress"/>
          <div className="mt-2 flex justify-between text-[11px] tabular-nums text-zinc-500"><span>{formatTime(currentTime)}</span><span>{formatTime(duration)}</span></div>
        </div>
        <div className="mt-4 flex items-center justify-between px-1">
          <button type="button" className="player-icon-button" aria-label="Shuffle"><Shuffle size={17}/></button>
          <button type="button" onClick={restart} className="player-icon-button" aria-label="Restart track"><SkipBack size={19} fill="currentColor"/></button>
          <button type="button" onClick={togglePlayback} className="grid size-14 place-items-center rounded-full bg-gradient-to-br from-pink-500 to-fuchsia-700 text-white shadow-[0_10px_30px_rgba(236,72,153,.3)] transition hover:scale-105" aria-label={playing ? "Pause Prestlegacy" : "Play Prestlegacy"}>{playing?<Pause size={21} fill="currentColor"/>:<Play className="ml-1" size={21} fill="currentColor"/>}</button>
          <button type="button" onClick={restart} className="player-icon-button" aria-label="Replay track"><SkipForward size={19} fill="currentColor"/></button>
          <button type="button" className="player-icon-button text-pink-300" aria-label="Repeat enabled"><Repeat2 size={18}/></button>
        </div>
        <div className="mt-5 flex items-center gap-3 border-t border-white/[.08] pt-4">
          <button type="button" onClick={toggleMute} className="player-icon-button" aria-label={muted?"Unmute music":"Mute music"}>{muted||volume===0?<VolumeX size={17}/>:<Volume2 size={17}/>}</button>
          <input className="music-slider min-w-0 flex-1" type="range" min={0} max={1} step={0.01} value={muted?0:volume} onChange={(event)=>changeVolume(Number(event.target.value))} aria-label="Music volume"/>
          <span className="w-9 text-right text-xs tabular-nums text-zinc-500">{Math.round((muted?0:volume)*100)}%</span>
          <ListMusic className="text-zinc-500" size={17}/>
        </div>
      </div>}
      <div className="flex items-center gap-3 p-3">
        <div className="relative size-12 shrink-0 overflow-hidden rounded-xl border border-pink-300/15 bg-[#18111d]"><Image src="/prestigious-city-reborn.png" alt="" fill className="object-cover" sizes="48px"/></div>
        <button type="button" onClick={()=>setExpanded(!expanded)} className="min-w-0 flex-1 text-left"><p className="truncate text-sm font-semibold text-white">Prestlegacy</p><p className="mt-1 truncate text-xs text-zinc-500">Prestigious City Reborn OST</p></button>
        <button type="button" onClick={togglePlayback} className="grid size-11 shrink-0 place-items-center rounded-full bg-pink-500 text-white shadow-[0_8px_25px_rgba(236,72,153,.24)] transition hover:bg-pink-400" aria-label={playing?"Pause Prestlegacy":"Play Prestlegacy"}>{playing?<Pause size={17} fill="currentColor"/>:<Play className="ml-0.5" size={17} fill="currentColor"/>}</button>
        <button type="button" onClick={()=>setExpanded(!expanded)} className="player-icon-button" aria-expanded={expanded} aria-label={expanded?"Collapse music player":"Expand music player"}>{expanded?<ChevronDown size={18}/>:<ChevronUp size={18}/>}</button>
      </div>
    </aside>
  </>;
}

function formatTime(seconds: number) {
  if (!Number.isFinite(seconds) || seconds <= 0) return "0:00";
  const minutes = Math.floor(seconds / 60);
  return `${minutes}:${Math.floor(seconds % 60).toString().padStart(2, "0")}`;
}
