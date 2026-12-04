import { useCallback, useEffect, useState } from "react";
import { listProjectsPage, type Project } from "./api";
import { prerenderedProjects } from "./prerendered";

type State = { status: "loading" | "ready" | "error"; projects: Project[] };

/* Loads the published projects page by page: the first page paints the site, the rest follow
   in parallel and are appended in order. `retry` runs it again. */
export function useProjects() {
  // start from what the pre-rendered page already shows, so the list never blinks back to "loading"
  const [state, setState] = useState<State>(() => {
    const projects = prerenderedProjects();
    return { status: projects.length ? "ready" : "loading", projects };
  });
  const [attempt, setAttempt] = useState(0);

  useEffect(() => {
    const ctrl = new AbortController();
    (async () => {
      const first = await listProjectsPage(1, ctrl.signal);
      setState({ status: "ready", projects: first.data });
      const last = first.meta.last_page;
      if (last > 1) {
        const rest = await Promise.all(Array.from({ length: last - 1 }, (_, i) => listProjectsPage(i + 2, ctrl.signal)));
        setState({ status: "ready", projects: [first, ...rest].flatMap((p) => p.data) });
      }
    })().catch((e: Error) => { if (e.name !== "AbortError") setState((s) => (s.projects.length ? s : { status: "error", projects: [] })); });
    return () => ctrl.abort();
  }, [attempt]);

  const retry = useCallback(() => { setState({ status: "loading", projects: [] }); setAttempt((n) => n + 1); }, []);
  return { ...state, retry };
}
