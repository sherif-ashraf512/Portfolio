import react from '@vitejs/plugin-react'
import { defineConfig, loadEnv, type Plugin } from 'vite'

/* Emits robots.txt and sitemap.xml with the real site address (VITE_SITE_URL),
   so they never go stale or point at the wrong domain. */
function seoFiles(siteUrl: string): Plugin {
  const today = new Date().toISOString().slice(0, 10)
  return {
    name: 'seo-files',
    generateBundle() {
      this.emitFile({
        type: 'asset',
        fileName: 'robots.txt',
        source: [
          'User-agent: *',
          'Allow: /',
          'Disallow: /admin',
          '',
          `Sitemap: ${siteUrl}/sitemap.xml`,
          '',
        ].join('\n'),
      })
      this.emitFile({
        type: 'asset',
        fileName: 'sitemap.xml',
        source: `<?xml version="1.0" encoding="UTF-8"?>
<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9" xmlns:xhtml="http://www.w3.org/1999/xhtml" xmlns:image="http://www.google.com/schemas/sitemap-image/1.1">
${['/', '/en'].map((path) => `  <url>
    <loc>${siteUrl}${path}</loc>
    <lastmod>${today}</lastmod>
    <xhtml:link rel="alternate" hreflang="ar" href="${siteUrl}/"/>
    <xhtml:link rel="alternate" hreflang="en" href="${siteUrl}/en"/>
    <xhtml:link rel="alternate" hreflang="x-default" href="${siteUrl}/"/>
    <image:image><image:loc>${siteUrl}/og.jpg</image:loc></image:image>
  </url>`).join('\n')}
</urlset>
`,
      })
    },
  }
}

// https://vite.dev/config/
export default defineConfig(({ mode }) => {
  const env = loadEnv(mode, process.cwd(), 'VITE_')
  const siteUrl = (env.VITE_SITE_URL || 'http://localhost:5173').replace(/\/$/, '')
  if (mode === 'production' && !env.VITE_SITE_URL) {
    console.warn('\n[seo] VITE_SITE_URL is not set: canonical, og:image and sitemap will point to ' + siteUrl + '\n')
  }
  return {
    plugins: [react(), seoFiles(siteUrl)],
    build: { target: 'es2022', cssCodeSplit: true },
  }
})
