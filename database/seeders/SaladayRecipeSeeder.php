<?php

namespace Database\Seeders;

use App\Models\Category;
use App\Models\Ingredient;
use App\Models\Product;
use App\Models\ProductRecipe;
use Illuminate\Database\Seeder;
use Illuminate\Support\Str;

class SaladayRecipeSeeder extends Seeder
{
    public function run(): void
    {
        $sauces = [
            'Algérienne',
            'Biggy',
            'Andalouse',
            'Mayonnaise',
            'Ketchup',
            'Moutarde',
            'Barbecue',
            'Fromagère',
            'Buffalo',
            'Magic Onion',
        ];

        $ingMap = [];

        foreach ($sauces as $sauceName) {
            $slug = 'sauce-' . Str::slug($sauceName);
            $ing = Ingredient::firstOrCreate(
                ['slug' => $slug],
                [
                    'name' => 'Sauce ' . $sauceName,
                    'unit' => 'KG',
                    'category' => 'Sauces',
                    'is_sauce' => true,
                    'is_configured' => false,
                ]
            );
            $ingMap[$sauceName] = $ing;
        }

        $baseIngredients = [
            ['Steak Burger', 'KG', 'Viandes'],
            ['Poulet Croustillant', 'KG', 'Poulet et produits panés'],
            ['Poulet', 'KG', 'Poulet et produits panés'],
            ['Escalope', 'KG', 'Poulet et produits panés'],
            ['Viande Hachée', 'KG', 'Viandes'],
            ['Shawarma', 'KG', 'Viandes'],
            ['Saumon', 'KG', 'Viandes'],
            ['Thon', 'KG', 'Viandes'],
            ['Calamar', 'KG', 'Viandes'],
            ['Crevettes', 'KG', 'Viandes'],
            ['Strips', 'KG', 'Poulet et produits panés'],
            ['Nuggets', 'KG', 'Poulet et produits panés'],
            ['Frites', 'KG', 'Frites et pommes de terre'],
            ['Cheddar', 'KG', 'Fromages'],
            ['Emmental', 'KG', 'Fromages'],
            ['Laitue', 'KG', 'Légumes'],
            ['Tomate', 'KG', 'Légumes'],
            ['Oignon', 'KG', 'Légumes'],
            ['Oignons caramélisés', 'KG', 'Légumes'],
            ['Oignons crispy', 'KG', 'Légumes'],
            ['Cornichons', 'KG', 'Légumes'],
            ['Champignons', 'KG', 'Légumes'],
            ['Jalapeños', 'KG', 'Légumes'],
            ['Ananas', 'KG', 'Fruits'],
            ['Riz', 'KG', 'Autres ingrédients'],
            ['Pâtes', 'KG', 'Autres ingrédients'],
            ['Olives', 'KG', 'Légumes'],
            ['Courgette', 'KG', 'Légumes'],
            ['Carotte', 'KG', 'Légumes'],
            ['Betterave', 'KG', 'Légumes'],
            ['Concombre', 'KG', 'Légumes'],
            ['Chou blanc', 'KG', 'Légumes'],
            ['Chou rouge', 'KG', 'Légumes'],
            ['Pomme de terre', 'KG', 'Frites et pommes de terre'],
            ['Maïs', 'KG', 'Légumes'],
            ['Raisins secs', 'KG', 'Autres ingrédients'],
            ['Sauce salade', 'KG', 'Sauces'],
            ['Eau', 'PCS', 'Boissons'],
            ['Boisson', 'PCS', 'Boissons'],
            ['Oulmès', 'PCS', 'Boissons'],
        ];

        foreach ($baseIngredients as [$name, $unit, $cat]) {
            $slug = Str::slug($name);
            $ing = Ingredient::firstOrCreate(
                ['slug' => $slug],
                [
                    'name' => $name,
                    'unit' => $unit,
                    'category' => $cat,
                    'is_sauce' => false,
                    'is_configured' => false,
                ]
            );
            $ingMap[$name] = $ing;
        }

        $addRecipe = function (Product $product, string $ingName, float $qty, string $unit, string $role, bool $removable = true, ?string $removalLabel = null) use ($ingMap): void {
            if (! isset($ingMap[$ingName])) {
                return;
            }
            ProductRecipe::updateOrCreate(
                [
                    'product_id' => $product->id,
                    'ingredient_id' => $ingMap[$ingName]->id,
                    'role' => $role,
                ],
                [
                    'quantity' => $qty,
                    'unit' => $unit,
                    'is_removable' => $removable,
                    'is_default' => true,
                    'removal_label' => $removalLabel,
                ]
            );
        };

        $burgerSauces = [
            'Caramel' => ['Biggy', 'Fromagère', 'Andalouse'],
            'Jalapeños' => ['Biggy', 'Fromagère', 'Andalouse'],
            'Big Smokey' => ['Fromagère', 'Biggy', 'Buffalo'],
            'Suprême' => ['Fromagère', 'Biggy', 'Barbecue'],
            'Tropicale' => ['Fromagère', 'Biggy', 'Magic Onion'],
            'Crunchy' => ['Fromagère', 'Biggy', 'Barbecue'],
            'Buffalo' => ['Buffalo', 'Fromagère', 'Biggy'],
            'Double Clash' => ['Fromagère', 'Biggy', 'Barbecue'],
        ];

        $categories = Category::with('products')->get();
        foreach ($categories as $cat) {
            foreach ($cat->products as $product) {
                $pName = $product->name;

                if ($cat->name === 'Burger') {
                    $isChicken = in_array($pName, ['Crunchy', 'Suprême'], true);
                    $addRecipe($product, $isChicken ? 'Poulet Croustillant' : 'Steak Burger', $isChicken ? 120 : 90, 'g', 'protein', false);
                    $addRecipe($product, 'Cheddar', 17, 'g', 'cheese', true, 'SANS FROMAGE');
                    $addRecipe($product, 'Laitue', 20, 'g', 'garnish', true, 'SANS SALADE');
                    $addRecipe($product, 'Tomate', 20, 'g', 'garnish', true, 'SANS TOMATE');
                    $addRecipe($product, 'Oignon', 15, 'g', 'garnish', true, 'SANS OIGNON');
                    $addRecipe($product, 'Cornichons', 10, 'g', 'garnish', true, 'SANS CORNICHONS');
                    if ($pName === 'Caramel') {
                        $addRecipe($product, 'Oignons caramélisés', 20, 'g', 'garnish', true, 'SANS OIGNONS CARAMÉLISÉS');
                    }
                    if ($pName === 'Jalapeños') {
                        $addRecipe($product, 'Jalapeños', 20, 'g', 'garnish', true, 'SANS JALAPEÑOS');
                    }
                    if ($pName === 'Tropicale') {
                        $addRecipe($product, 'Ananas', 70, 'g', 'garnish', true, 'SANS ANANAS');
                    }
                    foreach ($burgerSauces[$pName] ?? ['Biggy', 'Fromagère', 'Andalouse'] as $sName) {
                        $addRecipe($product, $sName, 15, 'g', 'sauce', true, 'SANS SAUCE ' . mb_strtoupper($sName));
                    }
                } elseif ($cat->name === 'Taco Day') {
                    $isXl = str_contains($pName, 'XL');
                    $isBeef = str_contains($pName, 'Viande Hachée');
                    $proteinQty = $isBeef ? ($isXl ? 130 : 90) : ($isXl ? 150 : 100);
                    $proteinName = match (true) {
                        str_contains($pName, 'Poulet') => 'Poulet',
                        str_contains($pName, 'Escalope') => 'Escalope',
                        str_contains($pName, 'Shawarma') => 'Shawarma',
                        str_contains($pName, 'Viande Hachée') => 'Viande Hachée',
                        default => 'Poulet',
                    };
                    $addRecipe($product, $proteinName, $proteinQty, 'g', 'protein', false);
                    $addRecipe($product, 'Frites', $isXl ? 100 : 80, 'g', 'base', true, 'SANS FRITES');
                    $addRecipe($product, 'Fromagère', $isXl ? 30 : 20, 'g', 'sauce', true, 'SANS SAUCE FROMAGÈRE');
                    $addRecipe($product, 'Algérienne', $isXl ? 30 : 20, 'g', 'sauce', true, 'SANS SAUCE ALGÉRIENNE');
                } elseif ($cat->name === 'Taco Bowl') {
                    $isBeef = str_contains($pName, 'Viande Hachée');
                    $proteinName = match (true) {
                        str_contains($pName, 'Poulet') => 'Poulet',
                        str_contains($pName, 'Escalope') => 'Escalope',
                        str_contains($pName, 'Shawarma') => 'Shawarma',
                        str_contains($pName, 'Viande Hachée') => 'Viande Hachée',
                        default => 'Poulet',
                    };
                    $addRecipe($product, $proteinName, $isBeef ? 90 : 100, 'g', 'protein', false);
                    $addRecipe($product, 'Frites', 130, 'g', 'base', true, 'SANS FRITES');
                    $addRecipe($product, 'Fromagère', 35, 'g', 'sauce', true, 'SANS SAUCE FROMAGÈRE');
                } elseif ($cat->name === 'Tafrnout') {
                    $isBeef = str_contains($pName, 'Viande Hachée');
                    $proteinName = match (true) {
                        str_contains($pName, 'Poulet') => 'Poulet',
                        str_contains($pName, 'Escalope') => 'Escalope',
                        str_contains($pName, 'Shawarma') => 'Shawarma',
                        str_contains($pName, 'Viande Hachée') => 'Viande Hachée',
                        default => 'Poulet',
                    };
                    $addRecipe($product, $proteinName, $isBeef ? 90 : 100, 'g', 'protein', false);
                    $addRecipe($product, 'Laitue', 20, 'g', 'garnish', true, 'SANS SALADE');
                    $addRecipe($product, 'Tomate', 20, 'g', 'garnish', true, 'SANS TOMATE');
                    $addRecipe($product, 'Oignon', 15, 'g', 'garnish', true, 'SANS OIGNON');
                    $addRecipe($product, 'Biggy', 15, 'g', 'sauce', true, 'SANS SAUCE BIGGY');
                } elseif ($cat->name === 'Golden Box') {
                    $addRecipe($product, 'Strips', 320, 'g', 'protein', false);
                    $addRecipe($product, 'Nuggets', 120, 'g', 'protein', false);
                    $addRecipe($product, 'Frites', 80, 'g', 'base', true, 'SANS FRITES');
                    $addRecipe($product, 'Ketchup', 15, 'g', 'sauce', true, 'SANS SAUCE KETCHUP');
                    $addRecipe($product, 'Mayonnaise', 15, 'g', 'sauce', true, 'SANS SAUCE MAYONNAISE');
                } elseif ($cat->name === 'Salade') {
                    if ($pName === 'Saumon') {
                        $addRecipe($product, 'Saumon', 100, 'g', 'protein', false);
                    } elseif ($pName === 'Thon') {
                        $addRecipe($product, 'Thon', 50, 'g', 'protein', false);
                    } elseif ($pName === 'Calamar') {
                        $addRecipe($product, 'Calamar', 100, 'g', 'protein', false);
                    } elseif ($pName === 'Poulet') {
                        $addRecipe($product, 'Poulet', 130, 'g', 'protein', false);
                    } elseif ($pName === 'Escalope Thon') {
                        $addRecipe($product, 'Escalope', 60, 'g', 'protein', false);
                        $addRecipe($product, 'Thon', 50, 'g', 'protein', false);
                    } elseif ($pName === 'Poulet Crevettes') {
                        $addRecipe($product, 'Poulet', 100, 'g', 'protein', false);
                        $addRecipe($product, 'Crevettes', 50, 'g', 'protein', false);
                    }
                    $addRecipe($product, 'Laitue', 40, 'g', 'base', true, 'SANS SALADE');
                    $addRecipe($product, 'Riz', 75, 'g', 'base', true, 'SANS RIZ');
                    $addRecipe($product, 'Pâtes', 75, 'g', 'base', true, 'SANS PÂTES');
                    $addRecipe($product, 'Tomate', 30, 'g', 'garnish', true, 'SANS TOMATE');
                    $addRecipe($product, 'Oignon', 30, 'g', 'garnish', true, 'SANS OIGNON');
                    $addRecipe($product, 'Olives', 10, 'g', 'garnish', true, 'SANS OLIVES');
                    $addRecipe($product, 'Maïs', 30, 'g', 'garnish', true, 'SANS MAÏS');
                    $addRecipe($product, 'Sauce salade', 45, 'g', 'sauce', true, 'SANS SAUCE');
                } elseif ($cat->name === 'Suppléments') {
                    if ($pName === 'Cheddar') {
                        $addRecipe($product, 'Cheddar', 17, 'g', 'cheese', false);
                    } elseif ($pName === 'Jalapeños') {
                        $addRecipe($product, 'Jalapeños', 20, 'g', 'garnish', false);
                    } elseif ($pName === 'Frites') {
                        $addRecipe($product, 'Frites', 80, 'g', 'base', false);
                    } elseif ($pName === 'Cornichons') {
                        $addRecipe($product, 'Cornichons', 15, 'g', 'garnish', false);
                    } elseif ($pName === 'Oignons Crispy') {
                        $addRecipe($product, 'Oignons crispy', 20, 'g', 'garnish', false);
                    } elseif (in_array($pName, ['Eau', 'Boisson', 'Oulmès'], true)) {
                        $addRecipe($product, $pName, 1, 'piece', 'side', false);
                    }
                }
            }
        }
    }
}
