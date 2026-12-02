<?php

namespace App\Http\Resources;

use App\Models\Project;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * The light shape used by the public list: only what a card on the site needs.
 *
 * @mixin Project
 */
class ProjectCardResource extends JsonResource
{
    use SlimPaginated;

    /** @return array<string, mixed> */
    public function toArray(Request $request): array
    {
        return [
            'slug' => $this->slug,
            'title' => $this->title,
            'kind' => [
                'key' => $this->kind->slug,
                'ar' => $this->kind->name['ar'],
                'en' => $this->kind->name['en'],
                'order' => $this->kind->sort_order,
            ],
            'summary' => $this->summary,
            'stack' => $this->stack,
            'url' => $this->url,
            'image' => $this->imageUrl(),
            'image_md' => $this->imageMdUrl(),
            'image_sm' => $this->imageUrl(small: true),
            'is_featured' => $this->is_featured,
        ];
    }
}
