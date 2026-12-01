<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        $ingredients = DB::table('ingredients')->get();

        $poultrySlugs = ['poulet', 'poulet-croustillant', 'escalope', 'strips', 'nuggets'];
        $meatSlugs = ['steak-burger', 'viande-hachee', 'shawarma', 'saumon', 'thon', 'calamar', 'crevettes'];
        $potatoSlugs = ['frites', 'pomme-de-terre'];
        $fruitSlugs = ['ananas'];
        $otherSlugs = ['riz', 'pates', 'raisins-secs'];

        foreach ($ingredients as $ing) {
            $updates = [];
            $unit = strtolower((string) $ing->unit);

            if ($unit === 'g') {
                $updates['unit'] = 'KG';
                if ($ing->initial_quantity !== null) {
                    $updates['initial_quantity'] = round(((float) $ing->initial_quantity) / 1000, 3);
                }
                if ($ing->current_quantity !== null) {
                    $updates['current_quantity'] = round(((float) $ing->current_quantity) / 1000, 3);
                }
                if ($ing->alert_threshold !== null) {
                    $updates['alert_threshold'] = round(((float) $ing->alert_threshold) / 1000, 3);
                }
            } elseif ($unit === 'ml') {
                $updates['unit'] = 'L';
                if ($ing->initial_quantity !== null) {
                    $updates['initial_quantity'] = round(((float) $ing->initial_quantity) / 1000, 3);
                }
                if ($ing->current_quantity !== null) {
                    $updates['current_quantity'] = round(((float) $ing->current_quantity) / 1000, 3);
                }
                if ($ing->alert_threshold !== null) {
                    $updates['alert_threshold'] = round(((float) $ing->alert_threshold) / 1000, 3);
                }
            } elseif ($unit === 'piece') {
                $updates['unit'] = 'PCS';
            }

            $slug = (string) $ing->slug;
            $newCategory = match (true) {
                $ing->is_sauce || $ing->category === 'sauce' => 'Sauces',
                $ing->category === 'cheese' => 'Fromages',
                $ing->category === 'drink' => 'Boissons',
                in_array($slug, $poultrySlugs, true) => 'Poulet et produits panés',
                in_array($slug, $meatSlugs, true) => 'Viandes',
                in_array($slug, $potatoSlugs, true) => 'Frites et pommes de terre',
                in_array($slug, $fruitSlugs, true) => 'Fruits',
                in_array($slug, $otherSlugs, true) => 'Autres ingrédients',
                $ing->category === 'vegetable' => 'Légumes',
                default => $ing->category,
            };

            if ($newCategory !== $ing->category) {
                $updates['category'] = $newCategory;
            }

            if (! empty($updates)) {
                DB::table('ingredients')->where('id', $ing->id)->update($updates);
            }
        }
    }

    public function down(): void
    {
        // Non-destructive: do not reverse converted quantities automatically
    }
};
