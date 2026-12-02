<?php

namespace App\Http\Controllers;

use App\Models\Category;
use App\Models\PersonalInvoice;
use App\Models\Product;
use App\Services\AuditLogService;
use App\Services\TicketClock;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Inertia\Inertia;

class PersonalInvoiceController extends Controller
{
    public function __construct(private AuditLogService $audit) {}

    public function index()
    {
        $categories = Category::where('available', true)
            ->with(['products' => function ($query) {
                $query->where('available', true)->orderBy('name');
            }])
            ->orderBy('name')
            ->get();

        $nowLocal = now(); // Africa/Casablanca

        return Inertia::render('PersonalInvoice', [
            'categories' => $categories,
            'defaultDate' => $nowLocal->format('Y-m-d'),
            'defaultTime' => $nowLocal->format('H:i'),
        ]);
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'customer_name' => 'required|string|max:150',
            'invoice_date' => 'required|date',
            'invoice_time' => ['required', 'string', 'regex:/^\d{2}:\d{2}$/'],
            'client_request_id' => 'nullable|string|max:64',
            'print' => 'sometimes|boolean',
            'items' => 'required|array|min:1',
            'items.*.product_id' => 'nullable|integer|exists:products,id',
            'items.*.name' => 'required|string|max:180',
            'items.*.quantity' => 'required|integer|min:1',
            'items.*.price' => 'required|numeric|min:0',
            'items.*.is_manual' => 'sometimes|boolean',
        ]);

        $clientRequestId = $validated['client_request_id'] ?? null;
        if ($clientRequestId) {
            $existing = PersonalInvoice::with('items')->where('client_request_id', $clientRequestId)->first();
            if ($existing) {
                return response()->json([
                    'success' => true,
                    'invoice' => $existing,
                    'deduplicated' => true,
                    'printed' => false,
                ], 200);
            }
        }

        $invoice = DB::transaction(function () use ($validated, $clientRequestId, $request) {
            $computedItems = [];
            $total = 0.0;

            foreach ($validated['items'] as $row) {
                $isManual = (bool) ($row['is_manual'] ?? empty($row['product_id']));
                $product = ! empty($row['product_id']) ? Product::findOrFail($row['product_id']) : null;

                $unitPrice = $product && ! $isManual
                    ? (float) $product->price
                    : round((float) $row['price'], 2);
                $qty = (int) $row['quantity'];
                $lineTotal = round($unitPrice * $qty, 2);
                $total = round($total + $lineTotal, 2);

                $computedItems[] = [
                    'product_id' => $product?->id,
                    'product_name' => $product ? ($product->affichage_name ?: $product->name) : trim($row['name']),
                    'unit_price' => $unitPrice,
                    'quantity' => $qty,
                    'line_total' => $lineTotal,
                    'is_manual' => $isManual,
                ];
            }

            $invoice = PersonalInvoice::create([
                'user_id' => $request->user()?->id,
                'client_request_id' => $clientRequestId,
                'customer_name' => trim($validated['customer_name']),
                'invoice_date' => $validated['invoice_date'],
                'invoice_time' => $validated['invoice_time'],
                'total' => $total,
            ]);

            foreach ($computedItems as $item) {
                $invoice->items()->create($item);
            }

            return $invoice->load('items');
        });

        $this->audit->log('personal_invoice.created', $request->user(), null, 'PersonalInvoice', $invoice->id, [
            'customer_name' => $invoice->customer_name,
            'total' => (float) $invoice->total,
        ], $request);

        $printed = false;
        $printStatus = 'skipped';
        if ((bool) ($validated['print'] ?? true)) {
            [$printed, $printStatus] = $this->dispatchFrenchThermalPrint($invoice, TicketClock::fromRequest($request));
        }

        return response()->json([
            'success' => true,
            'invoice' => $invoice->fresh('items'),
            'deduplicated' => false,
            'printed' => $printed,
            'print_status' => $printStatus,
        ], 201);
    }

    public function reprint(Request $request, int $id)
    {
        $invoice = PersonalInvoice::with('items')->findOrFail($id);
        [$printed, $printStatus] = $this->dispatchFrenchThermalPrint($invoice, TicketClock::fromRequest($request));

        $this->audit->log('personal_invoice.reprinted', $request->user(), null, 'PersonalInvoice', $invoice->id, [
            'print_count' => $invoice->fresh()->print_count,
        ], $request);

        return response()->json([
            'success' => true,
            'invoice' => $invoice->fresh('items'),
            'printed' => $printed,
            'print_status' => $printStatus,
        ]);
    }

    /**
     * Always formats the Personal Invoice in French for the thermal printer (without opening cash drawer).
     *
     * @return array{0: bool, 1: string}
     */
    private function dispatchFrenchThermalPrint(PersonalInvoice $invoice, ?string $printedAt): array
    {
        $payload = [
            'order_id' => 'FP-' . $invoice->id,
            'date' => $printedAt ?? ($invoice->invoice_date->format('d/m/Y') . ' ' . $invoice->invoice_time),
            'order_type' => 'Facture Personnelle',
            'client_phone' => $invoice->customer_name,
            'items' => $invoice->items->map(fn ($item) => [
                'name' => $item->product_name,
                'quantity' => $item->quantity,
                'price' => (float) $item->line_total,
            ])->values()->all(),
            'subtotal' => (float) $invoice->total,
            'discount' => 0,
            'total' => (float) $invoice->total,
            'amount_received' => (float) $invoice->total,
            'change' => 0,
        ];

        $exePath = storage_path('app/scripts/print_receipt.exe');

        // Never trigger physical hardware during automated tests or when hardware printing is disabled
        if (app()->runningUnitTests() || ! file_exists($exePath) || PHP_OS_FAMILY !== 'Windows') {
            $invoice->increment('print_count');
            $invoice->update(['last_printed_at' => now()]);

            return [true, 'mock_or_preview'];
        }

        $tmpFile = storage_path('app/tmp_personal_invoice_' . uniqid() . '.json');
        file_put_contents($tmpFile, json_encode($payload, JSON_UNESCAPED_UNICODE));

        $bgCmd = sprintf(
            'start /B "" cmd /c "%s %s & del /q %s"',
            escapeshellarg($exePath),
            escapeshellarg($tmpFile),
            escapeshellarg($tmpFile)
        );
        pclose(popen($bgCmd, 'r'));

        $invoice->increment('print_count');
        $invoice->update(['last_printed_at' => now()]);

        return [true, 'dispatched'];
    }
}
