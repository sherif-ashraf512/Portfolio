<?php

namespace App\Http\Requests\Admin;

class StoreProjectRequest extends ProjectRequest
{
    protected function presence(): string
    {
        return 'required';
    }
}
