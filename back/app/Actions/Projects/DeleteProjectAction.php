<?php

namespace App\Actions\Projects;

use App\Models\Project;
use App\Support\ProjectImages;

class DeleteProjectAction
{
    public function __construct(private ProjectImages $images) {}

    public function execute(Project $project): void
    {
        $image = $project->image;

        $project->delete();

        $this->images->delete($image);
    }
}
