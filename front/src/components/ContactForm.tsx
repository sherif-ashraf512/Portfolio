import { useState, type FormEvent } from "react";
import { ApiError, sendContact } from "../lib/api";
import { usePrefs } from "../theme/prefs";
import type { Key } from "../i18n/strings";

type Status = "idle" | "sending" | "ok" | "rate" | "error";
type Errors = Partial<Record<"name" | "email" | "phone" | "message", Key>>;

const EMAIL_RE = /^[^\s@]+@[^\s@]+\.[^\s@]+$/;
const PHONE_RE = /^\+?[\d\s().-]{7,20}$/;   // loose on purpose: spaces, dashes and brackets are fine

/* Contact form: validates in the browser, then POSTs to the Laravel API (/contact).
   The API validates again, rate-limits, stores the message and emails the owner. */
export function ContactForm() {
  const { t, lang } = usePrefs();
  const [status, setStatus] = useState<Status>("idle");
  const [errors, setErrors] = useState<Errors>({});

  async function onSubmit(e: FormEvent<HTMLFormElement>) {
    e.preventDefault();
    const form = e.currentTarget;
    const data = new FormData(form);

    /* honeypot: real people never see this field */
    if (String(data.get("website") ?? "") !== "") return;

    const name = String(data.get("name") ?? "").trim();
    const email = String(data.get("email") ?? "").trim();
    const phone = String(data.get("phone") ?? "").trim();
    const message = String(data.get("message") ?? "").trim();

    const next: Errors = {};
    if (!name) next.name = "form_required";
    if (!email) next.email = "form_required";
    else if (!EMAIL_RE.test(email)) next.email = "form_invalid_email";
    if (phone && (!PHONE_RE.test(phone) || phone.replace(/\D/g, "").length < 8)) next.phone = "form_invalid_phone";
    if (!message) next.message = "form_required";
    setErrors(next);
    if (Object.keys(next).length) {
      /* wait one tick so React has rendered aria-invalid before we look for it */
      setTimeout(() => form.querySelector<HTMLElement>("[aria-invalid='true']")?.focus(), 0);
      return;
    }

    setStatus("sending");
    try {
      await sendContact({ name, email, whatsapp: phone, message }, lang);
      setStatus("ok");
      form.reset();
    } catch (e) {
      setStatus(e instanceof ApiError && e.status === 429 ? "rate" : "error");
    }
  }

  const field = (id: "name" | "email" | "phone" | "message", label: Key, node: (p: object) => React.ReactNode, hint?: Key) => {
    const err = errors[id];
    return (
      <div className="field" data-invalid={err ? "" : undefined}>
        <label className="field__l" htmlFor={`cf-${id}`}>{t(label)}</label>
        {node({ id: `cf-${id}`, name: id, "aria-invalid": err ? "true" : undefined, "aria-describedby": err ? `cf-${id}-e` : undefined })}
        {hint && !err && <p className="field__h">{t(hint)}</p>}
        {err && <p className="field__e" id={`cf-${id}-e`}>{t(err)}</p>}
      </div>
    );
  };

  return (
    <form className="form" onSubmit={onSubmit} noValidate>
      <div className="form__bar mono" aria-hidden="true"><span>FORM · 04</span><span>MSG / 01</span></div>
      <div className="form__row">
        {field("name", "form_name", (p) => <input {...p} type="text" autoComplete="name" />)}
        {field("email", "form_email", (p) => <input {...p} type="email" autoComplete="email" dir="ltr" inputMode="email" />)}
      </div>
      {field("phone", "form_phone", (p) => <input {...p} type="tel" autoComplete="tel" dir="ltr" inputMode="tel" placeholder="+20 10 1234 5678" />, "form_phone_hint")}
      {field("message", "form_msg", (p) => <textarea {...p} rows={5} />)}

      {/* honeypot */}
      <input className="hp" type="text" name="website" tabIndex={-1} autoComplete="off" aria-hidden="true" />

      <div className="form__foot">
        <button className="btn btn--solid" type="submit" disabled={status === "sending"}>
          {status === "sending" ? t("form_sending") : t("form_send")}
        </button>
        <p className="form__status" role="status" aria-live="polite" data-state={status}>
          {status === "ok" && t("form_ok")}
          {status === "rate" && t("form_rate")}
          {status === "error" && t("form_err")}
        </p>
      </div>
    </form>
  );
}
