import { useEffect, useState } from "react";
import { brand } from "../config/brand";
import { cvUrl } from "../lib/api";
import { homePath, localizedPath, projectSlug } from "../lib/route";
import { useSettings } from "../lib/useSettings";
import { usePrefs } from "../theme/prefs";

const links = [
  { href: "#top", k: "nav_home" },
  { href: "#work", k: "nav_work" },
  { href: "#solutions", k: "nav_solutions" },
  { href: "#about", k: "nav_about" },
  { href: "#contact", k: "nav_contact" },
] as const;

function MoonIcon() {
  return (
    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" strokeWidth="1.8" strokeLinecap="round" strokeLinejoin="round" aria-hidden="true">
      <path d="M20 14.5A8.5 8.5 0 1 1 9.5 4 6.5 6.5 0 0 0 20 14.5z" />
    </svg>
  );
}
function AutoIcon() {
  return (
    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" strokeWidth="1.8" strokeLinecap="round" strokeLinejoin="round" aria-hidden="true">
      <rect x="3" y="4" width="18" height="12" rx="1.5" />
      <path d="M8 20h8M12 16v4" />
    </svg>
  );
}
function SunIcon() {
  return (
    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" strokeWidth="1.8" strokeLinecap="round" aria-hidden="true">
      <circle cx="12" cy="12" r="4" />
      <path d="M12 2v2M12 20v2M2 12h2M20 12h2M4.9 4.9l1.4 1.4M17.7 17.7l1.4 1.4M4.9 19.1l1.4-1.4M17.7 6.3l1.4-1.4" />
    </svg>
  );
}

export function Header() {
  const { t, lang, themePref, toggleLang, toggleTheme } = usePrefs();
  const themeLabel = themePref === "system" ? t("theme_auto") : themePref === "light" ? t("theme_light") : t("theme_dark");
  const [open, setOpen] = useState(false);
  const hasCv = Boolean(useSettings()?.cv);
  // away from the home page, the section links have to go back there first
  const onProject = projectSlug() !== null;
  const base = onProject ? homePath(lang) : "";
  const [stuck, setStuck] = useState(false);

  useEffect(() => {
    const on = () => setStuck(window.scrollY > 8);
    on();
    window.addEventListener("scroll", on, { passive: true });
    return () => window.removeEventListener("scroll", on);
  }, []);

  return (
    <header className="hd" data-stuck={stuck || undefined}>
      <div className="hd__in">
        <a className="logo" href={`${base}#top`} aria-label={brand.name[lang]}>
          <span className="logo__sq" aria-hidden="true">
            <img src="/apple-touch-icon.png" alt="" width={38} height={38} decoding="async" />
          </span>
          <span className="logo__name">{brand.name[lang]}</span>
        </a>

        <nav className="nav" data-open={open || undefined} aria-label="Primary">
          {links.map((l) => (
            <a key={l.href} href={base + l.href} onClick={() => setOpen(false)}>
              {t(l.k)}
            </a>
          ))}
          {hasCv && (
            <a className="nav__cv mono" href={cvUrl()} target="_blank" rel="noopener" onClick={() => setOpen(false)}>CV ↗</a>
          )}
        </nav>

        <div className="hd__tools">
          {/* a real link, so search engines can reach the other language; a normal click switches in place */}
          <a
            className="tool mono"
            href={localizedPath(lang === "ar" ? "en" : "ar")}
            hrefLang={lang === "ar" ? "en" : "ar"}
            aria-label="Language"
            onClick={(e) => {
              if (e.metaKey || e.ctrlKey || e.shiftKey) return; // "open in new tab" keeps working
              e.preventDefault();
              toggleLang();
            }}
          >
            {t("lang_btn")}
          </a>
          <button
            className="tool"
            type="button"
            onClick={toggleTheme}
            aria-label={themeLabel}
            title={themeLabel}
          >
            {themePref === "system" ? <AutoIcon /> : themePref === "light" ? <SunIcon /> : <MoonIcon />}
          </button>
          <button
            className="tool burger"
            type="button"
            aria-expanded={open}
            aria-label={t("menu")}
            onClick={() => setOpen((v) => !v)}
          >
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" strokeWidth="1.8" strokeLinecap="round" aria-hidden="true">
              {open ? <path d="M6 6l12 12M18 6L6 18" /> : <path d="M4 8h16M4 16h16" />}
            </svg>
          </button>
        </div>
      </div>
    </header>
  );
}
