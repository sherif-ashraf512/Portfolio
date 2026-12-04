/* Build-time only: renders the public site to static HTML (see scripts/prerender.mjs). */
import { renderToString } from "react-dom/server";
import App from "./App";
import { dict, type Lang } from "./i18n/strings";

export { dict };
export const render = (lang: Lang) => renderToString(<App initialLang={lang} />);
