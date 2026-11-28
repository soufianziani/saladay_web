<?php

namespace App\Http\Controllers;

use App\Models\Category;
use App\Models\Order;
use App\Models\Product;
use Illuminate\Http\Request;
use Inertia\Inertia;

class CustomerOrderController extends Controller
{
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

        $categories = Category::where('available', true)
            ->with(['products' => function($query) {
                $query->where('available', true)
                      ->with('category');
            }])
            ->get();

        return Inertia::render('CustomerOrder', [
            'categories' => $categories,
        ]);
    }

    public function store(Request $request)
    {
        try {
            $validated = $request->validate([
                'items' => 'required|array|min:1',
                'items.*.product_id' => 'required|exists:products,id',
                'items.*.quantity' => 'required|integer|min:1',
                'mnt_recu' => 'required|numeric|min:0',
                'discount' => 'sometimes|numeric|min:0',
                'save_order' => 'sometimes|boolean'
            ]);


            try {
                $total = 0;
                $items = [];

                foreach ($request->items as $item) {
                    $product = Product::findOrFail($item['product_id']);

                    if ($product->available != 1) {
                        throw new \Exception("المنتج {$product->name} غير متاح حاليًا");
                    }

                    $subtotal = $product->price * $item['quantity'];
                    $total += $subtotal;

                    $items[] = [
                        'product' => $product,
                        'quantity' => $item['quantity'],
                        'price' => $product->price,
                        'subtotal' => $subtotal
                    ];
                }



                $total = round($total, 2);
                $discount = round($request->discount ?? 0, 2);
                $mnt_recu = round($request->mnt_recu, 2);
                $finalTotal = max(0, round($total - $discount, 2));



                if ($mnt_recu < $finalTotal) {
                    throw new \Exception(
                        "disount" .
                        "{$discount} "
                    );
                }

                $saveOrder = $request->input('save_order', true);
                
                if ($saveOrder) {
                    // Save order to database
                    $order = Order::create([
                        'total' => $total,
                        'discount' => $discount,
                        'mnt_recu' => $mnt_recu,
                        'mnt_rendu' => round($mnt_recu - $finalTotal, 2),
                        'status' => 'complete',
                        'created_at' => now(),
                        'updated_at' => now()
                    ]);

                    foreach ($items as $item) {
                        $order->orderItems()->create([
                            'product_id' => $item['product']->id,
                            'quantity' => $item['quantity'],
                            'price' => $item['price'],
                            'subtotal' => $item['subtotal']
                        ]);
                    }
                    
                    $orderData = $order->load('orderItems.product');
                } else {
                    // Create temporary order object for receipt generation (not saved to database)
                    $orderData = (object) [
                        'id' => 'TEMP_' . time(), // Temporary ID for receipt
                        'total' => $total,
                        'discount' => $discount,
                        'mnt_recu' => $mnt_recu,
                        'mnt_rendu' => round($mnt_recu - $finalTotal, 2),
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
                    'message' => $saveOrder ? 'تم إنشاء الطلب بنجاح' : 'تم إنشاء الإيصال بنجاح (غير محفوظ في قاعدة البيانات)',
                    'saved_to_database' => $saveOrder
                ], 201);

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

        return response()->json([
            'success' => true,
            'receipt' => [
                'order_id' => $order->id,
                'date' => $order->created_at->format('Y-m-d H:i:s'),
                'items' => $order->orderItems->map(function($item) {
                    return [
                        'name' => $item->product->affichage_name ?: $item->product->name,
                        'quantity' => $item->quantity,
                        'price' => $item->price,
                    ];
                }),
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
            'discount_platform' => 'nullable|string',
        ]);

        $tmpFile = storage_path('app/tmp_receipt_' . uniqid() . '.json');
        $scriptPath = storage_path('app/scripts/print_receipt.ps1');

        try {
            file_put_contents($tmpFile, json_encode($validated, JSON_UNESCAPED_UNICODE));

            $cmd = sprintf(
                'powershell -NoProfile -ExecutionPolicy Bypass -File %s -JsonPath %s 2>&1',
                escapeshellarg($scriptPath),
                escapeshellarg($tmpFile)
            );

            exec($cmd, $output, $exitCode);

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
        } finally {
            if (file_exists($tmpFile)) {
                @unlink($tmpFile);
            }
        }
    }

    public function openDrawer()
    {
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

    public function destroy($id)
    {
        $order = Order::findOrFail($id);
        $order->delete();

        return response()->json([
            'success' => true,
            'message' => 'Order deleted successfully'
        ]);
    }
}
