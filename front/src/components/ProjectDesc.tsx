import { useCallback, useId, useLayoutEffect, useRef, useState } from "react";
import { usePrefs } from "../theme/prefs";

/* A project's description on its card.
   Collapsed: clamped to 3 lines. "Show more" turns the SAME box into a scrollable area, so the card never changes size.
   The box fades at the edges that still have text beyond them (the scrollbar is hidden site-wide). */
export function ProjectDesc({ text }: { text: string }) {
  const { t } = usePrefs();
  const box = useRef<HTMLParagraphElement>(null);
  const id = useId();
  const [open, setOpen] = useState(false);
  const [canExpand, setCanExpand] = useState(false);
  const [edge, setEdge] = useState({ top: true, end: false });

  // does the text need more than 3 lines? measure while collapsed, and again whenever the width changes
  useLayoutEffect(() => {
    const el = box.current;
    if (!el) return;
    // a real 4th line adds ~25px; a single line already overflows by 1-2px (font ascent), so ignore anything under 8px
    const measure = () => { if (!open) setCanExpand(el.scrollHeight > el.clientHeight + 8); };
    if (!open) el.scrollTop = 0; // folded: always show the start of the text (instant, smooth scrolling only applies while open)
    measure();
    const ro = new ResizeObserver(measure);
    ro.observe(el);
    return () => ro.disconnect();
  }, [text, open]);

  const onScroll = useCallback(() => {
    const el = box.current;
    if (!el) return;
    setEdge({ top: el.scrollTop <= 1, end: el.scrollTop + el.clientHeight >= el.scrollHeight - 1 });
  }, []);

  function toggle() {
    setEdge({ top: true, end: false });
    setOpen(!open);
  }

  return (
    <div className="desc">
      <p
        ref={box} id={id} className="card__desc" data-open={open || undefined}
        data-top={(open && edge.top) || undefined} data-end={(open && edge.end) || undefined}
        tabIndex={open ? 0 : undefined} onScroll={open ? onScroll : undefined}
      >
        {text}
      </p>
      {(canExpand || open) && (
        <button type="button" className="card__more mono" aria-expanded={open} aria-controls={id} onClick={toggle}>
          {open ? t("show_less") : t("show_more")}
        </button>
      )}
    </div>
  );
}
