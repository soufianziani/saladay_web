<?php

namespace Database\Seeders;

use App\Models\Category;
use App\Models\Ingredient;
use App\Models\Product;
use App\Services\OrderPackaging;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class SaladayMenuRecipesSeeder extends Seeder
{
    private const PIECE_INGREDIENTS = ['cheddar', 'emmental', 'escalope', 'poulet-croustillant', 'strips', 'nuggets', 'ananas'];
    private const LIQUID_INGREDIENTS = ['jus-d-orange', 'jus-dorange', 'lait', 'monada-pour-mojito', 'couc'];
    private const SOFT_DRINKS = ['Coca-Cola', 'Fanta', 'Sprite', 'Hawaï'];

    public function run(): void
    {
        DB::transaction(function () {
            $supplements = Category::where('name', 'Suppléments')->first();
            if ($supplements) {
                Product::firstOrCreate(['category_id' => $supplements->id, 'name' => 'Ananas'], [
                    'affichage_name' => 'Ananas', 'price' => 9, 'earn' => 0, 'available' => true,
                ]);
                $supplements->products()->where('name', 'Ananas')->whereNull('image')
                    ->update(['image' => 'saladay-supplements/ananas.jpg']);
                foreach (self::SOFT_DRINKS as $brand) {
                    foreach (['Canette' => 7, 'Bouteille plastique' => 5] as $format => $price) {
                        $name = "$brand - $format";
                        $product = Product::firstOrNew(['category_id' => $supplements->id, 'name' => $name], ['earn' => 0]);
                        $product->image ??= 'saladay-drinks/' . Str::slug($name) . '.jpg';
                        $product->fill(['affichage_name' => $name, 'price' => $price, 'available' => true])->save();
                    }
                }
                $supplements->products()->where('name', 'Boisson')->update(['available' => false]);
            }
            foreach (OrderPackaging::CATALOG as $slug => [$name]) {
                Ingredient::firstOrCreate(['slug' => $slug], ['name' => $name, 'unit' => 'PCS', 'category' => 'Emballages']);
            }
            $this->setStockUnits();

            foreach (Category::with('products.recipes')->get() as $category) {
                foreach ($category->products as $product) {
                    $recipe = $this->recipe($category->name, $product->name);
                    if ($recipe === null) {
                        continue;
                    }

                    $keep = [];
                    foreach ($recipe as [$name, $role, $quantity]) {
                        $sauce = $role === 'sauce';
                        $slug = Str::slug(($sauce ? 'Sauce ' : '') . $name);
                        $stockUnit = match (true) {
                            $role === 'bottled-drink' || in_array($slug, self::PIECE_INGREDIENTS, true) => 'PCS',
                            $sauce || in_array($slug, self::LIQUID_INGREDIENTS, true) => 'L',
                            default => 'KG',
                        };
                        $ingredient = Ingredient::firstOrCreate(['slug' => $slug], [
                            'name' => ($sauce ? 'Sauce ' : '') . $name,
                            'unit' => $stockUnit,
                            'category' => $sauce ? 'Sauces' : match ($role) {
                                'protein' => 'Viandes', 'cheese' => 'Fromages', 'fruit' => 'Fruits',
                                'drink' => $slug === 'lait' ? 'Produits laitiers' : 'Boissons',
                                'bottled-drink' => 'Boissons', default => 'Légumes',
                            },
                            'is_sauce' => $sauce,
                            'is_configured' => false,
                        ]);
                        $current = $product->recipes->firstWhere('ingredient_id', $ingredient->id);
                        $unit = match ($ingredient->unit) {
                            'PCS' => 'piece', 'L' => 'ml', default => 'g',
                        };
                        $compatibleQuantity = $unit === 'piece' && $current?->unit !== 'piece' ? null : $current?->quantity;
                        $amount = ($stockUnit === $ingredient->unit || $sauce ? $quantity : null) ?? $compatibleQuantity ?? ($sauce ? 15 : 0);
                        $keep[] = $product->recipes()->updateOrCreate(['ingredient_id' => $ingredient->id, 'role' => $role], [
                            'quantity' => $amount,
                            'unit' => $unit,
                            'is_removable' => ! in_array($category, ['Golden Box', 'Suppléments', 'Jus naturels'], true),
                            'is_default' => true,
                            'removal_label' => 'SANS ' . mb_strtoupper($name === 'Laitue' ? 'salade' : ($sauce ? 'sauce ' . $name : $name)),
                        ])->id;
                    }
                    $product->recipes()->whereNotIn('id', $keep)->delete();
                }
            }
            Ingredient::where('slug', 'sauce-salade')->where('is_configured', false)
                ->whereDoesntHave('recipes')->whereDoesntHave('movements')->delete();
        });
    }

    private function setStockUnits(): void
    {
        $unconfigured = Ingredient::where('is_configured', false)->whereDoesntHave('movements');
        (clone $unconfigured)->where('category', 'Sauces')->update(['unit' => 'L']);
        $unconfigured->whereIn('slug', self::PIECE_INGREDIENTS)->update(['unit' => 'PCS']);

        $cheddar = Ingredient::where('slug', 'cheddar')->where('unit', 'PCS')->first();
        $cheddar?->recipes()->where('unit', 'g')->where('quantity', 17)->update(['unit' => 'piece', 'quantity' => 1]);
    }

    private function recipe(string $category, string $name): ?array
    {
        $slug = Str::slug($name);
        $cheddar = ['Cheddar', 'cheese', 1];

        if ($category === 'Burger') {
            $onions = ['Oignons caramélisés', 'garnish', 30];
            $beef = ['Steak Burger', 'protein', 80];
            $chicken = ['Poulet Croustillant', 'protein', 1];
            $burger = match ($slug) {
                'caramel' => [[$beef, $cheddar, $onions, ['Champignons', 'garnish', 20], ['Cornichons', 'garnish', 20]], ['Fromagère', 'Biggy', 'Magic Onion']],
                'supreme', 'suppreme' => [[['Steak Burger', 'protein', 160], ['Cheddar', 'cheese', 2], $onions], ['Fromagère', 'Biggy', 'Buffalo']],
                'double-clash' => [[$beef, $chicken, ['Cheddar', 'cheese', 2]], ['Barbecue', 'Biggy', 'Fromagère']],
                'crunchy' => [[$chicken, $cheddar], ['Fromagère', 'Biggy', 'Barbecue']],
                'big-smokey' => [[['Steak Burger', 'protein', 240], ['Cheddar', 'cheese', 2], ['Emmental', 'cheese', 1], $onions], ['Fromagère', 'Biggy', 'Buffalo']],
                'tropicale' => [[$beef, $cheddar, ['Ananas', 'garnish', 1], ['Oignon', 'garnish', 15], ['Tomate', 'garnish', 30]], ['Fromagère', 'Magic Onion', 'Biggy']],
                'jalapenos' => [[$beef, $cheddar, ['Jalapeños', 'garnish', 20], ['Oignons crispy', 'garnish', 20]], ['Biggy', 'Fromagère', 'Buffalo']],
                'buffalo' => [[$beef, $cheddar], ['Fromagère', 'Biggy', 'Buffalo']],
                default => null,
            };
            return $burger === null ? null : [['Laitue', 'garnish', 35], ...$burger[0], ...$this->sauces($burger[1], 30)];
        }

        if (in_array($category, ['Taco Day', 'Taco Bowl', 'Tafrnout'], true)) {
            $xl = str_ends_with($slug, '-xl');
            $protein = match (true) {
                str_contains($slug, 'shawarma') => 'Shawarma',
                str_contains($slug, 'escalope') => 'Escalope',
                str_contains($slug, 'viande-hachee'), str_contains($slug, 'kefta') => 'Viande Hachée',
                str_contains($slug, 'mixte') => 'Mixte',
                str_contains($slug, 'poulet') => 'Poulet',
                default => null,
            };
            if ($protein === null) {
                return null;
            }
            $base = match ($category) {
                'Taco Day' => [['Frites', 'base', $xl ? 100 : 75], $cheddar],
                'Taco Bowl' => [['Frites', 'base', 150]],
                'Tafrnout' => [['Laitue', 'garnish', 20], $cheddar],
            };
            $meat = match ($protein) {
                'Mixte' => [
                    ['Poulet', 'protein', $category === 'Tafrnout' ? 60 : ($xl ? 100 : 80)],
                    ['Escalope', 'protein', $xl ? 2 : 1],
                ],
                'Escalope' => [['Escalope', 'protein', $xl ? 3 : 2]],
                default => [[$protein, 'protein', match ($category) {
                    'Taco Day' => $xl ? 120 : 80,
                    'Taco Bowl' => $protein === 'Viande Hachée' ? 100 : 120,
                    'Tafrnout' => 100,
                }]],
            };
            $recipeSauces = $category === 'Tafrnout' && $protein === 'Shawarma'
                ? [['Mayonnaise', 'sauce', 40], ['Fromagère', 'sauce', 20]]
                : $this->sauces(['Fromagère', 'Biggy', 'Andalouse'], match ($category) {
                    'Taco Day' => $xl ? 45 : 30, 'Taco Bowl' => 40, 'Tafrnout' => 20,
                });
            return [...$base, ...$meat, ...$recipeSauces];
        }

        return match ($category) {
            'Salade' => [
                ...array_map(fn ($ingredient) => [$ingredient, 'garnish', 30], [
                    'Laitue', 'Concombre', 'Tomate', 'Oignon', 'Pomme de terre', 'Betterave', 'Carotte',
                    'Chou rouge', 'Chou blanc', 'Courgette',
                ]),
                ['Riz', 'garnish', 50], ['Pâtes', 'garnish', 50], ['Olives', 'garnish', 20], ['Raisins secs', 'garnish', 20],
                ...match ($slug) {
                    'saumon' => [['Saumon', 'protein', 100]], 'thon' => [['Thon', 'protein', 50]],
                    'calamar' => [['Calamar', 'protein', 100]], 'poulet' => [['Poulet', 'protein', 100]],
                    'escalope-thon' => [['Escalope', 'protein', 1], ['Thon', 'protein', 50]],
                    'poulet-crevettes' => [['Poulet', 'protein', 60], ['Crevettes', 'protein', 100]], default => [],
                },
                ...$this->sauces(['Mayonnaise'], 50),
            ],
            'Golden Box' => [['Strips', 'protein', 4], ['Nuggets', 'protein', 4], ['Frites', 'base', 100], ...$this->sauces(['Mayonnaise', 'Ketchup'], 20)],
            'Suppléments' => match (true) {
                $slug === 'ananas' => [['Ananas', 'fruit', 1]],
                $slug === 'frites' => [['Frites', 'base', 90]],
                in_array(Str::beforeLast($name, ' - '), self::SOFT_DRINKS, true) => [[$name, 'bottled-drink', 1]],
                default => null,
            },
            'Jus naturels' => $this->drinkRecipe($slug),
            default => null,
        };
    }

    private function drinkRecipe(string $slug): ?array
    {
        if (in_array($slug, ['mojito-classique', 'mojito-fraise'], true)) {
            return [
                ['Monada pour mojito', 'drink', 400], ['Citron', 'fruit', 20], ['Sucre', 'base', 20], ['Menthe', 'garnish', 10],
                ...($slug === 'mojito-fraise' ? [['Fraise', 'fruit', 20]] : []),
            ];
        }
        if (in_array($slug, ['milk-shake-fraise', 'milkshake-fraise'], true)) {
            return [['Lait', 'drink', 400], ['Fraise', 'fruit', 100]];
        }

        $xl = str_ends_with($slug, '-xl');
        $name = $xl ? substr($slug, 0, -3) : $slug;
        $fruit = match ($name) {
            'solaris' => 'Ananas pour jus', 'fresca' => 'Fraise', 'grenoo', 'detox' => 'Fruits verts',
            'mango' => 'Mangue', 'berbery' => 'Fruits rouges', 'blueberry', 'blubery' => 'Myrtille',
            'avocado' => 'Avocat', 'oranban', 'oran-ban' => 'Banane', default => null,
        };
        if ($fruit === null) {
            return null;
        }
        return [
            [$fruit, 'fruit', $xl ? 90 : 60],
            [$name === 'avocado' ? 'Lait' : 'Jus d’orange', 'drink', $xl ? 290 : 210],
            ...match ($name) {
                'solaris' => [['Couc', 'drink', $xl ? 35 : 20]],
                'detox' => [['Gingembre frais', 'garnish', 20], ['Citron', 'fruit', 20]],
                default => [],
            },
        ];
    }

    private function sauces(array $names, ?int $quantity): array
    {
        return array_map(fn ($name) => [$name, 'sauce', $quantity], $names);
    }
}
