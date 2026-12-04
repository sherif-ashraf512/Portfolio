/* Runs after the two Vite builds. From dist/index.html it writes:
     dist/index.html     the Arabic page, pre-rendered
     dist/en/index.html  the English page, pre-rendered
     dist/app.html       the empty, never-indexed shell used by /admin
     dist/project.html   the empty shell Laravel fills for /projects/{slug}
   Projects are fetched from the live API when it is reachable; if it isn't, the build still succeeds. */
import { mkdirSync, readFileSync, rmSync, writeFileSync } from "node:fs";
import { loadEnv } from "vite";
import { dict, render } from "../dist-ssr/entry-server.js";

const env = loadEnv("production", process.cwd(), "VITE_");
const site = (env.VITE_SITE_URL || "http://localhost:5173").replace(/\/$/, "");
const api = (process.env.PRERENDER_API || new URL(env.VITE_API_URL || "http://localhost:8000/api/v1", site + "/").href).replace(/\/$/, "");

async function projects() {
  try {
    const res = await fetch(`${api}/projects?page=1`, { headers: { Accept: "application/json" }, signal: AbortSignal.timeout(8000) });
    if (!res.ok) throw new Error(`HTTP ${res.status}`);
    return (await res.json()).data;
  } catch (e) {
    console.warn(`[prerender] projects not included (${api}: ${e.message}). They still load in the browser.`);
    return [];
  }
}

const attr = (v) => v.replace(/&/g, "&amp;").replace(/"/g, "&quot;").replace(/</g, "&lt;");

/* every replacement must hit, so an edit to index.html can never silently break a language */
function swap(html, pattern, value) {
  if (!pattern.test(html)) throw new Error(`[prerender] not found in index.html: ${pattern}`);
  return html.replace(pattern, (_, before, after) => before + value + after);
}
const meta = (html, key, value) => swap(html, new RegExp(`(<meta (?:name|property)="${key}" content=")[^"]*(")`), attr(value));

const template = readFileSync("dist/index.html", "utf8");
const data = { projects: await projects() };
globalThis.__PRERENDER__ = data;
const json = JSON.stringify(data).replace(/</g, "\\u003c");

function page(lang) {
  const d = dict[lang], url = lang === "en" ? `${site}/en` : `${site}/`;
  let h = template;
  h = swap(h, /(<html )lang="ar" dir="rtl"()/, lang === "en" ? 'lang="en" dir="ltr"' : 'lang="ar" dir="rtl"');
  h = swap(h, /(<title>)[^<]*(<\/title>)/, attr(d.seo_title));
  h = swap(h, /(<link rel="canonical" href=")[^"]*(")/, url);
  h = meta(h, "description", d.seo_desc);
  h = meta(h, "og:url", url);
  h = meta(h, "og:title", d.seo_title);
  h = meta(h, "og:description", d.seo_desc);
  h = meta(h, "og:locale", lang === "en" ? "en_US" : "ar_EG");
  h = meta(h, "og:locale:alternate", lang === "en" ? "ar_EG" : "en_US");
  h = meta(h, "twitter:title", d.seo_title);
  h = meta(h, "twitter:description", d.seo_desc);
  const body = render(lang);
  if (!h.includes('<div id="root"></div>')) throw new Error("[prerender] empty #root not found in index.html");
  // a function replacement: "$" inside project texts must stay literal
  return h.replace('<div id="root"></div>', () => `<div id="root">${body}</div>\n    <script type="application/json" id="prerender-data">${json}</script>`);
}

let shell = meta(template, "robots", "noindex, nofollow");
shell = shell.replace(/\s*<link rel="(?:canonical|alternate)"[^>]*>/g, "");
writeFileSync("dist/app.html", shell);

// no preload of the home portrait on project pages
writeFileSync("dist/project.html", template.replace(/\s*(?:<!-- performance[^>]*-->\s*)?<link\s+rel="preload"[\s\S]*?\/>/, ""));

mkdirSync("dist/en", { recursive: true });
writeFileSync("dist/index.html", page("ar"));
writeFileSync("dist/en/index.html", page("en"));
rmSync("dist-ssr", { recursive: true, force: true });
console.log(`[prerender] / and /en written with ${data.projects.length} projects`);
