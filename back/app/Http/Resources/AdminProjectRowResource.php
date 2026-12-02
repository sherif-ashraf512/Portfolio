<?php

namespace App\Http\Resources;

use App\Models\Project;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * One row of the dashboard's project list. The edit form loads the full AdminProjectResource.
 *
 * @mixin Project
 */
class AdminProjectRowResource extends JsonResource
{
    use SlimPaginated;

    /** @return array<string, mixed> */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'slug' => $this->slug,
            'title' => $this->title,
            'kind_id' => $this->kind_id,
            'kind' => ['ar' => $this->kind->name['ar'], 'en' => $this->kind->name['en']],
            'stack' => $this->stack,
            'url' => $this->url,
            'image_sm' => $this->imageUrl(small: true),
            'is_featured' => $this->is_featured,
            'is_published' => $this->is_published,
            'sort_order' => $this->sort_order,
        ];
    }
}
