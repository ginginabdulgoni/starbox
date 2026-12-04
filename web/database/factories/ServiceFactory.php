<?php

namespace Database\Factories;

use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends \Illuminate\Database\Eloquent\Factories\Factory<\App\Models\Service>
 */
class ServiceFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $name = ucfirst($this->faker->unique()->words(2, true));
        $slug = Str::slug($name.'-'.$this->faker->lexify('???'));

        return [
            'slug' => $slug,
            'name' => $name,
            'category' => $this->faker->randomElement(['Komunikasi', 'Produktivitas', 'Monitoring']),
            'url' => $this->faker->url(),
            'icon_path' => 'icons/'.$slug.'.png',
            'description' => $this->faker->sentence(),
            'is_active' => $this->faker->boolean(90),
            'sort_order' => $this->faker->numberBetween(0, 200),
            'meta' => [
                'tags' => $this->faker->randomElements(['automation', 'chat', 'ops', 'marketing'], 2),
            ],
        ];
    }
}
