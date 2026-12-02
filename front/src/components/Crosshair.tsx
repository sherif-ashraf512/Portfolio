import { useEffect, useRef } from "react";

/* A drafting crosshair that follows the pointer, with a live X/Y readout.
   Pointer devices only: hidden on touch and for reduced-motion (see global.css). */
export function Crosshair() {
  const root = useRef<HTMLDivElement>(null);
  const readout = useRef<HTMLSpanElement>(null);

  useEffect(() => {
    const el = root.current;
    if (!el) return;
    let x = 0, y = 0, raf = 0, shown = false;

    const paint = () => {
      raf = 0;
      el.style.transform = `translate(${x}px, ${y}px)`;
      if (readout.current) readout.current.textContent = `X ${String(Math.round(x)).padStart(4, "0")}  Y ${String(Math.round(y)).padStart(4, "0")}`;
    };
    const move = (e: PointerEvent) => {
      if (e.pointerType !== "mouse") return;
      x = e.clientX; y = e.clientY;
      if (!shown) { shown = true; el.dataset.on = "1"; }
      if (!raf) raf = requestAnimationFrame(paint);
    };
    const leave = () => { shown = false; delete el.dataset.on; };

    window.addEventListener("pointermove", move, { passive: true });
    document.addEventListener("pointerleave", leave);
    return () => {
      window.removeEventListener("pointermove", move);
      document.removeEventListener("pointerleave", leave);
      if (raf) cancelAnimationFrame(raf);
    };
  }, []);

  return (
    <div className="xh" ref={root} aria-hidden="true">
      <i className="xh__h" />
      <i className="xh__v" />
      <span className="xh__txt mono" ref={readout} />
    </div>
  );
}
