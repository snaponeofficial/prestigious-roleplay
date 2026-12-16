"use client";

import { Music2, Pause, Play, Volume2, VolumeX } from "lucide-react";
import { usePathname } from "next/navigation";
import { useEffect, useRef, useState } from "react";

const TRACK_URL = "/audio/prestlegacy.mp3";
const DEFAULT_VOLUME = 0.5;
const VOLUME_STORAGE_KEY = "pcr-music-volume-v2";

export function CityMusicPlayer() {
  const pathname = usePathname();
  const audioRef = useRef<HTMLAudioElement>(null);
  const autoStartPending = useRef(true);
  const [playing, setPlaying] = useState(false);
  const [muted, setMuted] = useState(false);
  const [volume, setVolume] = useState(DEFAULT_VOLUME);
  const [currentTime, setCurrentTime] = useState(0);
  const [duration, setDuration] = useState(0);

  useEffect(() => {
    const audio = audioRef.current;
    if (!audio) return;

    const savedValue = window.localStorage.getItem(VOLUME_STORAGE_KEY);
    const savedVolume = savedValue === null ? Number.NaN : Number(savedValue);
    const nextVolume = Number.isFinite(savedVolume) && savedVolume >= 0 && savedVolume <= 1 ? savedVolume : DEFAULT_VOLUME;
    setVolume(nextVolume);
    audio.volume = nextVolume;

    const tryAutoStart = () => {
      if (!autoStartPending.current || pathname.startsWith("/admin")) return;
      void audio.play().then(() => {
        autoStartPending.current = false;
        setPlaying(true);
      }).catch(() => {
        // Browsers commonly require one pointer or keyboard interaction first.
      });
    };

    tryAutoStart();
    document.addEventListener("pointerdown", tryAutoStart, { capture: true });
    document.addEventListener("keydown", tryAutoStart, { capture: true });
    return () => {
      document.removeEventListener("pointerdown", tryAutoStart, { capture: true });
      document.removeEventListener("keydown", tryAutoStart, { capture: true });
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
      void audio.play().then(() => setPlaying(true));
    } else {
      audio.pause();
      setPlaying(false);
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

  return <>
    <audio
      ref={audioRef}
      src={TRACK_URL}
      autoPlay
      loop
      preload="auto"
      onPlay={() => setPlaying(true)}
      onPause={() => setPlaying(false)}
      onTimeUpdate={(event) => setCurrentTime(event.currentTarget.currentTime)}
      onLoadedMetadata={(event) => setDuration(event.currentTarget.duration)}
    />
    <aside className="fixed inset-x-3 bottom-3 z-40 rounded-2xl border border-white/10 bg-[#0d0b13]/90 p-3 shadow-[0_20px_60px_rgba(0,0,0,.55),0_0_32px_rgba(236,72,153,.08)] backdrop-blur-2xl sm:left-auto sm:right-5 sm:w-[390px]" aria-label="Background music player">
      <div className="flex items-center gap-3">
        <button type="button" onClick={togglePlayback} className="grid size-11 shrink-0 place-items-center rounded-xl border border-pink-300/25 bg-gradient-to-br from-pink-500/25 to-purple-600/20 text-pink-100 transition hover:border-pink-300/50 hover:from-pink-500/35" aria-label={playing ? "Pause Prestlegacy" : "Play Prestlegacy"}>
          {playing ? <Pause size={18} fill="currentColor"/> : <Play className="ml-0.5" size={18} fill="currentColor"/>}
        </button>
        <div className="min-w-0 flex-1">
          <div className="flex items-center gap-2"><Music2 size={13} className="shrink-0 text-pink-400"/><p className="truncate text-sm font-semibold text-white">Prestlegacy</p><span className="ml-auto text-[10px] font-semibold uppercase tracking-[.13em] text-zinc-500">City radio</span></div>
          <div className="mt-2 flex items-center gap-2">
            <span className="w-8 text-[10px] tabular-nums text-zinc-500">{formatTime(currentTime)}</span>
            <input className="music-slider min-w-0 flex-1" type="range" min={0} max={duration || 0} step={0.1} value={Math.min(currentTime, duration || 0)} onChange={(event) => seek(Number(event.target.value))} aria-label="Track progress"/>
            <span className="w-8 text-right text-[10px] tabular-nums text-zinc-500">{formatTime(duration)}</span>
          </div>
        </div>
        <button type="button" onClick={toggleMute} className="grid size-9 shrink-0 place-items-center rounded-lg text-zinc-400 transition hover:bg-white/5 hover:text-pink-200" aria-label={muted ? "Unmute music" : "Mute music"}>{muted || volume === 0 ? <VolumeX size={17}/> : <Volume2 size={17}/>}</button>
      </div>
      <div className="mt-2 flex items-center gap-3 pl-14">
        <span className="text-[10px] uppercase tracking-[.14em] text-zinc-600">Volume</span>
        <input className="music-slider flex-1" type="range" min={0} max={1} step={0.01} value={muted ? 0 : volume} onChange={(event) => changeVolume(Number(event.target.value))} aria-label="Music volume"/>
      </div>
    </aside>
  </>;
}

function formatTime(seconds: number) {
  if (!Number.isFinite(seconds) || seconds <= 0) return "0:00";
  const minutes = Math.floor(seconds / 60);
  return `${minutes}:${Math.floor(seconds % 60).toString().padStart(2, "0")}`;
}
