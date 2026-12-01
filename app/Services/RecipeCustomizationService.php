<?php

namespace App\Services;

use App\Models\Ingredient;
use App\Models\Product;
use Illuminate\Validation\ValidationException;

class RecipeCustomizationService
{
    public const FREE_SAUCE_LIMIT = 3;
    public const EXTRA_SAUCE_PRICE = 3.00;
    public const EXTRA_CHEDDAR_PRICE = 3.00;
    public const EXTRA_CHEDDAR_GRAMS = 17.0;

    /**
     * Resolve authoritative pricing, kitchen summary, and effective ingredient consumption
     * for a single customized order item or complimentary meal item.
     *
     * @param  array<string, mixed>  $customization
     * @return array{
     *     base_price: float,
     *     extra_price: float,
     *     unit_price: float,
     *     customizations_json: array<string, mixed>,
     *     customization_summary: string|null,
     *     effective_ingredients: array<int, float>
     * }
     */
    public function resolve(Product $product, int $quantity, array $customization = []): array
    {
        $product->loadMissing(['recipes.ingredient', 'category']);

        $removedIds = array_values(array_unique(array_map('intval', $customization['removed_ingredient_ids'] ?? [])));
        $removeAllSauces = (bool) ($customization['remove_all_sauces'] ?? false);
        $selectedSauceIds = array_values(array_unique(array_map('intval', $customization['selected_sauce_ids'] ?? [])));
        $extraCheddar = (bool) ($customization['extra_cheddar'] ?? false);
        $supplementProductIds = array_values(array_unique(array_map('intval', $customization['supplement_product_ids'] ?? [])));

        if ($removeAllSauces && count($selectedSauceIds) > 0) {
            throw ValidationException::withMessages([
                'customizations' => ['SANS SAUCE et la sélection de sauces sont mutuellement exclusifs.'],
            ]);
        }

        $recipes = $product->recipes;
        $cheeseIngredientIds = $recipes->where('role', 'cheese')->pluck('ingredient_id')->all();
        $removedCheese = count(array_intersect($removedIds, $cheeseIngredientIds)) > 0;

        $supplementProducts = count($supplementProductIds) > 0
            ? Product::with('recipes.ingredient')
                ->whereIn('id', $supplementProductIds)
                ->where('available', true)
                ->whereHas('category', fn ($q) => $q->where('name', 'Suppléments'))
                ->get()
                ->keyBy('id')
            : collect();

        if ($supplementProducts->count() !== count($supplementProductIds)) {
            throw ValidationException::withMessages([
                'customizations' => ['Un ou plusieurs suppléments sélectionnés sont invalides.'],
            ]);
        }

        $hasCheddarSupplement = $extraCheddar || $supplementProducts->contains(fn ($p) => mb_strtolower($p->name) === 'cheddar');
        if ($removedCheese && $hasCheddarSupplement) {
            throw ValidationException::withMessages([
                'customizations' => ['SANS FROMAGE et SUPPLÉMENT CHEDDAR sont mutuellement exclusifs.'],
            ]);
        }

        $effectivePerUnit = [];
        $summaryLines = [];
        $defaultSaucePortion = 15.0;

        foreach ($recipes as $recipe) {
            if ($recipe->role === 'sauce') {
                $defaultSaucePortion = (float) $recipe->quantity;
                if ($removeAllSauces || count($selectedSauceIds) > 0) {
                    continue;
                }
            }

            if ($recipe->is_removable && in_array($recipe->ingredient_id, $removedIds, true)) {
                $label = $recipe->removal_label ?: ('SANS ' . mb_strtoupper($recipe->ingredient->name));
                $summaryLines[] = $label;
                continue;
            }

            $effectivePerUnit[$recipe->ingredient_id] = ($effectivePerUnit[$recipe->ingredient_id] ?? 0.0) + (float) $recipe->quantity;
        }

        if ($removeAllSauces) {
            $summaryLines[] = 'SANS SAUCE';
        }

        $sauceSurcharge = 0.0;
        if (count($selectedSauceIds) > 0) {
            $sauces = Ingredient::whereIn('id', $selectedSauceIds)->where('is_sauce', true)->get()->keyBy('id');
            if ($sauces->count() !== count($selectedSauceIds)) {
                throw ValidationException::withMessages([
                    'customizations' => ['Une ou plusieurs sauces sélectionnées sont invalides.'],
                ]);
            }

            $sauceNames = [];
            foreach ($selectedSauceIds as $sid) {
                $sauce = $sauces[$sid];
                $sauceNames[] = mb_strtoupper(str_replace('Sauce ', '', $sauce->name));
                $effectivePerUnit[$sid] = ($effectivePerUnit[$sid] ?? 0.0) + $defaultSaucePortion;
            }
            $summaryLines[] = 'SAUCES CHOISIES: ' . implode(', ', $sauceNames);

            $extraSaucesCount = max(0, count($selectedSauceIds) - self::FREE_SAUCE_LIMIT);
            $sauceSurcharge = round($extraSaucesCount * self::EXTRA_SAUCE_PRICE, 2);
        }

        $cheddarSurcharge = 0.0;
        $cheddarViaProduct = $supplementProducts->contains(fn ($p) => mb_strtolower($p->name) === 'cheddar');
        if ($extraCheddar && ! $cheddarViaProduct) {
            $cheddar = Ingredient::where('slug', 'cheddar')->first();
            if ($cheddar) {
                $effectivePerUnit[$cheddar->id] = ($effectivePerUnit[$cheddar->id] ?? 0.0) + self::EXTRA_CHEDDAR_GRAMS;
            }
            $summaryLines[] = 'SUPPLÉMENT CHEDDAR';
            $cheddarSurcharge = self::EXTRA_CHEDDAR_PRICE;
        }

        $supplementsSurcharge = 0.0;
        foreach ($supplementProductIds as $spId) {
            $sp = $supplementProducts[$spId];
            $supplementsSurcharge = round($supplementsSurcharge + (float) $sp->price, 2);
            $summaryLines[] = 'SUPPLÉMENT ' . mb_strtoupper($sp->affichage_name ?: $sp->name);
            foreach ($sp->recipes as $spRecipe) {
                $effectivePerUnit[$spRecipe->ingredient_id] = ($effectivePerUnit[$spRecipe->ingredient_id] ?? 0.0) + (float) $spRecipe->quantity;
            }
        }

        $effectiveTotal = [];
        foreach ($effectivePerUnit as $ingId => $qtyPerUnit) {
            $effectiveTotal[$ingId] = round($qtyPerUnit * $quantity, 3);
        }

        $basePrice = round((float) $product->price, 2);
        $extraPrice = round($sauceSurcharge + $cheddarSurcharge + $supplementsSurcharge, 2);
        $unitPrice = round($basePrice + $extraPrice, 2);
        $uniqueSummary = array_values(array_unique($summaryLines));

        return [
            'base_price' => $basePrice,
            'extra_price' => $extraPrice,
            'unit_price' => $unitPrice,
            'customizations_json' => [
                'removed_ingredient_ids' => $removedIds,
                'remove_all_sauces' => $removeAllSauces,
                'selected_sauce_ids' => $selectedSauceIds,
                'extra_cheddar' => $extraCheddar,
                'supplement_product_ids' => $supplementProductIds,
                'effective_ingredients' => $effectiveTotal,
            ],
            'customization_summary' => count($uniqueSummary) > 0 ? implode("\n", $uniqueSummary) : null,
            'effective_ingredients' => $effectiveTotal,
        ];
    }
}
