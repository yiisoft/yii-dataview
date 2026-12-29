<?php

declare(strict_types=1);

namespace Demo;

use Yiisoft\Data\Reader\Iterable\IterableDataReader;
use Yiisoft\Data\Reader\Sort;

/**
 * Provides deterministic demo data.
 */
final class Data
{
    private const CATEGORIES = ['Electronics', 'Books', 'Clothing', 'Home', 'Sports'];
    private const ADJECTIVES = [
        'Wireless',
        'Classic',
        'Smart',
        'Compact',
        'Premium',
        'Eco',
        'Portable',
        'Modern',
        'Durable',
        'Lightweight',
    ];
    private const NOUNS = [
        'Keyboard',
        'Notebook',
        'Jacket',
        'Lamp',
        'Bottle',
        'Speaker',
        'Backpack',
        'Clock',
        'Chair',
        'Sneakers',
    ];

    /**
     * @return list<string>
     */
    public static function categories(): array
    {
        return self::CATEGORIES;
    }

    /**
     * @return list<array{
     *     id: int,
     *     name: string,
     *     category: string,
     *     price: float,
     *     stock: int,
     *     status: string,
     *     created_at: string,
     * }>
     */
    public static function products(): array
    {
        $products = [];
        $categoryCount = count(self::CATEGORIES);
        $adjectiveCount = count(self::ADJECTIVES);
        $nounCount = count(self::NOUNS);

        for ($i = 1; $i <= 60; $i++) {
            $products[] = [
                'id' => $i,
                'name' => sprintf(
                    '%s %s %02d',
                    self::ADJECTIVES[($i - 1) % $adjectiveCount],
                    self::NOUNS[($i - 1) % $nounCount],
                    $i,
                ),
                'category' => self::CATEGORIES[($i - 1) % $categoryCount],
                'price' => round(10 + (($i * 37) % 190) + 0.99, 2),
                'stock' => ($i * 13) % 50,
                'status' => $i % 4 === 0 ? 'inactive' : 'active',
                'created_at' => sprintf('2026-%02d-%02d', (($i - 1) % 12) + 1, (($i * 7) % 27) + 1),
            ];
        }

        return $products;
    }

    /**
     * @return array{
     *     id: int,
     *     name: string,
     *     category: string,
     *     price: float,
     *     stock: int,
     *     status: string,
     *     created_at: string,
     * }|null
     */
    public static function product(int $id): ?array
    {
        foreach (self::products() as $product) {
            if ($product['id'] === $id) {
                return $product;
            }
        }

        return null;
    }

    /**
     * @param array<string, 'asc'|'desc'> $order
     */
    public static function reader(array $order): IterableDataReader
    {
        return (new IterableDataReader(self::products()))
            ->withSort(
                Sort::only(['id', 'name', 'category', 'price', 'stock', 'status', 'created_at'])
                    ->withoutDefaultSorting()
                    ->withOrder($order),
            );
    }
}
