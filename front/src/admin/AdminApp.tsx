import { useCallback, useEffect, useState, type FormEvent } from "react";
import { PrefsProvider, usePrefs } from "../theme/prefs";
import { adminStats, ApiError, login, logout, me, token, type Profile, type Stats } from "../lib/api";
import { brand } from "../config/brand";
import { useA, type AKey } from "./strings";
import { PasswordInput } from "./ui";
import { Icon, type IconName } from "./icons";
import { Overview } from "./Overview";
import { ProjectsPanel } from "./ProjectsPanel";
import { KindsPanel } from "./KindsPanel";
import { MessagesPanel } from "./MessagesPanel";
import { LinksPanel } from "./LinksPanel";
import { ProfilePanel } from "./ProfilePanel";
import { CvPanel } from "./CvPanel";
import "./admin.css";
import "./select.css";

export type Page = "overview" | "projects" | "kinds" | "messages" | "links" | "cv" | "profile";
const NAV: { id: Page; icon: IconName; label: AKey }[] = [
  { id: "overview", icon: "home", label: "nav_overview" },
  { id: "projects", icon: "folder", label: "nav_projects" },
  { id: "kinds", icon: "tag", label: "nav_kinds" },
  { id: "messages", icon: "mail", label: "nav_messages" },
  { id: "links", icon: "link", label: "nav_links" },
  { id: "cv", icon: "file", label: "nav_cv" },
  { id: "profile", icon: "user", label: "nav_profile" },
];
const isPage = (v: string): v is Page => NAV.some((n) => n.id === v);

function Login({ onDone, expired }: { onDone: () => void; expired: boolean }) {
  const a = useA();
  const [busy, setBusy] = useState(false);
  const [err, setErr] = useState("");

  async function submit(e: FormEvent<HTMLFormElement>) {
    e.preventDefault();
    const d = new FormData(e.currentTarget);
    setBusy(true); setErr("");
    try {
      const r = await login(String(d.get("email")), String(d.get("password")));
      token.set(r.data.token);
      history.replaceState(null, "", "#overview"); // a fresh sign-in always starts at the overview
      onDone();
    } catch (x) {
      const s = x instanceof ApiError ? x.status : 0;
      setErr(a(s === 401 ? "bad_creds" : s === 429 ? "too_many" : "net_err"));
      setBusy(false);
    }
  }

  return (
    <main className="ad-login">
      <form className="ad-card ad-login__box" onSubmit={submit}>
        <span className="ad-logo" aria-hidden="true"><img src="/apple-touch-icon.png" alt="" width={44} height={44} /></span>
        <div>
          <h1>{a("login_title")}</h1>
          <p className="ad-muted">{a("login_sub")}</p>
        </div>
        {expired && <p className="ad-note" role="status">{a("session_expired")}</p>}
        <label className="ad-f"><span className="ad-f__l">{a("email")}</span>
          <input name="email" type="email" required autoComplete="username" dir="ltr" autoFocus />
        </label>
        <label className="ad-f"><span className="ad-f__l">{a("password")}</span>
          <PasswordInput name="password" required autoComplete="current-password" />
        </label>
        {err && <p className="ad-err" role="alert">{err}</p>}
        <button className="ad-btn ad-btn--solid ad-btn--block" disabled={busy}>{busy ? a("signing_in") : a("sign_in")}</button>
      </form>
    </main>
  );
}

function Shell({ user, onUser, onOut }: { user: Profile; onUser: (p: Profile) => void; onOut: () => void }) {
  const a = useA();
  const { toggleLang, toggleTheme, theme, lang } = usePrefs();
  const [page, setPage] = useState<Page>(() => (isPage(location.hash.slice(1)) ? (location.hash.slice(1) as Page) : "overview"));
  const [open, setOpen] = useState(false);
  const [stats, setStats] = useState<Stats | null>(null);

  // the badge polls the light stats; the overview also asks for the latest messages
  const refresh = useCallback(() => { adminStats(page === "overview").then(setStats).catch(() => { /* badge only */ }); }, [page]);
  // keep the badge fresh: on every page change, when the tab regains focus, and every 30s while it is visible
  useEffect(refresh, [refresh]);
  useEffect(() => {
    const tick = () => { if (document.visibilityState === "visible") refresh(); };
    const id = window.setInterval(tick, 30_000);
    document.addEventListener("visibilitychange", tick);
    window.addEventListener("focus", tick);
    return () => { clearInterval(id); document.removeEventListener("visibilitychange", tick); window.removeEventListener("focus", tick); };
  }, [refresh]);

  const go = useCallback((p: Page) => { setPage(p); setOpen(false); history.replaceState(null, "", `#${p}`); window.scrollTo({ top: 0 }); }, []);

  async function out() {
    try { await logout(); } catch { /* token may already be dead */ }
    token.clear();
    history.replaceState(null, "", location.pathname);
    onOut();
  }

  const nav = NAV.find((n) => n.id === page)!;

  return (
    <div className="ad-shell" data-open={open || undefined}>
      <aside className="ad-side" aria-label={a("title")}>
        <div className="ad-side__brand">
          <span className="ad-logo"><img src="/apple-touch-icon.png" alt="" width={40} height={40} /></span>
          <div><strong>{brand.name[lang]}</strong><small className="ad-muted">{a("title")}</small></div>
        </div>

        <nav className="ad-nav">
          {NAV.map((n) => (
            <button key={n.id} className="ad-nav__i" aria-current={page === n.id ? "page" : undefined} onClick={() => go(n.id)}>
              <Icon name={n.icon} />
              <span>{a(n.label)}</span>
              {n.id === "messages" && !!stats?.messages_new && <b className="ad-pill">{stats.messages_new}</b>}
            </button>
          ))}
        </nav>

        <div className="ad-side__foot">
          <a className="ad-nav__i" href="/" target="_blank" rel="noopener"><Icon name="external" /><span>{a("back_site")}</span></a>
          <div className="ad-tools">
            <button className="ad-icon" onClick={toggleTheme} aria-label="Theme"><Icon name={theme === "dark" ? "moon" : "sun"} /></button>
            <button className="ad-icon ad-icon--txt" onClick={toggleLang}>{lang === "ar" ? "EN" : "AR"}</button>
            <button className="ad-icon" onClick={out} aria-label={a("sign_out")} title={a("sign_out")}><Icon name="logout" /></button>
          </div>
          <button className="ad-me" onClick={() => go("profile")}>
            <span className="ad-avatar" aria-hidden="true">{user.name.slice(0, 1).toUpperCase()}</span>
            <span className="ad-me__t"><strong>{user.name}</strong><small className="ad-muted" dir="ltr">{user.email}</small></span>
          </button>
        </div>
      </aside>
      {open && <button className="ad-scrim" aria-label={a("menu")} onClick={() => setOpen(false)} />}

      <div className="ad-body">
        <div className="ad-top">
          <button className="ad-icon" onClick={() => setOpen(true)} aria-label={a("menu")}><Icon name="menu" /></button>
          <strong>{a(nav.label)}</strong>
        </div>
        <main className="ad-main">
          {page === "overview" && <Overview name={user.name} stats={stats} go={go} />}
          {page === "projects" && <ProjectsPanel go={go} onChange={refresh} />}
          {page === "kinds" && <KindsPanel />}
          {page === "messages" && <MessagesPanel onChange={refresh} />}
          {page === "links" && <LinksPanel />}
          {page === "cv" && <CvPanel />}
          {page === "profile" && <ProfilePanel user={user} onSaved={onUser} />}
        </main>
      </div>
    </div>
  );
}

function Gate() {
  const [auth, setAuth] = useState<"checking" | "out" | "in">(token.get() ? "checking" : "out");
  const [user, setUser] = useState<Profile | null>(null);
  const [expired, setExpired] = useState(false);

  useEffect(() => {
    // never let search engines index the dashboard
    document.querySelector<HTMLMetaElement>('meta[name="robots"]')?.setAttribute("content", "noindex, nofollow");
    document.title = "Dashboard";
  }, []);

  const check = useCallback(() => {
    me().then((r) => { setUser(r.data); setAuth("in"); }).catch(() => { token.clear(); setAuth("out"); });
  }, []);
  useEffect(() => { if (auth === "checking") check(); }, [auth, check]);

  useEffect(() => {
    /* any API call answered 401 (token expired, revoked, password changed elsewhere): back to the login page */
    const off = () => { history.replaceState(null, "", location.pathname); setExpired(true); setAuth("out"); };
    window.addEventListener("admin:signed-out", off);
    return () => window.removeEventListener("admin:signed-out", off);
  }, []);

  if (auth === "checking") return <p className="ad-center">…</p>;
  if (auth === "in" && user) return <Shell user={user} onUser={setUser} onOut={() => setAuth("out")} />;
  return <Login expired={expired} onDone={() => { setExpired(false); setAuth("checking"); }} />;
}

export default function AdminApp() {
  return <PrefsProvider><Gate /></PrefsProvider>;
}
