<?php

namespace App\Http\Controllers;

use App\Models\CashSession;
use App\Models\ComplimentaryMeal;
use App\Models\Ingredient;
use App\Models\Product;
use App\Models\User;
use App\Services\AuditLogService;
use App\Services\ComplimentaryMealTicketService;
use App\Services\MenuCatalog;
use App\Services\TicketClock;
use App\Services\RecipeCustomizationService;
use App\Services\StockService;
use App\Services\ZReportService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Inertia\Inertia;

class ComplimentaryMealController extends Controller
{
    public function __construct(
        private AuditLogService $audit,
        private ComplimentaryMealTicketService $tickets,
        private ZReportService $zReport,
        private RecipeCustomizationService $recipes,
        private StockService $stock,
    ) {}

    public static function getCurrentShiftEpoch(): string
    {
        $path = storage_path('app/complimentary_shift_epoch.json');
        $today = now('Africa/Casablanca')->toDateString();

        if (file_exists($path)) {
            $data = json_decode((string) file_get_contents($path), true);
            if (is_array($data) && ($data['date'] ?? null) === $today) {
                return $today . '_e' . ((int) ($data['epoch'] ?? 0));
            }
        }

        return $today . '_e0';
    }

    public static function bumpShiftEpoch(): void
    {
        $path = storage_path('app/complimentary_shift_epoch.json');
        $today = now('Africa/Casablanca')->toDateString();
        $epoch = 0;

        if (file_exists($path)) {
            $data = json_decode((string) file_get_contents($path), true);
            if (is_array($data) && ($data['date'] ?? null) === $today) {
                $epoch = (int) ($data['epoch'] ?? 0) + 1;
            }
        }

        file_put_contents($path, json_encode(['date' => $today, 'epoch' => $epoch]));
    }

    private function resolveShiftKey(User $actor, ?int $cashSessionId): string
    {
        if ($cashSessionId !== null) {
            return 'session_' . $cashSessionId;
        }

        return 'user_' . $actor->id . '_' . self::getCurrentShiftEpoch();
    }

    public function index(Request $request)
    {
        $actor = $request->user();
        if (! $actor || ! $actor->is_active || ! ($actor->isAdmin() || $actor->isCashier())) {
            abort(403, __('pos.errors.forbidden'));
        }

        $meals = $actor->isAdmin()
            ? ComplimentaryMeal::with(['items', 'approvedBy:id,name', 'cashier:id,name'])
                ->orderByDesc('meal_date')
                ->orderByDesc('id')
                ->limit(50)
                ->get()
            : [];

        $nowLocal = now('Africa/Casablanca');

        $supplements = Product::where('available', true)
            ->whereHas('category', fn ($q) => $q->where('name', 'Suppléments'))
            ->whereIn('name', ['Cheddar', 'Jalapeños', 'Frites', 'Cornichons', 'Oignons Crispy', 'Ananas'])
            ->orderBy('id')
            ->get(['id', 'name', 'affichage_name', 'price']);

        return Inertia::render('ComplimentaryMeals', [
            'categories' => MenuCatalog::availableCategories(),
            'sauces' => Ingredient::where('is_sauce', true)->orderBy('id')->get(['id', 'name', 'slug']),
            'supplements' => $supplements,
            'meals' => $meals,
            'canManageHistory' => $actor->isAdmin(),
            'defaultDate' => $nowLocal->format('Y-m-d'),
            'defaultTime' => $nowLocal->format('H:i'),
        ]);
    }

    public function store(Request $request)
    {
        $actor = $request->user();
        if (! $actor || ! $actor->is_active || ! ($actor->isAdmin() || $actor->isCashier())) {
            return response()->json([
                'success' => false,
                'message' => __('pos.errors.forbidden'),
            ], 403);
        }

        $printedAt = TicketClock::fromRequest($request);
        if ($printedAt !== null) {
            $request->merge(['meal_time' => substr($printedAt, 11, 5)]);
        }

        $validated = $request->validate([
            'meal_type' => 'required|in:personnel,family',
            'beneficiary_name' => 'required|string|max:150',
            'meal_date' => 'required|date',
            'meal_time' => 'required|date_format:H:i',
            'cash_session_id' => 'nullable|integer|min:1',
            'notes' => 'nullable|string|max:500',
            'client_request_id' => 'nullable|string|max:64',
            'items' => 'required|array|min:1',
            'items.*.product_id' => 'required|integer|exists:products,id',
            'items.*.quantity' => 'required|integer|min:1',
            'items.*.variant_notes' => 'nullable|string|max:255',
            'items.*.customizations' => 'nullable|array',
        ]);

        $clientRequestId = $validated['client_request_id'] ?? null;
        if ($clientRequestId) {
            $existing = ComplimentaryMeal::with(['items', 'approvedBy:id,name', 'cashier:id,name'])
                ->where('client_request_id', $clientRequestId)
                ->first();
            if ($existing) {
                return response()->json([
                    'success' => true,
                    'meal' => $existing,
                    'deduplicated' => true,
                    'printed' => false,
                    'kitchen_text' => $this->tickets->formatFrenchKitchenText($existing),
                ], 200);
            }
        }

        $activeSession = CashSession::where('user_id', $actor->id)
            ->where('status', CashSession::STATUS_OPEN)
            ->first();
        $sessionId = isset($validated['cash_session_id']) ? (int) $validated['cash_session_id'] : $activeSession?->id;
        $shiftKey = $this->resolveShiftKey($actor, $sessionId);

        $meal = DB::transaction(function () use ($validated, $actor, $clientRequestId, $shiftKey, $sessionId) {
            // Lock authenticated user's row to serialize concurrent PER/FAM sequence generation safely
            User::whereKey($actor->id)->lockForUpdate()->first();

            $maxSeq = ComplimentaryMeal::query()
                ->where('shift_key', $shiftKey)
                ->where('meal_type', $validated['meal_type'])
                ->max('sequence_number');

            $nextSeq = ((int) ($maxSeq ?? 0)) + 1;
            $prefix = $validated['meal_type'] === ComplimentaryMeal::TYPE_FAMILY ? 'FAM' : 'PER';
            $ticketNumber = sprintf('%s-%03d', $prefix, $nextSeq);

            $indicativeTotal = 0.0;
            $lines = [];

            foreach ($validated['items'] as $row) {
                $product = Product::findOrFail($row['product_id']);
                $qty = (int) $row['quantity'];
                $resolved = $this->recipes->resolve(
                    $product,
                    $qty,
                    is_array($row['customizations'] ?? null) ? $row['customizations'] : []
                );
                $unitSnapshot = $resolved['unit_price'];
                $lineTotal = round($unitSnapshot * $qty, 2);
                $indicativeTotal = round($indicativeTotal + $lineTotal, 2);

                $noteParts = array_filter([
                    $resolved['customization_summary'],
                    $row['variant_notes'] ?? null,
                ]);

                $lines[] = [
                    'product_id' => $product->id,
                    'product_name' => $product->affichage_name ?: $product->name,
                    'variant_notes' => count($noteParts) > 0 ? implode("\n", $noteParts) : null,
                    'customizations_json' => $resolved['customizations_json'],
                    'customization_summary' => $resolved['customization_summary'],
                    'unit_price_snapshot' => $unitSnapshot,
                    'quantity' => $qty,
                    'indicative_line_total' => $lineTotal,
                ];
            }

            // Cashier identity is ALWAYS the authenticated user ($actor->id)
            $meal = ComplimentaryMeal::create([
                'meal_type' => $validated['meal_type'],
                'beneficiary_name' => trim($validated['beneficiary_name']),
                'meal_date' => $validated['meal_date'],
                'meal_time' => $validated['meal_time'],
                'notes' => $validated['notes'] ?? null,
                'indicative_total' => $indicativeTotal,
                'collected_amount' => 0.00,
                'approved_by_user_id' => $actor->id,
                'approved_at' => now('Africa/Casablanca'),
                'cashier_user_id' => $actor->id,
                'cash_session_id' => $sessionId,
                'shift_key' => $shiftKey,
                'sequence_number' => $nextSeq,
                'ticket_number' => $ticketNumber,
                'client_request_id' => $clientRequestId,
                'status' => ComplimentaryMeal::STATUS_APPROVED,
                'prep_status' => 'pending_prep',
            ]);

            foreach ($lines as $line) {
                $meal->items()->create($line);
            }

            $this->stock->deductForComplimentaryMeal($meal, $actor);

            return $meal->load(['items', 'approvedBy:id,name', 'cashier:id,name']);
        });

        // Print ONE Bon de Cuisine automatically on confirmation (strictly 1-time initial print)
        [$printed, $printStatus] = $this->tickets->dispatchInitialKitchenPrint($meal, $actor, $printedAt);

        $this->audit->log('complimentary_meal.created', $actor, $actor, 'ComplimentaryMeal', $meal->id, [
            'ticket_number' => $meal->ticket_number,
            'meal_type' => $meal->meal_type,
            'beneficiary_name' => $meal->beneficiary_name,
            'indicative_total' => (float) $meal->indicative_total,
            'collected_amount' => 0.00,
            'cashier_user_id' => $actor->id,
            'cash_session_id' => $meal->cash_session_id,
            'printed' => $printed,
            'print_status' => $printStatus,
        ], $request, $meal->cash_session_id);

        return response()->json([
            'success' => true,
            'meal' => $meal->fresh(['items', 'approvedBy:id,name', 'cashier:id,name']),
            'deduplicated' => false,
            'printed' => $printed,
            'print_status' => $printStatus,
            'kitchen_text' => $this->tickets->formatFrenchKitchenText($meal, $printedAt),
        ], 201);
    }

    public function reprint(Request $request, int $id)
    {
        $actor = $request->user();
        if (! $actor || ! $actor->is_active || ! $actor->isAdmin()) {
            return response()->json([
                'success' => false,
                'message' => __('pos.errors.owner_required'),
            ], 403);
        }

        $meal = ComplimentaryMeal::with(['items', 'cashier:id,name', 'approvedBy:id,name'])->findOrFail($id);
        $printedAt = TicketClock::fromRequest($request);
        [$printed, $printStatus] = $this->tickets->dispatchReprintKitchenPrint($meal, $actor, $printedAt);

        $this->audit->log('complimentary_meal.kitchen_reprinted', $actor, $actor, 'ComplimentaryMeal', $meal->id, [
            'meal_id' => $meal->id,
            'meal_type' => $meal->meal_type,
            'ticket_number' => $meal->ticket_number,
            'cash_session_id' => $meal->cash_session_id,
            'admin_user_id' => $actor->id,
            'kitchen_print_count' => $meal->fresh()->kitchen_print_count,
            'printed' => $printed,
            'print_outcome' => $printStatus,
        ], $request, $meal->cash_session_id);

        return response()->json([
            'success' => true,
            'meal' => $meal->fresh(['items', 'approvedBy:id,name', 'cashier:id,name']),
            'printed' => $printed,
            'print_status' => $printStatus,
            'kitchen_text' => $this->tickets->formatFrenchKitchenText($meal, $printedAt),
        ]);
    }

    public function cancel(Request $request, int $id)
    {
        $actor = $request->user();
        if (! $actor || ! $actor->is_active || ! $actor->isAdmin()) {
            return response()->json([
                'success' => false,
                'message' => __('pos.errors.owner_required'),
            ], 403);
        }

        $validated = $request->validate([
            'reason' => 'required|string|min:3|max:255',
        ]);

        $meal = ComplimentaryMeal::findOrFail($id);
        if ($meal->status === ComplimentaryMeal::STATUS_CANCELLED) {
            return response()->json([
                'success' => false,
                'message' => __('pos.errors.already_cancelled'),
            ], 409);
        }

        $meal->update([
            'status' => ComplimentaryMeal::STATUS_CANCELLED,
            'cancelled_by_user_id' => $actor->id,
            'cancelled_at' => now('Africa/Casablanca'),
            'cancellation_reason' => trim($validated['reason']),
        ]);

        $reversed = $this->stock->reverseForReference('ComplimentaryMeal', $meal->id, $meal->prep_status ?? 'pending_prep', $actor);

        $this->audit->log('complimentary_meal.cancelled', $actor, $actor, 'ComplimentaryMeal', $meal->id, [
            'ticket_number' => $meal->ticket_number,
            'reason' => $meal->cancellation_reason,
            'indicative_total' => (float) $meal->indicative_total,
            'stock_reversed' => $reversed,
        ], $request);

        return response()->json([
            'success' => true,
            'meal' => $meal->fresh(['items', 'approvedBy:id,name', 'cashier:id,name']),
            'stock_reversed' => $reversed,
        ]);
    }

    public function analytics(Request $request)
    {
        $query = ComplimentaryMeal::with(['items', 'cashier:id,name']);

        if ($request->filled('day')) {
            $query->whereDate('meal_date', $request->input('day'));
        }
        if ($request->filled('month') && $request->filled('year')) {
            $query->whereYear('meal_date', (int) $request->input('year'))
                ->whereMonth('meal_date', (int) $request->input('month'));
        } elseif ($request->filled('year')) {
            $query->whereYear('meal_date', (int) $request->input('year'));
        }
        if ($request->filled('date_from')) {
            $query->whereDate('meal_date', '>=', $request->input('date_from'));
        }
        if ($request->filled('date_to')) {
            $query->whereDate('meal_date', '<=', $request->input('date_to'));
        }
        if ($request->filled('meal_type')) {
            $query->where('meal_type', $request->input('meal_type'));
        }
        if ($request->filled('cashier_user_id')) {
            $query->where('cashier_user_id', (int) $request->input('cashier_user_id'));
        }
        if ($request->filled('cash_session_id')) {
            $query->where('cash_session_id', (int) $request->input('cash_session_id'));
        }
        if ($request->filled('beneficiary')) {
            $term = mb_strtolower(trim((string) $request->input('beneficiary')));
            $query->whereRaw('LOWER(beneficiary_name) LIKE ?', ['%' . $term . '%']);
        }

        $all = $query->orderByDesc('meal_date')->orderByDesc('id')->get();
        $active = $all->where('status', ComplimentaryMeal::STATUS_APPROVED);
        $cancelled = $all->where('status', ComplimentaryMeal::STATUS_CANCELLED);

        $byBeneficiary = [];
        foreach ($active as $meal) {
            $normKey = mb_strtolower(preg_replace('/\s+/', ' ', trim($meal->beneficiary_name)));
            if (! isset($byBeneficiary[$normKey])) {
                $byBeneficiary[$normKey] = [
                    'beneficiary' => trim(preg_replace('/\s+/', ' ', $meal->beneficiary_name)),
                    'orders_count' => 0,
                    'portions_count' => 0,
                    'indicative_total' => 0.0,
                ];
            }
            $byBeneficiary[$normKey]['orders_count']++;
            $byBeneficiary[$normKey]['portions_count'] += (int) $meal->items->sum('quantity');
            $byBeneficiary[$normKey]['indicative_total'] = round(
                $byBeneficiary[$normKey]['indicative_total'] + (float) $meal->indicative_total,
                2
            );
        }

        return response()->json([
            'success' => true,
            'summary' => [
                'active_orders_count' => $active->count(),
                'active_portions_count' => (int) $active->sum(fn ($m) => $m->items->sum('quantity')),
                'active_indicative_value' => round((float) $active->sum('indicative_total'), 2),
                'personnel_orders_count' => $active->where('meal_type', ComplimentaryMeal::TYPE_PERSONNEL)->count(),
                'personnel_indicative_value' => round((float) $active->where('meal_type', ComplimentaryMeal::TYPE_PERSONNEL)->sum('indicative_total'), 2),
                'family_orders_count' => $active->where('meal_type', ComplimentaryMeal::TYPE_FAMILY)->count(),
                'family_indicative_value' => round((float) $active->where('meal_type', ComplimentaryMeal::TYPE_FAMILY)->sum('indicative_total'), 2),
                'cancelled_orders_count' => $cancelled->count(),
            ],
            'by_beneficiary' => array_values($byBeneficiary),
            'history' => $all,
        ]);
    }

    public function tickets(Request $request, int $id)
    {
        $actor = $request->user();
        if (! $actor || ! $actor->is_active || ! $actor->isAdmin()) {
            return response()->json([
                'success' => false,
                'message' => __('pos.errors.owner_required'),
            ], 403);
        }

        $meal = ComplimentaryMeal::with(['items', 'cashier:id,name', 'approvedBy:id,name'])->findOrFail($id);

        return response()->json([
            'success' => true,
            'kitchen_text' => $this->tickets->formatFrenchKitchenText($meal),
        ]);
    }

    public function zReport(Request $request)
    {
        $validated = $request->validate([
            'date' => 'nullable|date',
            'cashier_user_id' => 'nullable|integer|exists:users,id',
            'cash_session_id' => 'nullable|integer|min:1',
        ]);

        $date = $validated['date'] ?? now('Africa/Casablanca')->toDateString();
        $report = $this->zReport->buildReport(
            $date,
            isset($validated['cashier_user_id']) ? (int) $validated['cashier_user_id'] : null,
            isset($validated['cash_session_id']) ? (int) $validated['cash_session_id'] : null
        );

        return response()->json([
            'success' => true,
            'report' => $report,
        ]);
    }
}
