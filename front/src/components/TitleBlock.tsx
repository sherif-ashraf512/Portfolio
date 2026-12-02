import { brand } from "../config/brand";
import { usePrefs } from "../theme/prefs";

/* The corner stamp of an engineering drawing. It is the brand's signature element:
   it appears in the hero, the contact section and the footer. */
export function TitleBlock({ compact = false }: { compact?: boolean }) {
  const { t, lang } = usePrefs();
  return (
    <dl className="tb" data-compact={compact || undefined}>
      <div>
        <dt className="mono">{t("tb_project")}</dt>
        <dd>Portfolio</dd>
      </div>
      <div>
        <dt className="mono">{t("tb_drawn")}</dt>
        <dd>{brand.name[lang]}</dd>
      </div>
      <div>
        <dt className="mono">{t("tb_scale")}</dt>
        <dd className="mono">1 : 1</dd>
      </div>
      <div>
        <dt className="mono">{t("tb_rev")}</dt>
        <dd className="mono">{brand.drawingNo} · {String(brand.year).slice(2)}</dd>
      </div>
    </dl>
  );
}
