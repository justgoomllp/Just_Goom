<?php

namespace App\Services\Admin;

use App\Models\User;
use App\Services\Front\ProfileService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;

/**
 * Agent assignment report: filled vs pending profiles.
 *
 * @author KP PATEL
 */
class ReportCenterService
{
    public function __construct(private ProfileService $profileService)
    {
    }

    /**
     * @return array{0: Carbon, 1: Carbon, 2: string}
     */
    public function periodRange(string $period): array
    {
        $today = Carbon::today();

        return match ($period) {
            'all' => [
                Carbon::create(2000)->startOfDay(),
                $today->copy()->endOfDay(),
                'All time',
            ],
            'yesterday' => [
                $today->copy()->subDay()->startOfDay(),
                $today->copy()->subDay()->endOfDay(),
                'Yesterday',
            ],
            'month' => [
                $today->copy()->startOfMonth()->startOfDay(),
                $today->copy()->endOfMonth()->endOfDay(),
                'This month',
            ],
            'year' => [
                $today->copy()->startOfYear()->startOfDay(),
                $today->copy()->endOfYear()->endOfDay(),
                'This year',
            ],
            default => [
                $today->copy()->startOfDay(),
                $today->copy()->endOfDay(),
                'Today',
            ],
        };
    }

    /**
     * Customers with their current agent, by the date that agent was assigned. Customers who
     * registered through an agent link before assignment dates were stored use their
     * registration date.
     *
     * @return list<array<string, mixed>>
     */
    public function rows(string $period, ?int $agentId = null): array
    {
        [$from, $to] = $this->periodRange($period);

        $customers = User::query()
            ->where('type', 'user')
            ->whereHas('referredBy')
            ->whereRaw('COALESCE(agent_assigned_at, created_at) BETWEEN ? AND ?', [$from, $to])
            ->when($agentId, fn ($q) => $q->where('referred_by_id', $agentId))
            ->with('referredBy')
            ->withCount([
                'teams as teams_count',
                'services as services_count' => fn ($q) => $q->where('type', 'service'),
                'services as product_items_count' => fn ($q) => $q->where('type', 'product'),
                'projects as profile_projects_count',
                'documents as documents_count',
                'videos as videos_count',
                'articles as articles_count',
                'offers as offers_count',
            ])
            ->orderByRaw('COALESCE(agent_assigned_at, created_at) DESC')
            ->orderByDesc('id')
            ->get();

        $rows = [];
        foreach ($customers as $customer) {
            $agent = $customer->referredBy;
            $assignedAt = $customer->agent_assigned_at ?? $customer->created_at;
            $percent = (int) $this->profileService->completionFromLoadedCounts($customer)['percent'];
            $filled = $percent >= AssignUserService::ASSIGN_LOCK_PERCENT;

            $rows[] = [
                'customer_id' => $customer->id,
                'customer_name' => $customer->fullName(),
                'customer_email' => $customer->email,
                'agent_id' => (int) $agent->id,
                'agent_name' => $agent->fullName() ?: '—',
                'agent_code' => $agent->referral_code ?: '—',
                'assigned_at' => $assignedAt?->format('d M Y H:i') ?: '—',
                'assigned_at_raw' => $assignedAt,
                'profile_percent' => $percent,
                'status' => $filled ? 'Filled' : 'Pending',
                'is_filled' => $filled,
            ];
        }

        return $rows;
    }

    /**
     * @param  list<array<string, mixed>>  $rows
     * @return array{total: int, filled: int, pending: int}
     */
    public function summaryFromRows(array $rows): array
    {
        $total = count($rows);
        $filled = count(array_filter($rows, fn ($row) => ! empty($row['is_filled'])));

        return [
            'total' => $total,
            'filled' => $filled,
            'pending' => max(0, $total - $filled),
        ];
    }

    /**
     * Every active agent is listed, also with 0 customers in the period.
     *
     * @param  list<array<string, mixed>>  $rows
     * @return list<array<string, mixed>>
     */
    public function agentSummary(array $rows, ?int $agentId = null): array
    {
        $grouped = [];
        foreach ($this->agents() as $agent) {
            if ($agentId && $agent['id'] !== $agentId) {
                continue;
            }
            $grouped[(string) $agent['id']] = [
                'agent_id' => $agent['id'],
                'agent_name' => $agent['name'],
                'agent_code' => $agent['referral_code'] ?: '—',
                'total' => 0,
                'filled' => 0,
                'pending' => 0,
            ];
        }

        foreach ($rows as $row) {
            $key = (string) $row['agent_id'];
            if (! isset($grouped[$key])) {
                $grouped[$key] = [
                    'agent_id' => $row['agent_id'],
                    'agent_name' => $row['agent_name'],
                    'agent_code' => $row['agent_code'],
                    'total' => 0,
                    'filled' => 0,
                    'pending' => 0,
                ];
            }
            $grouped[$key]['total']++;
            if (! empty($row['is_filled'])) {
                $grouped[$key]['filled']++;
            } else {
                $grouped[$key]['pending']++;
            }
        }

        $list = array_values($grouped);
        usort($list, fn ($a, $b) => $b['total'] <=> $a['total']);

        return $list;
    }

    public function datatable(Request $request): JsonResponse
    {
        $period = (string) $request->input('period', 'today');
        $agentId = $request->filled('agent_id') ? (int) $request->input('agent_id') : null;

        $rows = $this->rows($period, $agentId);

        $search = trim((string) ($request->input('search.value') ?: $request->input('q', '')));
        if ($search !== '') {
            $like = mb_strtolower($search);
            $rows = array_values(array_filter($rows, function ($row) use ($like) {
                return str_contains(mb_strtolower($row['customer_name']), $like)
                    || str_contains(mb_strtolower($row['customer_email']), $like)
                    || str_contains(mb_strtolower($row['agent_name']), $like)
                    || str_contains(mb_strtolower((string) $row['agent_code']), $like);
            }));
        }

        $draw = (int) $request->input('draw', 1);
        $start = max(0, (int) $request->input('start', 0));
        $length = (int) $request->input('length', 10);
        if ($length < 1 || $length > 100) {
            $length = 10;
        }

        $total = count($rows);
        $page = array_slice($rows, $start, $length);
        $data = [];
        foreach ($page as $index => $row) {
            $badgeClass = $row['profile_percent'] >= 71
                ? 'badge-success'
                : ($row['profile_percent'] >= 41 ? 'badge-warning' : 'badge-danger');
            $statusBadge = ! empty($row['is_filled'])
                ? '<label class="badge badge-success">Filled</label>'
                : '<label class="badge badge-warning">Pending</label>';

            $data[] = [
                'DT_RowIndex' => $start + $index + 1,
                'customer' => e($row['customer_name']),
                'email' => e($row['customer_email']),
                'agent' => e($row['agent_name']).'<div class="text-muted small">'.e($row['agent_code']).'</div>',
                'assigned_at' => e($row['assigned_at']),
                'profile' => '<label class="badge '.$badgeClass.'">'.$row['profile_percent'].'%</label>',
                'status' => $statusBadge,
            ];
        }

        return response()->json([
            'draw' => $draw,
            'recordsTotal' => $total,
            'recordsFiltered' => $total,
            'data' => $data,
            'summary' => $this->summaryFromRows($rows),
        ]);
    }

    /**
     * @return list<array{id: int, name: string, referral_code: string}>
     */
    public function agents(): array
    {
        return User::query()
            ->where('type', 'agent')
            ->where('status', User::STATUS_ACTIVE)
            ->orderBy('fname')
            ->orderBy('lname')
            ->get(['id', 'fname', 'lname', 'referral_code'])
            ->map(fn (User $agent) => [
                'id' => $agent->id,
                'name' => $agent->fullName(),
                'referral_code' => (string) ($agent->referral_code ?: ''),
            ])
            ->values()
            ->all();
    }
}
