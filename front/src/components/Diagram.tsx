import { useEffect, useId, useRef, useState } from "react";
import { loadMermaid } from "../lib/diagram";
import { usePrefs } from "../theme/prefs";

/* Draws Mermaid text, with an enlarged view for drawings too detailed to read in the column. */
export function Diagram({ code, label }: { code: string; label: string }) {
  const { theme, t } = usePrefs();
  const id = `mmd${useId().replace(/[^a-zA-Z0-9]/g, "")}`;
  const [svg, setSvg] = useState("");
  const [failed, setFailed] = useState(false);
  const [open, setOpen] = useState(false);

  useEffect(() => {
    let alive = true;
    // wait a frame: the theme attribute on <html> is applied after this component's effects
    const frame = requestAnimationFrame(async () => {
      try {
        const mermaid = await loadMermaid(theme);
        await document.fonts?.ready;
        const out = await mermaid.render(id, code);
        if (alive) { setSvg(out.svg); setFailed(false); }
      } catch {
        if (alive) setFailed(true);
      }
    });
    return () => { alive = false; cancelAnimationFrame(frame); };
  }, [code, theme, id]);

  if (failed) {
    return (
      <details className="diagram-bad">
        <summary>{t("p_diagram_err")}</summary>
        <pre className="mono" dir="ltr">{code}</pre>
      </details>
    );
  }

  return (
    <div className="diagram-box">
      {/* Mermaid's strict mode sanitizes what it produces */}
      <div className="diagram" dir="ltr" role="img" aria-label={label} aria-busy={!svg || undefined} onClick={() => svg && setOpen(true)} dangerouslySetInnerHTML={{ __html: svg }} />
      {svg && <button type="button" className="diagram__zoom mono" onClick={() => setOpen(true)}>⤢ {t("p_zoom")}</button>}
      {/* its own ids, so the two copies don't borrow each other's arrowheads */}
      {open && <Viewer svg={svg.replaceAll(id, `${id}z`)} label={label} onClose={() => setOpen(false)} />}
    </div>
  );
}

const STEP = 1.25;

function Viewer({ svg, label, onClose }: { svg: string; label: string; onClose: () => void }) {
  const { t } = usePrefs();
  const dialog = useRef<HTMLDialogElement>(null);
  const stage = useRef<HTMLDivElement>(null);
  const sheet = useRef<HTMLDivElement>(null);
  const [zoom, setZoom] = useState(0);
  const natural = Number(/viewBox="[-\d.]+ [-\d.]+ ([\d.]+)/.exec(svg)?.[1]) || 900;

  const fit = () => {
    const box = stage.current, drawing = sheet.current?.querySelector("svg")?.viewBox.baseVal;
    if (!box || !drawing?.width) return 1;
    return Math.min((box.clientWidth - 32) / drawing.width, (box.clientHeight - 32) / drawing.height, 1.6);
  };

  useEffect(() => {
    dialog.current?.showModal();
    setZoom(Math.max(fit(), 0.7)); // never open so small that the text can't be read
    document.documentElement.style.overflow = "hidden";
    return () => { document.documentElement.style.overflow = ""; };
  }, []);

  const scale = (by: number) => setZoom((z) => Math.min(4, Math.max(0.2, z * by)));

  return (
    <dialog ref={dialog} className="viewer" aria-label={label} onClose={onClose}>
      <div className="viewer__bar">
        <strong>{label}</strong>
        <button type="button" onClick={() => scale(1 / STEP)} aria-label={t("p_zoom_out")}>−</button>
        <button type="button" onClick={() => scale(STEP)} aria-label={t("p_zoom_in")}>+</button>
        <button type="button" onClick={() => setZoom(fit())}>{t("p_fit")}</button>
        <button type="button" onClick={() => dialog.current?.close()} aria-label={t("p_close")}>✕</button>
      </div>
      <div
        ref={stage} className="viewer__stage" dir="ltr"
        onPointerMove={(e) => { if (e.pointerType === "mouse" && e.buttons === 1) { e.currentTarget.scrollLeft -= e.movementX; e.currentTarget.scrollTop -= e.movementY; } }}
      >
        <div ref={sheet} className="viewer__sheet" style={{ width: natural * zoom }} dangerouslySetInnerHTML={{ __html: svg }} />
      </div>
    </dialog>
  );
}
