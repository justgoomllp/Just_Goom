<?php

namespace App\Services\Admin;

use App\Models\AgentCommission;
use App\Models\User;
use App\Support\AdminDataTable;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use RuntimeException;

/**
 * Admin side of the commission workflow: approve profile commissions (profile verified)
 * and record payment of approved commissions to agents.
 */
class CommissionPayoutService
{
    public function datatable(Request $request): JsonResponse
    {
        $query = AgentCommission::query()
            ->with(['agent', 'customer.companyProfile', 'customer.registeredBy', 'plan']);

        $status = (string) $request->input('status', '');
        if (in_array($status, [AgentCommission::STATUS_PENDING, AgentCommission::STATUS_APPROVED, AgentCommission::STATUS_PAID], true)) {
            $query->where('status', $status);
        }

        $type = (string) $request->input('type', '');
        if ($type === 'registration') {
            $query->where('type', AgentCommission::TYPE_PAYMENT_BASE);
        } elseif ($type === 'profile') {
            $query->whereIn('type', AgentCommission::PROFILE_TYPES);
        }

        if ((int) $request->input('agent_id') > 0) {
            $query->where('agent_id', (int) $request->input('agent_id'));
        }

        return AdminDataTable::of(
            $request,
            $query,
            [
                'date' => 'created_at',
                'amount' => 'commission_amount',
                'status' => 'status',
            ],
            [],
            function (AgentCommission $row, int $index) {
                $customer = $row->customer;
                $company = $customer?->companyProfile?->company_name;

                return [
                    'DT_RowIndex' => $index,
                    'date' => e($row->created_at?->format('d M Y') ?? '-'),
                    'agent' => e($row->agent?->fullName() ?? '-'),
                    'customer' => e($company ?: ($customer?->fullName() ?? '-'))
                        .($customer ? '<br><small class="text-muted">'.e($customer->email).'</small>' : ''),
                    'registered_by' => e($customer?->registeredBy?->fullName() ?? '-'),
                    'plan' => e(($row->plan?->name ?? '-').' · '.$row->regionLabel()),
                    'type' => e($row->typeLabel()),
                    'amount' => '<strong>'.e($row->formattedAmount()).'</strong>',
                    'status' => $this->statusBadge($row),
                    'action' => $this->actions($row),
                ];
            },
            [
                'agent' => ['fname', 'lname', 'email'],
                'customer' => ['fname', 'lname', 'email'],
            ]
        );
    }

    /**
     * @return list<array{id: int, name: string}>
     */
    public function agents(): array
    {
        return User::query()
            ->where('type', 'agent')
            ->orderBy('fname')
            ->orderBy('lname')
            ->get(['id', 'fname', 'lname'])
            ->map(fn (User $agent) => ['id' => $agent->id, 'name' => $agent->fullName()])
            ->all();
    }

    /**
     * Totals per status, kept apart per currency (India INR, Global USD).
     *
     * @return array<string, string>
     */
    public function summary(): array
    {
        $rows = AgentCommission::query()
            ->selectRaw('status, currency, SUM(commission_amount) as total')
            ->groupBy('status', 'currency')
            ->get();

        $labels = [];
        foreach ([AgentCommission::STATUS_PENDING, AgentCommission::STATUS_APPROVED, AgentCommission::STATUS_PAID] as $status) {
            $labels[$status] = AgentCommission::formatTotals(
                $rows->where('status', $status)
                    ->mapWithKeys(fn ($row) => [strtoupper((string) $row->currency) => (float) $row->total])
                    ->all()
            );
        }

        return $labels;
    }

    /**
     * Admin verified the customer's profile: the pending profile commission becomes payable.
     */
    public function approve(AgentCommission $commission, User $admin): AgentCommission
    {
        return DB::transaction(function () use ($commission, $admin) {
            $row = AgentCommission::query()->whereKey($commission->id)->lockForUpdate()->firstOrFail();
            if ($row->status !== AgentCommission::STATUS_PENDING) {
                throw new RuntimeException('Only pending commissions can be approved.');
            }

            $row->update([
                'status' => AgentCommission::STATUS_APPROVED,
                'approved_at' => now(),
                'approved_by' => $admin->id,
            ]);

            return $row->fresh();
        });
    }

    public function markPaid(AgentCommission $commission, User $admin, ?string $reference): AgentCommission
    {
        return DB::transaction(function () use ($commission, $admin, $reference) {
            $row = AgentCommission::query()->whereKey($commission->id)->lockForUpdate()->firstOrFail();
            if ($row->status !== AgentCommission::STATUS_APPROVED) {
                throw new RuntimeException('Only approved commissions can be marked as paid.');
            }

            $row->update([
                'status' => AgentCommission::STATUS_PAID,
                'paid_at' => now(),
                'paid_by' => $admin->id,
                'paid_reference' => filled($reference) ? trim((string) $reference) : null,
            ]);

            return $row->fresh();
        });
    }

    private function statusBadge(AgentCommission $row): string
    {
        $class = match ($row->statusTone()) {
            'warning' => 'badge-warning',
            'success' => 'badge-success',
            default => 'badge-info',
        };
        $extra = '';
        if ($row->status === AgentCommission::STATUS_PAID) {
            $extra = '<br><small class="text-muted">'.e($row->paid_at?->format('d M Y') ?? '')
                .($row->paid_reference ? ' · '.e($row->paid_reference) : '').'</small>';
        }

        return '<span class="badge '.$class.'">'.e($row->statusLabel()).'</span>'.$extra;
    }

    private function actions(AgentCommission $row): string
    {
        if ($row->status === AgentCommission::STATUS_PENDING) {
            $url = e(route('admin.commission.payouts.approve', $row));

            return '<button type="button" class="btn btn-outline-primary btn-sm js-payout-approve" data-url="'.$url.'">Approve profile</button>';
        }

        if ($row->status === AgentCommission::STATUS_APPROVED) {
            $url = e(route('admin.commission.payouts.pay', $row));

            return '<button type="button" class="btn btn-success btn-sm js-payout-pay" data-url="'.$url.'" data-amount="'.e($row->formattedAmount()).'" data-agent="'.e($row->agent?->fullName() ?? '').'">Mark paid</button>';
        }

        return '<span class="text-muted">—</span>';
    }
}
