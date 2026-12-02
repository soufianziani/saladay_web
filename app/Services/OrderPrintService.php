<?php

namespace App\Services;

use App\Models\Order;
use App\Models\PrintLog;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Support\Facades\Log;
use Symfony\Component\Process\Process;

class OrderPrintService
{
    public const PRINTER_NAME = 'printer WD8260';

    public function __construct(
        private AuditLogService $audit,
        private RecipeCustomizationService $recipes,
    ) {}

    /**
     * Build a safe Windows environment array so Symfony Process works under Apache/XAMPP
     * (where php.ini variables_order=GPCS leaves $_ENV empty) and php artisan serve.
     *
     * @return array<string, string>
     */
    private function windowsProcessEnv(): array
    {
        $env = [];
        foreach (['SystemRoot', 'WINDIR', 'PATH', 'TEMP', 'TMP', 'ComSpec', 'USERPROFILE', 'APPDATA', 'LOCALAPPDATA'] as $key) {
            $val = getenv($key);
            if ($val !== false && $val !== '') {
                $env[$key] = $val;
            }
        }
        $env['SystemRoot'] = $env['SystemRoot'] ?? 'C:\\Windows';
        $env['WINDIR'] = $env['WINDIR'] ?? 'C:\\Windows';
        $env['TEMP'] = $env['TEMP'] ?? sys_get_temp_dir();
        $env['TMP'] = $env['TMP'] ?? sys_get_temp_dir();
        if (empty($env['PATH'])) {
            $env['PATH'] = 'C:\\Windows\\System32;C:\\Windows;C:\\Windows\\System32\\WindowsPowerShell\\v1.0';
        }

        return $env;
    }

    private function powerShellExecutable(): string
    {
        $fullPath = 'C:\\Windows\\System32\\WindowsPowerShell\\v1.0\\powershell.exe';

        return file_exists($fullPath) ? $fullPath : 'powershell';
    }

    private function logPrintDiagnostic(
        string $ticketType,
        Order $order,
        string $executable,
        ?int $exitCode,
        string $stderr,
        ?string $exceptionMessage,
        float $durationMs,
        string $outcome
    ): void {
        $sanitizedStderr = mb_substr(trim(preg_replace('/\s+/', ' ', $stderr) ?? ''), 0, 500);
        $context = [
            'print_type' => $ticketType,
            'order_id' => $order->id,
            'daily_number' => $order->daily_number,
            'printer_name' => self::PRINTER_NAME,
            'executable' => basename($executable),
            'exit_code' => $exitCode,
            'stderr' => $sanitizedStderr !== '' ? $sanitizedStderr : null,
            'exception' => $exceptionMessage,
            'duration_ms' => round($durationMs, 1),
            'outcome' => $outcome,
        ];

        if ($outcome === 'failed') {
            Log::error('POS print dispatch failed', $context);
        } else {
            Log::info('POS print dispatch completed', $context);
        }
    }

    /**
     * Resolve the display timestamp string matching the cashier PC's local clock at confirmation.
     */
    public function resolveDisplayDateTime(Order $order): Carbon
    {
        if (! empty($order->local_display_time)) {
            return Carbon::createFromFormat('Y-m-d H:i:s', $order->local_display_time, 'UTC');
        }

        return Carbon::parse($order->created_at);
    }

    /**
     * Format French Customer Ticket payload (NO customizations, NO cashier name).
     *
     * @return array<string, mixed>
     */
    public function formatCustomerPayload(Order $order, bool $isDuplicate = false, ?string $printedAt = null): array
    {
        $order->loadMissing('orderItems.product');
        $displayDt = $this->resolveDisplayDateTime($order);
        $orderNumber = (string) ($order->daily_number ?: $order->id);
        $paymentMethod = $order->payment_method ?? Order::PAYMENT_CASH;
        $items = $order->orderItems->map(fn ($item) => [
            'name' => $item->product->affichage_name ?: $item->product->name,
            'quantity' => $item->quantity,
            'price' => (float) ($paymentMethod === Order::PAYMENT_PLATFORM ? $item->unit_price : $item->price),
        ])->values()->all();
        $fries = (int) $order->offered_fries_quantity;
        if ($fries > 0) {
            $items[] = ['name' => 'Frites offertes', 'quantity' => $fries, 'price' => 0.0];
        }

        return [
            'order_id' => $isDuplicate ? ($orderNumber . ' (DUPLICATA)') : $orderNumber,
            'is_duplicate' => $isDuplicate,
            'date' => $printedAt ?? $displayDt->format('d/m/Y H:i:s'),
            'items' => $items,
            'payment_method' => $paymentMethod,
            'payment_label' => $this->paymentLabel($paymentMethod, $order->discount_platform),
            'discount_platform' => $order->discount_platform,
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
    public function formatKitchenText(Order $order, bool $isDuplicate = false, ?string $printedAt = null): string
    {
        $order->loadMissing('orderItems.product');
        $dt = $this->resolveDisplayDateTime($order);
        $rawNum = (int) ($order->daily_number ?: $order->id);
        $orderNumber = str_pad((string) $rawNum, 4, '0', STR_PAD_LEFT);

        $lines = [
            'SALADAY',
            'BON DE CUISINE' . ($isDuplicate ? ' (DUPLICATA)' : ''),
            '',
            'COMMANDE N° ' . $orderNumber,
            ...($order->discount_platform ? [mb_strtoupper($order->discount_platform)] : []),
            $printedAt ?? $dt->format('d/m/Y H:i:s'),
            '',
        ];

        foreach ($order->orderItems as $item) {
            $itemLines = $this->recipes->formatKitchenItemLines(
                (int) $item->quantity,
                (string) ($item->product->affichage_name ?: $item->product->name),
                is_array($item->customizations_json) ? $item->customizations_json : null,
                $item->customization_summary
            );
            array_push($lines, ...$itemLines);
        }

        $fries = (int) $order->offered_fries_quantity;
        if ($fries > 0) {
            $lines[] = $fries . ' ' . $this->friesLabel($fries);
        }
        $lines[] = '------------------------------';

        return implode("\n", $lines);
    }

    private function friesLabel(int $quantity): string
    {
        return $quantity === 1 ? 'Portion de frites offerte' : 'Portions de frites offertes';
    }

    /**
     * Print Customer Ticket FIRST, then Kitchen Ticket SECOND as two separate jobs.
     * Preserves independent print outcomes without duplicating the order or stock.
     *
     * @return array{drawer_status: string, customer_status: string, kitchen_status: string, kitchen_text: string}
     */
    public function printOrderDual(Order $order, ?User $actor = null, ?string $printedAt = null): array
    {
        $drawerStatus = $order->payment_method === Order::PAYMENT_PLATFORM ? 'skipped' : $this->dispatchCashDrawer();
        $customerStatus = $this->dispatchCustomerTicket($order, false, $actor, $printedAt);
        $kitchenStatus = $this->dispatchKitchenTicket($order, false, $actor, $printedAt);

        return [
            'drawer_status' => $drawerStatus,
            'customer_status' => $customerStatus,
            'kitchen_status' => $kitchenStatus,
            'kitchen_text' => $this->formatKitchenText($order, false, $printedAt),
        ];
    }

    public function dispatchCashDrawer(): string
    {
        if (app()->runningUnitTests()) {
            return 'mock';
        }

        $exe = storage_path('app/scripts/open_drawer.exe');
        $script = storage_path('app/scripts/open_drawer.ps1');
        if (PHP_OS_FAMILY !== 'Windows' || (! file_exists($exe) && ! file_exists($script))) {
            return 'failed';
        }

        $command = file_exists($exe)
            ? [$exe, self::PRINTER_NAME]
            : [$this->powerShellExecutable(), '-NoProfile', '-ExecutionPolicy', 'Bypass', '-File', $script, '-PrinterName', self::PRINTER_NAME];
        try {
            $process = new Process($command, null, $this->windowsProcessEnv(), null, 5);
            $process->mustRun();

            return 'dispatched';
        } catch (\Exception $exception) {
            Log::error('POS cash drawer dispatch failed', ['message' => $exception->getMessage()]);

            return 'failed';
        }
    }

    public function dispatchCustomerTicket(Order $order, bool $isDuplicate, ?User $actor = null, ?string $printedAt = null): string
    {
        $payload = $this->formatCustomerPayload($order, $isDuplicate, $printedAt);
        $exePath = storage_path('app/scripts/print_receipt.exe');
        $scriptPath = storage_path('app/scripts/print_receipt.ps1');
        $invoked = file_exists($exePath) ? $exePath : $scriptPath;
        $exitCode = null;
        $stderr = '';
        $exceptionMessage = null;
        $startedAt = microtime(true);

        if (app()->runningUnitTests() || PHP_OS_FAMILY !== 'Windows' || (! file_exists($exePath) && ! file_exists($scriptPath))) {
            $status = 'mock';
        } else {
            $tmpFile = storage_path('app/tmp_cust_' . uniqid('', true) . '.json');
            file_put_contents($tmpFile, json_encode($payload, JSON_UNESCAPED_UNICODE));

            try {
                if (file_exists($exePath)) {
                    $process = new Process([$exePath, $tmpFile], null, $this->windowsProcessEnv());
                } else {
                    $process = new Process([
                        $this->powerShellExecutable(),
                        '-NoProfile',
                        '-ExecutionPolicy',
                        'Bypass',
                        '-File',
                        $scriptPath,
                        '-JsonPath',
                        $tmpFile,
                    ], null, $this->windowsProcessEnv());
                }
                $process->setTimeout(15);
                $process->run();
                $exitCode = $process->getExitCode();
                $stderr = $process->getErrorOutput() ?: $process->getOutput();
                $status = $process->isSuccessful() ? 'dispatched' : 'failed';
            } catch (\Throwable $e) {
                $status = 'failed';
                $exceptionMessage = $e->getMessage();
            } finally {
                if (file_exists($tmpFile)) {
                    @unlink($tmpFile);
                }
            }
        }

        $this->logPrintDiagnostic(
            'customer',
            $order,
            $invoked,
            $exitCode,
            $stderr,
            $exceptionMessage,
            (microtime(true) - $startedAt) * 1000,
            $status
        );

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
            'printed_at' => now(),
        ]);

        return $status;
    }

    public function paymentLabel(?string $method, ?string $platform = null): ?string
    {
        if (in_array($platform, Order::DISCOUNT_PLATFORMS, true)) {
            return mb_strtoupper($platform);
        }

        return match ($method) {
            Order::PAYMENT_CASH => 'Espèces',
            Order::PAYMENT_CARD => 'Carte bancaire',
            default => null,
        };
    }

    public function dispatchKitchenTicket(Order $order, bool $isDuplicate, ?User $actor = null, ?string $printedAt = null): string
    {
        $text = $this->formatKitchenText($order, $isDuplicate, $printedAt);
        $scriptPath = storage_path('app/scripts/print_kitchen_text.ps1');
        $exitCode = null;
        $stderr = '';
        $exceptionMessage = null;
        $startedAt = microtime(true);

        if (app()->runningUnitTests() || PHP_OS_FAMILY !== 'Windows' || ! file_exists($scriptPath)) {
            $status = 'mock';
        } else {
            $tmpFile = storage_path('app/tmp_kit_' . uniqid('', true) . '.txt');
            file_put_contents($tmpFile, $text);

            try {
                $process = new Process([
                    $this->powerShellExecutable(),
                    '-NoProfile',
                    '-ExecutionPolicy',
                    'Bypass',
                    '-File',
                    $scriptPath,
                    '-TextPath',
                    $tmpFile,
                ], null, $this->windowsProcessEnv());
                $process->setTimeout(15);
                $process->run();
                $exitCode = $process->getExitCode();
                $stderr = $process->getErrorOutput() ?: $process->getOutput();
                $status = $process->isSuccessful() ? 'dispatched' : 'failed';
            } catch (\Throwable $e) {
                $status = 'failed';
                $exceptionMessage = $e->getMessage();
            } finally {
                if (file_exists($tmpFile)) {
                    @unlink($tmpFile);
                }
            }
        }

        $this->logPrintDiagnostic(
            'kitchen',
            $order,
            $scriptPath,
            $exitCode,
            $stderr,
            $exceptionMessage,
            (microtime(true) - $startedAt) * 1000,
            $status
        );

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
            'printed_at' => now(),
        ]);

        return $status;
    }
}
