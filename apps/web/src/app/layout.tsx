import type { Metadata } from "next";
import { Suspense } from "react";
import "./globals.css";
import { Providers } from "./providers";
import { CityMusicPlayer } from "@/components/city-music-player";
import { SiteCommandCenter } from "@/components/site-command-center";
import { PremiumEffects } from "@/components/premium-effects";

export const metadata: Metadata = {
  metadataBase: new URL(process.env.NEXT_PUBLIC_SITE_URL ?? "http://localhost:3000"),
  title: { default: "Prestigious City Reborn", template: "%s · Prestigious City Reborn" },
  description: "The official home of Prestigious City Reborn, a serious Filipino FiveM roleplay community.",
  icons: { icon: "/prestigious-city-reborn.png" },
  openGraph: { title: "Prestigious City Reborn", description: "Your story. Your city. Your legacy.", images: ["/prestigious-city-reborn.png"] },
};

export default function RootLayout({ children }: LayoutProps<"/">) {
  return (
    <html lang="en-PH" className="h-full antialiased">
      <body className="min-h-full flex flex-col pb-20 md:pb-0"><Providers>{children}<Suspense fallback={null}><PremiumEffects/><CityMusicPlayer/><SiteCommandCenter/></Suspense></Providers></body>
    </html>
  );
}
