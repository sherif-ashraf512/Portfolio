import { m } from "motion/react";
import { usePrefs } from "../theme/prefs";
import { Reveal } from "./Reveal";
import { SectionHead } from "./SectionHead";
import { cvUrl } from "../lib/api";
import { useSettings } from "../lib/useSettings";

/* "Work with me" — the suit-and-laptop portrait (stand.webp). */
export function About() {
  const { t } = usePrefs();
  const hasCv = Boolean(useSettings()?.cv);
  return (
    <section className="sec" id="about">
      <div className="wrap about">
        <div className="about__fig">
          <div className="plate plate--stand">
            <span className="plate__glow" aria-hidden="true" />
            <m.img
              src="/img/stand.webp"
              srcSet="/img/stand-sm.webp 560w, /img/stand.webp 1000w"
              sizes="(max-width: 900px) 90vw, 520px"
              alt={t("alt_stand")}
              decoding="async"
              width={1000}
              height={1000}
              loading="lazy"
              initial={{ opacity: 0, y: 24 }}
              whileInView={{ opacity: 1, y: 0 }}
              viewport={{ once: true, margin: "0px 0px -15% 0px" }}
              transition={{ duration: 1, ease: [0.16, 0.84, 0.24, 1] }}
            />
            <span className="plate__tag mono" aria-hidden="true">DETAIL B — 1:1</span>
          </div>
        </div>

        <div className="about__copy">
          <SectionHead n={t("about_n")} title={t("about_title")} />
          <Reveal>
            <p className="lead">{t("about_lead")}</p>
            <p>{t("about_p1")}</p>
            <p>{t("about_p2")}</p>
            <div className="about__acts">
              <a className="btn btn--solid" href="#contact">{t("cta_talk")}</a>
              {hasCv && (
                <>
                  <a className="btn" href={cvUrl()} target="_blank" rel="noopener">{t("cv_view")}</a>
                  <a className="btn" href={cvUrl(true)}>{t("cv_download")}</a>
                </>
              )}
            </div>
          </Reveal>
        </div>
      </div>
    </section>
  );
}
