<?php

namespace App\Http\Controllers;

use App\Models\Ingredient;
use App\Models\StockMovement;
use App\Services\OrderPackaging;
use App\Services\StockService;
use Illuminate\Http\Request;
use Inertia\Inertia;

class StockManagementController extends Controller
{
    public function __construct(private StockService $stockService) {}

    public function index(Request $request)
    {
        $ingredients = Ingredient::query()
            ->where('slug', '!=', 'sauce-salade')
            ->withCount(['recipes as recipes_to_measure' => fn ($query) => $query->where('quantity', '<=', 0)])
            ->orderByDesc('is_configured')
            ->orderBy('category')
            ->orderBy('name')
            ->get()
            ->map(function (Ingredient $ing) {
                return [
                    'id' => $ing->id,
                    'name' => $ing->name,
                    'unit' => $ing->unit,
                    'category' => $ing->category,
                    'is_sauce' => $ing->is_sauce,
                    'is_configured' => $ing->is_configured,
                    'status_label' => $ing->is_configured ? 'CONFIGURÉ' : 'NON CONFIGURÉ',
                    'initial_quantity' => $ing->initial_quantity,
                    'current_quantity' => $ing->current_quantity,
                    'alert_threshold' => $ing->alert_threshold,
                    'is_low_stock' => $ing->isLowStock(),
                    'is_out_of_stock' => $ing->is_configured && (float) $ing->current_quantity <= 0,
                    'is_negative' => $ing->is_configured && (float) $ing->current_quantity < 0,
                    'recipes_to_measure' => $ing->recipes_to_measure,
                    'stock_package' => $ing->stockPackage(),
                    'purchase_price_label' => OrderPackaging::CATALOG[$ing->slug][2] ?? null,
                ];
            });

        $alerts = $ingredients->filter(fn ($i) => $i['is_low_stock'] || $i['is_negative'])->values();
        $movements = StockMovement::with(['ingredient:id,name,unit', 'user:id,name'])
            ->orderByDesc('id')
            ->limit(100)
            ->get();

        if ($request->wantsJson()) {
            return response()->json([
                'success' => true,
                'ingredients' => $ingredients,
                'alerts' => $alerts,
                'movements' => $movements,
            ]);
        }

        return Inertia::render('StockManagement', [
            'ingredients' => $ingredients,
            'alerts' => $alerts,
            'movements' => $movements,
        ]);
    }

    public function initialize(Request $request, int $id)
    {
        $ingredient = Ingredient::findOrFail($id);
        $quantityRule = $ingredient->unit === 'PCS' ? 'integer' : 'numeric';
        $validated = $request->validate([
            'initial_quantity' => ['required', $quantityRule, 'min:0'],
            'alert_threshold' => ['sometimes', $quantityRule, 'min:0'],
        ]);
        $updated = $this->stockService->initializeIngredient(
            $ingredient,
            (float) $validated['initial_quantity'],
            (float) ($validated['alert_threshold'] ?? $ingredient->alert_threshold ?? 0),
            $request->user()
        );

        return response()->json([
            'success' => true,
            'ingredient' => $updated,
        ]);
    }

    public function restock(Request $request, int $id)
    {
        $validated = $request->validate([
            'packages' => 'required_without:quantity|prohibits:quantity|integer|min:1|max:1000000',
            'quantity' => 'required_without:packages|prohibits:packages|numeric|decimal:0,3|min:0.001|max:24000000',
            'request_id' => 'required|string|max:64',
        ]);
        $packaged = isset($validated['packages']);
        $amount = (float) ($validated['packages'] ?? $validated['quantity']);
        $ingredient = $this->stockService->restock($id, $amount, $packaged, $validated['request_id'], $request->user());

        return response()->json(['success' => true, 'ingredient' => $ingredient]);
    }
}
