<?php

namespace Database\Factories;

use App\Models\Category;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends Factory<Category>
 */
class CategoryFactory extends Factory
{
    protected $model = Category::class;

    public function definition(): array
    {
        $name = $this->faker->unique()->randomElement([
            'Téléphones', 'Ordinateurs', 'Accessoires', 'Audio', 'Gaming',
            'Maison connectée', 'Photo & Vidéo', 'Réseau', 'Énergie', 'Bureautique',
        ]);

        return [
            'name' => $name,
            'slug' => Str::slug($name),
            'description' => $this->faker->sentence(12),
            'image_url' => 'https://picsum.photos/seed/'.Str::slug($name).'/600/400',
        ];
    }
}
