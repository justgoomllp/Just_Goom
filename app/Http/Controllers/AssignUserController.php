<?php

namespace App\Http\Controllers;

use App\Http\Requests\Admin\AssignAgentRequest;
use App\Models\Category;
use App\Models\User;
use App\Services\Admin\AssignUserService;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use InvalidArgumentException;
use Symfony\Component\HttpFoundation\Response;

/**
 * @author KP PATEL
 */
class AssignUserController extends Controller
{
    public function __construct(private AssignUserService $assignUserService)
    {
    }

    public function index()
    {
        $categories = Category::orderBy('name')->get(['id', 'name']);
        $agents = User::query()
            ->where('type', 'agent')
            ->where('status', User::STATUS_ACTIVE)
            ->orderBy('fname')
            ->orderBy('lname')
            ->get(['id', 'fname', 'lname', 'referral_code']);

        return view('admin.assign_users.index', compact('categories', 'agents'));
    }

    public function datatable(Request $request)
    {
        return $this->assignUserService->datatable($request);
    }

    public function agents()
    {
        return response()->json([
            'agents' => $this->assignUserService->availableAgents(),
        ]);
    }

    public function assign(AssignAgentRequest $request, User $user)
    {
        abort_unless($user->type === 'user', Response::HTTP_NOT_FOUND);

        $agent = User::query()->findOrFail((int) $request->validated('agent_id'));

        try {
            $this->assignUserService->assign($user, $agent);
        } catch (InvalidArgumentException $e) {
            return response()->json([
                'ok' => false,
                'message' => $e->getMessage(),
            ], 422);
        }

        return response()->json([
            'ok' => true,
            'message' => $user->fullName().' assigned to '.$agent->fullName().' ('.$agent->referral_code.').',
        ]);
    }

    public function bulkAssign(AssignAgentRequest $request)
    {
        $request->validate([
            'customer_ids' => ['required', 'array', 'min:1'],
            'customer_ids.*' => [
                'integer',
                Rule::exists('users', 'id')->where(function ($query) {
                    $query->where('type', 'user')->whereNull('deleted_at');
                }),
            ],
        ]);

        $agent = User::query()->findOrFail((int) $request->validated('agent_id'));

        try {
            $result = $this->assignUserService->bulkAssign($request->input('customer_ids', []), $agent);
        } catch (InvalidArgumentException $e) {
            return response()->json([
                'ok' => false,
                'message' => $e->getMessage(),
            ], 422);
        }

        $assigned = (int) ($result['assigned'] ?? 0);
        $skipped = (int) ($result['skipped'] ?? 0);

        if ($assigned < 1) {
            return response()->json([
                'ok' => false,
                'message' => $skipped > 0
                    ? 'No customers assigned. Selected profiles are '.$this->assignUserService::ASSIGN_LOCK_PERCENT.'% or more complete.'
                    : 'No valid customers were selected.',
            ], 422);
        }

        $label = $assigned === 1 ? '1 customer' : $assigned.' customers';
        $message = $label.' assigned to '.$agent->fullName().' ('.$agent->referral_code.').';
        if ($skipped > 0) {
            $message .= ' '.$skipped.' skipped (profile ≥ '.$this->assignUserService::ASSIGN_LOCK_PERCENT.'%).';
        }

        return response()->json([
            'ok' => true,
            'message' => $message,
        ]);
    }
}
