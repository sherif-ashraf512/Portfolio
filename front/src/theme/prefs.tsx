import { createContext, useCallback, useContext, useEffect, useMemo, useState, type ReactNode } from "react";
import { dict, type Key, type Lang } from "../i18n/strings";

export type Theme = "dark" | "light";
/** "system" = follow the device (and keep following it if the device changes) */
export type ThemePref = "system" | Theme;

type Prefs = {
  theme: Theme;              // what is actually showing
  themePref: ThemePref;      // what the visitor chose ("system" by default)
  toggleTheme: () => void;   // cycles system -> light -> dark -> system
  lang: Lang;
  toggleLang: () => void;
  t: (k: Key) => string;
  isRtl: boolean;
};

const Ctx = createContext<Prefs | null>(null);
const DARK_MQ = "(prefers-color-scheme: dark)";

function read<T extends string>(key: string, allowed: readonly T[], fallback: T): T {
  try {
    const v = localStorage.getItem(key);
    if (v && (allowed as readonly string[]).includes(v)) return v as T;
  } catch { /* storage blocked */ }
  return fallback;
}

const systemTheme = (): Theme => (window.matchMedia(DARK_MQ).matches ? "dark" : "light");

/* .switching enables the colour crossfade only while the theme is changing, never on first load */
function flash() {
  const el = document.documentElement;
  el.classList.add("switching");
  window.setTimeout(() => el.classList.remove("switching"), 600);
}

export function PrefsProvider({ children }: { children: ReactNode }) {
  const [themePref, setThemePref] = useState<ThemePref>(() => read<ThemePref>("theme", ["system", "dark", "light"], "system"));
  const [system, setSystem] = useState<Theme>(systemTheme);
  const [lang, setLang] = useState<Lang>(() => read("lang", ["ar", "en"], "ar"));

  const theme: Theme = themePref === "system" ? system : themePref;

  /* follow the device live: if the OS flips to dark at sunset, so does the site */
  useEffect(() => {
    const mq = window.matchMedia(DARK_MQ);
    const on = () => { flash(); setSystem(mq.matches ? "dark" : "light"); };
    mq.addEventListener("change", on);
    return () => mq.removeEventListener("change", on);
  }, []);

  useEffect(() => {
    document.documentElement.dataset.theme = theme;
    try {
      if (themePref === "system") localStorage.removeItem("theme");
      else localStorage.setItem("theme", themePref);
    } catch { /* ignore */ }
  }, [theme, themePref]);

  useEffect(() => {
    const el = document.documentElement;
    el.lang = lang;
    el.dir = lang === "ar" ? "rtl" : "ltr";
    try { localStorage.setItem("lang", lang); } catch { /* ignore */ }

    /* keep the tab title and the search/share description in the visitor's language */
    document.title = dict[lang].seo_title;
    document.querySelector('meta[name="description"]')?.setAttribute("content", dict[lang].seo_desc);
    document.querySelector('meta[property="og:locale"]')?.setAttribute("content", lang === "ar" ? "ar_EG" : "en_US");
  }, [lang]);

  const toggleTheme = useCallback(() => {
    flash();
    setThemePref((v) => (v === "system" ? "light" : v === "light" ? "dark" : "system"));
  }, []);
  const toggleLang = useCallback(() => setLang((v) => (v === "ar" ? "en" : "ar")), []);
  const t = useCallback((k: Key) => dict[lang][k], [lang]);

  const value = useMemo(
    () => ({ theme, themePref, toggleTheme, lang, toggleLang, t, isRtl: lang === "ar" }),
    [theme, themePref, toggleTheme, lang, toggleLang, t],
  );
  return <Ctx.Provider value={value}>{children}</Ctx.Provider>;
}

export function usePrefs(): Prefs {
  const v = useContext(Ctx);
  if (!v) throw new Error("usePrefs must be used inside <PrefsProvider>");
  return v;
}
