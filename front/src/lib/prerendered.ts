import type { Project } from "./api";

/* Data baked into the page at build time (scripts/prerender.mjs), so the static HTML already lists the projects.
   The live API still replaces it right after load. */
type Prerendered = { projects?: Project[] };

declare global { var __PRERENDER__: Prerendered | undefined } // set by the build-time render only

function read(): Prerendered {
  if (typeof document === "undefined") return globalThis.__PRERENDER__ ?? {};
  try { return JSON.parse(document.getElementById("prerender-data")?.textContent ?? "{}"); } catch { return {}; }
}

export const prerenderedProjects = (): Project[] => read().projects ?? [];
