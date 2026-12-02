<?php

namespace App\Actions\Projects;

use App\Models\Project;
use App\Support\ProjectImages;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\DB;

/**
 * Creates or updates a project, including its cover image.
 * The old image file is removed only after the database change succeeded.
 */
class SaveProjectAction
{
    public function __construct(private ProjectImages $images) {}

    /**
     * @param  array<string, mixed>  $data  validated attributes (without the file)
     * @param  Project|null  $project  pass an existing project to update it
     */
    public function execute(
        array $data,
        ?UploadedFile $image = null,
        bool $removeImage = false,
        ?Project $project = null,
    ): Project {
        $data = Arr::except($data, ['image', 'remove_image']);
        $oldImage = $project?->image;
        $newImage = null;

        if ($image) {
            $newImage = $this->images->store($image);
            $data['image'] = $newImage;
        } elseif ($removeImage) {
            $data['image'] = null;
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

            throw $e;
        }

        if ($oldImage && array_key_exists('image', $data) && $data['image'] !== $oldImage) {
            $this->images->delete($oldImage);
        }

        return $saved->refresh();
    }
}
