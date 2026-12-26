<?php

namespace App\Services\Admin;

use App\Models\AgentCommissionRate;
use App\Models\CompanyProfile;
use App\Models\User;
use App\Support\AdminDataTable;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

class UserService
{
    public function getAll(?string $search = null)
    {
        return User::with(['category', 'subCategory'])
            ->when($search, function ($query) use ($search) {
                $query->where(function ($inner) use ($search) {
                    $inner->where('fname', 'like', "%{$search}%")
                        ->orWhere('lname', 'like', "%{$search}%")
                        ->orWhere('email', 'like', "%{$search}%")
                        ->orWhere('phone', 'like', "%{$search}%");
                });
            })
            ->latest()
            ->paginate(10)
            ->withQueryString();
    }

    public function datatable(Request $request): JsonResponse
    {
        $query = User::query()->with(['category', 'currentUserPlan.plan'])->withCount('userNotifications');

        if ($request->filled('type')) {
            $query->where('type', $request->string('type'));
        }

        $query->filterStatus($request->input('status'));

        if ($request->input('email_verified') === '1') {
            $query->whereNotNull('email_verified_at');
        } elseif ($request->input('email_verified') === '0') {
            $query->whereNull('email_verified_at');
        }

        if ($request->filled('category_id')) {
            $query->where('category_id', (int) $request->input('category_id'));
        }

        if ($request->filled('plan_id')) {
            $planId = (int) $request->input('plan_id');
            $query->whereHas('currentUserPlan', fn ($plan) => $plan->where('user_plans.plan_id', $planId));
        }

        return AdminDataTable::of(
            $request,
            $query,
            [
                'name' => 'fname',
                'email' => 'email',
                'type' => 'type',
                'referral_code' => 'referral_code',
                'status' => 'status',
                'email_verified' => 'email_verified_at',
            ],
            ['fname', 'lname', 'email', 'phone', 'referral_code'],
            function (User $user, int $index) {
                $name = e($user->fullName());
                $avatar = '';
                if ($user->profile) {
                    $avatar = '<img src="'.e(asset($user->profile)).'" alt="'.$name.'" width="36" height="36" class="rounded-circle border me-2" style="object-fit: cover;">';
                }

                $typeMeta = [
                    'admin' => ['Admin', 'badge-info'],
                    'agent' => ['Agent', 'badge-primary'],
                    'user' => ['User', 'badge-secondary'],
                ];
                $planName = $user->currentUserPlan?->plan?->name;
                $planClass = [
                    'Silver' => 'badge-secondary',
                    'Gold' => 'badge-warning',
                    'Platinum' => 'badge-primary',
                ][$planName] ?? 'badge-info';

                [$typeLabel, $typeClass] = $typeMeta[$user->type] ?? ['User', 'badge-secondary'];

                return [
                    'DT_RowIndex' => $index,
                    'name' => '<div class="d-flex align-items-center">'.$avatar.'<span style="min-width: 0;">'.$name.'</span></div>',
                    'email' => e($user->email),
                    'type' => '<label class="badge '.$typeClass.'">'.$typeLabel.'</label>',
                    'referral_code' => e($user->referral_code ?: '-'),
                    'category' => e($user->category->name ?? '-'),
                    'subscription' => $planName
                        ? '<label class="badge '.$planClass.'">'.e($planName).'</label>'
                        : '-',
                    'status' => AdminDataTable::userStatusChoices(route('admin.users.status', $user), $user->status, [
                        'disabled' => Auth::id() === $user->id,
                        'disabledTitle' => 'You cannot change your own status',
                    ]),
                    'email_verified' => $user->hasVerifiedEmail()
                        ? '<label class="badge badge-success">Verified</label>'
                        : '<label class="badge badge-warning">Pending</label>',
                    'notifications' => '<label class="badge badge-info">'.(int) $user->user_notifications_count.'</label>',
                    'action' => AdminDataTable::actions(
                        route('admin.users.edit', $user),
                        route('admin.users.destroy', $user),
                        'Delete user?',
                        'This user will be removed.'
                    ),
                ];
            },
            ['category' => ['name']]
        );
    }

    public function store(array $data): User
    {
        $data['password'] = Hash::make($data['password']);
        // No status chosen: stays NULL until the email is verified (see User::booted).
        $data['status'] = $data['status'] ?? null;
        $data['profile'] = $this->uploadProfile($data['profile'] ?? null);
        $data['email_verified_at'] = ! empty($data['email_verified']) ? now() : null;
        $data = $this->normalizeSubCategories($data);

        if (($data['type'] ?? '') === 'agent') {
            if (empty($data['referral_code'])) {
                $data['referral_code'] = $this->uniqueReferralCode();
            }
        } else {
            $data['referral_code'] = null;
        }

        unset($data['email_verified']);

        $user = User::create($data);

        if (in_array($user->type, ['user', 'agent'], true)) {
            $this->ensureCompanyProfile($user);
        }

        // New agents start with the default flat commission rates (editable in Commission).
        if ($user->isAgent()) {
            AgentCommissionRate::seedDefaultsFor($user);
        }

        return $user;
    }

    public function update(User $user, array $data): User
    {
        if (! empty($data['password'])) {
            $data['password'] = Hash::make($data['password']);
        } else {
            unset($data['password']);
        }

        unset($data['referral_code']);

        $oldEmail = $user->email;
        $emailChanged = ! empty($data['email']) && $data['email'] !== $oldEmail;
        if (! $emailChanged) {
            unset($data['email']);
        }

        $data['status'] = $data['status'] ?? $user->status;
        $data['email_verified_at'] = ! empty($data['email_verified'])
            ? ($emailChanged ? now() : ($user->email_verified_at ?? now()))
            : null;
        $data = $this->normalizeSubCategories($data);

        if (isset($data['profile']) && $data['profile'] instanceof UploadedFile) {
            $this->deleteProfile($user->profile);
            $data['profile'] = $this->uploadProfile($data['profile']);
        } else {
            unset($data['profile']);
        }

        unset($data['email_verified']);

        DB::transaction(function () use ($user, $data, $emailChanged, $oldEmail) {
            $user->update($data);

            if ($emailChanged) {
                // Uploaded files keep their saved paths, so the old upload folder stays as it is.
                CompanyProfile::where('user_id', $user->id)
                    ->where('email', $oldEmail)
                    ->update(['email' => $user->email]);
                DB::table('password_reset_tokens')->where('email', $oldEmail)->delete();
            }
        });

        if ($user->status !== User::STATUS_ACTIVE) {
            $this->forceLogoutUser($user->fresh());
        }

        if (in_array($user->type, ['user', 'agent'], true)) {
            $this->ensureCompanyProfile($user->fresh());
        }

        return $user;
    }

    /**
     * Sub categories are stored as a comma-separated list of ids (same format as
     * front-end registration / profile), see User::subCategoryIds().
     */
    private function normalizeSubCategories(array $data): array
    {
        if (array_key_exists('sub_category_id', $data) && is_array($data['sub_category_id'])) {
            $ids = array_values(array_unique(array_map('strval', $data['sub_category_id'])));
            $data['sub_category_id'] = $ids === [] ? null : implode(',', $ids);
        }

        return $data;
    }

    public function updateProfile(User $user, array $data): User
    {
        if (! empty($data['password'])) {
            $data['password'] = Hash::make($data['password']);
        } else {
            unset($data['password']);
        }

        if (isset($data['profile']) && $data['profile'] instanceof UploadedFile) {
            $this->deleteProfile($user->profile);
            $data['profile'] = $this->uploadProfile($data['profile']);
        } else {
            unset($data['profile']);
        }

        $user->update($data);

        return $user;
    }

    public function updateStatus(User $user, int $status): User
    {
        $user->update(['status' => $status]);

        if ($status !== User::STATUS_ACTIVE) {
            $this->forceLogoutUser($user);
        }

        return $user;
    }

    public function forceLogoutUser(User $user): void
    {
        $user->forceFill([
            'remember_token' => Str::random(60),
        ])->save();

        if (method_exists($user, 'tokens')) {
            $user->tokens()->delete();
        }

        $table = config('session.table', 'sessions');
        if (config('session.driver') === 'database' && Schema::hasTable($table)) {
            DB::table($table)->where('user_id', $user->id)->delete();
        }
    }

    public function delete(User $user): void
    {
        $this->deleteProfile($user->profile);
        $user->delete();
    }

    private function uniqueReferralCode(): string
    {
        do {
            $code = $this->mixedReferralCode();
        } while (User::where('referral_code', $code)->exists());

        return $code;
    }

    private function mixedReferralCode(): string
    {
        $letters = 'ABCDEFGHJKLMNPQRSTUVWXYZ';
        $digits = '23456789';
        $chars = [];

        $letterCount = random_int(3, 5);
        $digitCount = 8 - $letterCount;

        for ($i = 0; $i < $letterCount; $i++) {
            $chars[] = $letters[random_int(0, strlen($letters) - 1)];
        }

        for ($i = 0; $i < $digitCount; $i++) {
            $chars[] = $digits[random_int(0, strlen($digits) - 1)];
        }

        for ($i = count($chars) - 1; $i > 0; $i--) {
            $j = random_int(0, $i);
            [$chars[$i], $chars[$j]] = [$chars[$j], $chars[$i]];
        }

        return implode('', $chars);
    }

    private function uploadProfile($file): ?string
    {
        if (! $file instanceof UploadedFile) {
            return null;
        }

        $destination = public_path('uploads/user-profiles');
        if (! File::isDirectory($destination)) {
            File::makeDirectory($destination, 0755, true);
        }

        $filename = time().'-'.Str::random(12).'.'.$file->getClientOriginalExtension();
        $file->move($destination, $filename);

        return 'uploads/user-profiles/'.$filename;
    }

    private function deleteProfile(?string $profile): void
    {
        if (! $profile) {
            return;
        }

        $path = public_path($profile);
        if (File::exists($path)) {
            File::delete($path);
        }
    }

    public function ensureCompanyProfile(User $user): CompanyProfile
    {
        $existing = $user->companyProfile;

        if ($existing) {
            return $existing;
        }

        $companyName = trim("{$user->fname} {$user->lname}") ?: 'Company '.$user->id;

        return CompanyProfile::create([
            'user_id' => $user->id,
            'company_name' => $companyName,
            'slug' => $this->uniqueCompanySlug($companyName),
            'owner_name' => $companyName,
            'phone' => $user->phone,
            'email' => $user->email,
            'city' => $user->city,
            'state' => $user->state,
            'country' => $user->country,
        ]);
    }

    public function syncMissingCompanyProfiles(): int
    {
        $count = 0;

        User::query()
            ->whereIn('type', ['user', 'agent'])
            ->where('status', 1)
            ->whereDoesntHave('companyProfile')
            ->each(function (User $user) use (&$count) {
                $this->ensureCompanyProfile($user);
                $count++;
            });

        return $count;
    }

    private function uniqueCompanySlug(string $name): string
    {
        $base = Str::slug($name) ?: 'company';
        $slug = $base;
        $suffix = 1;

        while (CompanyProfile::where('slug', $slug)->exists()) {
            $slug = $base.'-'.$suffix;
            $suffix++;
        }

        return $slug;
    }
}
