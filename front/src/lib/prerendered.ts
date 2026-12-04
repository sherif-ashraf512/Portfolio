import type { Project, ProjectDetail } from "./api";

/* Data baked into the page at build time (scripts/prerender.mjs), so the static HTML already lists the projects.
   The live API still replaces it right after load. */
type Prerendered = { projects?: Project[]; project?: ProjectDetail };

declare global { var __PRERENDER__: Prerendered | undefined } // set by the build-time render only

function read(): Prerendered {
  if (typeof document === "undefined") return globalThis.__PRERENDER__ ?? {};
  try { return JSON.parse(document.getElementById("prerender-data")?.textContent ?? "{}"); } catch { return {}; }
}

export const prerenderedProjects = (): Project[] => read().projects ?? [];
/** A project page filled in by Laravel carries its project; only use it for that same slug. */
export const prerenderedProject = (slug: string): ProjectDetail | null => {
  const p = read().project;
  return p && p.slug === slug ? p : null;
};
