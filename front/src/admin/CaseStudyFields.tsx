import { useState } from "react";
import type { AdminProject } from "../lib/api";
import { Diagram } from "../components/Diagram";
import { checkDiagram, type DiagramProblem } from "../lib/diagram";
import { usePrefs } from "../theme/prefs";
import { useA } from "./strings";
import { Icon } from "./icons";

export type CaseRow = { key: number; actorAr: string; actorEn: string; ar: string; en: string };
export type DiagramRow = { key: number; titleAr: string; titleEn: string; code: string; file: string | null; url: string | null; upload: File | null; problem?: DiagramProblem };

let next = 0;
const lines = (v: string) => v.split("\n").map((l) => l.trim()).filter(Boolean);

export const caseRows = (p: AdminProject | null): CaseRow[] =>
  (p?.use_cases ?? []).map((c) => ({ key: ++next, actorAr: c.actor.ar, actorEn: c.actor.en, ar: c.items.ar.join("\n"), en: c.items.en.join("\n") }));

export const diagramRows = (p: AdminProject | null): DiagramRow[] =>
  (p?.diagrams ?? []).map((d) => ({ key: ++next, titleAr: d.title.ar, titleEn: d.title.en, code: d.code ?? "", file: d.file ?? null, url: d.image, upload: null }));

/** Marks every row whose code Mermaid can't read. */
export const checkRows = (rows: DiagramRow[], theme: string): Promise<DiagramRow[]> =>
  Promise.all(rows.map(async (r) => ({ ...r, problem: r.code.trim() ? (await checkDiagram(r.code.trim(), theme)) ?? undefined : undefined })));

/** Adds both lists to the multipart body the way the API reads them. */
export function appendCaseStudy(body: FormData, cases: CaseRow[], diagrams: DiagramRow[]) {
  body.append("use_cases", JSON.stringify(cases.map((c) => ({
    actor: { ar: c.actorAr.trim(), en: c.actorEn.trim() },
    items: { ar: lines(c.ar), en: lines(c.en) },
  }))));
  body.append("diagrams", JSON.stringify(diagrams.map((d) => ({
    title: { ar: d.titleAr.trim(), en: d.titleEn.trim() },
    code: d.code.trim() || null,
    image: d.upload ? null : d.file,
    upload: d.upload ? `d${d.key}` : null,
  }))));
  diagrams.forEach((d) => { if (d.upload) body.append(`diagram_images[d${d.key}]`, d.upload); });
}

const rowError = (errors: Record<string, string[]>, prefix: string) =>
  Object.entries(errors).find(([k]) => k === prefix || k.startsWith(`${prefix}.`))?.[1][0];

const EXAMPLE = `flowchart LR
  A[العميل] --> B[المتجر]
  B --> C[(قاعدة البيانات)]`;

type Props<T> = { rows: T[]; set: (rows: T[]) => void; errors: Record<string, string[]> };

export function UseCaseFields({ rows, set, errors }: Props<CaseRow>) {
  const a = useA();
  const patch = (key: number, p: Partial<CaseRow>) => set(rows.map((r) => (r.key === key ? { ...r, ...p } : r)));
  return (
    <fieldset className="ad-set">
      <legend>{a("f_cases")}</legend>
      <small className="ad-muted">{a("f_cases_hint")}</small>
      {rows.map((r, i) => (
        <div key={r.key} className="ad-block">
          <div className="ad-2">
            <label className="ad-f"><span className="ad-f__l">{a("f_actor_ar")}</span><input value={r.actorAr} onChange={(e) => patch(r.key, { actorAr: e.target.value })} required maxLength={80} /></label>
            <label className="ad-f"><span className="ad-f__l">{a("f_actor_en")}</span><input dir="ltr" value={r.actorEn} onChange={(e) => patch(r.key, { actorEn: e.target.value })} required maxLength={80} /></label>
          </div>
          <div className="ad-2">
            <label className="ad-f"><span className="ad-f__l">{a("f_actions_ar")}</span><textarea rows={4} value={r.ar} onChange={(e) => patch(r.key, { ar: e.target.value })} required /></label>
            <label className="ad-f"><span className="ad-f__l">{a("f_actions_en")}</span><textarea rows={4} dir="ltr" value={r.en} onChange={(e) => patch(r.key, { en: e.target.value })} required /></label>
          </div>
          {rowError(errors, `use_cases.${i}`) && <em className="ad-err">{rowError(errors, `use_cases.${i}`)}</em>}
          <button type="button" className="ad-btn ad-block__x" onClick={() => set(rows.filter((x) => x.key !== r.key))}><Icon name="trash" size={16} /> {a("f_item_remove")}</button>
        </div>
      ))}
      {rows.length < 12 && (
        <button type="button" className="ad-btn" onClick={() => set([...rows, { key: ++next, actorAr: "", actorEn: "", ar: "", en: "" }])}><Icon name="plus" size={16} /> {a("f_case_add")}</button>
      )}
    </fieldset>
  );
}

export function DiagramFields({ rows, set, errors }: Props<DiagramRow>) {
  const a = useA();
  const { theme } = usePrefs();
  const [preview, setPreview] = useState<Record<number, string>>({});
  const patch = (key: number, p: Partial<DiagramRow>) => set(rows.map((r) => (r.key === key ? { ...r, ...p } : r)));

  async function show(r: DiagramRow) {
    try {
      const problem = (await checkDiagram(r.code.trim(), theme)) ?? undefined;
      patch(r.key, { problem });
      setPreview((all) => ({ ...all, [r.key]: problem ? "" : r.code.trim() }));
    } catch {
      setPreview((all) => ({ ...all, [r.key]: r.code.trim() })); // the preview itself will say it can't draw
    }
  }
  return (
    <fieldset className="ad-set">
      <legend>{a("f_diagrams")}</legend>
      <small className="ad-muted">{a("f_diagrams_hint")}</small>
      {rows.map((r, i) => (
        <div key={r.key} className="ad-block">
          <div className="ad-2">
            <label className="ad-f"><span className="ad-f__l">{a("f_dtitle_ar")}</span><input value={r.titleAr} onChange={(e) => patch(r.key, { titleAr: e.target.value })} required maxLength={120} /></label>
            <label className="ad-f"><span className="ad-f__l">{a("f_dtitle_en")}</span><input dir="ltr" value={r.titleEn} onChange={(e) => patch(r.key, { titleEn: e.target.value })} required maxLength={120} /></label>
          </div>
          <label className="ad-f"><span className="ad-f__l">{a("f_code")}</span><textarea className="ad-code" rows={7} dir="ltr" spellCheck={false} placeholder={EXAMPLE} value={r.code} maxLength={6000} aria-invalid={r.problem ? true : undefined} onChange={(e) => patch(r.key, { code: e.target.value, problem: undefined })} /></label>
          {r.problem && (
            <div className="ad-problem" role="alert">
              <strong>{a("f_code_bad")}{r.problem.line ? ` — ${a("f_code_line")} ${r.problem.line}` : ""}</strong>
              {r.problem.source && <code dir="ltr">{r.problem.source}</code>}
              <pre dir="ltr">{r.problem.detail}</pre>
            </div>
          )}
          <div className="ad-row">
            <button type="button" className="ad-btn" disabled={!r.code.trim()} onClick={() => show(r)}><Icon name="eye" size={16} /> {a("f_preview")}</button>
            <label className="ad-btn">
              <Icon name="image" size={16} /> {a("f_dimage")}
              <input type="file" hidden accept="image/jpeg,image/png,image/webp" onChange={(e) => patch(r.key, { upload: e.target.files?.[0] ?? null })} />
            </label>
            {r.upload && <small className="ad-muted" dir="ltr">{r.upload.name}</small>}
            {!r.upload && r.url && <a className="ad-link" href={r.url} target="_blank" rel="noopener">{a("f_dimage_now")}</a>}
            {(r.upload || r.file) && <button type="button" className="ad-link" onClick={() => patch(r.key, { upload: null, file: null, url: null })}>{a("f_remove_img")}</button>}
          </div>
          {preview[r.key] && !r.problem && <Diagram code={preview[r.key]} label={r.titleEn} />}
          {rowError(errors, `diagrams.${i}`) && <em className="ad-err">{rowError(errors, `diagrams.${i}`)}</em>}
          <button type="button" className="ad-btn ad-block__x" onClick={() => set(rows.filter((x) => x.key !== r.key))}><Icon name="trash" size={16} /> {a("f_item_remove")}</button>
        </div>
      ))}
      {rows.length < 8 && (
        <button type="button" className="ad-btn" onClick={() => set([...rows, { key: ++next, titleAr: "", titleEn: "", code: "", file: null, url: null, upload: null }])}><Icon name="plus" size={16} /> {a("f_diagram_add")}</button>
      )}
    </fieldset>
  );
}
