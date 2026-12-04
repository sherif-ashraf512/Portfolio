<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Models\Project;
use App\Support\ProjectPage;
use Illuminate\Http\Response;

/**
 * /projects/{slug} and /en/projects/{slug}.
 *
 * The page itself is the React app; Laravel only fills the built shell with this project's title,
 * description, Open Graph tags and text, because link previews and many crawlers never run JavaScript.
 * It happens per request, so a project edited in the dashboard is up to date with no rebuild.
 */
class ProjectPageController extends Controller
{
    public function arabic(string $slug, ProjectPage $page): Response
    {
        return $this->show($slug, 'ar', $page);
    }

    public function english(string $slug, ProjectPage $page): Response
    {
        return $this->show($slug, 'en', $page);
    }

    private function show(string $slug, string $lang, ProjectPage $page): Response
    {
        $shell = $page->file(config('portfolio.front_dist').'/project.html');

        abort_if($shell === null, 503, 'The site is being rebuilt.');

        $project = Project::query()->published()->where('slug', $slug)->first();

        if (! $project) {
            return $this->html($page->file(config('portfolio.front_dist').'/404.html') ?? 'Not found', 404);
        }

        return $this->html($page->render($shell, $project, $lang));
    }

    private function html(string $body, int $status = 200): Response
    {
        return response($body, $status, ['Content-Type' => 'text/html; charset=UTF-8', 'Cache-Control' => 'no-cache']);
    }
}
