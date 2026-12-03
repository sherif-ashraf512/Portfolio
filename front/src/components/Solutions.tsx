import { m } from "motion/react";
import { usePrefs } from "../theme/prefs";
import type { Key } from "../i18n/strings";
import { SectionHead } from "./SectionHead";

/* One 24x24 stroke icon per solution; drawn with currentColor so it follows the theme. */
const ICONS: Record<string, string> = {
  web: "M3 5h18v14H3zM3 9h18M7 7h.01M10 7h.01",
  app: "M8 2h8a1 1 0 0 1 1 1v18a1 1 0 0 1-1 1H8a1 1 0 0 1-1-1V3a1 1 0 0 1 1-1zM11 18h2",
  desk: "M3 4h18v12H3zM8 20h8M12 16v4",
  sec: "M12 3l8 3v6c0 5-3.5 8-8 9-4.5-1-8-4-8-9V6zM9 12l2 2 4-4",
  ai: "M12 3v3M12 18v3M3 12h3M18 12h3M7 7l2 2M15 15l2 2M17 7l-2 2M9 15l-2 2M9 9h6v6H9z",
  ops: "M3 4h18v6H3zM3 14h18v6H3zM7 7h.01M7 17h.01",
};

const ITEMS: { id: keyof typeof ICONS; t: Key; d: Key; tags: string[] }[] = [
  { id: "web",  t: "sol_web_t",  d: "sol_web_d",  tags: ["Laravel", "Vue", "React", "SaaS"] },
  { id: "app",  t: "sol_app_t",  d: "sol_app_d",  tags: ["Android", "iOS", "API"] },
  { id: "desk", t: "sol_desk_t", d: "sol_desk_d", tags: ["Windows", "macOS", "Offline"] },
  { id: "sec",  t: "sol_sec_t",  d: "sol_sec_d",  tags: ["Auth", "Audit", "Hardening"] },
  { id: "ai",   t: "sol_ai_t",   d: "sol_ai_d",   tags: ["RAG", "LLM", "Automation"] },
  { id: "ops",  t: "sol_ops_t",  d: "sol_ops_d",  tags: ["Docker", "Nginx", "CI/CD"] },
];

export function Solutions() {
  const { t } = usePrefs();
  return (
    <section className="sec" id="solutions">
      <div className="wrap">
        <SectionHead n={t("sol_n")} title={t("sol_title")} sub={t("sol_sub")} />
        <ul className="sol">
          {ITEMS.map((it, i) => (
            <m.li
              className="sol__card"
              key={it.id}
              initial={{ opacity: 0, y: 18 }}
              whileInView={{ opacity: 1, y: 0 }}
              viewport={{ once: true, margin: "0px 0px -10% 0px" }}
              transition={{ duration: 0.7, delay: (i % 3) * 0.08, ease: [0.16, 0.84, 0.24, 1] }}
            >
              <svg className="sol__ic" viewBox="0 0 24 24" width="30" height="30" fill="none" stroke="currentColor" strokeWidth="1.6" strokeLinecap="round" strokeLinejoin="round" aria-hidden="true">
                <path d={ICONS[it.id]} />
              </svg>
              <h3 className="sol__t">{t(it.t)}</h3>
              <p className="sol__d">{t(it.d)}</p>
              <p className="sol__tags mono" dir="ltr">{it.tags.map((g) => <span key={g}>{g}</span>)}</p>
            </m.li>
          ))}
        </ul>
      </div>
    </section>
  );
}
