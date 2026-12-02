<?php

namespace App\Http\Resources;

use App\Models\Project;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @mixin Project */
class ProjectResource extends JsonResource
{
    /** @return array<string, mixed> */
    public function toArray(Request $request): array
    {
        return [
            'slug' => $this->slug,
            'title' => $this->title,
            'kind' => [                    // drives the filter chips on the site
                'key' => $this->kind->slug,
                'ar' => $this->kind->name['ar'],
                'en' => $this->kind->name['en'],
                'order' => $this->kind->sort_order,
            ],
            'summary' => $this->summary,   // {ar, en}
            'stack' => $this->stack,
            'url' => $this->url,
            'image' => $this->imageUrl(),          // 1600x1000 WebP
            'image_md' => $this->imageMdUrl(),     // 960x600 WebP
            'image_sm' => $this->imageUrl(small: true), // 640x400 WebP
            'is_featured' => $this->is_featured,
            'client' => $this->client,
            'role' => $this->role,
            'timeline' => $this->timeline,
            'challenge' => $this->challenge, // {ar, en} | null
            'solution' => $this->solution,   // {ar, en} | null
        ];
    }
}
