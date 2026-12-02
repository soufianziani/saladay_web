<?php

namespace App\Services;

class OrderPackaging
{
    public const CATALOG = [
        'sachet-sandwich' => ['Sachet sandwich', 50, '7 DH le paquet'],
        'sachet-frites' => ['Sachet à frites', 50, '6 DH le paquet'],
        'sachet-kraft' => ['Sachet kraft individuel'],
        'sac-kraft-petit' => ['Sac kraft petit', null, '1 DH la pièce'],
        'sac-kraft-moyen' => ['Sac kraft moyen'],
        'sac-kraft-grand' => ['Sac kraft grand', 50, '1 DH la pièce'],
        'sac-sachet' => ['Sac sachet', 50, '8 DH le paquet'],
        'serviette' => ['Serviette', 250],
        'pot-sauce' => ['Pot à sauce', 100],
        'boite-burger-kraft' => ['Boîte burger kraft'],
        'gant' => ['Gant', 50],
        'bol-kraft' => ['Bol kraft', 50],
        'bol-salade-kraft' => ['Bol à salade carré moyen'],
        'fourchette' => ['Fourchette'],
        'boite-golden-kraft' => ['Boîte Golden Box kraft'],
        'bouteille-jus-250' => ['Bouteille à jus 250 mL'],
        'bouteille-jus-330' => ['Bouteille à jus 330 mL'],
        'gobelet-400' => ['Gobelet 400 mL', 50],
        'paille' => ['Paille'],
    ];

    public function quantities(iterable $items): array
    {
        $totals = [];
        $groupedMeals = [];
        $hasItems = false;
        foreach ($items as $item) {
            $category = $item->product?->category?->name;
            $quantity = (int) $item->quantity;
            $hasItems = $hasItems || ($category !== null && $quantity > 0);
            $customization = $item->customizations_json ?? [];
            $materials = match ($category) {
                'Taco Day', 'Tafrnout' => ['sachet-sandwich', 'sachet-kraft', 'pot-sauce'],
                'Burger' => ['boite-burger-kraft', 'sachet-kraft', 'pot-sauce', 'gant'],
                'Taco Bowl' => ['bol-kraft', 'sachet-kraft', 'fourchette'],
                'Salade' => ['bol-salade-kraft', 'sachet-kraft', 'fourchette'],
                'Golden Box' => ['boite-golden-kraft', 'sac-kraft-petit'],
                'Jus naturels' => ['paille', 'sac-sachet'],
                default => [],
            };

            if ($category === 'Jus naturels') {
                $name = mb_strtolower($item->product->name);
                $materials[] = match (true) {
                    str_starts_with($name, 'mojito'), str_starts_with(str_replace('-', '', $name), 'milkshake') => 'gobelet-400',
                    str_ends_with($name, 'xl') => 'bouteille-jus-330',
                    default => 'bouteille-jus-250',
                };
            }

            if (in_array($category, ['Taco Day', 'Tafrnout', 'Burger'], true) && empty($customization['without_side_fries'])) {
                $materials[] = 'sachet-frites';
            }
            if ($category === 'Suppléments' && $item->product->name === 'Frites') {
                $materials[] = 'sachet-frites';
                if (! empty($customization['side_sauce'])) {
                    $materials[] = 'pot-sauce';
                }
            }
            if ($category === 'Suppléments' && $item->product->name === 'Sauce') {
                $materials[] = 'pot-sauce';
            }
            foreach ($materials as $material) {
                $totals[$material] = ($totals[$material] ?? 0) + $quantity;
            }
            if ($category === 'Golden Box') {
                $totals['pot-sauce'] = ($totals['pot-sauce'] ?? 0) + 3 * $quantity;
            }
            if (in_array($category, ['Taco Day', 'Tafrnout', 'Burger', 'Taco Bowl', 'Salade'], true)) {
                $groupedMeals[$category] = ($groupedMeals[$category] ?? 0) + $quantity;
            }
        }

        $meals = array_sum($groupedMeals);
        if ($meals === 2) {
            $pairedCategory = count($groupedMeals) === 1 ? array_key_first($groupedMeals) : null;
            $bag = in_array($pairedCategory, ['Burger', 'Taco Bowl', 'Salade'], true) ? 'sac-kraft-petit' : 'sac-kraft-moyen';
            $totals[$bag] = ($totals[$bag] ?? 0) + 1;
        } elseif ($meals >= 3) {
            $large = $meals >= 5 || isset($groupedMeals['Burger']) || count($groupedMeals) > 1;
            $bag = $large ? 'sac-kraft-grand' : 'sac-kraft-petit';
            $totals[$bag] = ($totals[$bag] ?? 0) + ($large ? (int) ceil($meals / 5) : 1);
        }

        if ($hasItems) {
            $totals['serviette'] = 1;
        }

        return $totals;
    }
}
