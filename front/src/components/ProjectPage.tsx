import { useEffect, useState, type KeyboardEvent } from "react";
import { ApiError, IMG_FULL, getProject, type ProjectDetail } from "../lib/api";
import { prerenderedProject } from "../lib/prerendered";
import { homePath } from "../lib/route";
import { brand } from "../config/brand";
import { usePrefs } from "../theme/prefs";
import { SectionHead } from "./SectionHead";
import { Reveal } from "./Reveal";
import { Diagram } from "./Diagram";

/* One drawing at a time in a frame of fixed height, so several diagrams don't stretch the page */
function Diagrams({ items }: { items: ProjectDetail["diagrams"] }) {
  const { t, lang } = usePrefs();
  const [picked, setPicked] = useState(0);
  const active = Math.min(picked, items.length - 1);
  const d = items[active];
  const many = items.length > 1;

  function arrows(e: KeyboardEvent<HTMLDivElement>) {
    if (e.key !== "ArrowLeft" && e.key !== "ArrowRight") return;
    e.preventDefault();
    const step = (e.key === "ArrowRight") === (lang === "en") ? 1 : -1;
    const next = (active + step + items.length) % items.length;
    setPicked(next);
    (e.currentTarget.children[next] as HTMLElement).focus();
  }

  return (
    <div className="pp__diagrams">
      {many && (
        <div className="pp__tabs" role="tablist" aria-label={t("p_diagrams")} onKeyDown={arrows}>
          {items.map((x, i) => (
            <button key={i} type="button" role="tab" id={`dtab-${i}`} aria-controls="dpanel" aria-selected={i === active} tabIndex={i === active ? 0 : -1} onClick={() => setPicked(i)}>
              {x.title[lang]}
            </button>
          ))}
        </div>
      )}
      <figure className="pp__fig" id="dpanel" role={many ? "tabpanel" : undefined} aria-labelledby={many ? `dtab-${active}` : undefined}>
        {!many && <figcaption className="pp__h">{d.title[lang]}</figcaption>}
        {d.code && <Diagram key={active} code={d.code} label={d.title[lang]} />}
        {d.image && (
          <a key={d.image} href={d.image} target="_blank" rel="noopener" title={t("p_open_img")}>
            <img src={d.image} width={d.width ?? undefined} height={d.height ?? undefined} alt={d.title[lang]} loading="lazy" decoding="async" />
          </a>
        )}
      </figure>
    </div>
  );
}

type State = { status: "loading" | "ready" | "missing" | "error"; project: ProjectDetail | null };

/* /projects/{slug}: the case study of one project. Empty sections simply don't appear. */
export function ProjectPage({ slug }: { slug: string }) {
  const { t, lang } = usePrefs();
  const [state, setState] = useState<State>(() => {
    const baked = prerenderedProject(slug);
    return { status: baked ? "ready" : "loading", project: baked };
  });
  const [attempt, setAttempt] = useState(0);
  const p = state.project;

  useEffect(() => {
    const ctrl = new AbortController();
    getProject(slug, ctrl.signal)
      .then((project) => setState({ status: "ready", project }))
      .catch((e: Error) => {
        if (e.name === "AbortError") return;
        if (e instanceof ApiError && e.status === 404) setState({ status: "missing", project: null });
        else setState((s) => (s.project ? s : { status: "error", project: null }));
      });
    return () => ctrl.abort();
  }, [slug, attempt]);

  useEffect(() => {
    if (!p) return;
    document.title = `${p.title} — ${p.kind[lang]} | ${brand.name[lang]}`;
    document.querySelector('meta[name="description"]')?.setAttribute("content", p.summary[lang]);
  }, [p, lang]);

  const back = `${homePath(lang)}#work`;

  if (!p) {
    return (
      <section className="sec pp">
        <div className="wrap">
          <p className="work__state" role="status">
            {state.status === "loading" ? t("work_loading") : state.status === "missing" ? t("p_missing") : t("work_error")}{" "}
            {state.status === "error" && <button type="button" className="link" onClick={() => { setState({ status: "loading", project: null }); setAttempt((n) => n + 1); }}>{t("retry")}</button>}
          </p>
          <a className="btn btn--ghost" href={back}>{t("p_back")}</a>
        </div>
      </section>
    );
  }

  const story = ([["p_challenge", p.challenge?.[lang]], ["p_solution", p.solution?.[lang]]] as const).filter(([, text]) => text);
  const cases = p.use_cases.filter((c) => c.items[lang]?.length);
  let n = 0;
  const num = () => (++n).toLocaleString(lang === "ar" ? "ar-EG" : "en", { minimumIntegerDigits: 2 });

  return (
    <article className="pp">
      <header className="sec">
        <div className="wrap">
          <a className="pp__back mono" href={back}>{lang === "ar" ? "→" : "←"} {t("p_back")}</a>
          <div className="pp__head">
            <div className="pp__intro">
              <p className="card__kind mono">{p.kind[lang]}</p>
              <h1 className="pp__title">{p.title}</h1>
              <p className="pp__sum">{p.summary[lang]}</p>
              {(p.role?.[lang] || p.timeline?.[lang]) && (
                <p className="pp__meta mono">
                  {([["p_role", p.role?.[lang]], ["p_timeline", p.timeline?.[lang]]] as const).filter(([, v]) => v).map(([k, v]) => `${t(k)}: ${v}`).join(" · ")}
                </p>
              )}
              <ul className="tags pp__tags" aria-label={t("p_stack")}>
                {p.stack.map((s) => <li key={s} className="mono">{s}</li>)}
              </ul>
              <div className="pp__acts">
                {p.url && <a className="btn btn--solid" href={p.url} target="_blank" rel="noopener noreferrer">{t("p_visit")} ↗</a>}
                <a className="btn btn--ghost" href={`${homePath(lang)}#contact`}>{t("cta_talk")}</a>
              </div>
            </div>
            {p.image && (
              <img
                className="pp__cover" src={p.image} width={IMG_FULL.w} height={IMG_FULL.h} alt={`${p.title} — ${p.kind[lang]}`}
                fetchPriority="high" decoding="async"
              />
            )}
          </div>
        </div>
      </header>

      {story.length > 0 && (
        <section className="sec">
          <div className="wrap pp__story">
            {story.map(([key, text]) => (
              <Reveal key={key}>
                <div className="pp__box">
                  <h2 className="pp__h">{t(key)}</h2>
                  <p className="pp__text">{text}</p>
                </div>
              </Reveal>
            ))}
          </div>
        </section>
      )}

      {cases.length > 0 && (
        <section className="sec" id="use-cases">
          <div className="wrap">
            <SectionHead n={num()} title={t("p_usecases")} />
            <ul className="pp__cases">
              {cases.map((c, i) => (
                <li key={i} className="pp__box">
                  <h3 className="pp__h">{c.actor[lang]}</h3>
                  <ul className="pp__list">
                    {c.items[lang].map((item, j) => <li key={j}>{item}</li>)}
                  </ul>
                </li>
              ))}
            </ul>
          </div>
        </section>
      )}

      {p.diagrams.length > 0 && (
        <section className="sec" id="diagrams">
          <div className="wrap">
            <SectionHead n={num()} title={t("p_diagrams")} />
            <Diagrams items={p.diagrams} />
          </div>
        </section>
      )}
    </article>
  );
}
