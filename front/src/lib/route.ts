import type { Lang } from "../i18n/strings";

/* The public site has few addresses, so no router library:
   /  /en  /projects/{slug}  /en/projects/{slug}. Moving between pages is an ordinary link. */
const path = () => (typeof window === "undefined" ? "/" : window.location.pathname);

export const projectSlug = (p = path()): string | null => {
  const m = p.match(/^(?:\/en)?\/projects\/([^/]+)\/?$/);
  return m ? decodeURIComponent(m[1]) : null;
};

export const isEnPath = (p = path()) => /^\/en(\/|$)/.test(p);
export const isPublicPage = (p = path()) => /^\/(en\/?)?$/.test(p) || projectSlug(p) !== null;

/** The same page in the given language. */
export function localizedPath(lang: Lang, p = path()) {
  const base = p.replace(/^\/en(?=\/|$)/, "") || "/";
  return lang === "ar" ? base : base === "/" ? "/en" : `/en${base}`;
}

export const homePath = (lang: Lang) => (lang === "en" ? "/en" : "/");
export const projectPath = (slug: string, lang: Lang) => `${lang === "en" ? "/en" : ""}/projects/${slug}`;
