import { useState, type FormEvent } from "react";
import { ApiError, updateProfile, type Profile } from "../lib/api";
import { useA } from "./strings";
import { Field, PageHead, PasswordInput, fieldErrors, firstError } from "./ui";

/* The owner's own account: name, sign-in email and password. */
export function ProfilePanel({ user, onSaved }: { user: Profile; onSaved: (p: Profile) => void }) {
  const a = useA();
  const [email, setEmail] = useState(user.email);
  const [errors, setErrors] = useState<Record<string, string[]>>({});
  const [note, setNote] = useState("");
  const [busy, setBusy] = useState(false);

  const emailChanged = email.trim() !== user.email;

  async function run(body: Record<string, string>, done: string, form: HTMLFormElement) {
    setBusy(true); setErrors({}); setNote("");
    try {
      onSaved(await updateProfile(body));
      setNote(done);
      form.querySelectorAll<HTMLInputElement>("input[name*=password]").forEach((i) => { i.value = ""; });
    } catch (x) {
      const fe = fieldErrors(x);
      setErrors(fe);
      setNote(Object.keys(fe).length ? a("fix_errors") : x instanceof ApiError ? x.message : a("net_err"));
    }
    setBusy(false);
  }

  function saveInfo(e: FormEvent<HTMLFormElement>) {
    e.preventDefault();
    const d = new FormData(e.currentTarget);
    const body: Record<string, string> = { name: String(d.get("name")).trim(), email: email.trim() };
    if (emailChanged) body.current_password = String(d.get("current_password") ?? "");
    run(body, a("saved"), e.currentTarget);
  }

  function savePassword(e: FormEvent<HTMLFormElement>) {
    e.preventDefault();
    const d = new FormData(e.currentTarget);
    run({
      current_password: String(d.get("current_password")),
      password: String(d.get("password")),
      password_confirmation: String(d.get("password_confirmation")),
    }, a("p_pw_done"), e.currentTarget);
  }

  return (
    <>
      <PageHead title={a("p_title")} />
      {note && <p className="ad-note" role="status">{note}</p>}

      <form className="ad-card ad-form" onSubmit={saveInfo}>
        <h2>{a("p_info")}</h2>
        <div className="ad-2">
          <Field label={a("p_name")} error={firstError(errors, "name")}>
            <input name="name" defaultValue={user.name} required />
          </Field>
          <Field label={a("p_email")} error={firstError(errors, "email")}>
            <input name="email" type="email" dir="ltr" value={email} onChange={(e) => setEmail(e.target.value)} required autoComplete="username" />
          </Field>
        </div>
        {emailChanged && (
          <Field label={a("p_current")} hint={a("p_current_hint")} error={firstError(errors, "current_password")}>
            <PasswordInput name="current_password" autoComplete="current-password" required />
          </Field>
        )}
        <div className="ad-row"><button className="ad-btn ad-btn--solid" disabled={busy}>{busy ? a("saving") : a("save")}</button></div>
      </form>

      <form className="ad-card ad-form" onSubmit={savePassword}>
        <h2>{a("p_pw_title")}</h2>
        <Field label={a("p_current")} error={firstError(errors, "current_password")}>
          <PasswordInput name="current_password" autoComplete="current-password" required />
        </Field>
        <div className="ad-2">
          <Field label={a("p_new")} hint={a("p_new_hint")} error={firstError(errors, "password")}>
            <PasswordInput name="password" autoComplete="new-password" minLength={10} required />
          </Field>
          <Field label={a("p_confirm")} hint={a("p_confirm_hint")}>
            <PasswordInput name="password_confirmation" autoComplete="new-password" required />
          </Field>
        </div>
        <div className="ad-row"><button className="ad-btn ad-btn--solid" disabled={busy}>{busy ? a("saving") : a("save")}</button></div>
      </form>
    </>
  );
}
