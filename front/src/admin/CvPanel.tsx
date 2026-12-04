import { useEffect, useState, type FormEvent } from "react";
import { adminCv, cvUrl, deleteCv, uploadCv, type CvInfo } from "../lib/api";
import { usePrefs } from "../theme/prefs";
import { useA } from "./strings";
import { Field, PageHead, fieldErrors } from "./ui";

const MAX_BYTES = 5 * 1024 * 1024;

/* Upload, replace or remove the CV that visitors open from the site menu. */
export function CvPanel() {
  const a = useA();
  const { lang } = usePrefs();
  const [cv, setCv] = useState<CvInfo | null | undefined>(undefined); // undefined = still loading
  const [file, setFile] = useState<File | null>(null);
  const [error, setError] = useState("");
  const [note, setNote] = useState("");
  const [busy, setBusy] = useState(false);

  useEffect(() => { adminCv().then(setCv).catch(() => setNote(a("load_err"))); }, []); // eslint-disable-line react-hooks/exhaustive-deps

  function pick(f: File | null) {
    setNote("");
    const bad = f !== null && (f.size > MAX_BYTES || !/\.pdf$/i.test(f.name));
    setError(bad ? a("cv_bad") : "");
    setFile(bad ? null : f);
  }

  async function submit(e: FormEvent<HTMLFormElement>) {
    e.preventDefault();
    if (!file) return;
    const form = e.currentTarget;
    setBusy(true); setError(""); setNote("");
    try {
      setCv(await uploadCv(file));
      setFile(null); form.reset();
      setNote(a("saved"));
    } catch (x) {
      if (Object.keys(fieldErrors(x)).length) setError(a("cv_bad"));
      else setNote(a("net_err"));
    }
    setBusy(false);
  }

  async function remove() {
    if (!window.confirm(a("confirm_del"))) return;
    try { await deleteCv(); setCv(null); setNote(""); } catch { setNote(a("net_err")); }
  }

  if (cv === undefined) return <><PageHead title={a("nav_cv")} /><p className="ad-muted">{note || a("loading")}</p></>;

  return (
    <>
      <PageHead title={a("nav_cv")} lead={a("cv_lead")} />
      <form className="ad-card ad-form" onSubmit={submit}>
        {cv ? (
          <div>
            <strong><bdi>{cv.name}</bdi></strong>
            <p className="ad-muted">
              <bdi dir="ltr">{Math.max(1, Math.round(cv.size / 1024))} KB</bdi> · {a("cv_updated")} {new Date(cv.updated_at).toLocaleDateString(lang === "ar" ? "ar-EG" : "en-GB")}
            </p>
            <div className="ad-row">
              <a className="ad-btn" href={`${cvUrl()}?v=${encodeURIComponent(cv.updated_at)}`} target="_blank" rel="noopener">{a("cv_open")}</a>
              <button type="button" className="ad-btn" onClick={remove}>{a("del")}</button>
            </div>
          </div>
        ) : <p className="ad-muted">{a("cv_none")}</p>}

        <Field label={a("cv_pick")} hint={a("cv_hint")} error={error}>
          <input type="file" accept="application/pdf,.pdf" onChange={(e) => pick(e.target.files?.[0] ?? null)} />
        </Field>

        <div className="ad-row">
          <button className="ad-btn ad-btn--solid" disabled={busy || !file}>{busy ? a("saving") : a("cv_upload")}</button>
          {note && <span className="ad-muted" role="status">{note}</span>}
        </div>
      </form>
    </>
  );
}
