<?php

namespace App\Models;

use App\Models\Concerns\HasUniqueSlug;
use App\Support\ProjectImages;
use Database\Factories\ProjectFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Facades\Storage;

#[Fillable([
    'slug', 'title', 'kind_id', 'summary', 'challenge', 'solution', 'use_cases', 'diagrams', 'stack',
    'client', 'role', 'timeline', 'url', 'image',
    'is_featured', 'is_published', 'sort_order',
])]
class Project extends Model
{
    /** @use HasFactory<ProjectFactory> */
    use HasFactory, HasUniqueSlug;

    /** the kind is always shown with the project, so load it in the same trip */
    protected $with = ['kind'];

    public function kind(): BelongsTo
    {
        return $this->belongsTo(Kind::class);
    }

    /**
     * summary / challenge / solution / role / timeline are translatable: {"ar": "...", "en": "..."}.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'summary' => 'array',
            'challenge' => 'array',
            'solution' => 'array',
            'role' => 'array',
            'timeline' => 'array',
            'use_cases' => 'array',
            'diagrams' => 'array',
            'stack' => 'array',
            'is_featured' => 'boolean',
            'is_published' => 'boolean',
            'sort_order' => 'integer',
        ];
    }

    /** Routes address projects by slug: /projects/{project}. */
    public function getRouteKeyName(): string
    {
        return 'slug';
    }

    public function scopePublished(Builder $query): Builder
    {
        return $query->where('is_published', true);
    }

    /** Manual order first (sort_order asc), newest first within the same order. */
    public function scopeOrdered(Builder $query): Builder
    {
        return $query->orderBy('sort_order')->orderByDesc('id');
    }

    /** URL of the 960px version, or null for pictures uploaded before it existed. */
    public function imageMdUrl(): ?string
    {
        $path = $this->image ? ProjectImages::mediumPath($this->image) : null;

        return $path && Storage::disk('public')->exists($path) ? Storage::disk('public')->url($path) : null;
    }

    /**
     * Diagrams with picture addresses instead of storage paths.
     *
     * @return list<array<string, mixed>>
     */
    public function publicDiagrams(): array
    {
        return array_map(fn (array $d) => [
            'title' => $d['title'],
            'code' => $d['code'] ?? null,
            'image' => ($d['image'] ?? null) ? Storage::disk('public')->url($d['image']) : null,
            'width' => $d['width'] ?? null,
            'height' => $d['height'] ?? null,
        ], $this->diagrams ?? []);
    }

    public function imageUrl(bool $small = false): ?string
    {
        if (! $this->image) {
            return null;
        }

        return Storage::disk('public')->url($small ? ProjectImages::smallPath($this->image) : $this->image);
    }
}
