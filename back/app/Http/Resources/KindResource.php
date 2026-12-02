<?php

namespace App\Http\Resources;

use App\Models\Kind;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @mixin Kind */
class KindResource extends JsonResource
{
    /** @return array<string, mixed> */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'slug' => $this->slug,
            'name' => $this->name, // {ar, en}
            'sort_order' => $this->sort_order,
            'projects_count' => $this->whenCounted('projects'),
            'published_count' => $this->whenCounted('publishedProjects'),
        ];
    }
}
