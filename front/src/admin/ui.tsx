import { useState, type InputHTMLAttributes, type ReactNode } from "react";
import { ApiError } from "../lib/api";
import { Icon } from "./icons";
import { useA } from "./strings";

/** Label + control + hint/error, the one building block of every dashboard form. */
export function Field({ label, error, hint, children, group }: { label: string; error?: string; hint?: string; children: ReactNode; group?: boolean }) {
  const Wrap = group ? "div" : "label"; // a <label> would re-click the trigger of a custom control (Select)
  return (
    <Wrap className="ad-f" data-invalid={error ? "" : undefined}>
      <span className="ad-f__l">{label}</span>
      {children}
      {hint && !error && <small className="ad-muted">{hint}</small>}
      {error && <em className="ad-err">{error}</em>}
    </Wrap>
  );
}

/** Password input with a show/hide button. */
export function PasswordInput(props: Omit<InputHTMLAttributes<HTMLInputElement>, "type">) {
  const a = useA();
  const [shown, setShown] = useState(false);
  return (
    <span className="ad-pw">
      <input {...props} type={shown ? "text" : "password"} dir="ltr" />
      <button type="button" className="ad-pw__b" onClick={() => setShown((v) => !v)} aria-pressed={shown} aria-label={a(shown ? "hide_pw" : "show_pw")} title={a(shown ? "hide_pw" : "show_pw")}>
        <Icon name={shown ? "eyeOff" : "eye"} size={18} />
      </button>
    </span>
  );
}

/** A toggle switch (checkbox underneath, so keyboard and screen readers just work). */
export function Switch({ label, ...props }: { label: string } & React.InputHTMLAttributes<HTMLInputElement>) {
  return (
    <label className="ad-switch">
      <input type="checkbox" role="switch" {...props} />
      <span className="ad-switch__t" aria-hidden="true" />
      <span>{label}</span>
    </label>
  );
}

export function PageHead({ title, lead, children }: { title: string; lead?: string; children?: ReactNode }) {
  return (
    <header className="ad-head">
      <div>
        <h1>{title}</h1>
        {lead && <p className="ad-muted">{lead}</p>}
      </div>
      {children && <div className="ad-head__act">{children}</div>}
    </header>
  );
}

/** First server message for any of the given keys ("kind_id", "socials.0.url"...). */
export const firstError = (errors: Record<string, string[]>, ...keys: string[]) =>
  keys.map((k) => errors[k]?.[0]).find(Boolean);

export const fieldErrors = (e: unknown): Record<string, string[]> => (e instanceof ApiError && e.status === 422 && e.errors ? e.errors : {});
