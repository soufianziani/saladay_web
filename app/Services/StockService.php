<?php

namespace App\Services;

use App\Models\ComplimentaryMeal;
use App\Models\Ingredient;
use App\Models\Order;
use App\Models\StockMovement;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class StockService
{
    public function __construct(private AuditLogService $audit) {}

    public function initializeIngredient(Ingredient $ingredient, float $initialQuantity, float $alertThreshold, User $admin): Ingredient
    {
        return DB::transaction(function () use ($ingredient, $initialQuantity, $alertThreshold, $admin) {
            $locked = Ingredient::whereKey($ingredient->id)->lockForUpdate()->firstOrFail();

            $locked->update([
                'is_configured' => true,
                'initial_quantity' => round($initialQuantity, 3),
                'current_quantity' => round($initialQuantity, 3),
                'alert_threshold' => round($alertThreshold, 3),
            ]);

            StockMovement::create([
                'ingredient_id' => $locked->id,
                'reference_type' => 'ManualInit',
                'reference_id' => null,
                'movement_type' => StockMovement::TYPE_INITIAL,
                'quantity_delta' => round($initialQuantity, 3),
                'balance_after' => round($initialQuantity, 3),
                'user_id' => $admin->id,
                'idempotency_key' => 'init:' . $locked->id . ':' . uniqid(),
                'notes' => 'Initial stock configured by Admin',
            ]);

            $this->audit->log('stock.ingredient_initialized', $admin, $admin, 'Ingredient', $locked->id, [
                'initial_quantity' => round($initialQuantity, 3),
                'alert_threshold' => round($alertThreshold, 3),
            ]);

            return $locked->fresh();
        });
    }

    public function restock(int $id, float $amount, bool $packaged, string $requestId, User $admin): Ingredient
    {
        return DB::transaction(function () use ($id, $amount, $packaged, $requestId, $admin) {
            $ingredient = Ingredient::whereKey($id)->lockForUpdate()->firstOrFail();
            $package = $ingredient->stockPackage();
            if ($packaged && ! $package) {
                throw ValidationException::withMessages(['packages' => 'Cet ingrédient ne dispose pas d’un conditionnement.']);
            }
            if ($ingredient->unit === 'PCS' && floor($amount) !== $amount) {
                throw ValidationException::withMessages(['quantity' => 'Saisissez un nombre entier de pièces.']);
            }

            $key = "restock:{$id}:{$requestId}";
            if (StockMovement::where('idempotency_key', $key)->exists()) {
                return $ingredient;
            }

            $added = $amount * ($packaged ? $package['size'] : 1);
            $available = round((float) $ingredient->current_quantity + $added, 3);
            if ($available > 999999999.999) {
                throw ValidationException::withMessages(['packages' => 'La quantité totale dépasse la capacité de stockage.']);
            }
            $ingredient->update([
                'is_configured' => true,
                'initial_quantity' => $ingredient->initial_quantity ?? $added,
                'current_quantity' => $available,
            ]);
            StockMovement::create([
                'ingredient_id' => $ingredient->id,
                'reference_type' => 'ManualRestock',
                'movement_type' => StockMovement::TYPE_ADJUSTMENT,
                'quantity_delta' => $added,
                'balance_after' => $available,
                'user_id' => $admin->id,
                'idempotency_key' => $key,
                'notes' => $packaged ? 'Réapprovisionnement par conditionnement' : 'Réapprovisionnement en unité de stock',
            ]);

            return $ingredient;
        });
    }

    /**
     * Convert a recipe consumption quantity into the ingredient's configured stock unit (KG, L, or PCS).
     * Never silently converts PCS to KG or L.
     */
    public function convertRecipeQuantityToStockUnit(float $recipeQty, string $stockUnit): float
    {
        $unit = strtoupper(trim($stockUnit));

        return match ($unit) {
            'KG', 'L' => round($recipeQty / 1000, 3),
            'PCS', 'PIECE' => round($recipeQty, 3),
            default => round($recipeQty, 3),
        };
    }

    /**
     * Exact-once stock deduction for a confirmed Order.
     * Negative inventory is permitted and never blocks checkout.
     *
     * @param  array<int, float>  $ingredientTotals  Quantities in recipe units (g, ml, or piece)
     */
    public function deductForReference(string $referenceType, int $referenceId, array $ingredientTotals, ?User $actor = null): void
    {
        if (empty($ingredientTotals)) {
            return;
        }

        DB::transaction(function () use ($referenceType, $referenceId, $ingredientTotals, $actor) {
            ksort($ingredientTotals);
            $ingredients = Ingredient::whereIn('id', array_keys($ingredientTotals))
                ->where('is_configured', true)
                ->lockForUpdate()
                ->get()
                ->keyBy('id');

            foreach ($ingredientTotals as $ingId => $rawQtyUsed) {
                if ($rawQtyUsed <= 0 || ! isset($ingredients[$ingId])) {
                    continue;
                }

                $idempotencyKey = "deduct:{$referenceType}:{$referenceId}:{$ingId}";
                if (StockMovement::where('idempotency_key', $idempotencyKey)->exists()) {
                    continue;
                }

                $ing = $ingredients[$ingId];
                $qtyUsed = $this->convertRecipeQuantityToStockUnit((float) $rawQtyUsed, (string) $ing->unit);
                if ($qtyUsed <= 0) {
                    continue;
                }

                $newBalance = round(((float) $ing->current_quantity) - $qtyUsed, 3);
                $ing->update(['current_quantity' => $newBalance]);

                StockMovement::create([
                    'ingredient_id' => $ing->id,
                    'reference_type' => $referenceType,
                    'reference_id' => $referenceId,
                    'movement_type' => StockMovement::TYPE_DEDUCTION,
                    'quantity_delta' => -$qtyUsed,
                    'balance_after' => $newBalance,
                    'user_id' => $actor?->id,
                    'idempotency_key' => $idempotencyKey,
                ]);
            }
        });
    }

    /**
     * Reverse stock deduction ONLY if prep_status === 'pending_prep' (before kitchen prep begins).
     */
    public function reverseForReference(string $referenceType, int $referenceId, string $prepStatus, ?User $actor = null): bool
    {
        if ($prepStatus !== 'pending_prep') {
            $this->audit->log('stock.reversal_skipped_in_prep', $actor, $actor, $referenceType, $referenceId, [
                'prep_status' => $prepStatus,
            ]);

            return false;
        }

        return DB::transaction(function () use ($referenceType, $referenceId, $actor) {
            $deductions = StockMovement::query()
                ->where('reference_type', $referenceType)
                ->where('reference_id', $referenceId)
                ->where('movement_type', StockMovement::TYPE_DEDUCTION)
                ->get();

            if ($deductions->isEmpty()) {
                return false;
            }

            $ingIds = $deductions->pluck('ingredient_id')->unique()->all();
            $ingredients = Ingredient::whereIn('id', $ingIds)->lockForUpdate()->get()->keyBy('id');
            $reversedAny = false;

            foreach ($deductions as $deduction) {
                $reverseKey = "reverse:{$referenceType}:{$referenceId}:{$deduction->ingredient_id}";
                if (StockMovement::where('idempotency_key', $reverseKey)->exists()) {
                    continue;
                }

                $ing = $ingredients[$deduction->ingredient_id] ?? null;
                if (! $ing) {
                    continue;
                }

                $restoreQty = abs((float) $deduction->quantity_delta);
                $newBalance = round(((float) $ing->current_quantity) + $restoreQty, 3);
                $ing->update(['current_quantity' => $newBalance]);

                StockMovement::create([
                    'ingredient_id' => $ing->id,
                    'reference_type' => $referenceType,
                    'reference_id' => $referenceId,
                    'movement_type' => StockMovement::TYPE_REVERSAL,
                    'quantity_delta' => $restoreQty,
                    'balance_after' => $newBalance,
                    'user_id' => $actor?->id,
                    'idempotency_key' => $reverseKey,
                    'notes' => 'Cancelled before kitchen preparation',
                ]);
                $reversedAny = true;
            }

            return $reversedAny;
        });
    }

    public function deductForOrder(Order $order, ?User $actor = null): void
    {
        $order->loadMissing('orderItems.product.category');
        $totals = [];
        foreach ($order->orderItems as $item) {
            $eff = $item->customizations_json['effective_ingredients'] ?? [];
            foreach ($eff as $ingId => $qty) {
                $totals[(int) $ingId] = ($totals[(int) $ingId] ?? 0.0) + (float) $qty;
            }
        }
        $extras = (new OrderPackaging())->quantities($order->orderItems);
        if ($order->offered_fries_quantity > 0) {
            $extras['frites'] = 50 * $order->offered_fries_quantity;
        }
        $ingredientIds = Ingredient::whereIn('slug', array_keys($extras))->pluck('id', 'slug');
        foreach ($extras as $slug => $quantity) {
            if (isset($ingredientIds[$slug])) {
                $id = $ingredientIds[$slug];
                $totals[$id] = ($totals[$id] ?? 0.0) + $quantity;
            }
        }
        $this->deductForReference('Order', $order->id, $totals, $actor);
    }

    public function deductForComplimentaryMeal(ComplimentaryMeal $meal, ?User $actor = null): void
    {
        $meal->loadMissing('items');
        $totals = [];
        foreach ($meal->items as $item) {
            $eff = $item->customizations_json['effective_ingredients'] ?? [];
            foreach ($eff as $ingId => $qty) {
                $totals[(int) $ingId] = ($totals[(int) $ingId] ?? 0.0) + (float) $qty;
            }
        }
        $this->deductForReference('ComplimentaryMeal', $meal->id, $totals, $actor);
    }
}
