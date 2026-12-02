<?php

namespace App\Models;

use App\Models\Concerns\HasUniqueSlug;
use Database\Factories\KindFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable(['slug', 'name', 'sort_order'])]
class Kind extends Model
{
    /** @use HasFactory<KindFactory> */
    use HasFactory, HasUniqueSlug;

    /** @return array<string, string> */
    protected function casts(): array
    {
        return [
            'name' => 'array', // {ar, en}
            'sort_order' => 'integer',
        ];
    }

    public function projects(): HasMany
    {
        return $this->hasMany(Project::class);
    }

    /** only what visitors can see: a kind with nothing published is "empty" */
    public function publishedProjects(): HasMany
    {
        return $this->hasMany(Project::class)->where('is_published', true);
    }

    public function scopeOrdered(Builder $query): Builder
    {
        return $query->orderBy('sort_order')->orderBy('id');
    }
}
