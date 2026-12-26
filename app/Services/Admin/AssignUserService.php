<?php

namespace App\Services\Admin;

use App\Models\AgentAssignmentLog;
use App\Models\User;
use App\Services\Front\AgentProfileTaskService;
use App\Services\Front\ProfileService;
use App\Support\AdminDataTable;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;

/**
 * Admin customer listing and agent assignment.
 *
 * @author KP PATEL
 */
class AssignUserService
{
    public const ASSIGN_LOCK_PERCENT = 80;

    public function __construct(
        private AgentProfileTaskService $profileTasks,
        private ProfileService $profileService
    ) {
    }

    public function datatable(Request $request): JsonResponse
    {
        $query = User::query()
            ->where('type', 'user')
            ->with(['category', 'referredBy'])
            ->withCount([
                'teams as teams_count',
                'services as services_count' => fn ($q) => $q->where('type', 'service'),
                'services as product_items_count' => fn ($q) => $q->where('type', 'product'),
                'projects as profile_projects_count',
                'documents as documents_count',
                'videos as videos_count',
                'articles as articles_count',
                'offers as offers_count',
            ]);

        $query->filterStatus($request->input('status'));

        if ($request->filled('category_id')) {
            $query->where('category_id', (int) $request->input('category_id'));
        }

        if ($request->input('assignment') === 'assigned') {
            $query->whereNotNull('referred_by_id');
        } elseif ($request->input('assignment') === 'unassigned') {
            $query->whereNull('referred_by_id');
        }

        if ($request->filled('agent_id')) {
            $query->where('referred_by_id', (int) $request->input('agent_id'));
        }

        return AdminDataTable::of(
            $request,
            $query,
            [
                'name' => 'fname',
                'email' => 'email',
                'phone' => 'phone',
                'status' => 'status',
            ],
            ['fname', 'lname', 'email', 'phone'],
            function (User $customer, int $index) {
                $name = e($customer->fullName());
                $agent = $customer->referredBy;
                $completion = $this->profileService->completionFromLoadedCounts($customer);
                $percent = (int) $completion['percent'];
                $locked = $this->isAssignLocked($percent);

                if ($agent) {
                    $assignedAgent = '<div class="assign-agent-cell">'
                        .'<div class="assign-agent-cell__name">'.e($agent->fullName()).'</div>'
                        .'<div class="assign-agent-cell__code">'.e($agent->referral_code ?: '-').'</div>'
                        .'</div>';
                } else {
                    $assignedAgent = '<span class="text-muted">Unassigned</span>';
                }

                $badgeClass = $percent >= 71 ? 'badge-success' : ($percent >= 41 ? 'badge-warning' : 'badge-danger');
                $profileHtml = '<label class="badge '.$badgeClass.'">'.$percent.'%</label>';

                $select = $locked
                    ? '<input type="checkbox" class="js-customer-select" value="'.$customer->id.'" disabled title="Profile is '.$percent.'% filled — assignment locked">'
                    : '<input type="checkbox" class="js-customer-select" value="'.$customer->id.'" data-email="'.e($customer->email).'" data-assigned="'.($agent ? 1 : 0).'" aria-label="Select '.$name.'">';

                $assignUrl = e(route('admin.assign-users.assign', $customer));
                if ($locked) {
                    $action = '<button type="button" class="btn btn-outline-secondary btn-sm" disabled title="Profile is '.$percent.'% filled — assignment locked">'
                        .'Assign Locked</button>';
                } else {
                    $label = $customer->referred_by_id ? 'Reassign Agent' : 'Assign New Agent';
                    $action = '<button type="button" class="btn btn-outline-info btn-sm js-assign-agent"'
                        .' data-user-id="'.$customer->id.'"'
                        .' data-user-name="'.$name.'"'
                        .' data-current-agent-id="'.(int) ($customer->referred_by_id ?? 0).'"'
                        .' data-assign-url="'.$assignUrl.'">'
                        .$label.'</button>';
                }

                return [
                    'DT_RowIndex' => $index,
                    'select' => $select,
                    'name' => $name,
                    'email' => e($customer->email),
                    'phone' => e($customer->phone ?: '-'),
                    'category' => e($customer->category->name ?? '-'),
                    'profile' => $profileHtml,
                    'assigned_agent' => $assignedAgent,
                    'status' => match ($customer->status) {
                        null => '<label class="badge badge-secondary">None</label>',
                        User::STATUS_ACTIVE => '<label class="badge badge-success">Active</label>',
                        User::STATUS_BLOCKED => '<label class="badge badge-danger">Blocked</label>',
                        default => '<label class="badge badge-secondary">Inactive</label>',
                    },
                    'action' => $action,
                ];
            },
            [
                'category' => ['name'],
                'referredBy' => ['fname', 'lname', 'referral_code'],
            ]
        );
    }

    public function isAssignLocked(int $percent): bool
    {
        return $percent >= self::ASSIGN_LOCK_PERCENT;
    }

    public function customerAssignLocked(User $customer): bool
    {
        return $this->isAssignLocked($this->profileService->completionPercent($customer));
    }

    /**
     * @return list<array{id: int, name: string, referral_code: string}>
     */
    public function availableAgents(): array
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

    public function assign(User $customer, User $agent): User
    {
        if ($customer->type !== 'user') {
            throw new InvalidArgumentException('Only customers can be assigned to an agent.');
        }

        if (! $agent->isAgent() || (int) $agent->status !== User::STATUS_ACTIVE) {
            throw new InvalidArgumentException('Selected agent is invalid or inactive.');
        }

        if ($this->customerAssignLocked($customer)) {
            throw new InvalidArgumentException(
                'Assignment is locked because this customer profile is '.self::ASSIGN_LOCK_PERCENT.'% or more complete.'
            );
        }

        return DB::transaction(function () use ($customer, $agent) {
            $this->persistAssignment($customer, $agent);

            return $customer->fresh(['referredBy']);
        });
    }

    /**
     * Assigns several unassigned customers at once. If any of them already has an
     * agent nothing is changed; those are reassigned one by one.
     *
     * @param  list<int>  $customerIds
     * @return array{assigned: int, skipped: int}
     */
    public function bulkAssign(array $customerIds, User $agent): array
    {
        if (! $agent->isAgent() || (int) $agent->status !== User::STATUS_ACTIVE) {
            throw new InvalidArgumentException('Selected agent is invalid or inactive.');
        }

        $ids = array_values(array_unique(array_map('intval', $customerIds)));
        if ($ids === []) {
            return ['assigned' => 0, 'skipped' => 0];
        }

        return DB::transaction(function () use ($ids, $agent) {
            $customers = User::query()
                ->whereIn('id', $ids)
                ->where('type', 'user')
                ->with('referredBy')
                ->lockForUpdate()
                ->get();

            $alreadyAssigned = $customers->filter(fn (User $customer) => $customer->referredBy !== null);
            if ($alreadyAssigned->isNotEmpty()) {
                throw new InvalidArgumentException($this->alreadyAssignedMessage($alreadyAssigned->pluck('email')->all()));
            }

            $assigned = 0;
            $skipped = 0;

            foreach ($customers as $customer) {
                if ($this->customerAssignLocked($customer)) {
                    $skipped++;
                    continue;
                }

                $this->persistAssignment($customer, $agent);
                $assigned++;
            }

            return ['assigned' => $assigned, 'skipped' => $skipped];
        });
    }

    /**
     * Same wording as alreadyAssignedMessage() in admin/assign_users/index.blade.php.
     *
     * @param  list<string>  $emails
     */
    private function alreadyAssignedMessage(array $emails): string
    {
        $lines = array_map(
            fn (string $email) => 'Agent is already assigned for this "'.$email.'" email ID.',
            array_slice($emails, 0, 10)
        );

        if (count($emails) > 10) {
            $lines[] = 'And '.(count($emails) - 10).' more.';
        }

        $lines[] = 'Untick '.(count($emails) === 1 ? 'this customer' : 'these customers').' to continue, or use the Reassign Agent button.';

        return implode("\n", $lines);
    }

    private function persistAssignment(User $customer, User $agent): void
    {
        $percent = $this->profileService->completionPercent($customer);
        $wasAssigned = (int) ($customer->referred_by_id ?? 0) > 0;

        $customer->update([
            'referred_by_id' => $agent->id,
            'agent_assigned_at' => now(),
        ]);

        AgentAssignmentLog::create([
            'customer_id' => $customer->id,
            'agent_id' => $agent->id,
            'assigned_by' => Auth::id(),
            'profile_percent' => $percent,
            'action' => $wasAssigned
                ? AgentAssignmentLog::ACTION_REASSIGN
                : AgentAssignmentLog::ACTION_ASSIGN,
        ]);

        $this->profileTasks->syncAssignment($customer->fresh(), $agent);
    }
}
