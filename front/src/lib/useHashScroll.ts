import { useEffect } from "react";

/* Arriving on /#contact from another page: the browser looks for the section before React
   has built it, so it stays at the top. We take it there ourselves, and keep it there while
   the content above is still settling (projects, fonts), until the visitor touches the page. */
export function useHashScroll() {
  useEffect(() => {
    const id = decodeURIComponent(window.location.hash.slice(1));
    // a reload or the back button should return to where the visitor was, not to the section
    const nav = performance.getEntriesByType("navigation")[0] as PerformanceNavigationTiming | undefined;
    if (!id || (nav && nav.type !== "navigate")) return;

    const go = () => document.getElementById(id)?.scrollIntoView({ behavior: "instant", block: "start" });
    const watch = new ResizeObserver(go); // also fires once as soon as it starts watching
    const hands = ["wheel", "touchstart", "pointerdown", "keydown"] as const;
    const stop = () => {
      watch.disconnect();
      window.clearTimeout(timer);
      hands.forEach((e) => window.removeEventListener(e, stop));
    };
    const timer = window.setTimeout(stop, 4000);
    hands.forEach((e) => window.addEventListener(e, stop, { passive: true }));
    watch.observe(document.body);
    return stop;
  }, []);
}
