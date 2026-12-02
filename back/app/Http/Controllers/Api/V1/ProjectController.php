<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Resources\ProjectCardResource;
use App\Http\Resources\ProjectResource;
use App\Models\Project;
use Illuminate\Http\Request;
use App\Support\PerPage;
use Illuminate\Http\Resources\Json\ResourceCollection;

/** Public, read-only. Only published projects are ever visible here. */
class ProjectController extends Controller
{
    /**
     * GET /api/v1/projects
     * Query: ?kind=e-commerce (kind slug)  ?featured=1  ?per_page=20  ?page=2
     */
    public function index(Request $request): ResourceCollection
    {
        $perPage = PerPage::from($request, config('portfolio.projects.per_page'), config('portfolio.projects.max_per_page'));

        $projects = Project::query()
            ->published()
            ->ordered()
            ->when($request->filled('kind'), fn ($q) => $q->whereHas('kind', fn ($k) => $k->where('slug', $request->query('kind'))))
            ->when($request->boolean('featured'), fn ($q) => $q->where('is_featured', true))
            ->paginate($perPage)
            ->withQueryString();

        return ProjectCardResource::collection($projects);
    }

    /**
     * GET /api/v1/projects/{slug}
     * `meta.random_slug` powers a "see another project" button.
     */
    public function show(string $slug): ProjectResource
    {
        $project = Project::query()->published()->where('slug', $slug)->firstOrFail();

        $randomSlug = Project::query()
            ->published()
            ->whereKeyNot($project->id)
            ->inRandomOrder()
            ->value('slug');

        return (new ProjectResource($project))->additional([
            'meta' => ['random_slug' => $randomSlug],
        ]);
    }
}
