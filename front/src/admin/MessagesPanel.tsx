import { useCallback, useEffect, useRef, useState } from "react";
import { adminContacts, deleteContact, setContactStatus, type Contact, type ContactStatus, type PageMeta } from "../lib/api";
import { usePrefs } from "../theme/prefs";
import { useA, type AKey } from "./strings";
import { Icon } from "./icons";
import { PageHead } from "./ui";
import { Select } from "./Select";
import { Pager, usePerPage } from "./Pager";

const STATUSES: ContactStatus[] = ["new", "read", "replied", "spam"];
const digits = (s: string) => s.replace(/\D/g, "");

export function MessagesPanel({ onChange }: { onChange: () => void }) {
  const a = useA();
  const { lang } = usePrefs();
  const [filter, setFilter] = useState<ContactStatus | "all">("all");
  const [items, setItems] = useState<Contact[]>([]);
  const [meta, setMeta] = useState<PageMeta | null>(null);
  const [state, setState] = useState<"loading" | "ready" | "error">("loading");
  const [page, setPage] = useState(1);
  const [perPage, setPerPage] = usePerPage("messages");
  const seq = useRef(0); // ignore answers that arrive after a newer request

  const load = useCallback(() => {
    const id = ++seq.current;
    setState((s) => (s === "ready" ? s : "loading")); // keep the list on screen while changing page
    adminContacts({ page, perPage, status: filter === "all" ? undefined : filter })
      .then((r) => {
        if (id !== seq.current) return;
        if (r.meta.last_page >= 1 && page > r.meta.last_page) { setPage(r.meta.last_page); return; } // last row of the last page was removed
        setItems(r.data); setMeta(r.meta); setState("ready");
      })
      .catch(() => { if (id === seq.current) setState("error"); });
  }, [filter, page, perPage]);
  useEffect(load, [load]);

  async function mark(c: Contact, status: ContactStatus) {
    const r = await setContactStatus(c.id, status);
    onChange();
    // under a status filter the row no longer belongs on this page: reload instead of patching
    if (filter === "all") setItems((list) => list.map((x) => (x.id === c.id ? r.data : x)));
    else load();
  }
  async function remove(c: Contact) {
    if (!window.confirm(a("confirm_del"))) return;
    await deleteContact(c.id);
    onChange();
    load();
  }

  const when = (iso: string) => new Intl.DateTimeFormat(lang === "ar" ? "ar-EG" : "en-GB", { dateStyle: "medium", timeStyle: "short" }).format(new Date(iso));

  return (
    <>
      <PageHead title={a("nav_messages")} />

      <div className="ad-chips" role="group">
        {(["all", ...STATUSES] as const).map((s) => (
          <button key={s} aria-pressed={filter === s} onClick={() => { setFilter(s); setPage(1); }}>{a(`st_${s}` as AKey)}</button>
        ))}
      </div>

      {state === "loading" && <p className="ad-muted">{a("loading")}</p>}
      {state === "error" && <p className="ad-err">{a("load_err")} <button className="ad-link" onClick={load}>{a("retry")}</button></p>}
      {state === "ready" && items.length === 0 && <p className="ad-muted">{a("no_messages")}</p>}

      <ul className="ad-list">
        {items.map((c) => (
          <li key={c.id} className="ad-card ad-msg" data-status={c.status}>
            <div className="ad-msg__head">
              <span className="ad-avatar" aria-hidden="true">{c.name.slice(0, 1).toUpperCase()}</span>
              <div><strong>{c.name}</strong><small className="ad-muted" dir="ltr">{c.email}</small></div>
              <small className="ad-muted ad-msg__time">{when(c.created_at)}</small>
            </div>
            <p className="ad-msg__body">{c.message}</p>
            {c.read_notified_at && <small className="ad-muted">✓ {a("read_told")} · {when(c.read_notified_at)}</small>}
            {c.status === "new" && <small className="ad-muted">{a("read_will_tell")}</small>}
            <div className="ad-row ad-row--wrap">
              <span className="ad-links" dir="ltr">
                <a className="ad-btn" href={`mailto:${c.email}`}><Icon name="mail" /> Email</a>
                {c.whatsapp && digits(c.whatsapp).length >= 8 && (
                  <a className="ad-btn" href={`https://wa.me/${digits(c.whatsapp)}`} target="_blank" rel="noopener noreferrer">{a("open_wa")} · {c.whatsapp}</a>
                )}
              </span>
              <span className="ad-actions">
                <span className="ad-muted">{a("mark")}</span>
                <Select
                  compact label={a("mark")} value={c.status} onChange={(v) => mark(c, v as ContactStatus)}
                  options={STATUSES.map((s) => ({ value: s, label: a(`st_${s}` as AKey) }))}
                />
                <button className="ad-icon ad-icon--danger" onClick={() => remove(c)} aria-label={a("del")} title={a("del")}><Icon name="trash" /></button>
              </span>
            </div>
          </li>
        ))}
      </ul>

      <Pager meta={meta} page={page} perPage={perPage} onPage={setPage} onPerPage={(n) => { setPerPage(n); setPage(1); }} />
    </>
  );
}
