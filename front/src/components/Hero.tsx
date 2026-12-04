import { m } from "motion/react";
import { usePrefs } from "../theme/prefs";
import { cvUrl } from "../lib/api";
import { useSettings } from "../lib/useSettings";

const draw = (delay: number, dur = 1.2) => ({
  initial: { pathLength: 0, opacity: 0 },
  animate: { pathLength: 1, opacity: 1 },
  transition: { duration: dur, delay, ease: [0.16, 0.84, 0.24, 1] as const },
});
const fade = (delay: number) => ({
  initial: { opacity: 0 },
  animate: { opacity: 1 },
  transition: { duration: 0.6, delay },
});

/* Dimension lines that draw themselves around the portrait (viewBox matches the 3:4 art). */
function Dimensions() {
  return (
    <svg className="dims" direction="ltr" viewBox="0 0 100 133.33" aria-hidden="true" fill="none" stroke="currentColor" strokeWidth="0.35" strokeLinecap="round">
      {/* vertical dimension (elevation) */}
      <m.path d="M5 7 V127" {...draw(1.0)} />
      <m.path d="M3 7 H7 M3 127 H7" {...draw(1.6, 0.5)} />
      <m.path d="M5 7 l-1 2.4 h2 z M5 127 l-1 -2.4 h2 z" {...fade(1.9)} fill="currentColor" stroke="none" />
      <m.text x="2.6" y="68" className="dims__t" transform="rotate(-90 2.6 68)" textAnchor="middle" {...fade(2.1)}>ELEV. A</m.text>

      {/* horizontal dimension (width) */}
      <m.path d="M16 130.5 H86" {...draw(1.2)} />
      <m.path d="M16 128.5 V132.5 M86 128.5 V132.5" {...draw(1.7, 0.5)} />
      <m.path d="M16 130.5 l2.4 -1 v2 z M86 130.5 l-2.4 -1 v2 z" {...fade(1.9)} fill="currentColor" stroke="none" />

      {/* leader to the portrait */}
      <m.path d="M57 15 L72 7 H96" {...draw(1.5, 0.9)} />
      <m.circle cx="57" cy="15" r="0.9" {...fade(1.6)} fill="currentColor" stroke="none" />
      <m.text x="96" y="5.6" className="dims__t" textAnchor="end" {...fade(2.3)}>PORTRAIT / 01</m.text>

      {/* corner registration marks */}
      <m.path d="M0 5 V0 H5 M95 0 H100 V5 M100 128.3 V133.3 H95 M5 133.3 H0 V128.3" {...draw(0.4, 0.8)} />
    </svg>
  );
}

export function Hero() {
  const { t } = usePrefs();
  const hasCv = Boolean(useSettings()?.cv);
  return (
    <section className="hero" id="top">
      <div className="wrap hero__grid">
        <div className="hero__copy">
          <m.p className="kicker mono" {...fade(0.2)}>{t("hero_kicker")}</m.p>

          <h1 className="hero__h">
            <span className="mask"><m.span className="l1" initial={{ y: "110%" }} animate={{ y: 0 }} transition={{ duration: 1, delay: 0.35, ease: [0.16, 0.84, 0.24, 1] }}>{t("hero_l1")}</m.span></span>
            <span className="mask"><m.span className="l2" initial={{ y: "110%" }} animate={{ y: 0 }} transition={{ duration: 1, delay: 0.5, ease: [0.16, 0.84, 0.24, 1] }}>{t("hero_l2")}</m.span></span>
          </h1>

          <m.p className="hero__sub" initial={{ opacity: 0, y: 16 }} animate={{ opacity: 1, y: 0 }} transition={{ duration: 0.9, delay: 0.9, ease: [0.16, 0.84, 0.24, 1] }}>
            {t("hero_sub")}
          </m.p>

          <m.div className="hero__cta" initial={{ opacity: 0, y: 16 }} animate={{ opacity: 1, y: 0 }} transition={{ duration: 0.9, delay: 1.1, ease: [0.16, 0.84, 0.24, 1] }}>
            <a className="btn btn--solid" href="#contact">{t("cta_talk")}</a>
            {/* only once a CV has been uploaded: never a button that leads nowhere */}
            {hasCv && <a className="btn btn--ghost" href={cvUrl()} target="_blank" rel="noopener">{t("cv_view")}</a>}
          </m.div>
        </div>

        <div className="hero__fig">
          <div className="fig">
            <span className="fig__glow" aria-hidden="true" />
            <m.img
              src="/img/me.webp"
              srcSet="/img/me-sm.webp 480w, /img/me.webp 900w"
              sizes="(max-width: 900px) 70vw, 420px"
              alt={t("alt_me")}
              width={900}
              height={1200}
              fetchPriority="high"
              decoding="async"
              /* no opacity fade: the portrait is the LCP element and must paint immediately */
              initial={{ y: 28 }}
              animate={{ y: 0 }}
              transition={{ duration: 0.9, ease: [0.16, 0.84, 0.24, 1] }}
            />
            <Dimensions />
          </div>
        </div>
      </div>
    </section>
  );
}
