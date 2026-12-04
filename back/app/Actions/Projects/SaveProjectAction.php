<?php

namespace App\Actions\Projects;

use App\Models\Project;
use App\Support\ProjectImages;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

/**
 * Creates or updates a project, including its cover image.
 * The old image file is removed only after the database change succeeded.
 */
class SaveProjectAction
{
    public function __construct(private ProjectImages $images) {}

    /** @return list<string> */
    private function diagramPaths(?array $diagrams): array
    {
        return array_values(array_filter(array_column($diagrams ?? [], 'image')));
    }

    /**
     * @param  array<string, mixed>  $data  validated attributes (without the file)
     * @param  Project|null  $project  pass an existing project to update it
     */
    public function execute(
        array $data,
        ?UploadedFile $image = null,
        bool $removeImage = false,
        ?Project $project = null,
        array $diagramImages = [],
    ): Project {
        $data = Arr::except($data, ['image', 'remove_image', 'diagram_images']);
        $oldDiagrams = $this->diagramPaths($project?->diagrams);
        $newDiagrams = [];
        $oldImage = $project?->image;
        $newImage = null;

        if ($image) {
            $newImage = $this->images->store($image);
            $data['image'] = $newImage;
        } elseif ($removeImage) {
            $data['image'] = null;
        }

        if (array_key_exists('diagrams', $data)) {
            $kept = collect($project?->diagrams ?? [])->whereNotNull('image')->keyBy('image');

            $data['diagrams'] = array_values(array_map(function (array $d) use ($diagramImages, $kept, &$newDiagrams) {
                $picture = ['image' => null, 'width' => null, 'height' => null];

                if ($upload = $diagramImages[$d['upload'] ?? ''] ?? null) {
                    $picture = $this->images->storeDiagram($upload);
                    $newDiagrams[] = $picture['image'];
                } elseif ($old = $kept->get($d['image'] ?? '')) {
                    // only a picture this project already owns can be kept
                    $picture = Arr::only($old, ['image', 'width', 'height']);
                }

                return ['title' => $d['title'], 'code' => $d['code'] ?? null] + $picture;
            }, $data['diagrams']));
        }

        try {
            $saved = DB::transaction(function () use ($project, $data) {
                if ($project) {
                    $project->update($data);

                    return $project;
                }

                return Project::create($data);
            });
        } catch (\Throwable $e) {
            // don't leave an orphan upload behind
            if ($newImage) {
                $this->images->delete($newImage);
            }

            Storage::disk('public')->delete($newDiagrams);

            throw $e;
        }

        if ($oldImage && array_key_exists('image', $data) && $data['image'] !== $oldImage) {
            $this->images->delete($oldImage);
        }

        if (array_key_exists('diagrams', $data)) {
            Storage::disk('public')->delete(array_values(array_diff($oldDiagrams, $this->diagramPaths($data['diagrams']))));
        }

        return $saved->refresh();
    }
}
