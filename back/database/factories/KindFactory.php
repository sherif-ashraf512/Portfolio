<?php

namespace Database\Factories;

use App\Models\Kind;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/** @extends Factory<Kind> */
class KindFactory extends Factory
{
    public function definition(): array
    {
        $en = ucfirst(fake()->unique()->words(2, true));

        return [
            'slug' => Str::slug($en),
            'name' => ['ar' => 'نوع '.fake()->unique()->numerify('###'), 'en' => $en],
            'sort_order' => 0,
        ];
    }

    public function named(string $ar, string $en): static
    {
        return $this->state(['slug' => Str::slug($en), 'name' => ['ar' => $ar, 'en' => $en]]);
    }
}
