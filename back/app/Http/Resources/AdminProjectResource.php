<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;

/** Same as the public shape, plus the fields only the owner needs. */
class AdminProjectResource extends ProjectResource
{
    /** @return array<string, mixed> */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            ...parent::toArray($request),
            'kind_id' => $this->kind_id,
            'is_published' => $this->is_published,
            'sort_order' => $this->sort_order,
            'created_at' => $this->created_at,
            'updated_at' => $this->updated_at,
        ];
    }
}
