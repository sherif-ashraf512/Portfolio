import { m } from "motion/react";
import { PLATFORM_LABEL, useSettings, whatsappLink } from "../lib/useSettings";
import { usePrefs } from "../theme/prefs";
import { Reveal } from "./Reveal";
import { SectionHead } from "./SectionHead";
import { ContactForm } from "./ContactForm";

/* Callouts sit on the laptop stickers and the mug in table_bg.webp.
   dot = the point it indicates, label = where the pill sits (both in % of the image).
   The empty top-left of the cut-out is where the labels live. */
const callouts = [
  { id: "laravel", text: "Laravel", dot: [16.8, 64], label: [15, 30] },
  { id: "vue",     text: "Vue.js",  dot: [33.2, 65], label: [41, 26] },
  { id: "react",   text: "React",   dot: [26.6, 74], label: [27, 42] },
  { id: "mug",     text: "Docker", dot: [67.5, 83], label: [66, 66] },
] as const;

export function Contact() {
  const { t, lang } = usePrefs();
  /* mirrored in Arabic (the writing on the desk is put back the right way), so the callouts mirror too */
  const flip = lang === "ar";
  const img = flip ? "/img/table_bg-flip" : "/img/table_bg";
  const marks = callouts.map((k) => (flip ? { ...k, dot: [100 - k.dot[0], k.dot[1]], label: [100 - k.label[0], k.label[1]] } : k));
  const c = useSettings();
  return (
    <section className="sec" id="contact">
      <div className="wrap">
        <SectionHead n={t("contact_n")} title={t("contact_title")} sub={t("contact_lead")} />
        <div className="contact">
          <div className="contact__fig">
            <div className="plate plate--table">
              <span className="plate__bg" aria-hidden="true" />
              <img src={`${img}.webp`} srcSet={`${img}-sm.webp 600w, ${img}.webp 1100w`} sizes="(max-width: 900px) 100vw, 560px" alt={t("alt_table")} width={1100} height={1100} loading="lazy" decoding="async" />
              <svg className="plate__lines" viewBox="0 0 100 100" aria-hidden="true">
                {marks.map((k, i) => (
                  <m.path
                    key={k.id}
                    d={`M${k.label[0]} ${k.label[1]} L${k.dot[0]} ${k.dot[1]}`}
                    fill="none"
                    stroke="currentColor"
                    strokeWidth="0.35"
                    initial={{ pathLength: 0 }}
                    whileInView={{ pathLength: 1 }}
                    viewport={{ once: true, margin: "0px 0px -20% 0px" }}
                    transition={{ duration: 0.9, delay: 0.4 + i * 0.18, ease: [0.16, 0.84, 0.24, 1] }}
                  />
                ))}
              </svg>
              {marks.map((k, i) => (
                <m.span
                  key={k.id}
                  className="co"
                  style={{ left: `${k.label[0]}%`, top: `${k.label[1]}%` }}
                  initial={{ opacity: 0, y: 6 }}
                  whileInView={{ opacity: 1, y: 0 }}
                  viewport={{ once: true, margin: "0px 0px -20% 0px" }}
                  transition={{ duration: 0.6, delay: 0.7 + i * 0.18 }}
                >
                  <b className="mono">{String(i + 1).padStart(2, "0")}</b> {k.text}
                </m.span>
              ))}
              {marks.map((k) => (
                <i key={k.id} className="dot" style={{ left: `${k.dot[0]}%`, top: `${k.dot[1]}%` }} aria-hidden="true" />
              ))}
            </div>
          </div>

          <div className="contact__copy">
            <Reveal>
              <ContactForm />
            </Reveal>
          </div>
        </div>
      </div>

      <div className="wrap">
        <Reveal className="direct">
          {c?.email && <a className="mail mono" href={`mailto:${c.email}`} dir="ltr">{c.email}</a>}
          <ul className="chips">
            {c?.whatsapp && <li><a href={whatsappLink(c.whatsapp)} target="_blank" rel="noopener noreferrer">{t("whatsapp")}</a></li>}
            {c?.socials.map((x) => (
              <li key={x.platform}><a href={x.url} target="_blank" rel="noopener noreferrer me">{PLATFORM_LABEL[x.platform] ?? x.platform}</a></li>
            ))}
          </ul>
        </Reveal>
      </div>
    </section>
  );
}
