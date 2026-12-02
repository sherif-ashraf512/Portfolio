import { useEffect, useState, type FormEvent } from "react";
import { adminSettings, saveSettings, type Social } from "../lib/api";
import { PLATFORM_LABEL } from "../lib/useSettings";
import { useA } from "./strings";
import { Icon } from "./icons";
import { Field, PageHead, fieldErrors, firstError } from "./ui";

const MAX = 12;

/* Contact email, WhatsApp and social links. They appear in the site's contact section. */
export function LinksPanel() {
  const a = useA();
  const [loaded, setLoaded] = useState(false);
  const [email, setEmail] = useState("");
  const [whatsapp, setWhatsapp] = useState("");
  const [socials, setSocials] = useState<Social[]>([]);
  const [errors, setErrors] = useState<Record<string, string[]>>({});
  const [busy, setBusy] = useState(false);
  const [note, setNote] = useState("");

  useEffect(() => {
    adminSettings().then((s) => { setEmail(s.email ?? ""); setWhatsapp(s.whatsapp ?? ""); setSocials(s.socials); setLoaded(true); }).catch(() => setNote("!"));
  }, []);

  const used = new Set(socials.map((s) => s.platform));
  const free = Object.keys(PLATFORM_LABEL).filter((p) => !used.has(p));
  const set = (i: number, patch: Partial<Social>) => setSocials((l) => l.map((s, j) => (j === i ? { ...s, ...patch } : s)));

  async function submit(e: FormEvent) {
    e.preventDefault();
    setBusy(true); setErrors({}); setNote("");
    try {
      const r = await saveSettings({ email: email.trim() || null, whatsapp: whatsapp.trim() || null, socials: socials.filter((s) => s.url.trim()).map((s) => ({ ...s, url: s.url.trim() })) });
      setSocials(r.socials);
      setNote(a("saved"));
    } catch (x) {
      const fe = fieldErrors(x);
      setErrors(fe);
      setNote(Object.keys(fe).length ? a("fix_errors") : a("net_err"));
    }
    setBusy(false);
  }

  if (!loaded) return <><PageHead title={a("l_title")} /><p className="ad-muted">{note ? a("load_err") : a("loading")}</p></>;

  return (
    <>
      <PageHead title={a("l_title")} lead={a("l_lead")} />
      <form className="ad-card ad-form" onSubmit={submit}>
        <div className="ad-2">
          <Field label={a("l_email")} error={firstError(errors, "email")}>
            <input type="email" dir="ltr" value={email} onChange={(e) => setEmail(e.target.value)} placeholder="you@domain.com" />
          </Field>
          <Field label={a("l_whatsapp")} error={firstError(errors, "whatsapp")}>
            <input type="tel" dir="ltr" value={whatsapp} onChange={(e) => setWhatsapp(e.target.value)} placeholder={a("l_whatsapp_hint")} />
          </Field>
        </div>

        <div className="ad-f">
          <span className="ad-f__l">{a("l_socials")}</span>
          {socials.length === 0 && <p className="ad-muted">{a("l_none")}</p>}
          <ul className="ad-list">
            {socials.map((s, i) => (
              <li key={s.platform} className="ad-social">
                <span className="ad-badge ad-badge--lg">{PLATFORM_LABEL[s.platform] ?? s.platform}</span>
                <input type="url" dir="ltr" value={s.url} onChange={(e) => set(i, { url: e.target.value })} placeholder="https://" aria-label={a("l_url")} />
                <button type="button" className="ad-icon ad-icon--danger" onClick={() => setSocials((l) => l.filter((_, j) => j !== i))} aria-label={a("del")}><Icon name="trash" /></button>
                {firstError(errors, `socials.${i}.url`, `socials.${i}.platform`) && <em className="ad-err ad-social__e">{firstError(errors, `socials.${i}.url`, `socials.${i}.platform`)}</em>}
              </li>
            ))}
          </ul>

          {socials.length < MAX && free.length > 0 ? (
            <div className="ad-addrow">
              {free.map((p) => (
                <button key={p} type="button" className="ad-chipbtn" onClick={() => setSocials((l) => [...l, { platform: p, url: "" }])}>
                  <Icon name="plus" size={14} /> {PLATFORM_LABEL[p]}
                </button>
              ))}
            </div>
          ) : <small className="ad-muted">{a("l_max")}</small>}
        </div>

        <div className="ad-row">
          <button className="ad-btn ad-btn--solid" disabled={busy}>{busy ? a("saving") : a("save")}</button>
          {note && <span className="ad-muted" role="status">{note}</span>}
        </div>
      </form>
    </>
  );
}
