<?php

namespace Database\Factories;

use App\Models\Category;
use App\Models\Product;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends Factory<Product>
 */
class ProductFactory extends Factory
{
    protected $model = Product::class;

    public function definition(): array
    {
        $brands = ['Samsung', 'Apple', 'Xiaomi', 'HP', 'Lenovo', 'Sony', 'JBL', 'Anker', 'Asus', 'Logitech'];
        $types = [
            'Smartphone', 'Ordinateur portable', 'Casque', 'Enceinte', 'Souris',
            'Clavier', 'Écran', 'Chargeur', 'Batterie externe', 'Webcam',
        ];

        $name = $this->faker->randomElement($brands).' '.$this->faker->randomElement($types).' '
            .$this->faker->randomElement(['Pro', 'Air', 'Max', 'Lite', 'Plus', 'Ultra', 'X', 'S']);

        return [
            'category_id' => Category::factory(),
            'name' => $name,
            'slug' => Str::slug($name).'-'.$this->faker->unique()->numberBetween(1000, 99999),
            // Prix réalistes entre 5 000 et 900 000 FCFA (stockés en centimes)
            'price_cents' => $this->faker->numberBetween(500, 90000) * 100,
            'stock' => $this->faker->numberBetween(0, 120),
            'description' => $this->faker->paragraph(3),
            'image_url' => 'https://picsum.photos/seed/'.Str::random(10).'/600/600',
            'is_active' => $this->faker->boolean(90),
        ];
    }

    /** État : produit en rupture de stock. */
    public function outOfStock(): static
    {
        return $this->state(fn () => ['stock' => 0]);
    }
}
