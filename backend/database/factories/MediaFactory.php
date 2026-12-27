<?php

namespace Database\Factories;

use App\Models\Media;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Media>
 */
class MediaFactory extends Factory
{
    protected $model = Media::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'title' => $this->faker->unique()->sentence(3),
            'type' => $this->faker->randomElement(['anime', 'drama', 'manga', 'light_novel']),
            'genre' => $this->faker->randomElement(['Action, Fantasy', 'Sci-Fi, Thriller', 'Drama, Slice of Life', 'Mecha, Adventure']),
            'aura' => $this->faker->randomElement(['High Energy', 'Melancholy', 'Binge Mode']),
            'release_year' => $this->faker->numberBetween(2015, 2026),
            'episodes_or_chapters' => $this->faker->numberBetween(12, 120),
            'rating' => $this->faker->randomFloat(1, 7.0, 9.8),
            'synopsis' => $this->faker->paragraph(),
            'cover_path' => null,
        ];
    }
}
