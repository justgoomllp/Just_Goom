<?php

namespace App\Http\Controllers;

use App\Models\AgentCommission;
use App\Services\Admin\CommissionPayoutService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use RuntimeException;

class CommissionPayoutController extends Controller
{
    public function __construct(private CommissionPayoutService $payouts)
    {
    }

    public function index()
    {
        return view('admin.commission.payouts', [
            'agents' => $this->payouts->agents(),
            'summary' => $this->payouts->summary(),
        ]);
    }

    public function datatable(Request $request): JsonResponse
    {
        return $this->payouts->datatable($request);
    }

    public function approve(Request $request, AgentCommission $commission): JsonResponse
    {
        try {
            $this->payouts->approve($commission, $request->user());
        } catch (RuntimeException $e) {
            return response()->json(['ok' => false, 'message' => $e->getMessage()], 422);
        }

        return response()->json([
            'ok' => true,
            'message' => 'Profile approved. Commission is ready to be paid.',
            'summary' => $this->payouts->summary(),
        ]);
    }

    public function pay(Request $request, AgentCommission $commission): JsonResponse
    {
        $validated = $request->validate([
            'reference' => ['nullable', 'string', 'max:191'],
        ]);

        try {
            $this->payouts->markPaid($commission, $request->user(), $validated['reference'] ?? null);
        } catch (RuntimeException $e) {
            return response()->json(['ok' => false, 'message' => $e->getMessage()], 422);
        }

        return response()->json([
            'ok' => true,
            'message' => 'Commission marked as paid.',
            'summary' => $this->payouts->summary(),
        ]);
    }
}
