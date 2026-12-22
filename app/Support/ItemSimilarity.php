<?php

namespace App\Support;

use App\Models\CanvassingRequestItem;
use App\Models\SupplierProduct;
use Illuminate\Support\Collection;

class ItemSimilarity
{
    /**
     * Determine whether a supplier inventory product is similar enough to a
     * requested canvassing item to be offered in quotation for it.
     *
     * Similar means one of:
     *  - the exact same item name (case-insensitive), or
     *  - the same configured variant family (e.g. A4/A3/Legal Bond Paper), or
     *  - the same category with a strong item-name token overlap.
     *
     * Unrelated items are never similar ("no other else").
     */
    public static function isSimilar(CanvassingRequestItem|string $requestedItem, SupplierProduct|string $product): bool
    {
        return self::score($requestedItem, $product) > 0;
    }

    public static function score(CanvassingRequestItem|string $requestedItem, SupplierProduct|string $product): float
    {
        [$requestedName, $requestedCategory] = $requestedItem instanceof CanvassingRequestItem
            ? [$requestedItem->name, $requestedItem->category]
            : [$requestedItem, null];

        [$productName, $productCategory] = $product instanceof SupplierProduct
            ? [$product->name, $product->category]
            : [$product, null];

        $requestedNormalized = self::normalize($requestedName);
        $productNormalized = self::normalize($productName);

        if ($requestedNormalized === '') {
            return 0.0;
        }

        if ($requestedNormalized === $productNormalized) {
            return 100.0;
        }

        $family = self::variantFamilies();

        if (isset($family[$requestedNormalized], $family[$productNormalized])
            && $family[$requestedNormalized] === $family[$productNormalized]) {
            return 90.0;
        }

        $requestedCategory = self::normalize((string) $requestedCategory);
        $productCategory = self::normalize((string) $productCategory);

        if ($requestedCategory === '' || $productCategory === '' || $requestedCategory !== $productCategory) {
            return 0.0;
        }

        $requestedTokens = self::tokens($requestedName);
        $productTokens = self::tokens($productName);
        $overlap = count(array_intersect($requestedTokens, $productTokens));

        if ($overlap < 2) {
            return 0.0;
        }

        $containment = $overlap / max(1, min(count($requestedTokens), count($productTokens)));
        $jaccard = $overlap / max(1, count(array_unique(array_merge($requestedTokens, $productTokens))));

        if ($containment >= 0.66 || $jaccard >= 0.5) {
            return round(50 + ($jaccard * 40) + ($containment * 9), 2);
        }

        return 0.0;
    }

    /**
     * @param  iterable<SupplierProduct>  $products
     * @return Collection<int, SupplierProduct>
     */
    public static function similarProducts(CanvassingRequestItem $item, iterable $products): Collection
    {
        return collect($products)
            ->map(fn (SupplierProduct $product) => [
                'product' => $product,
                'score' => self::score($item, $product),
            ])
            ->filter(fn (array $row) => $row['score'] > 0)
            ->sortByDesc('score')
            ->values()
            ->map(fn (array $row) => $row['product']);
    }

    public static function normalize(string $value): string
    {
        $value = mb_strtolower(trim($value));
        $value = preg_replace('/[^a-z0-9]+/', ' ', $value) ?? $value;

        return trim(preg_replace('/\s+/', ' ', $value) ?? $value);
    }

    /**
     * @return array<int, string>
     */
    public static function tokens(string $name): array
    {
        return collect(explode(' ', self::normalize($name)))
            ->filter(fn (string $token) => mb_strlen($token) >= 2)
            ->unique()
            ->values()
            ->all();
    }

    /**
     * Map of normalized item name => normalized variant family base name,
     * built from config/item_variants.php.
     *
     * @return array<string, string>
     */
    private static function variantFamilies(): array
    {
        $families = [];

        foreach (config('item_variants', []) as $baseName => $variants) {
            $base = self::normalize((string) $baseName);
            $families[$base] = $base;

            foreach ((array) $variants as $variant) {
                $families[self::normalize((string) $variant)] = $base;
            }
        }

        return $families;
    }
}
