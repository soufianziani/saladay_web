<?php

namespace App\Services;

use App\Models\Order;
use App\Models\PrintLog;
use App\Models\User;
use Carbon\Carbon;

class OrderPrintService
{
    public function __construct(private AuditLogService $audit) {}

    /**
     * Format French Customer Ticket payload (NO customizations, NO cashier name).
     *
     * @return array<string, mixed>
     */
    public function formatCustomerPayload(Order $order, bool $isDuplicate = false): array
    {
        $order->loadMissing('orderItems.product');
        $casablancaTime = Carbon::parse($order->created_at)->setTimezone('Africa/Casablanca')->format('Y-m-d H:i:s');

        return [
            'order_id' => $isDuplicate ? ($order->id . ' (DUPLICATA)') : (string) $order->id,
            'is_duplicate' => $isDuplicate,
            'date' => $casablancaTime,
            'items' => $order->orderItems->map(fn ($item) => [
                'name' => $item->product->affichage_name ?: $item->product->name,
                'quantity' => $item->quantity,
                'price' => (float) $item->price,
            ])->values()->all(),
            'subtotal' => round((float) $order->total + (float) $order->discount, 2),
            'discount' => (float) $order->discount,
            'total' => (float) $order->total,
            'amount_received' => (float) $order->mnt_recu,
            'change' => (float) $order->mnt_rendu,
        ];
    }

    /**
     * Format French Kitchen Ticket (BON DE CUISINE) with NO prices and NO QR codes.
     */
    public function formatKitchenText(Order $order, bool $isDuplicate = false): string
    {
        $order->loadMissing('orderItems.product');
        $dt = Carbon::parse($order->created_at)->setTimezone('Africa/Casablanca');

        $lines = [
            'SALADAY',
            '',
            'BON DE CUISINE' . ($isDuplicate ? ' (DUPLICATA)' : ''),
            '',
            'COMMANDE #' . $order->id,
            'DATE: ' . $dt->format('d/m/Y'),
            'HEURE: ' . $dt->format('H:i'),
            '',
            '--------------------------',
        ];

        foreach ($order->orderItems as $item) {
            $name = mb_strtoupper($item->product->affichage_name ?: $item->product->name);
            $lines[] = "{$item->quantity} x {$name}";
            if (! empty($item->customization_summary)) {
                foreach (explode("\n", $item->customization_summary) as $noteLine) {
                    $lines[] = '   ' . mb_strtoupper(trim($noteLine));
                }
            }
        }

        $lines[] = '--------------------------';

        return implode("\n", $lines);
    }

    /**
     * Print Customer Ticket FIRST, then Kitchen Ticket SECOND as two separate jobs.
     * Preserves independent print outcomes without duplicating the order or stock.
     *
     * @return array{customer_status: string, kitchen_status: string, kitchen_text: string}
     */
    public function printOrderDual(Order $order, ?User $actor = null): array
    {
        $customerStatus = $this->dispatchCustomerTicket($order, false, $actor);
        $kitchenStatus = $this->dispatchKitchenTicket($order, false, $actor);

        return [
            'customer_status' => $customerStatus,
            'kitchen_status' => $kitchenStatus,
            'kitchen_text' => $this->formatKitchenText($order, false),
        ];
    }

    public function dispatchCustomerTicket(Order $order, bool $isDuplicate, ?User $actor = null): string
    {
        $payload = $this->formatCustomerPayload($order, $isDuplicate);
        $exePath = storage_path('app/scripts/print_receipt.exe');

        if (app()->runningUnitTests() || PHP_OS_FAMILY !== 'Windows' || ! file_exists($exePath)) {
            $status = 'mock';
        } else {
            $tmpFile = storage_path('app/tmp_cust_' . uniqid() . '.json');
            file_put_contents($tmpFile, json_encode($payload, JSON_UNESCAPED_UNICODE));
            $bgCmd = sprintf(
                'start /B "" cmd /c "%s %s & del /q %s"',
                escapeshellarg($exePath),
                escapeshellarg($tmpFile),
                escapeshellarg($tmpFile)
            );
            pclose(popen($bgCmd, 'r'));
            $status = 'dispatched';
        }

        $order->increment('customer_print_count');
        $order->update(['customer_print_status' => $status]);

        PrintLog::create([
            'printable_type' => 'Order',
            'printable_id' => $order->id,
            'ticket_type' => 'customer',
            'is_duplicate' => $isDuplicate,
            'user_id' => $actor?->id,
            'cash_session_id' => $order->cash_session_id,
            'status' => $status,
            'printed_at' => now('Africa/Casablanca'),
        ]);

        return $status;
    }

    public function dispatchKitchenTicket(Order $order, bool $isDuplicate, ?User $actor = null): string
    {
        $text = $this->formatKitchenText($order, $isDuplicate);
        $scriptPath = storage_path('app/scripts/print_kitchen_text.ps1');

        if (app()->runningUnitTests() || PHP_OS_FAMILY !== 'Windows' || ! file_exists($scriptPath)) {
            $status = 'mock';
        } else {
            $tmpFile = storage_path('app/tmp_kit_' . uniqid() . '.txt');
            file_put_contents($tmpFile, $text);
            $cmd = sprintf(
                'powershell -NoProfile -ExecutionPolicy Bypass -File %s -TextPath %s 2>&1',
                escapeshellarg($scriptPath),
                escapeshellarg($tmpFile)
            );
            exec($cmd, $output, $exitCode);
            if (file_exists($tmpFile)) {
                @unlink($tmpFile);
            }
            $status = $exitCode === 0 ? 'dispatched' : 'failed';
        }

        $order->increment('kitchen_print_count');
        $order->update(['kitchen_print_status' => $status]);

        PrintLog::create([
            'printable_type' => 'Order',
            'printable_id' => $order->id,
            'ticket_type' => 'kitchen',
            'is_duplicate' => $isDuplicate,
            'user_id' => $actor?->id,
            'cash_session_id' => $order->cash_session_id,
            'status' => $status,
            'printed_at' => now('Africa/Casablanca'),
        ]);

        return $status;
    }
}
