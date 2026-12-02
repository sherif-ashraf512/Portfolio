import { useState } from "react";
import type { PageMeta } from "../lib/api";
import { Icon } from "./icons";
import { Select } from "./Select";
import { useA } from "./strings";

export const PER_PAGE_OPTIONS = [10, 20, 50, 100] as const;

/** Page size the owner picked, remembered per list (projects / messages) in this browser. */
export function usePerPage(key: string, fallback = 20): [number, (n: number) => void] {
  const storeKey = `ad_per_page_${key}`;
  const [n, setN] = useState(() => {
    try {
      const v = Number(localStorage.getItem(storeKey));
      return (PER_PAGE_OPTIONS as readonly number[]).includes(v) ? v : fallback;
    } catch { return fallback; }
  });
  const set = (v: number) => { setN(v); try { localStorage.setItem(storeKey, String(v)); } catch { /* ignore */ } };
  return [n, set];
}

type Props = {
  meta: PageMeta | null;
  page: number;               // the requested page (updates at once, even before the list arrives)
  perPage: number;
  onPage: (p: number) => void;
  onPerPage: (n: number) => void;
};

/* Prev / next, "page X of Y", total, and the per-page picker. Hidden while there is nothing to page. */
export function Pager({ meta, page, perPage, onPage, onPerPage }: Props) {
  const a = useA();
  if (!meta || meta.total === 0) return null;
  const { last_page: last, total } = meta;
  const from = (page - 1) * perPage + 1;
  const to = Math.min(page * perPage, total);

  return (
    <nav className="ad-pager" aria-label={a("pager")}>
      <span className="ad-muted ad-pager__info"><bdi dir="ltr">{from}–{to}</bdi> {a("pager_of")} <bdi dir="ltr">{total}</bdi></span>
      <span className="ad-pager__ctl">
        <span className="ad-pager__pp">
          <span className="ad-muted">{a("per_page")}</span>
          <Select
            compact up label={a("per_page")} value={String(perPage)} onChange={(v) => onPerPage(Number(v))}
            options={PER_PAGE_OPTIONS.map((n) => ({ value: String(n), label: String(n) }))}
          />
        </span>
        {last > 1 && (
          <span className="ad-pager__nav">
            <button className="ad-icon ad-pager__b" onClick={() => onPage(page - 1)} disabled={page <= 1} aria-label={a("prev")} title={a("prev")} data-dir="prev"><Icon name="chevron" /></button>
            <span className="ad-pager__n" aria-live="polite">{page} / {last}</span>
            <button className="ad-icon ad-pager__b" onClick={() => onPage(page + 1)} disabled={page >= last} aria-label={a("next")} title={a("next")} data-dir="next"><Icon name="chevron" /></button>
          </span>
        )}
      </span>
    </nav>
  );
}
