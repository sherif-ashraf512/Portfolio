<?php

namespace App\Support;

use App\Http\Resources\ProjectResource;
use App\Models\Project;
use Illuminate\Support\Str;
use RuntimeException;

/** Fills the built project shell (front/dist/project.html) for one project in one language. */
class ProjectPage
{
    private const OWNER = ['ar' => 'شريف أشرف', 'en' => 'Sherif Ashraf'];

    private const HEADINGS = [
        'ar' => ['challenge' => 'المشكلة', 'solution' => 'الحل', 'usecases' => 'حالات الاستخدام', 'diagrams' => 'المخططات', 'stack' => 'التقنيات', 'visit' => 'زور الموقع', 'back' => 'كل الأعمال'],
        'en' => ['challenge' => 'The problem', 'solution' => 'The solution', 'usecases' => 'Use cases', 'diagrams' => 'Diagrams', 'stack' => 'Built with', 'visit' => 'Visit the site', 'back' => 'All work'],
    ];

    public function __construct(private ProjectImages $images) {}

    public function file(string $path): ?string
    {
        return is_file($path) ? (string) file_get_contents($path) : null;
    }

    /** The public address of the site, without a trailing slash. */
    public function site(): string
    {
        return rtrim(trim(explode(',', (string) config('portfolio.frontend_url'))[0]), '/');
    }

    public function render(string $html, Project $project, string $lang): string
    {
        $site = $this->site();
        $ar = "{$site}/projects/{$project->slug}";
        $en = "{$site}/en/projects/{$project->slug}";
        $url = $lang === 'en' ? $en : $ar;

        $kind = $project->kind->name[$lang] ?? '';
        $title = "{$project->title} — {$kind} | ".self::OWNER[$lang];
        $description = Str::limit(trim(preg_replace('/\s+/u', ' ', $project->summary[$lang] ?? '')), 200, '…');

        $og = $project->image ? $this->images->ogUrl($project->image) : null;
        [$image, $width, $height] = $og ? [$og, ...ProjectImages::OG] : ["{$site}/og.jpg", 1200, 630];
        $alt = "{$project->title} — {$kind}";

        $html = $this->swap($html, '/(<html )lang="ar" dir="rtl"()/', $lang === 'en' ? 'lang="en" dir="ltr"' : 'lang="ar" dir="rtl"');
        $html = $this->swap($html, '/(<title>)[^<]*(<\/title>)/', e($title));
        $html = $this->swap($html, '/(<link rel="canonical" href=")[^"]*(")/', e($url));
        foreach (['ar' => $ar, 'en' => $en, 'x-default' => $ar] as $code => $href) {
            $html = $this->swap($html, '/(<link rel="alternate" hreflang="'.$code.'" href=")[^"]*(")/', e($href));
        }

        $metas = [
            'description' => $description,
            'og:type' => 'article',
            'og:title' => $title,
            'og:description' => $description,
            'og:url' => $url,
            'og:image' => $image,
            'og:image:type' => 'image/jpeg',
            'og:image:width' => (string) $width,
            'og:image:height' => (string) $height,
            'og:image:alt' => $alt,
            'og:locale' => $lang === 'en' ? 'en_US' : 'ar_EG',
            'og:locale:alternate' => $lang === 'en' ? 'ar_EG' : 'en_US',
            'twitter:title' => $title,
            'twitter:description' => $description,
            'twitter:image' => $image,
            'twitter:image:alt' => $alt,
        ];

        foreach ($metas as $key => $value) {
            $html = $this->swap($html, '/(<meta (?:name|property)="'.preg_quote($key, '/').'" content=")[^"]*(")/', e($value));
        }

        // JSON_HEX_TAG: "<" inside a text can never close the script element
        $json = JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_HEX_TAG;

        $ld = json_encode([
            '@context' => 'https://schema.org',
            '@graph' => [
                [
                    '@type' => 'CreativeWork',
                    'name' => $project->title,
                    'description' => $description,
                    'url' => $url,
                    'image' => $image,
                    'inLanguage' => $lang,
                    'genre' => $kind,
                    'keywords' => implode(', ', $project->stack ?? []),
                    'dateModified' => $project->updated_at?->toAtomString(),
                    'author' => ['@type' => 'Person', 'name' => self::OWNER['en'], 'url' => "{$site}/"],
                ],
                [
                    '@type' => 'BreadcrumbList',
                    'itemListElement' => [
                        ['@type' => 'ListItem', 'position' => 1, 'name' => self::OWNER[$lang], 'item' => $lang === 'en' ? "{$site}/en" : "{$site}/"],
                        ['@type' => 'ListItem', 'position' => 2, 'name' => $project->title, 'item' => $url],
                    ],
                ],
            ],
        ], $json);

        $data = json_encode(['project' => (new ProjectResource($project))->resolve()], $json);

        $body = '<div id="root">'.$this->text($project, $lang).'</div>'."\n"
            .'    <script type="application/json" id="prerender-data">'.$data.'</script>'."\n"
            .'    <script type="application/ld+json">'.$ld.'</script>';

        if (! str_contains($html, '<div id="root"></div>')) {
            throw new RuntimeException('project.html has no empty #root.');
        }

        return str_replace('<div id="root"></div>', $body, $html);
    }

    /** The page's words as plain HTML: what a crawler without JavaScript reads. React replaces it on load. */
    private function text(Project $project, string $lang): string
    {
        $h = self::HEADINGS[$lang];
        $home = $lang === 'en' ? '/en' : '/';

        $out = '<main class="wrap pp"><p><a href="'.$home.'">'.$h['back'].'</a></p>'
            .'<h1>'.e($project->title).'</h1>'
            .'<p>'.e($project->kind->name[$lang] ?? '').'</p>'
            .'<p>'.e($project->summary[$lang] ?? '').'</p>';

        if ($project->image) {
            $out .= '<img src="'.e($project->imageUrl()).'" alt="'.e($project->title).'" width="1600" height="1000">';
        }

        foreach (['challenge', 'solution'] as $field) {
            if ($value = $project->{$field}[$lang] ?? null) {
                $out .= '<h2>'.$h[$field].'</h2><p>'.nl2br(e($value)).'</p>';
            }
        }

        if ($project->use_cases) {
            $out .= '<h2>'.$h['usecases'].'</h2>';
            foreach ($project->use_cases as $case) {
                $out .= '<h3>'.e($case['actor'][$lang] ?? '').'</h3><ul>';
                foreach ($case['items'][$lang] ?? [] as $item) {
                    $out .= '<li>'.e($item).'</li>';
                }
                $out .= '</ul>';
            }
        }

        if ($diagrams = $project->publicDiagrams()) {
            $out .= '<h2>'.$h['diagrams'].'</h2>';
            foreach ($diagrams as $diagram) {
                $out .= '<h3>'.e($diagram['title'][$lang] ?? '').'</h3>';
                if ($diagram['image']) {
                    $out .= '<img src="'.e($diagram['image']).'" alt="'.e($diagram['title'][$lang] ?? '').'" width="'.$diagram['width'].'" height="'.$diagram['height'].'">';
                }
            }
        }

        $out .= '<h2>'.$h['stack'].'</h2><p>'.e(implode(', ', $project->stack ?? [])).'</p>';

        if ($project->url) {
            $out .= '<p><a href="'.e($project->url).'" rel="noopener">'.$h['visit'].'</a></p>';
        }

        return $out.'</main>';
    }

    /** Replaces what sits between the two captured parts. A missing tag fails loudly instead of publishing wrong meta. */
    private function swap(string $html, string $pattern, string $value): string
    {
        $result = preg_replace_callback($pattern, fn (array $m) => $m[1].$value.$m[2], $html, 1, $count);

        if (! $count) {
            throw new RuntimeException("project.html: nothing matches {$pattern}");
        }

        return $result;
    }
}
