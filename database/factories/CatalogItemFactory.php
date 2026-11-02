<?php

namespace Database\Factories;

use App\Models\CatalogItem;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<CatalogItem>
 */
class CatalogItemFactory extends Factory
{
    /**
     * Определяет состояние модели по умолчанию.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $name = 'Кран-паук '.fake()->unique()->bothify('??-###');
        $description = fake()->sentence();

        return [
            'offer_id' => (string) fake()->unique()->numberBetween(1000, 999999),
            'url' => fake()->url(),
            'price' => fake()->numberBetween(100000, 9000000),
            'currency' => 'RUR',
            'category_id' => (string) fake()->numberBetween(1, 5000),
            'name' => $name,
            'description' => $description,
            'pictures' => [fake()->imageUrl()],
            'barcode' => null,
            'search_text' => CatalogItem::buildSearchText($name, $description),
            'synced_at' => now(),
        ];
    }
}
