<?php

namespace Database\Factories;

use App\Models\Product;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<Product> */
class ProductFactory extends Factory
{
    protected $model = Product::class;

    public function definition(): array
    {
        $buy = $this->faker->numberBetween(15, 80) * 100_000;

        return [
            'product_code' => 'LPT-'.$this->faker->unique()->numerify('9####'),
            'name' => $this->faker->randomElement(['Lenovo ThinkPad', 'Dell Latitude', 'HP EliteBook', 'ASUS VivoBook']).' '.$this->faker->bothify('?###'),
            'brand' => $this->faker->randomElement(['Lenovo', 'Dell', 'HP', 'ASUS']),
            'processor' => 'Intel Core i5',
            'ram' => '8 GB',
            'storage' => '256 GB SSD',
            'condition' => 'Bekas',
            'purchase_price' => $buy,
            'selling_price' => $buy + 500_000,
            'stock' => 5,
            'description' => null,
            'is_active' => true,
        ];
    }
}
