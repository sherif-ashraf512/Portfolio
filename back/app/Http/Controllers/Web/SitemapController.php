<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Models\Project;
use App\Support\ProjectPage;
use Illuminate\Http\Response;
use Illuminate\Support\Carbon;

/** /sitemap.xml: the two home pages plus every published project, in both languages. */
class SitemapController extends Controller
{
    public function __invoke(ProjectPage $page): Response
    {
        $site = $page->site();
        $projects = Project::query()->published()->ordered()->get();

        $entries = [['/', '/en', $projects->max('updated_at') ?? now(), "{$site}/og.jpg"]];

        foreach ($projects as $project) {
            $entries[] = ["/projects/{$project->slug}", "/en/projects/{$project->slug}", $project->updated_at, $project->imageUrl()];
        }

        $xml = '';
        foreach ($entries as [$ar, $en, $modified, $image]) {
            foreach ([$ar, $en] as $path) {
                $xml .= '  <url>'."\n"
                    .'    <loc>'.e($site.$path).'</loc>'."\n"
                    .'    <lastmod>'.Carbon::parse($modified)->toDateString().'</lastmod>'."\n"
                    .'    <xhtml:link rel="alternate" hreflang="ar" href="'.e($site.$ar).'"/>'."\n"
                    .'    <xhtml:link rel="alternate" hreflang="en" href="'.e($site.$en).'"/>'."\n"
                    .'    <xhtml:link rel="alternate" hreflang="x-default" href="'.e($site.$ar).'"/>'."\n"
                    .($image ? '    <image:image><image:loc>'.e($image).'</image:loc></image:image>'."\n" : '')
                    .'  </url>'."\n";
            }
        }

        return response(
            '<?xml version="1.0" encoding="UTF-8"?>'."\n"
            .'<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9" xmlns:xhtml="http://www.w3.org/1999/xhtml" xmlns:image="http://www.google.com/schemas/sitemap-image/1.1">'."\n"
            .$xml.'</urlset>'."\n",
            200,
            ['Content-Type' => 'application/xml; charset=UTF-8', 'Cache-Control' => 'no-cache'],
        );
    }
}
