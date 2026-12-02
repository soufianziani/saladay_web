<?php

namespace App\Services;

use App\Models\Category;
use App\Models\Product;
use Illuminate\Support\Collection;

class MenuCatalog
{
    public static function customizationOptions(Product $product, ?float $saucePrice = null): array
    {
        $category = mb_strtolower(trim($product->category?->name ?? ''));
        $main = in_array($category, ['taco day', 'burger', 'taco bowl', 'tafrnout'], true);
        $golden = $category === 'golden box';
        $salad = $category === 'salade';
        $fries = $category === 'suppléments' && mb_strtolower($product->name) === 'frites';
        $paidSauce = $category === 'suppléments' && mb_strtolower($product->name) === 'sauce';

        return [
            'supplements' => $main || $salad,
            'sauce_mode' => $golden || $salad ? 'add' : ($main ? 'replace' : 'none'),
            'free_sauces' => $golden ? 1 : ($main ? RecipeCustomizationService::FREE_SAUCE_LIMIT : 0),
            'sauce_price' => $saucePrice ?? self::saucePrice(),
            'max_sauces' => $golden ? 1 : null,
            'side_sauce' => ($main && $category !== 'taco bowl') || $fries || $paidSauce,
            'paid_sauce_pot' => $paidSauce,
            'offered_fries' => self::offersFries($product),
        ];
    }

    private static function saucePrice(): float
    {
        return (float) (Product::where('name', 'Sauce')->whereHas('category', fn ($query) => $query->where('name', 'Suppléments'))
            ->value('price') ?? RecipeCustomizationService::EXTRA_SAUCE_PRICE);
    }

    public static function offersFries(Product $product): bool
    {
        $category = mb_strtolower(trim($product->category?->name ?? ''));

        return in_array($category, ['taco day', 'burger', 'tafrnout'], true);
    }

    public static function availableCategories(): Collection
    {
        $categories = Category::where('available', true)
            ->with(['products' => function ($query) {
                $query->where('available', true)
                    ->with(['category', 'recipes.ingredient']);
            }])
            ->orderBy('id')
            ->get();

        $menuOrder = [
            'Taco Day' => [
                'Poulet', 'Poulet XL',
                'Shawarma', 'Shawarma XL',
                'Escalope', 'Escalope XL',
                'Viande Hachée', 'Viande Hachée XL',
                'Mixte', 'Mixte XL',
            ],
            'Burger' => [
                'Suprême', 'Double Clash', 'Crunchy', 'Big Smokey',
                'Tropicale', 'Jalapeños', 'Caramel', 'Buffalo',
            ],
            'Taco Bowl' => [
                'Poulet', 'Escalope', 'Viande Hachée', 'Mixte', 'Shawarma',
            ],
            'Tafrnout' => [
                'Poulet', 'Escalope', 'Mixte', 'Viande Hachée', 'Shawarma',
            ],
            'Golden Box' => [
                'Golden Box',
            ],
            'Salade' => [
                'Saumon', 'Poulet Crevettes',
                'Poulet', 'Escalope Thon',
                'Calamar', 'Thon',
            ],
            'Jus naturels' => [
                'Solaris', 'Solaris XL',
                'Fresca', 'Fresca XL',
                'Grenoo', 'Grenoo XL',
                'Mango', 'Mango XL',
                'Detox', 'Detox XL',
                'Berbery', 'Berbery XL',
                'Blueberry', 'Blueberry XL',
                'Avocado', 'Avocado XL',
                'Oranban', 'Oranban XL',
                'Mojito Classique', 'Mojito Fraise', 'Milk-shake Fraise',
            ],
            'Suppléments' => [
                'Cheddar', 'Jalapeños', 'Frites', 'Cornichons', 'Ananas',
                'Sauce', 'Eau', 'Oulmès', 'Oignons Crispy',
                'Coca-Cola - Canette', 'Coca-Cola - Bouteille plastique',
                'Fanta - Canette', 'Fanta - Bouteille plastique',
                'Sprite - Canette', 'Sprite - Bouteille plastique',
                'Hawaï - Canette', 'Hawaï - Bouteille plastique',
            ],
        ];

        $categoryOrder = array_flip(array_keys($menuOrder));

        $saucePrice = self::saucePrice();

        return $categories
            ->sortBy(fn ($cat) => $categoryOrder[$cat->name] ?? PHP_INT_MAX)
            ->values()
            ->map(function ($cat) use ($menuOrder, $saucePrice) {
                foreach ($cat->products as $product) {
                    $product->setAttribute('customization_options', self::customizationOptions($product, $saucePrice));
                }
                if (isset($menuOrder[$cat->name])) {
                    $productOrder = array_flip($menuOrder[$cat->name]);
                    $sorted = $cat->products
                        ->sortBy(fn ($p) => $productOrder[$p->name] ?? PHP_INT_MAX)
                        ->values();
                    $cat->setRelation('products', $sorted);
                }
                return $cat;
            });
    }
}
