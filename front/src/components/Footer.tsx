import { brand } from "../config/brand";
import { usePrefs } from "../theme/prefs";

export function Footer() {
  const { t, lang } = usePrefs();
  return (
    <footer className="ft">
      <div className="wrap ft__in">
        <span className="mono">{brand.drawingNo} · REV {String(brand.year).slice(2)}</span>
        <span>© {brand.year} {brand.name[lang]} — {t("footer_rights")}</span>
      </div>
    </footer>
  );
}
