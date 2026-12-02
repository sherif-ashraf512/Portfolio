import { useCallback, useEffect, useState, type FormEvent } from "react";
import { ApiError, adminKinds, createKind, deleteKind, updateKind, type Kind } from "../lib/api";
import { useA } from "./strings";
import { Icon } from "./icons";
import { PageHead, fieldErrors, firstError } from "./ui";

/* The owner's list of project kinds. Projects pick from it, and the site's filter chips are built from it
   (a kind with no published project is hidden from visitors automatically). */
export function KindsPanel() {
  const a = useA();
  const [items, setItems] = useState<Kind[]>([]);
  const [state, setState] = useState<"loading" | "ready" | "error">("loading");
  const [errors, setErrors] = useState<Record<string, string[]>>({});
  const [note, setNote] = useState("");

  const load = useCallback(() => {
    adminKinds().then((k) => { setItems(k); setState("ready"); }).catch(() => setState("error"));
  }, []);
  useEffect(load, [load]);

  async function add(e: FormEvent<HTMLFormElement>) {
    e.preventDefault();
    const form = e.currentTarget;
    const d = new FormData(form);
    setErrors({}); setNote("");
    try {
      await createKind({ ar: String(d.get("ar")).trim(), en: String(d.get("en")).trim() }, items.length + 1);
      form.reset();
      load();
    } catch (x) { setErrors(fieldErrors(x)); }
  }

  async function save(k: Kind, form: HTMLFormElement) {
    const d = new FormData(form);
    setErrors({}); setNote("");
    try {
      await updateKind(k.id, { ar: String(d.get("ar")).trim(), en: String(d.get("en")).trim() }, Number(d.get("order")) || 0);
      setNote(a("saved"));
      load();
    } catch (x) { setErrors(fieldErrors(x)); }
  }

  async function remove(k: Kind) {
    if (!window.confirm(`${a("confirm_del")}\n\n${k.name.en}`)) return;
    try { await deleteKind(k.id); load(); } catch (x) { setNote(x instanceof ApiError ? a("k_in_use") : a("net_err")); }
  }

  return (
    <>
      <PageHead title={a("k_title")} lead={a("k_lead")} />

      <form className="ad-card ad-kindadd" onSubmit={add}>
        <label className="ad-f"><span className="ad-f__l">{a("k_name_ar")}</span><input name="ar" required /></label>
        <label className="ad-f"><span className="ad-f__l">{a("k_name_en")}</span><input name="en" dir="ltr" required /></label>
        <button className="ad-btn ad-btn--solid"><Icon name="plus" /> {a("k_add")}</button>
      </form>
      {(firstError(errors, "name.ar", "name.en", "name")) && <p className="ad-err">{firstError(errors, "name.ar", "name.en", "name")}</p>}

      {state === "loading" && <p className="ad-muted">{a("loading")}</p>}
      {state === "error" && <p className="ad-err">{a("load_err")} <button className="ad-link" onClick={load}>{a("retry")}</button></p>}
      {state === "ready" && items.length === 0 && <p className="ad-muted">{a("k_empty")}</p>}
      {note && <p className="ad-muted" role="status">{note}</p>}

      <ul className="ad-list">
        {items.map((k) => {
          const live = (k.published_count ?? 0) > 0;
          return (
            <li key={k.id}>
              <form className="ad-card ad-kind" onSubmit={(e) => { e.preventDefault(); save(k, e.currentTarget); }}>
                <input name="ar" defaultValue={k.name.ar} aria-label={a("k_name_ar")} required />
                <input name="en" dir="ltr" defaultValue={k.name.en} aria-label={a("k_name_en")} required />
                <input name="order" type="number" min={0} dir="ltr" defaultValue={k.sort_order} aria-label={a("order")} className="ad-kind__n" />
                <span className="ad-badge" data-on={live || undefined} title={live ? a("k_live") : a("k_hidden")}>
                  {k.published_count ?? 0}/{k.projects_count ?? 0} {a("k_projects")}
                </span>
                <span className="ad-actions">
                  <button className="ad-icon" aria-label={a("save")} title={a("save")}><Icon name="check" /></button>
                  <button type="button" className="ad-icon ad-icon--danger" aria-label={a("del")} title={(k.projects_count ?? 0) > 0 ? a("k_in_use") : a("del")}
                    disabled={(k.projects_count ?? 0) > 0} onClick={() => remove(k)}><Icon name="trash" /></button>
                </span>
              </form>
            </li>
          );
        })}
      </ul>
    </>
  );
}
