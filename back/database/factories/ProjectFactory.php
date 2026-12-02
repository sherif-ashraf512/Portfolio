<?php

namespace Database\Factories;

use App\Models\Kind;
use App\Models\Project;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<Project> */
class ProjectFactory extends Factory
{
    public function definition(): array
    {
        $title = fake()->unique()->words(2, true);

        return [
            'title' => ucfirst($title),
            'kind_id' => Kind::factory(),
            'summary' => ['ar' => 'وصف قصير للمشروع.', 'en' => fake()->sentence()],
            'stack' => ['Laravel', 'Vue'],
            'url' => fake()->url(),
            'is_featured' => false,
            'is_published' => true,
            'sort_order' => 0,
        ];
    }

    public function featured(): static
    {
        return $this->state(['is_featured' => true]);
    }

    public function draft(): static
    {
        return $this->state(['is_published' => false]);
    }

    public function ofKind(Kind $kind): static
    {
        return $this->state(['kind_id' => $kind->id]);
    }
}
