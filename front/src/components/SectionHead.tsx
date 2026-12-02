import { m } from "motion/react";
import { Reveal } from "./Reveal";

/* "02 ———— الأعمال" : a drafting-sheet heading whose rule draws itself. */
export function SectionHead({ n, title, sub }: { n: string; title: string; sub?: string }) {
  return (
    <header className="sh">
      <div className="sh__row">
        <span className="sh__n mono">{n}</span>
        <m.i
          className="sh__rule"
          aria-hidden="true"
          initial={{ scaleX: 0 }}
          whileInView={{ scaleX: 1 }}
          viewport={{ once: true }}
          transition={{ duration: 1.1, ease: [0.16, 0.84, 0.24, 1] }}
        />
      </div>
      <Reveal>
        <h2 className="sh__title">{title}</h2>
        {sub && <p className="sh__sub">{sub}</p>}
      </Reveal>
    </header>
  );
}
