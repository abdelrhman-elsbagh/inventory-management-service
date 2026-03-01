<?php

namespace Database\Factories;

use App\Infrastructure\Persistence\Eloquent\Models\InventoryItem;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends Factory<InventoryItem>
 */
class InventoryItemFactory extends Factory
{
    protected $model = InventoryItem::class;

    public function definition(): array
    {
        return [
            'name' => $this->faker->words(3, true),
            'sku' => strtoupper(Str::random(10)),
            'price_cents' => $this->faker->numberBetween(100, 100000),
        ];
    }
}

