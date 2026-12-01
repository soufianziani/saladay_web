<?php

namespace App\Http\Controllers;

use App\Models\CashSession;
use App\Models\ComplimentaryMeal;
use App\Models\Order;
use App\Services\AuditLogService;
use App\Services\ZReportService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class CashSessionController extends Controller
{
    public function __construct(
        private AuditLogService $audit,
        private ZReportService $zReport,
    ) {}

    public function open(Request $request)
    {
        $actor = $request->user();
        $validated = $request->validate([
            'opening_float' => 'sometimes|numeric|min:0',
        ]);

        $existing = CashSession::where('status', CashSession::STATUS_OPEN)->first();
        if ($existing) {
            return response()->json([
                'success' => false,
                'message' => 'Une session de caisse est déjà ouverte.',
                'session' => $existing,
            ], 409);
        }

        $session = DB::transaction(function () use ($actor, $validated) {
            ComplimentaryMealController::bumpShiftEpoch();

            return CashSession::create([
                'user_id' => $actor->id,
                'status' => CashSession::STATUS_OPEN,
                'opening_float' => round((float) ($validated['opening_float'] ?? 1000.00), 2),
                'opened_at' => now('Africa/Casablanca'),
            ]);
        });

        $this->audit->log('cash_session.opened', $actor, null, 'CashSession', $session->id, [
            'opening_float' => (float) $session->opening_float,
        ], $request, $session->id);

        return response()->json([
            'success' => true,
            'session' => $session,
        ], 201);
    }

    public function close(Request $request)
    {
        $actor = $request->user();
        $validated = $request->validate([
            'closing_cash_counted' => 'required|numeric|min:0',
        ]);

        $session = CashSession::where('status', CashSession::STATUS_OPEN)
            ->where('user_id', $actor->id)
            ->first();

        if (! $session) {
            return response()->json([
                'success' => false,
                'message' => 'Aucune session ouverte pour cet employé.',
            ], 404);
        }

        $closedSession = DB::transaction(function () use ($session, $validated) {
            $locked = CashSession::whereKey($session->id)->lockForUpdate()->firstOrFail();

            $salesTotal = (float) Order::where('cash_session_id', $locked->id)
                ->where('status', Order::STATUS_COMPLETED)
                ->sum('total');

            $expectedCash = round(((float) $locked->opening_float) + $salesTotal, 2);
            $counted = round((float) $validated['closing_cash_counted'], 2);
            $variance = round($counted - $expectedCash, 2);

            $locked->update([
                'status' => CashSession::STATUS_CLOSED,
                'closing_cash_counted' => $counted,
                'closing_cash_expected' => $expectedCash,
                'closing_variance' => $variance,
                'closed_at' => now('Africa/Casablanca'),
            ]);

            return $locked->fresh();
        });

        // Generate TWO physically separate End-of-Service reports
        $reports = $this->zReport->buildEndOfServiceReports($closedSession);

        $this->audit->log('cash_session.closed', $actor, null, 'CashSession', $closedSession->id, [
            'closing_cash_counted' => (float) $closedSession->closing_cash_counted,
            'closing_cash_expected' => (float) $closedSession->closing_cash_expected,
            'closing_variance' => (float) $closedSession->closing_variance,
        ], $request, $closedSession->id);

        return response()->json([
            'success' => true,
            'session' => $closedSession,
            'reports' => $reports,
        ]);
    }
}
