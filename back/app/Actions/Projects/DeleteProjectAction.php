<?php

namespace App\Actions\Projects;

use App\Models\Project;
use App\Support\ProjectImages;
use Illuminate\Support\Facades\Storage;

class DeleteProjectAction
{
    public function __construct(private ProjectImages $images) {}

    public function execute(Project $project): void
    {
        $image = $project->image;
        $diagrams = array_values(array_filter(array_column($project->diagrams ?? [], 'image')));

        $project->delete();

        $this->images->delete($image);
        Storage::disk('public')->delete($diagrams);
    }
}
