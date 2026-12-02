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
        $options = MenuCatalog::customizationOptions($product);
        $sideSauceId = (int) ($customization['side_sauce_id'] ?? 0);
        $withoutSideFries = (bool) ($customization['without_side_fries'] ?? false);
        if ((! $options['supplements'] && ($extraCheddar || $supplementProductIds !== []))
            || ($options['sauce_mode'] === 'none' && $selectedSauceIds !== [])
            || ($options['max_sauces'] !== null && ($removeAllSauces || count($selectedSauceIds) > $options['max_sauces']))
            || ($withoutSideFries && ! $options['offered_fries'])) {
            throw ValidationException::withMessages(['customizations' => 'Cette option de personnalisation est indisponible pour ce produit.']);
        }
        $paidSauce = $options['paid_sauce_pot'];
        $sideSauce = $sideSauceId && $options['side_sauce']
            ? Ingredient::whereKey($sideSauceId)->where('is_sauce', true)
                ->when(! $paidSauce, fn ($query) => $query->whereIn('slug', ['sauce-ketchup', 'sauce-mayonnaise']))->first()
            : null;
        if ($paidSauce && ! $sideSauce) {
            throw ValidationException::withMessages(['customizations' => 'Choisissez la sauce du pot.']);
        }
        if ($sideSauceId && ! $sideSauce) {
            throw ValidationException::withMessages(['customizations' => 'Choisissez du ketchup ou de la mayonnaise en accompagnement.']);
        }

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
                ->where('name', '!=', 'Sauce')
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
        $defaultSaucePortion = (float) ($recipes->where('role', 'sauce')->where('quantity', '>', 0)->min('quantity') ?? 15);

        foreach ($recipes as $recipe) {
            if ($recipe->role === 'sauce') {
                if ($removeAllSauces || ($options['sauce_mode'] === 'replace' && $selectedSauceIds !== [])) {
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
        $removedSauceIds = [];
        $addedSauceIds = $selectedSauceIds;
        if (count($selectedSauceIds) > 0) {
            $sauces = Ingredient::whereIn('id', $selectedSauceIds)->where('is_sauce', true)->get()->keyBy('id');
            if ($sauces->count() !== count($selectedSauceIds)) {
                throw ValidationException::withMessages([
                    'customizations' => ['Une ou plusieurs sauces sélectionnées sont invalides.'],
                ]);
            }
            if ($options['max_sauces'] === 1 && $sauces->contains(fn (Ingredient $sauce) => in_array($sauce->slug, ['sauce-ketchup', 'sauce-mayonnaise'], true))) {
                throw ValidationException::withMessages(['customizations' => 'La mayonnaise et le ketchup sont déjà inclus dans la Golden Box.']);
            }

            $sauceNames = [];
            foreach ($selectedSauceIds as $sid) {
                $sauce = $sauces[$sid];
                $sauceNames[] = mb_strtoupper(str_replace('Sauce ', '', $sauce->name));
                $includedRecipe = $options['sauce_mode'] === 'replace' ? $recipes->where('role', 'sauce')->firstWhere('ingredient_id', $sid) : null;
                $effectivePerUnit[$sid] = ($effectivePerUnit[$sid] ?? 0.0) + (float) ($includedRecipe?->quantity ?? $defaultSaucePortion);
            }
            $summaryLines[] = 'SAUCES CHOISIES: ' . implode(', ', $sauceNames);

            $freeLimit = $options['free_sauces'];
            $defaults = $recipes->where('role', 'sauce')->pluck('ingredient_id')->all();
            if ($options['sauce_mode'] === 'replace') {
                $removedSauceIds = array_values(array_diff($defaults, $selectedSauceIds));
                $addedSauceIds = array_values(array_diff($selectedSauceIds, $defaults));
            }
            if ($options['sauce_mode'] === 'replace' && count($defaults) > $freeLimit && array_diff($defaults, $selectedSauceIds) === []) {
                $freeLimit = count($defaults);
            }
            $extraSaucesCount = max(0, count($selectedSauceIds) - $freeLimit);
            $sauceSurcharge = round($extraSaucesCount * $options['sauce_price'], 2);
        }
        if ($sideSauce) {
            $effectivePerUnit[$sideSauceId] = ($effectivePerUnit[$sideSauceId] ?? 0.0) + ($paidSauce ? 30 : 15);
            $summaryLines[] = 'SAUCE À PART : ' . $sideSauce->name;
        }
        if ($withoutSideFries) {
            $summaryLines[] = 'SANS FRITES EN ACCOMPAGNEMENT';
        }

        $cheddarSurcharge = 0.0;
        $cheddarViaProduct = $supplementProducts->contains(fn ($p) => mb_strtolower($p->name) === 'cheddar');
        if ($extraCheddar && ! $cheddarViaProduct) {
            $cheddar = Ingredient::where('slug', 'cheddar')->first();
            if ($cheddar) {
                $effectivePerUnit[$cheddar->id] = ($effectivePerUnit[$cheddar->id] ?? 0.0) + ($cheddar->unit === 'PCS' ? 1 : self::EXTRA_CHEDDAR_GRAMS);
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
                'removed_sauce_ids' => $removedSauceIds,
                'added_sauce_ids' => $addedSauceIds,
                'extra_cheddar' => $extraCheddar,
                'supplement_product_ids' => $supplementProductIds,
                'side_sauce' => $sideSauce?->name,
                'golden_box_sauces' => $options['max_sauces'] === 1,
                'without_side_fries' => $withoutSideFries,
                'effective_ingredients' => $effectiveTotal,
            ],
            'customization_summary' => count($uniqueSummary) > 0 ? implode("\n", $uniqueSummary) : null,
            'effective_ingredients' => $effectiveTotal,
        ];
    }

    /**
     * Format structured, compact French kitchen ticket lines for a single order or complimentary item.
     *
     * @param  array<string, mixed>|null  $customizationsJson
     * @return array<int, string>
     */
    public function formatKitchenItemLines(
        int $quantity,
        string $productName,
        ?array $customizationsJson = null,
        ?string $customizationSummary = null,
        ?string $extraNotes = null
    ): array {
        $lines = [
            '------------------------------',
            "{$quantity} x " . mb_strtoupper(trim($productName)),
            '------------------------------',
        ];

        $sansList = [];
        $saucesList = [];
        $supplementsList = [];
        $notesList = [];

        $json = is_array($customizationsJson) ? $customizationsJson : [];
        if (! empty($json['side_sauce'])) {
            $notesList[] = 'SAUCE À PART : ' . mb_strtoupper($json['side_sauce']);
        }
        if (! empty($json['golden_box_sauces'])) {
            $notesList[] = 'SAUCES INCLUSES : MAYONNAISE ET KETCHUP';
        }
        if (! empty($json['without_side_fries'])) {
            $sansList[] = 'FRITES EN ACCOMPAGNEMENT';
        }
        $hasStructuredJson = ! empty($json['removed_ingredient_ids'])
            || ! empty($json['remove_all_sauces'])
            || ! empty($json['selected_sauce_ids'])
            || ! empty($json['extra_cheddar'])
            || ! empty($json['supplement_product_ids'])
            || ! empty($json['side_sauce'])
            || ! empty($json['without_side_fries']);

        if ($hasStructuredJson) {
            if (! empty($json['removed_ingredient_ids'])) {
                $ingNames = Ingredient::whereIn('id', $json['removed_ingredient_ids'])->pluck('name', 'id');
                foreach ($json['removed_ingredient_ids'] as $rid) {
                    if (isset($ingNames[$rid])) {
                        $sansList[] = mb_strtoupper(trim((string) $ingNames[$rid]));
                    }
                }
            }
            if (! empty($json['remove_all_sauces'])) {
                $sansList[] = 'TOUTES LES SAUCES';
            }
            $removedSauces = $json['removed_sauce_ids'] ?? [];
            $addedSauces = $json['added_sauce_ids'] ?? $json['selected_sauce_ids'] ?? [];
            if ($removedSauces !== [] || $addedSauces !== []) {
                $sauceNames = Ingredient::whereIn('id', [...$removedSauces, ...$addedSauces])->pluck('name', 'id');
                foreach ($removedSauces as $sid) {
                    if (isset($sauceNames[$sid])) {
                        $lines[] = 'SANS ' . mb_strtoupper(trim(str_replace('Sauce ', '', (string) $sauceNames[$sid])));
                    }
                }
                foreach ($addedSauces as $sid) {
                    if (isset($sauceNames[$sid])) {
                        $saucesList[] = mb_strtoupper(trim(str_replace('Sauce ', '', (string) $sauceNames[$sid])));
                    }
                }
            }
            if (! empty($json['extra_cheddar'])) {
                $supplementsList[] = "CHEDDAR x{$quantity}";
            }
            if (! empty($json['supplement_product_ids'])) {
                $supProducts = Product::whereIn('id', $json['supplement_product_ids'])->get()->keyBy('id');
                foreach ($json['supplement_product_ids'] as $spId) {
                    if (isset($supProducts[$spId])) {
                        $spName = $supProducts[$spId]->affichage_name ?: $supProducts[$spId]->name;
                        $supplementsList[] = mb_strtoupper(trim($spName)) . " x{$quantity}";
                    }
                }
            }
        } elseif (! empty($customizationSummary)) {
            foreach (preg_split('/\r?\n|•/', $customizationSummary) ?: [] as $rawPart) {
                $part = mb_strtoupper(trim($rawPart));
                if ($part === '') {
                    continue;
                }
                if (str_starts_with($part, 'SANS ')) {
                    $sansList[] = trim(substr($part, 5));
                } elseif (str_starts_with($part, 'SAUCES CHOISIES:')) {
                    foreach (explode(',', substr($part, 16)) as $s) {
                        if (trim($s) !== '') {
                            $saucesList[] = trim($s);
                        }
                    }
                } elseif (str_starts_with($part, 'SAUCES:')) {
                    foreach (explode(',', substr($part, 7)) as $s) {
                        if (trim($s) !== '') {
                            $saucesList[] = trim($s);
                        }
                    }
                } elseif (str_starts_with($part, 'SUPPLÉMENT ')) {
                    $supplementsList[] = trim(substr($part, 11)) . " x{$quantity}";
                } else {
                    $notesList[] = $part;
                }
            }
        }

        if (! empty($extraNotes)) {
            $summaryUpper = mb_strtoupper(trim((string) $customizationSummary));
            foreach (preg_split('/\r?\n/', $extraNotes) ?: [] as $noteLine) {
                $trimmed = trim($noteLine);
                if ($trimmed === '') {
                    continue;
                }
                // Avoid duplicating lines already represented from customization_summary
                if ($summaryUpper !== '' && str_contains($summaryUpper, mb_strtoupper($trimmed))) {
                    continue;
                }
                $notesList[] = mb_strtoupper($trimmed);
            }
        }

        $sansList = array_values(array_unique($sansList));
        $saucesList = array_values(array_unique($saucesList));
        $supplementsList = array_values(array_unique($supplementsList));
        $notesList = array_values(array_unique($notesList));

        if (! empty($sansList)) {
            $lines[] = 'SANS :';
            foreach ($sansList as $s) {
                $lines[] = '  - ' . $s;
            }
            $lines[] = '';
        }

        if (! empty($saucesList)) {
            $lines[] = 'SAUCES :';
            foreach ($saucesList as $s) {
                $lines[] = '  - ' . $s;
            }
            $lines[] = '';
        }

        if (! empty($supplementsList)) {
            $lines[] = 'SUPPLÉMENTS :';
            foreach ($supplementsList as $s) {
                $lines[] = '  - ' . $s;
            }
            $lines[] = '';
        }

        if (! empty($notesList)) {
            $lines[] = 'NOTES CUISINE :';
            foreach ($notesList as $n) {
                $lines[] = '  - ' . $n;
            }
            $lines[] = '';
        }

        return $lines;
    }
}
