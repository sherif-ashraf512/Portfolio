/* Mermaid, dressed in the site's blueprint style. The library is big, so it is downloaded
   only when a diagram has to be drawn or checked. */

export type DiagramProblem = { line: number | null; source: string; detail: string };

/* Drawn inside the SVG, so the site's CSS variables apply and follow the theme */
const SKIN = `
  .node rect, .node circle, .node ellipse, .node polygon, .node path, rect.actor, .er.entityBox {
    fill: var(--surface) !important; stroke: var(--accent) !important; stroke-width: 1.25px !important; filter: none !important;
  }
  .node rect.basic, .node rect.label-container, rect.actor { rx: 6px; ry: 6px; }
  .cluster rect {
    fill: color-mix(in srgb, var(--bg-2) 55%, transparent) !important; stroke: var(--line-strong) !important;
    stroke-width: 1px !important; stroke-dasharray: 6 5; rx: 10px; ry: 10px; filter: none !important;
  }
  .cluster-label, .cluster-label span, .cluster-label text { color: var(--accent) !important; fill: var(--accent) !important; font-weight: 700; }
  .nodeLabel, .actor > tspan, .messageText { color: var(--ink); }
  .flowchart-link, .messageLine0, .messageLine1, .relationshipLine, .actor-line { stroke: var(--muted) !important; stroke-width: 1.25px !important; }
  .arrowMarkerPath, .marker.flowchart-v2, [id$="arrowhead"] path { fill: var(--accent) !important; stroke: var(--accent) !important; }
  .marker.er, .marker.er path { fill: none !important; stroke: var(--muted) !important; }
  .marker.er circle { fill: var(--surface) !important; stroke: var(--muted) !important; }
  .edgeLabel, .edgeLabel p, .labelBkg { background: var(--surface) !important; color: var(--muted) !important; }
  .edgeLabel rect, .relationshipLabelBox { fill: var(--surface) !important; opacity: 1 !important; }
`;

export async function loadMermaid(theme: string) {
  const { default: mermaid } = await import("mermaid");
  const css = getComputedStyle(document.documentElement);
  const v = (name: string) => css.getPropertyValue(name).trim();
  mermaid.initialize({
    startOnLoad: false,
    securityLevel: "strict",
    suppressErrorRendering: true,
    theme: "base",
    look: "classic",
    fontFamily: v("--font-sans"),
    themeCSS: SKIN,
    flowchart: { nodeSpacing: 36, rankSpacing: 56, padding: 14 },
    sequence: { actorMargin: 64, messageMargin: 42, mirrorActors: false },
    themeVariables: {
      darkMode: theme === "dark",
      background: v("--surface"),
      primaryColor: v("--bg-2"),
      primaryTextColor: v("--ink"),
      primaryBorderColor: v("--accent"),
      secondaryColor: v("--surface"),
      tertiaryColor: v("--bg"),
      lineColor: v("--muted"),
      textColor: v("--ink"),
      fontSize: "15px",
    },
  });
  return mermaid;
}

/** null when Mermaid can read the code, otherwise where and why it can't. */
export async function checkDiagram(code: string, theme: string): Promise<DiagramProblem | null> {
  const mermaid = await loadMermaid(theme);
  try {
    await mermaid.parse(code);
    return null;
  } catch (e) {
    const detail = e instanceof Error ? e.message : String(e);
    const found = /(?:error on line|\bline:?)\s+(\d+)/i.exec(detail);
    const line = found ? Number(found[1]) : null;
    return { line, source: line ? code.split("\n")[line - 1]?.trim() ?? "" : "", detail: detail.slice(0, 400) };
  }
}
