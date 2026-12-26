<?php

namespace App\Http\Controllers;

use App\Http\Controllers\Concerns\RespondsToAdminAjax;
use App\Http\Requests\Admin\UserRequest;
use App\Models\Category;
use App\Models\Plan;
use App\Models\SubCategory;
use App\Models\User;
use App\Services\Admin\UserService;
use App\Support\PricingCatalog;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\Rule;

class UserController extends Controller
{
    use RespondsToAdminAjax;

    public function __construct(private UserService $userService)
    {
    }

    public function index()
    {
        $categories = Category::orderBy('name')->get(['id', 'name']);
        $plans = Plan::whereIn('name', PricingCatalog::purchasableNames())->orderBy('id')->get(['id', 'name']);

        return view('admin.users.index', compact('categories', 'plans'));
    }

    public function datatable(Request $request)
    {
        return $this->userService->datatable($request);
    }

    public function create()
    {
        $categories = Category::where('status', 1)->orderBy('name')->get();
        $subCategories = SubCategory::where('status', 1)->orderBy('name')->get();

        return view('admin.users.create', compact('categories', 'subCategories'));
    }

    public function checkUnique(Request $request)
    {
        $email = strtolower(trim((string) $request->query('email', '')));
        $referralCode = strtoupper(trim((string) $request->query('referral_code', '')));
        $ignoreId = (int) $request->query('ignore', 0);

        $emailQuery = User::withTrashed()->where('email', $email);
        $referralQuery = User::withTrashed()->whereRaw('UPPER(referral_code) = ?', [$referralCode]);

        if ($ignoreId > 0) {
            $emailQuery->where('id', '!=', $ignoreId);
            $referralQuery->where('id', '!=', $ignoreId);
        }

        return response()->json([
            'email' => $email === '' || ! $emailQuery->exists(),
            'referral_code' => $referralCode === '' || ! $referralQuery->exists(),
        ]);
    }

    public function store(UserRequest $request)
    {
        $this->userService->store($request->validated());

        return redirect()
            ->route('admin.users.index')
            ->with('success', 'User saved successfully.');
    }

    public function edit(User $user)
    {
        $user->load(['companyProfile.profileDocuments', 'userNotifications' => function ($query) {
            $query->latest();
        }]);
        $categories = Category::where('status', 1)->orderBy('name')->get();
        $subCategories = SubCategory::where('status', 1)->orderBy('name')->get();

        return view('admin.users.edit', compact('user', 'categories', 'subCategories'));
    }

    public function update(UserRequest $request, User $user)
    {
        $this->userService->update($user, $request->validated());

        return redirect()
            ->route('admin.users.index')
            ->with('success', 'User updated successfully.');
    }

    public function updateStatus(Request $request, User $user)
    {
        $validated = $request->validate([
            'status' => ['required', Rule::in([User::STATUS_INACTIVE, User::STATUS_ACTIVE, User::STATUS_BLOCKED])],
        ]);

        $status = (int) $validated['status'];

        if (Auth::id() === $user->id && $status !== User::STATUS_ACTIVE) {
            return $this->adminResponse($request, 'You cannot deactivate your own account.', true);
        }

        $this->userService->updateStatus($user, $status);

        $labels = [
            User::STATUS_ACTIVE => 'Active',
            User::STATUS_INACTIVE => 'Inactive',
            User::STATUS_BLOCKED => 'Blocked',
        ];

        $message = 'User status updated to '.$labels[$status].'.';
        if ($status === User::STATUS_BLOCKED) {
            $message = ($user->isAgent() ? 'Agent' : 'User').' blocked and logged out immediately.';
        }

        return $this->adminResponse($request, $message);
    }

    public function destroy(Request $request, User $user)
    {
        if (Auth::id() === $user->id) {
            return $this->adminResponse($request, 'You cannot delete your own account.', true, 'admin.users.index');
        }

        $this->userService->delete($user);

        return $this->adminResponse($request, 'User deleted successfully.', false, 'admin.users.index');
    }
}
