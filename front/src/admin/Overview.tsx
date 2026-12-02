import type { Stats } from "../lib/api";
import { usePrefs } from "../theme/prefs";
import { useA } from "./strings";
import { Icon } from "./icons";
import { PageHead } from "./ui";
import type { Page } from "./AdminApp";

export function Overview({ name, stats, go }: { name: string; stats: Stats | null; go: (p: Page) => void }) {
  const a = useA();
  const { lang } = usePrefs();
  const when = (iso: string) => new Intl.DateTimeFormat(lang === "ar" ? "ar-EG" : "en-GB", { dateStyle: "medium", timeStyle: "short" }).format(new Date(iso));

  const cards: { n: number | string; label: string; to: Page; hot?: boolean }[] = [
    { n: stats?.projects ?? "–", label: a("ov_projects"), to: "projects" },
    { n: stats?.published ?? "–", label: a("ov_published"), to: "projects" },
    { n: stats?.messages ?? "–", label: a("ov_messages"), to: "messages" },
    { n: stats?.messages_new ?? "–", label: a("ov_new"), to: "messages", hot: !!stats?.messages_new },
  ];

  return (
    <>
      <PageHead title={`${a("hello")}، ${name}`} />

      <section className="ad-stats">
        {cards.map((c) => (
          <button key={c.label} className="ad-card ad-stat" data-hot={c.hot || undefined} onClick={() => go(c.to)}>
            <strong>{c.n}</strong>
            <span className="ad-muted">{c.label}</span>
          </button>
        ))}
      </section>

      <div className="ad-grid2">
        <section className="ad-card">
          <div className="ad-row"><h2>{a("ov_recent")}</h2><button className="ad-link" onClick={() => go("messages")}>{a("see_all")}</button></div>
          {stats?.recent_messages && stats.recent_messages.length === 0 && <p className="ad-muted">{a("ov_nomsg")}</p>}
          <ul className="ad-recent">
            {stats?.recent_messages?.map((m) => (
              <li key={m.id} data-new={m.status === "new" || undefined}>
                <span className="ad-avatar" aria-hidden="true">{m.name.slice(0, 1).toUpperCase()}</span>
                <div><strong>{m.name}</strong><p className="ad-clip">{m.message}</p></div>
                <small className="ad-muted">{when(m.created_at)}</small>
              </li>
            ))}
          </ul>
        </section>

        <section className="ad-card">
          <h2>{a("ov_quick")}</h2>
          <div className="ad-quick">
            <button className="ad-btn" onClick={() => go("projects")}><Icon name="plus" /> {a("new_project")}</button>
            <button className="ad-btn" onClick={() => go("kinds")}><Icon name="tag" /> {a("nav_kinds")}</button>
            <button className="ad-btn" onClick={() => go("links")}><Icon name="link" /> {a("nav_links")}</button>
            <button className="ad-btn" onClick={() => go("profile")}><Icon name="user" /> {a("nav_profile")}</button>
          </div>
        </section>
      </div>
    </>
  );
}
