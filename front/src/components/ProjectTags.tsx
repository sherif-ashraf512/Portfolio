import { useId, useState } from "react";
import { usePrefs } from "../theme/prefs";

const FIRST = 6;

/* A card's technologies: the first six, and a button for the rest. */
export function ProjectTags({ items }: { items: string[] }) {
  const { t } = usePrefs();
  const id = useId();
  const [open, setOpen] = useState(false);
  const rest = items.length - FIRST;

  return (
    <ul className="tags" id={id}>
      {(open ? items : items.slice(0, FIRST)).map((s) => <li key={s} className="mono">{s}</li>)}
      {rest > 0 && (
        <li className="tags__more">
          <button type="button" className="card__more mono" aria-expanded={open} aria-controls={id} onClick={() => setOpen(!open)}>
            {open ? t("show_less") : <>{t("show_more")} <span dir="ltr">+{rest}</span></>}
          </button>
        </li>
      )}
    </ul>
  );
}
