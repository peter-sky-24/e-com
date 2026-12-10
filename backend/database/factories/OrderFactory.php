<?php

namespace Database\Factories;

use App\Models\Customer;
use App\Models\Order;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends Factory<Order>
 */
class OrderFactory extends Factory
{
    protected $model = Order::class;

    public function definition(): array
    {
        return [
            'reference' => 'CMD-'.strtoupper(Str::random(8)),
            'customer_id' => Customer::factory(),
            'status' => $this->faker->randomElement(Order::STATUSES),
            'total_cents' => 0,
            'shipping_address' => $this->faker->streetAddress().', '.$this->faker->randomElement(['Cotonou', 'Porto-Novo', 'Parakou']),
            'notes' => $this->faker->boolean(25) ? $this->faker->sentence() : null,
            'placed_at' => $this->faker->dateTimeBetween('-8 months', 'now'),
        ];
    }
}
