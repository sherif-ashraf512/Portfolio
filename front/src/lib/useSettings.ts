import { useEffect, useState } from "react";
import { getSettings, type Settings } from "./api";

/* One shared request for the whole page (Contact and Footer both read it). */
let pending: Promise<Settings> | null = null;
const load = () => (pending ??= getSettings().catch((e) => { pending = null; throw e; }));

export const PLATFORM_LABEL: Record<string, string> = {
  github: "GitHub", linkedin: "LinkedIn", x: "X", facebook: "Facebook", instagram: "Instagram", youtube: "YouTube",
  tiktok: "TikTok", telegram: "Telegram", behance: "Behance", dribbble: "Dribbble", medium: "Medium", website: "Website",
};

/** Contact email, WhatsApp and social links, as the owner set them in the dashboard. null until loaded. */
export function useSettings(): Settings | null {
  const [settings, setSettings] = useState<Settings | null>(null);
  useEffect(() => {
    let alive = true;
    load().then((s) => alive && setSettings(s)).catch(() => { /* the site works without them */ });
    return () => { alive = false; };
  }, []);
  return settings;
}

export const whatsappLink = (num: string) => `https://wa.me/${num.replace(/\D/g, "")}`;
