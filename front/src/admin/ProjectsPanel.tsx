import { useCallback, useEffect, useRef, useState } from "react";
import { adminKinds, adminProject, adminProjects, deleteProject, type AdminProject, type AdminProjectRow, type Kind, type PageMeta } from "../lib/api";
import { usePrefs } from "../theme/prefs";
import { useA } from "./strings";
import { Icon } from "./icons";
import { PageHead } from "./ui";
import { Pager, usePerPage } from "./Pager";
import { ProjectForm } from "./ProjectForm";
import type { Page } from "./AdminApp";

export function ProjectsPanel({ go, onChange }: { go: (p: Page) => void; onChange: () => void }) {
  const a = useA();
  const { lang } = usePrefs();
  const [items, setItems] = useState<AdminProjectRow[]>([]);
  const [meta, setMeta] = useState<PageMeta | null>(null);
  const [kinds, setKinds] = useState<Kind[]>([]);
  const [state, setState] = useState<"loading" | "ready" | "error">("loading");
  const [editing, setEditing] = useState<AdminProject | "new" | null>(null);
  const [opening, setOpening] = useState<string | null>(null); // slug being fetched for the edit form
  const [kind, setKind] = useState<number | "all">("all");
  const [page, setPage] = useState(1);
  const [perPage, setPerPage] = usePerPage("projects");
  const seq = useRef(0); // ignore answers that arrive after a newer request

  const load = useCallback(() => {
    const id = ++seq.current;
    setState((s) => (s === "ready" ? s : "loading")); // keep the list on screen while changing page
    Promise.all([adminProjects({ page, perPage, kindId: kind === "all" ? undefined : kind }), adminKinds()])
      .then(([p, k]) => {
        if (id !== seq.current) return;
        if (p.meta.last_page >= 1 && page > p.meta.last_page) { setPage(p.meta.last_page); return; } // deleted the last row of the last page
        setItems(p.data); setMeta(p.meta); setKinds(k); setState("ready");
      })
      .catch(() => { if (id === seq.current) setState("error"); });
  }, [page, perPage, kind]);
  useEffect(load, [load]);

  const total = kinds.reduce((n, k) => n + (k.projects_count ?? 0), 0);

  async function remove(p: AdminProjectRow) {
    if (!window.confirm(`${a("confirm_del")}\n\n${p.title}`)) return;
    await deleteProject(p.slug);
    onChange();
    load();
  }

  async function edit(p: AdminProjectRow) {
    setOpening(p.slug);
    try { setEditing(await adminProject(p.slug)); } catch { setState("error"); }
    setOpening(null);
  }

  if (editing) {
    return (
      <ProjectForm
        project={editing === "new" ? null : editing}
        kinds={kinds}
        goKinds={() => go("kinds")}
        onClose={() => setEditing(null)}
        onSaved={() => { setEditing(null); onChange(); load(); }}
      />
    );
  }

  const pickKind = (k: number | "all") => { setKind(k); setPage(1); };

  return (
    <>
      <PageHead title={a("nav_projects")}>
        <button className="ad-btn ad-btn--solid" onClick={() => setEditing("new")} disabled={state === "ready" && kinds.length === 0} title={kinds.length === 0 ? a("no_kinds_yet") : undefined}>
          <Icon name="plus" /> {a("new_project")}
        </button>
      </PageHead>

      {kinds.length > 0 && (
        <div className="ad-chips" role="group">
          <button aria-pressed={kind === "all"} onClick={() => pickKind("all")}>{a("all")} <b>{total}</b></button>
          {kinds.map((k) => (
            <button key={k.id} aria-pressed={kind === k.id} onClick={() => pickKind(k.id)}>
              {k.name[lang]} <b>{k.projects_count}</b>
            </button>
          ))}
        </div>
      )}

      {state === "loading" && <p className="ad-muted">{a("loading")}</p>}
      {state === "error" && <p className="ad-err">{a("load_err")} <button className="ad-link" onClick={load}>{a("retry")}</button></p>}
      {state === "ready" && kinds.length === 0 && <p className="ad-card ad-muted">{a("no_kinds_yet")} <button className="ad-link" onClick={() => go("kinds")}>{a("nav_kinds")}</button></p>}
      {state === "ready" && kinds.length > 0 && items.length === 0 && <p className="ad-muted">{a("no_projects")}</p>}

      <ul className="ad-list">
        {items.map((p) => (
          <li key={p.id} className="ad-card ad-item">
            {p.image_sm
              ? <img className="ad-thumb" src={p.image_sm} alt="" width={112} height={70} loading="lazy" decoding="async" />
              : <span className="ad-thumb ad-thumb--none" aria-hidden="true"><Icon name="image" /></span>}
            <div className="ad-item__main">
              <strong>{p.title}</strong>
              <span className="ad-muted">{p.kind[lang]} · {p.stack.join(", ")}</span>
              <span className="ad-badges">
                <span className="ad-badge" data-on={p.is_published || undefined}>{p.is_published ? a("published") : a("draft")}</span>
                {p.is_featured && <span className="ad-badge" data-on>{a("featured")}</span>}
                <span className="ad-badge">{a("order")} {p.sort_order}</span>
              </span>
            </div>
            <span className="ad-actions">
              {p.url && <a className="ad-icon" href={p.url} target="_blank" rel="noopener noreferrer" aria-label={p.url}><Icon name="external" /></a>}
              <button className="ad-icon" onClick={() => edit(p)} disabled={opening === p.slug} aria-label={a("edit")} title={a("edit")}><Icon name="edit" /></button>
              <button className="ad-icon ad-icon--danger" onClick={() => remove(p)} aria-label={a("del")} title={a("del")}><Icon name="trash" /></button>
            </span>
          </li>
        ))}
      </ul>

      <Pager meta={meta} page={page} perPage={perPage} onPage={setPage} onPerPage={(n) => { setPerPage(n); setPage(1); }} />
    </>
  );
}
