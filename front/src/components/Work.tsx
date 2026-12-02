import { useLayoutEffect, useMemo, useRef, useState } from "react";
import { AnimatePresence, m } from "motion/react";
import { IMG_FULL, IMG_MD, IMG_SM, type Project } from "../lib/api";
import { useProjects } from "../lib/useProjects";
import { usePrefs } from "../theme/prefs";
import { SectionHead } from "./SectionHead";
import { ProjectDesc } from "./ProjectDesc";

const PAGE = 6; // how many cards show before "show more"

/* A filterable grid: works the same with 3 projects or 30.
   - chips are built from the project kinds, so nothing to maintain
   - "featured" projects span two columns
   - cards past the first page wait behind "show more" */
export function Work() {
  const { t, lang } = usePrefs();
  const { status, projects, retry } = useProjects();
  const [kind, setKind] = useState<string>("all");
  const [shown, setShown] = useState(PAGE);
  const grid = useRef<HTMLUListElement>(null);
  const [cols, setCols] = useState(3);

  // how many columns the grid really has right now (it is auto-fill, so it depends on the width)
  useLayoutEffect(() => {
    const el = grid.current;
    if (!el) return;
    const measure = () => setCols(Math.max(1, getComputedStyle(el).gridTemplateColumns.split(" ").length));
    measure();
    const ro = new ResizeObserver(measure);
    ro.observe(el);
    return () => ro.disconnect();
  }, [status]);

  const kinds = useMemo(() => {
    /* only kinds that have a published project ever reach the page, ordered as the owner arranged them */
    const seen = new Map<string, Project["kind"]>();
    projects.forEach((p) => seen.set(p.kind.key, p.kind));
    return [...seen.values()].sort((a, b) => a.order - b.order).map((k) => ({ key: k.key, label: k }));
  }, [projects]);

  const filtered = kind === "all" ? projects : projects.filter((p) => p.kind.key === kind);
  const visible = filtered.slice(0, shown);
  const rest = filtered.length - visible.length;
  /* A featured card spans two columns. Walk the grid in order and only widen one when it fits in what is left
     of its row (and the card before it isn't wide too), so the grid never has holes and the order never changes. */
  const wide = new Set<string>();
  let pos = 0;
  visible.forEach((p, i) => {
    const fits = cols >= 2 && pos % cols <= cols - 2 && !(i > 0 && wide.has(visible[i - 1].slug));
    const span = p.is_featured && fits ? 2 : 1;
    if (span === 2) wide.add(p.slug);
    pos += span;
  });
  const pad = (n: number) => String(n).padStart(2, "0");

  const pick = (k: string) => { setKind(k); setShown(PAGE); };

  return (
    <section className="sec" id="work">
      <div className="wrap">
        <SectionHead n={t("work_n")} title={t("work_title")} sub={t("work_sub")} />

        {status === "loading" && <p className="work__state mono" role="status">{t("work_loading")}</p>}
        {status === "error" && (
          <p className="work__state" role="alert">
            {t("work_error")} <button type="button" className="link" onClick={retry}>{t("retry")}</button>
          </p>
        )}
        {status === "ready" && projects.length === 0 && <p className="work__state">{t("work_empty")}</p>}

        {kinds.length > 1 && (
          <div className="wbar">
            <div className="chips2" role="group" aria-label={t("kind")}>
              <button type="button" className="chip2" aria-pressed={kind === "all"} onClick={() => pick("all")}>
                {t("filter_all")} <span className="mono">{pad(projects.length)}</span>
              </button>
              {kinds.map((k) => (
                <button key={k.key} type="button" className="chip2" aria-pressed={kind === k.key} onClick={() => pick(k.key)}>
                  {k.label[lang]} <span className="mono">{pad(projects.filter((p) => p.kind.key === k.key).length)}</span>
                </button>
              ))}
            </div>
            <p className="wbar__count mono" aria-live="polite">
              {t("showing")} {pad(visible.length)} / {pad(filtered.length)}
            </p>
          </div>
        )}

        <m.ul ref={grid} className="grid" layout>
          <AnimatePresence mode="popLayout" initial={false}>
            {visible.map((p) => (
              <m.li
                key={p.slug}
                layout
                className="card"
                data-wide={wide.has(p.slug) || undefined}
                initial={{ opacity: 0, y: 24 }}
                whileInView={{ opacity: 1, y: 0 }}
                exit={{ opacity: 0, scale: 0.96 }}
                viewport={{ once: true, margin: "0px 0px -8% 0px" }}
                transition={{ duration: 0.6, ease: [0.16, 0.84, 0.24, 1] }}
              >
                <div className="card__shot">
                  {p.image ? (
                    <img
                      src={p.image}
                      srcSet={[`${p.image_sm ?? p.image} ${IMG_SM.w}w`, p.image_md && `${p.image_md} ${IMG_MD.w}w`, `${p.image} ${IMG_FULL.w}w`].filter(Boolean).join(", ")}
                      // tell the browser how wide the picture really is: one column (<=900px) = full width, otherwise a wide card is ~2 columns
                      sizes={wide.has(p.slug) ? "(max-width: 900px) 100vw, 780px" : "(max-width: 900px) 100vw, 420px"}
                      width={IMG_FULL.w}
                      height={IMG_FULL.h}
                      alt={`${p.title} — ${p.kind[lang]}`}
                      loading="lazy"
                      decoding="async"
                    />
                  ) : <span className="hatch mono" aria-hidden="true">NO IMAGE</span>}
                  <span className="card__no mono">{t("sheet")} {pad(projects.indexOf(p) + 1)}</span>
                </div>
                <div className="card__body">
                  <p className="card__kind mono">{p.kind[lang]}</p>
                  <h3 className="card__name">
                    <a className="card__link" href={p.url ?? `#work`} {...(p.url ? { target: "_blank", rel: "noopener noreferrer" } : {})}>
                      {p.title}<span className="sr"> — {t("view_project")}</span>
                    </a>
                  </h3>
                  <ProjectDesc text={p.summary[lang]} />
                  <ul className="tags">
                    {p.stack.map((s) => <li key={s} className="mono">{s}</li>)}
                  </ul>
                </div>
                <span className="card__go" aria-hidden="true">↗</span>
              </m.li>
            ))}
          </AnimatePresence>
        </m.ul>

        {rest > 0 && (
          <div className="more">
            <button type="button" className="btn btn--ghost" onClick={() => setShown((n) => n + PAGE)}>
              {t("show_more")} <span className="mono more__n">+{pad(Math.min(rest, PAGE))}</span>
            </button>
          </div>
        )}
      </div>
    </section>
  );
}
