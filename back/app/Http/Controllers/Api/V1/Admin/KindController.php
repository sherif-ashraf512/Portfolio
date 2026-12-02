<?php

namespace App\Http\Controllers\Api\V1\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\KindRequest;
use App\Http\Resources\KindResource;
use App\Models\Kind;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Http\Response;

/** The list of project kinds the owner picks from. Owner only. */
class KindController extends Controller
{
    public function index(): AnonymousResourceCollection
    {
        return KindResource::collection(
            Kind::query()->withCount(['projects', 'publishedProjects'])->ordered()->get(),
        );
    }

    public function store(KindRequest $request): JsonResponse
    {
        $data = $request->validated();

        $kind = Kind::create([
            ...$data,
            // the slug comes from the English name and never changes afterwards
            'slug' => Kind::makeUniqueSlug($data['name']['en']),
        ]);

        return (new KindResource($kind->loadCount(['projects', 'publishedProjects'])))
            ->response()->setStatusCode(201);
    }

    public function update(KindRequest $request, Kind $kind): KindResource
    {
        $kind->update($request->validated());

        return new KindResource($kind->loadCount(['projects', 'publishedProjects']));
    }

    /** A kind that still has projects can't be deleted: move them first. */
    public function destroy(Kind $kind): Response|JsonResponse
    {
        if ($kind->projects()->exists()) {
            return response()->json([
                'message' => 'This kind still has projects. Move them to another kind first.',
            ], 409);
        }

        $kind->delete();

        return response()->noContent();
    }
}
