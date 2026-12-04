<?php

namespace App\Http\Controllers\Api\V1\Admin;

use App\Actions\Projects\DeleteProjectAction;
use App\Actions\Projects\SaveProjectAction;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\StoreProjectRequest;
use App\Http\Requests\Admin\UpdateProjectRequest;
use App\Http\Resources\AdminProjectResource;
use App\Http\Resources\AdminProjectRowResource;
use App\Models\Project;
use Illuminate\Http\JsonResponse;
use App\Support\PerPage;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\ResourceCollection;
use Illuminate\Http\Response;

/** Owner only (auth:sanctum). Sees drafts too. {project} is bound by slug. */
class ProjectController extends Controller
{
    /** GET /admin/projects?page=2&per_page=20&kind_id=3 */
    public function index(Request $request): ResourceCollection
    {
        $perPage = PerPage::from($request, config('portfolio.admin.per_page'), config('portfolio.admin.max_per_page'));

        return AdminProjectRowResource::collection(
            Project::query()
                ->when($request->filled('kind_id'), fn ($q) => $q->where('kind_id', (int) $request->query('kind_id')))
                ->ordered()
                ->paginate($perPage),
        );
    }

    public function show(Project $project): AdminProjectResource
    {
        return new AdminProjectResource($project);
    }

    public function store(StoreProjectRequest $request, SaveProjectAction $save): JsonResponse
    {
        $project = $save->execute(
            $request->validated(),
            $request->file('image'),
            diagramImages: $request->file('diagram_images', []),
        );

        return (new AdminProjectResource($project))->response()->setStatusCode(201);
    }

    /**
     * PUT/PATCH /admin/projects/{slug}
     * Sending a file? Use POST with `_method=PUT` (PHP can't read multipart on a real PUT).
     */
    public function update(UpdateProjectRequest $request, Project $project, SaveProjectAction $save): AdminProjectResource
    {
        return new AdminProjectResource($save->execute(
            $request->validated(),
            $request->file('image'),
            $request->boolean('remove_image'),
            $project,
            $request->file('diagram_images', []),
        ));
    }

    public function destroy(Project $project, DeleteProjectAction $delete): Response
    {
        $delete->execute($project);

        return response()->noContent();
    }
}
