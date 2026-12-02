import { useEffect, useId, useRef, useState, type KeyboardEvent } from "react";
import { Icon } from "./icons";

export type Option = { value: string; label: string };

type Props = {
  options: Option[];
  value?: string;             // controlled
  defaultValue?: string;      // uncontrolled
  onChange?: (v: string) => void;
  name?: string;              // submitted through a hidden input, so FormData keeps working
  placeholder?: string;
  required?: boolean;
  label?: string;             // accessible name
  compact?: boolean;
  up?: boolean;               // always open upward (for controls at the bottom of a page)
};

/* A custom dropdown replacing the browser's <select>: keyboard friendly, RTL aware,
   flips upward near the bottom of the screen, and still works inside a normal <form>. */
export function Select({ options, value, defaultValue = "", onChange, name, placeholder, required, label, compact, up: forceUp }: Props) {
  const controlled = value !== undefined;
  const [inner, setInner] = useState(defaultValue);
  const cur = controlled ? value : inner;
  const [open, setOpen] = useState(false);
  const [active, setActive] = useState(0);
  const [up, setUp] = useState(false);
  const root = useRef<HTMLDivElement>(null);
  const trigger = useRef<HTMLButtonElement>(null);
  const list = useRef<HTMLUListElement>(null);
  const id = useId();
  const selected = options.findIndex((o) => o.value === cur);

  const show = () => {
    const r = root.current?.getBoundingClientRect();
    setUp(!!forceUp || (!!r && window.innerHeight - r.bottom < 280 && r.top > 280));
    setActive(selected >= 0 ? selected : 0);
    setOpen(true);
  };
  const pick = (i: number) => {
    const o = options[i];
    if (!o) return;
    if (!controlled) setInner(o.value);
    onChange?.(o.value);
    setOpen(false);
    trigger.current?.focus();
  };

  // close when clicking anywhere else
  useEffect(() => {
    if (!open) return;
    const away = (e: PointerEvent) => { if (!root.current?.contains(e.target as Node)) setOpen(false); };
    document.addEventListener("pointerdown", away);
    return () => document.removeEventListener("pointerdown", away);
  }, [open]);

  // keep the highlighted option in view while arrowing through a long list
  useEffect(() => { if (open) list.current?.children[active]?.scrollIntoView({ block: "nearest" }); }, [open, active]);

  function onKey(e: KeyboardEvent<HTMLButtonElement>) {
    const last = options.length - 1;
    if (e.key === "ArrowDown" || e.key === "ArrowUp") {
      e.preventDefault();
      if (!open) return show();
      setActive((i) => (e.key === "ArrowDown" ? Math.min(last, i + 1) : Math.max(0, i - 1)));
    } else if (e.key === "Home" || e.key === "End") {
      if (open) { e.preventDefault(); setActive(e.key === "Home" ? 0 : last); }
    } else if (e.key === "Enter" || e.key === " ") {
      e.preventDefault();
      if (open) pick(active); else show();
    } else if (e.key === "Escape") {
      if (open) { e.preventDefault(); e.stopPropagation(); setOpen(false); }
    } else if (e.key === "Tab") {
      setOpen(false);
    } else if (e.key.length === 1 && !e.ctrlKey && !e.metaKey) {
      // typing the first letters jumps to a matching option
      const k = e.key.toLowerCase();
      const from = open ? active : selected;
      const next = options.findIndex((o, i) => i > from && o.label.toLowerCase().startsWith(k));
      const hit = next >= 0 ? next : options.findIndex((o) => o.label.toLowerCase().startsWith(k));
      if (hit >= 0) { if (!open) show(); setActive(hit); }
    }
  }

  return (
    <div className="ad-sel" ref={root} data-open={open || undefined} data-compact={compact || undefined}>
      <button
        type="button" ref={trigger} className="ad-sel__t" role="combobox" aria-haspopup="listbox" aria-expanded={open}
        aria-controls={id} aria-label={label} aria-activedescendant={open ? `${id}-${active}` : undefined}
        onClick={() => (open ? setOpen(false) : show())} onKeyDown={onKey}
      >
        <span className={selected < 0 ? "ad-sel__ph" : undefined}>{selected >= 0 ? options[selected].label : placeholder}</span>
        <Icon name="chevron" size={18} />
      </button>
      {name && <input type="hidden" name={name} value={cur} />}
      {/* invisible twin so the browser's own "please fill this" check still works */}
      {required && <input className="ad-sel__req" tabIndex={-1} aria-hidden="true" required value={cur} onChange={() => {}} />}
      {open && (
        <ul id={id} ref={list} role="listbox" className="ad-sel__list" data-up={up || undefined} aria-label={label}>
          {options.map((o, i) => (
            <li
              key={o.value} id={`${id}-${i}`} role="option" aria-selected={i === selected} data-active={i === active || undefined}
              onPointerEnter={() => setActive(i)} onClick={() => pick(i)}
            >
              <span>{o.label}</span>{i === selected && <Icon name="check" size={16} />}
            </li>
          ))}
        </ul>
      )}
    </div>
  );
}
