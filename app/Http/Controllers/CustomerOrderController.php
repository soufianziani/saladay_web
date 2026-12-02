<?php

namespace App\Http\Controllers;

use App\Models\CashRegister;
use App\Models\CashSession;
use App\Models\Ingredient;
use App\Models\Order;
use App\Models\Product;
use App\Models\User;
use App\Services\AuditLogService;
use App\Services\MenuCatalog;
use App\Services\OrderPrintService;
use App\Services\TicketClock;
use App\Services\PinService;
use App\Services\PlatformSales;
use App\Services\RecipeCustomizationService;
use App\Services\StockService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Symfony\Component\Process\Process;

class CustomerOrderController extends Controller
{
    public function __construct(
        private PinService $pinService,
        private AuditLogService $audit,
        private RecipeCustomizationService $recipes,
        private StockService $stock,
        private OrderPrintService $printer,
    ) {}
    public function index(Request $request)
    {
        if ($request->wantsJson()) {
            $orders = Order::with('orderItems.product')
                ->orderBy('created_at', 'desc')
                ->get();

            return response()->json([
                'orders' => $orders
            ]);
        }

        $categories = MenuCatalog::availableCategories();

        $supplements = Product::where('available', true)
            ->whereHas('category', fn ($q) => $q->where('name', 'Suppléments'))
            ->whereIn('name', ['Cheddar', 'Jalapeños', 'Frites', 'Cornichons', 'Oignons Crispy', 'Ananas'])
            ->orderBy('id')
            ->get(['id', 'name', 'affichage_name', 'price']);

        $hasRegistersTable = Schema::hasTable('cash_registers');
        $cashRegisters = $hasRegistersTable
            ? CashRegister::where('is_active', true)->orderBy('id')->get(['id', 'name', 'is_active'])
            : collect();

        $activeRegister = null;
        if ($hasRegistersTable && $request->user()) {
            $sessionRegId = $request->session()->get('pos_cash_register_id');
            $activeRegister = $sessionRegId
                ? CashRegister::where('id', $sessionRegId)->where('is_active', true)->first(['id', 'name', 'is_active'])
                : $request->user()->cashRegister()->where('is_active', true)->first(['id', 'name', 'is_active']);
        }

        return Inertia::render('CustomerOrder', [
            'categories' => $categories,
            'sauces' => Ingredient::where('is_sauce', true)->orderBy('id')->get(['id', 'name', 'slug']),
            'supplements' => $supplements,
            'dailyOrderNumber' => $this->getDailyCounter()['seq'],
            'posEmployees' => User::query()
                ->where('is_active', true)
                ->whereNotNull('pin_hash')
                ->orderBy('name')
                ->get(['id', 'name', 'role']),
            'cashRegisters' => $cashRegisters,
            'activeCashRegister' => $activeRegister,
            'openCashSession' => $request->user()
                ? CashSession::where('user_id', $request->user()->id)
                    ->where('status', CashSession::STATUS_OPEN)
                    ->when(
                        $activeRegister,
                        fn ($q) => $q->where('cash_register_id', $activeRegister->id),
                        fn ($q) => $q->whereNull('cash_register_id')
                    )
                    ->first(['id', 'user_id', 'cash_register_id', 'status', 'opening_float', 'opened_at'])
                : null,
        ]);
    }

    private function getDailyCounter(): array
    {
        $path = storage_path('app/daily_order_counter.json');
        $today = now()->toDateString();

        if (file_exists($path)) {
            $data = json_decode((string) file_get_contents($path), true);
            if (is_array($data) && ($data['date'] ?? null) === $today) {
                return ['date' => $today, 'seq' => (int) ($data['seq'] ?? 0)];
            }
        }

        return ['date' => $today, 'seq' => 0];
    }

    private function incrementDailyCounter(): int
    {
        $path = storage_path('app/daily_order_counter.json');
        $counter = $this->getDailyCounter();
        $counter['seq']++;
        file_put_contents($path, json_encode($counter));

        return $counter['seq'];
    }

    private function alreadySavedOrder(Order $order): JsonResponse
    {
        return response()->json([
            'success' => true,
            'order' => $order,
            'daily_number' => (int) ($order->daily_number ?: $order->id),
            'deduplicated' => true,
            'message' => 'Commande déjà enregistrée',
            'saved_to_database' => true,
        ]);
    }

    public function store(Request $request)
    {
        try {
            $validated = $request->validate([
                'items' => 'required|array|min:1',
                'items.*.product_id' => 'required|exists:products,id',
                'items.*.quantity' => 'required|integer|min:1',
                'payment_method' => 'sometimes|required|in:' . Order::PAYMENT_CASH . ',' . Order::PAYMENT_CARD . ',' . Order::PAYMENT_PLATFORM,
                'mnt_recu' => 'nullable|numeric|min:0',
                'discount' => 'sometimes|numeric|min:0',
                'discount_platform' => 'nullable|in:' . implode(',', Order::DISCOUNT_PLATFORMS),
                'save_order' => 'sometimes|boolean',
                'client_local_datetime' => 'nullable|date_format:Y-m-d H:i:s',
            ]);


            try {
                $total = 0;
                $offeredFriesQuantity = 0;
                $items = [];
                $discountPlatform = $validated['discount_platform'] ?? null;
                $paymentMethod = $discountPlatform !== null ? Order::PAYMENT_PLATFORM : ($validated['payment_method'] ?? Order::PAYMENT_CASH);
                if ($paymentMethod === Order::PAYMENT_PLATFORM && $discountPlatform === null) {
                    throw ValidationException::withMessages(['discount_platform' => 'Sélectionnez la plateforme de la commande.']);
                }

                foreach ($request->items as $item) {
                    $product = Product::with('category:id,name')->findOrFail($item['product_id']);

                    if ($product->available != 1) {
                        throw new \Exception("المنتج {$product->name} غير متاح حاليًا");
                    }

                    $resolved = $this->recipes->resolve(
                        $product,
                        (int) $item['quantity'],
                        is_array($item['customizations'] ?? null) ? $item['customizations'] : []
                    );

                    $unitPrice = PlatformSales::unitPrice($resolved['unit_price'], $discountPlatform);
                    $subtotal = round($unitPrice * (int) $item['quantity'], 2);
                    $total += $subtotal;
                    if (MenuCatalog::offersFries($product) && ! $resolved['customizations_json']['without_side_fries']) {
                        $offeredFriesQuantity += (int) $item['quantity'];
                    }

                    $items[] = [
                        'product' => $product,
                        'quantity' => (int) $item['quantity'],
                        'unit_price' => $unitPrice,
                        'extra_price' => $resolved['extra_price'],
                        'price' => $unitPrice,
                        'subtotal' => $subtotal,
                        'customizations_json' => $resolved['customizations_json'],
                        'customization_summary' => $resolved['customization_summary'],
                    ];
                }



                $total = round($total, 2);
                $discount = $discountPlatform === null ? round($validated['discount'] ?? 0, 2) : 0.0;
                $finalTotal = max(0, round($total - $discount, 2));
                $platformCommission = $discountPlatform === null ? null : PlatformSales::commission($finalTotal, $discountPlatform);
                $mnt_recu = match ($paymentMethod) {
                    Order::PAYMENT_PLATFORM => 0.0,
                    Order::PAYMENT_CARD => $finalTotal,
                    default => round((float) ($validated['mnt_recu'] ?? 0), 2),
                };
                $change = max(0, round($mnt_recu - $finalTotal, 2));



                if ($paymentMethod === Order::PAYMENT_CASH && (! isset($validated['mnt_recu']) || $mnt_recu < $finalTotal)) {
                    throw new \Exception(
                        "disount" .
                        "{$discount} "
                    );
                }

                $saveOrder = (bool) $request->input('save_order', true);
                $clientRequestId = $request->input('client_request_id');

                if (! $saveOrder && $request->user() && ! $request->user()->isAdmin()) {
                    $this->audit->log('order.test_mode_denied', $request->user(), null, null, null, [], $request);

                    return response()->json([
                        'success' => false,
                        'message' => __('pos.errors.test_mode_owner_only'),
                    ], 403);
                }

                if ($saveOrder && $clientRequestId) {
                    $existingOrder = Order::with('orderItems.product')
                        ->where('client_request_id', $clientRequestId)
                        ->first();
                    if ($existingOrder) {
                        return $this->alreadySavedOrder($existingOrder);
                    }
                }

                if ($saveOrder) {
                    $actor = $request->user();
                    $editingOrderId = $request->input('editing_order_id');
                    $sessionRegId = $request->session()->get('pos_cash_register_id');
                    if ($sessionRegId === null && $actor && Schema::hasTable('cash_registers')) {
                        $sessionRegId = $actor->cashRegister?->id;
                    }
                    $activeSession = $actor
                        ? CashSession::where('user_id', $actor->id)
                            ->where('status', CashSession::STATUS_OPEN)
                            ->when(
                                $sessionRegId,
                                fn ($q) => $q->where('cash_register_id', $sessionRegId),
                                fn ($q) => $q->whereNull('cash_register_id')
                            )
                            ->first()
                        : null;

                    if (config('pos.require_auth') && ! $activeSession) {
                        return response()->json([
                            'success' => false,
                            'code' => 'CASH_SESSION_REQUIRED',
                            'message' => 'Veuillez ouvrir votre caisse avant de valider une commande.',
                        ], 422);
                    }

                    $frontendSessionId = $request->input('active_cash_session_id');
                    $frontendRegisterId = $request->input('active_cash_register_id');
                    if (
                        ($frontendSessionId !== null && $activeSession && (int) $frontendSessionId !== (int) $activeSession->id)
                        || ($frontendRegisterId !== null && $activeSession && (int) $frontendRegisterId !== (int) $activeSession->cash_register_id)
                    ) {
                        return response()->json([
                            'success' => false,
                            'code' => 'STALE_SESSION_CONTEXT',
                            'message' => 'La session ou la caisse a changé. Veuillez recréer la commande sous la session active.',
                        ], 422);
                    }

                    $localDisplayTime = $validated['client_local_datetime'] ?? now()->format('Y-m-d H:i:s');

                    [$orderData, $deduplicated] = DB::transaction(function () use ($editingOrderId, $finalTotal, $total, $discount, $mnt_recu, $change, $items, $clientRequestId, $request, $activeSession, $localDisplayTime, $paymentMethod, $discountPlatform, $platformCommission, $offeredFriesQuantity) {
                        if ($activeSession && ! CashSession::whereKey($activeSession->id)
                            ->where('status', CashSession::STATUS_OPEN)->lockForUpdate()->first()) {
                            throw ValidationException::withMessages(['cash_session' => 'La session de caisse est clôturée.']);
                        }

                        if ($activeSession && $clientRequestId) {
                            $existing = $activeSession->orders()->with('orderItems.product')->where('client_request_id', $clientRequestId)->first();
                            if ($existing) {
                                return [$existing, true];
                            }
                        }

                        $order = $editingOrderId ? Order::lockForUpdate()->find($editingOrderId) : null;

                        if ($order) {
                            if ($activeSession && (int) $order->cash_session_id !== $activeSession->id) {
                                throw ValidationException::withMessages(['editing_order_id' => 'Cette commande appartient à une autre session de caisse.']);
                            }
                            if ($order->discount_platform !== $discountPlatform) {
                                throw ValidationException::withMessages(['discount_platform' => 'La plateforme d’une commande enregistrée ne peut pas être modifiée.']);
                            }

                            $order->update([
                                'total' => $finalTotal,
                                'discount' => $discount,
                                'mnt_recu' => $mnt_recu,
                                'mnt_rendu' => $change,
                                'payment_method' => $paymentMethod,
                                'discount_platform' => $discountPlatform,
                                'platform_commission' => $platformCommission,
                                'offered_fries_quantity' => $offeredFriesQuantity,
                            ]);
                            $order->orderItems()->delete();
                        } else {
                            // The session lock serializes numbering and shares the same boundary as shift closure.
                            $dailyNumber = $activeSession
                                ? (int) $activeSession->orders()->where('discount_platform', $discountPlatform)->max('daily_number') + 1
                                : $this->incrementDailyCounter();
                            $order = Order::create([
                                'user_id' => $request->user()?->id,
                                'cash_session_id' => $activeSession?->id,
                                'cash_register_id' => $activeSession?->cash_register_id,
                                'total' => $total,
                                'discount' => $discount,
                                'mnt_recu' => $mnt_recu,
                                'mnt_rendu' => $change,
                                'status' => 'complete',
                                'prep_status' => 'pending_prep',
                                'client_request_id' => $clientRequestId,
                                'local_display_time' => $localDisplayTime,
                                'daily_number' => $dailyNumber,
                                'payment_method' => $paymentMethod,
                                'discount_platform' => $discountPlatform,
                                'platform_commission' => $platformCommission,
                                'offered_fries_quantity' => $offeredFriesQuantity,
                            ]);
                        }

                        foreach ($items as $item) {
                            $order->orderItems()->create([
                                'product_id' => $item['product']->id,
                                'quantity' => $item['quantity'],
                                'unit_price' => $item['unit_price'],
                                'extra_price' => $item['extra_price'],
                                'price' => $item['price'],
                                'subtotal' => $item['subtotal'],
                                'customizations_json' => $item['customizations_json'],
                                'customization_summary' => $item['customization_summary'],
                            ]);
                        }

                        $this->stock->deductForOrder($order, $request->user());

                        return [$order->load('orderItems.product'), false];
                    });

                    if ($deduplicated) {
                        return $this->alreadySavedOrder($orderData);
                    }

                    $dailyNumber = (int) ($orderData->daily_number ?: $orderData->id);
                    $printResult = $this->printer->printOrderDual($orderData, $request->user(), TicketClock::format($localDisplayTime));
                } else {
                    $dailyNumber = $this->incrementDailyCounter();
                    $this->audit->log('order.test_mode_used', $request->user(), null, null, null, [
                        'total' => $finalTotal,
                        'items_count' => count($items),
                    ], $request);
                    // Create temporary order object for receipt generation (not saved to database)
                    $orderData = (object) [
                        'id' => 'TEMP_' . time(), // Temporary ID for receipt
                        'payment_method' => $paymentMethod,
                        'discount_platform' => $discountPlatform,
                        'offered_fries_quantity' => $offeredFriesQuantity,
                        'total' => $total,
                        'discount' => $discount,
                        'mnt_recu' => $mnt_recu,
                        'mnt_rendu' => $change,
                        'status' => 'complete',
                        'created_at' => now(),
                        'orderItems' => collect($items)->map(function($item) {
                            return (object) [
                                'id' => 'TEMP_ITEM_' . time(),
                                'product_id' => $item['product']->id,
                                'quantity' => $item['quantity'],
                                'price' => $item['price'],
                                'subtotal' => $item['subtotal'],
                                'product' => $item['product']
                            ];
                        })
                    ];
                }

                return response()->json([
                    'success' => true,
                    'order' => $orderData,
                    'daily_number' => $dailyNumber,
                    'print_result' => $printResult ?? null,
                    'message' => $saveOrder ? 'تم إنشاء الطلب بنجاح' : 'تم إنشاء الإيصال بنجاح (غير محفوظ في قاعدة البيانات)',
                    'saved_to_database' => $saveOrder
                ], 201);

            } catch (ValidationException $e) {
                return response()->json([
                    'success' => false,
                    'message' => $e->getMessage(),
                    'errors' => $e->errors(),
                ], 422);
            } catch (\Exception $e) {
                return response()->json([
                    'success' => false,
                    'message' => $e->getMessage()
                ], 422);
            }
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => $e->getMessage()
            ], 400);
        }
    }

    public function getReceipt($id)
    {
        // Check if it's a temporary order ID
        if (str_starts_with($id, 'TEMP_')) {
            return response()->json([
                'success' => false,
                'message' => 'Temporary orders cannot be retrieved for printing. Please use the print receipt button from the order completion modal.'
            ], 404);
        }

        $order = Order::with(['orderItems.product'])->findOrFail($id);
        $ticket = $this->printer->formatCustomerPayload($order);

        return response()->json([
            'success' => true,
            'receipt' => [
                'order_id' => $order->id,
                'order_number' => $ticket['order_id'],
                'date' => $this->printer->resolveDisplayDateTime($order)->format('d/m/Y H:i:s'),
                'items' => $ticket['items'],
                'payment_method' => $ticket['payment_method'],
                'payment_label' => $ticket['payment_label'],
                'discount_platform' => $ticket['discount_platform'],
                'subtotal' => ($order->total + $order->discount),
                'discount' => $order->discount,
                'total' => $order->total ,
                'amount_received' => $order->mnt_recu,
                'change' => $order->mnt_rendu
            ]
        ]);
    }

    public function getTemporaryReceipt(Request $request)
    {
        $validated = $request->validate([
            'order_data' => 'required|array',
            'order_data.items' => 'required|array',
            'order_data.total' => 'required|numeric',
            'order_data.discount' => 'required|numeric',
            'order_data.mnt_recu' => 'required|numeric',
            'order_data.mnt_rendu' => 'required|numeric',
        ]);

        $orderData = $validated['order_data'];

        return response()->json([
            'success' => true,
            'receipt' => [
                'order_id' => 'TEMP_' . time(),
                'date' => now()->format('Y-m-d H:i:s'),
                'items' => collect($orderData['items'])->map(function($item) {
                    return [
                        'name' => $item['product']['affichage_name'] ?? $item['product']['name'],
                        'quantity' => $item['quantity'],
                        'price' => $item['price'],
                    ];
                }),
                'subtotal' => $orderData['total'] + $orderData['discount'],
                'discount' => $orderData['discount'],
                'total' => $orderData['total'],
                'amount_received' => $orderData['mnt_recu'],
                'change' => $orderData['mnt_rendu']
            ]
        ]);
    }

    public function getFilteredReceipt(Request $request)
    {
        $validated = $request->validate([
            'dateFrom' => 'required|date',
            'dateTo' => 'required|date|after_or_equal:dateFrom'
        ]);

        $orders = Order::with(['orderItems.product'])
            ->whereBetween('created_at', [
                $validated['dateFrom'] . ':00',
                $validated['dateTo'] . ':00'
            ])
            ->get();

        // Aggregate product quantities and amounts
        $products = [];
        $totalAmount = 0;
        $totalDiscount = 0;

        foreach ($orders as $order) {
            foreach ($order->orderItems as $item) {
                $productId = $item->product->id;
                if (!isset($products[$productId])) {
                    $products[$productId] = [
                        'name' => $item->product->affichage_name ?: $item->product->name,
                        'quantity' => 0,
                        'price' => $item->price,
                        'total' => 0
                    ];
                }
                $products[$productId]['quantity'] += $item->quantity;
                $products[$productId]['total'] +=  $item->price;

            }
            $totalAmount += $order->total;
            $totalDiscount += $order->discount;
        }

        return response()->json([
            'success' => true,
            'receipt' => [
                'date_range' => [
                    'from' => $validated['dateFrom'],
                    'to' => $validated['dateTo'],
                ],
                'products' => array_values($products),
                'total_amount' => $totalAmount,
                'order_count' => $orders->count(),
                'total_discount' => $totalDiscount,
            ]
        ]);
    }

    public function directPrint(Request $request)
    {
        $validated = $request->validate([
            'items' => 'required|array|min:1',
            'items.*.name' => 'required|string',
            'items.*.quantity' => 'required|integer|min:1',
            'items.*.price' => 'required|numeric',
            'subtotal' => 'required|numeric',
            'discount' => 'required|numeric',
            'total' => 'required|numeric',
            'amount_received' => 'required|numeric',
            'change' => 'required|numeric',
            'date' => 'required|string',
            'payment_method' => 'sometimes|required|in:' . Order::PAYMENT_CASH . ',' . Order::PAYMENT_CARD . ',' . Order::PAYMENT_PLATFORM,
            'discount_platform' => 'nullable|in:' . implode(',', Order::DISCOUNT_PLATFORMS),
            'client_phone' => 'nullable|string',
            'order_id' => 'nullable',
            'order_type' => 'nullable|string',
        ]);

        $tmpFile = storage_path('app/tmp_receipt_' . uniqid('', true) . '.json');
        $exePath = storage_path('app/scripts/print_receipt.exe');

        $validated['payment_label'] = $this->printer->paymentLabel($validated['payment_method'] ?? null, $validated['discount_platform'] ?? null);
        file_put_contents($tmpFile, json_encode($validated, JSON_UNESCAPED_UNICODE));

        $output = [];
        $exitCode = 0;

        try {
            if (file_exists($exePath)) {
                if (PHP_OS_FAMILY === 'Windows' && file_exists(storage_path('app/scripts/open_drawer.exe'))) {
                    $this->printer->dispatchCashDrawer();
                }
                $proc = new Process([$exePath, $tmpFile]);
            } else {
                $scriptPath = storage_path('app/scripts/print_receipt.ps1');
                $proc = new Process([
                    'powershell',
                    '-NoProfile',
                    '-ExecutionPolicy',
                    'Bypass',
                    '-File',
                    $scriptPath,
                    '-JsonPath',
                    $tmpFile,
                ]);
            }
            $proc->setTimeout(15);
            $proc->run();
            $exitCode = $proc->getExitCode() ?? 1;
            $output = [$proc->getErrorOutput() ?: $proc->getOutput()];
        } finally {
            if (file_exists($tmpFile)) {
                @unlink($tmpFile);
            }
        }

        if ($exitCode !== 0) {
            return response()->json([
                'success' => false,
                'message' => 'Direct print failed: ' . implode("\n", $output),
            ], 500);
        }

        return response()->json([
            'success' => true,
            'message' => 'Receipt sent to printer',
        ]);
    }

    public function recentOrders()
    {
        $orders = Order::with(['orderItems.product', 'cashSession:id,user_id,status'])
            ->whereDate('created_at', now()->toDateString())
            ->orderBy('created_at', 'desc')
            ->limit(25)
            ->get();

        return response()->json([
            'success' => true,
            'orders' => $orders,
        ]);
    }

    private function getPromosList(): array
    {
        $path = storage_path('app/promos.json');
        if (!file_exists($path)) {
            return [];
        }
        $data = json_decode((string) file_get_contents($path), true);

        return is_array($data) ? $data : [];
    }

    public function promosIndex()
    {
        return Inertia::render('Promos', [
            'promos' => $this->getPromosList(),
        ]);
    }

    public function promosStore(Request $request)
    {
        $validated = $request->validate([
            'name' => 'required|string|max:120',
            'price' => 'required|numeric|min:0',
            'description' => 'nullable|string|max:255',
        ]);

        $promos = $this->getPromosList();
        $promo = [
            'id' => uniqid('promo_'),
            'name' => $validated['name'],
            'price' => (float) $validated['price'],
            'description' => $validated['description'] ?? '',
            'created_at' => now()->toDateTimeString(),
        ];
        array_unshift($promos, $promo);
        file_put_contents(storage_path('app/promos.json'), json_encode($promos, JSON_UNESCAPED_UNICODE));

        return response()->json([
            'success' => true,
            'promos' => $promos,
        ]);
    }

    public function promosDestroy($id)
    {
        $promos = array_values(array_filter($this->getPromosList(), fn ($p) => ($p['id'] ?? '') !== $id));
        file_put_contents(storage_path('app/promos.json'), json_encode($promos, JSON_UNESCAPED_UNICODE));

        return response()->json([
            'success' => true,
            'promos' => $promos,
        ]);
    }

    public function resetDailyCounter(Request $request)
    {
        $actor = $request->user();
        if (! $actor?->is_active || ! $actor->isAdmin()) {
            return response()->json(['success' => false, 'message' => __('pos.errors.owner_required')], 403);
        }

        $counter = ['date' => now()->toDateString(), 'seq' => 0];
        file_put_contents(storage_path('app/daily_order_counter.json'), json_encode($counter));
        ComplimentaryMealController::bumpShiftEpoch();
        $this->audit->log('pos.reset_daily_counter', $actor, $actor, null, null, [], $request);

        return response()->json([
            'success' => true,
            'daily_number' => 0,
            'message' => __('pos.messages.daily_counter_reset'),
        ]);
    }

    public function verifyPin(Request $request)
    {
        $actor = $request->user();
        $action = (string) $request->input('action', 'general');
        if (! $actor?->is_active || ($action === 'save_order' && ! $actor->isAdmin())) {
            return response()->json(['success' => false, 'message' => __('pos.errors.owner_required')], 403);
        }

        $this->audit->log('pos.verify_pin.' . $action, $actor, $actor, null, null, [], $request);

        return response()->json([
            'success' => true,
        ]);
    }

    public function openDrawer(Request $request)
    {
        $actor = $request->user();
        if (! $actor?->is_active || ! $actor->isAdmin()) {
            $check = $this->pinService->verifyCaissePin((string) $request->input('pin', ''), $actor, 'pos.open_drawer', $request, false);
            if (! $check['ok']) {
                return response()->json(['success' => false, 'message' => $check['message']], $check['status']);
            }
        }

        $this->audit->log('pos.open_drawer', $actor, $actor, null, null, [], $request);

        if (app()->runningUnitTests()) {
            return response()->json(['success' => true]);
        }

        $exePath = storage_path('app/scripts/open_drawer.exe');

        if (file_exists($exePath)) {
            if (PHP_OS_FAMILY === 'Windows') {
                pclose(popen('start /B "" ' . escapeshellarg($exePath), 'r'));

                return response()->json([
                    'success' => true,
                    'message' => 'Cash drawer pulse dispatched',
                ]);
            }

            exec(sprintf('%s 2>&1', escapeshellarg($exePath)), $output, $exitCode);
        } else {
            $scriptPath = storage_path('app/scripts/open_drawer.ps1');
            $cmd = sprintf(
                'powershell -NoProfile -ExecutionPolicy Bypass -File %s 2>&1',
                escapeshellarg($scriptPath)
            );
            exec($cmd, $output, $exitCode);
        }

        if ($exitCode !== 0) {
            return response()->json([
                'success' => false,
                'message' => 'Failed to open cash drawer: ' . implode("\n", $output),
            ], 500);
        }

        return response()->json([
            'success' => true,
            'message' => 'Cash drawer opened',
        ]);
    }

    public function destroy(Request $request, $id)
    {
        $this->audit->log('order.physical_delete_blocked', $request->user(), null, 'Order', $id, [], $request);

        return response()->json([
            'success' => false,
            'message' => __('pos.errors.physical_delete_blocked'),
        ], 403);
    }

    /**
     * Transitional cancellation endpoint (disabled by default until Phase 3 refund & cash session rules).
     */
    public function cancelOrder(Request $request, $id)
    {
        if (! config('pos.allow_transitional_cancel', false)) {
            return response()->json([
                'success' => false,
                'message' => __('pos.errors.transitional_cancel_disabled'),
            ], 501);
        }

        $validated = $request->validate([
            'reason' => 'required|string|min:3|max:255',
        ]);

        $actor = $request->user();
        $order = Order::findOrFail($id);
        if ($order->status === Order::STATUS_CANCELLED) {
            return response()->json([
                'success' => false,
                'message' => 'Cette commande est déjà annulée.',
            ], 409);
        }

        $order->update([
            'status' => Order::STATUS_CANCELLED,
            'cancelled_at' => now('Africa/Casablanca'),
            'cancelled_by_user_id' => $actor->id,
            'cancellation_reason' => $validated['reason'],
        ]);

        $reversed = $this->stock->reverseForReference('Order', $order->id, $order->prep_status ?? 'pending_prep', $actor);

        $this->audit->log('order.cancelled', $actor, $actor, 'Order', $order->id, [
            'reason' => $validated['reason'],
            'total' => $order->total,
            'stock_reversed' => $reversed,
        ], $request);

        return response()->json([
            'success' => true,
            'order' => $order,
            'stock_reversed' => $reversed,
        ]);
    }

    /**
     * Role-enforced reprint for Customer (DUPLICATA) and Kitchen tickets.
     */
    public function reprint(Request $request, int $id)
    {
        $actor = $request->user();
        if (! $actor || ! $actor->is_active) {
            return response()->json([
                'success' => false,
                'message' => __('pos.errors.unauthenticated'),
            ], 401);
        }

        $validated = $request->validate([
            'ticket_type' => 'required|in:customer,kitchen',
        ]);

        $order = Order::with(['orderItems.product', 'cashSession'])->findOrFail($id);
        $ticketType = $validated['ticket_type'];

        if (! $actor->isAdmin()) {
            // Cashier rules (Section 12): NEVER reprint kitchen; customer ONLY from own OPEN shift
            if ($ticketType === 'kitchen') {
                $this->audit->log('order.reprint_denied', $actor, null, 'Order', $order->id, [
                    'ticket_type' => 'kitchen',
                    'reason' => 'cashier_forbidden_kitchen_reprint',
                ], $request);

                return response()->json([
                    'success' => false,
                    'message' => __('pos.errors.owner_required'),
                ], 403);
            }

            if (
                ! $order->cash_session_id
                || ! $order->cashSession
                || $order->cashSession->user_id !== $actor->id
                || ! $order->cashSession->isOpen()
            ) {
                $this->audit->log('order.reprint_denied', $actor, null, 'Order', $order->id, [
                    'ticket_type' => 'customer',
                    'reason' => 'closed_or_foreign_shift',
                ], $request);

                return response()->json([
                    'success' => false,
                    'message' => __('pos.errors.forbidden'),
                ], 403);
            }
        }

        $printedAt = TicketClock::fromRequest($request);
        $status = $ticketType === 'customer'
            ? $this->printer->dispatchCustomerTicket($order, true, $actor, $printedAt)
            : $this->printer->dispatchKitchenTicket($order, true, $actor, $printedAt);

        $this->audit->log('order.reprinted', $actor, $actor->isAdmin() ? $actor : null, 'Order', $order->id, [
            'ticket_type' => $ticketType,
            'is_duplicate' => true,
            'status' => $status,
        ], $request, $order->cash_session_id);

        return response()->json([
            'success' => true,
            'ticket_type' => $ticketType,
            'is_duplicate' => true,
            'status' => $status,
            'payload' => $ticketType === 'customer'
                ? $this->printer->formatCustomerPayload($order, true, $printedAt)
                : $this->printer->formatKitchenText($order, true, $printedAt),
        ]);
    }
}
