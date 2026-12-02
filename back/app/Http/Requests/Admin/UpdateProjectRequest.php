<?php

namespace App\Http\Requests\Admin;

class UpdateProjectRequest extends ProjectRequest
{
    protected function presence(): string
    {
        return 'sometimes';
    }
}
