<?php

namespace App\Http\Controllers\Api\Admin;

use App\Http\Controllers\Controller;
use App\Models\AuditLog;
use App\Models\Role;
use App\Models\StaffMember;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rule;

class UserController extends Controller
{
    private const STAFF_ROLES = ['management', 'developer', 'administrator', 'moderator', 'support-staff', 'finance-staff', 'content-manager'];

    public function index(): JsonResponse
    {
        $roles = Role::query()->whereIn('slug', self::STAFF_ROLES)->orderBy('name')->get(['id', 'name', 'slug', 'description']);
        $users = User::query()
            ->whereHas('roles', fn ($query) => $query->whereIn('slug', [...self::STAFF_ROLES, 'super-administrator']))
            ->with(['roles:id,name,slug', 'staffMember:id,user_id,display_name,slug,position,department,is_public'])
            ->latest()->get(['id', 'name', 'email', 'created_at']);

        return response()->json(['data' => ['users' => $users, 'roles' => $roles]]);
    }

    public function store(Request $request): JsonResponse
    {
        $data = $this->validated($request);
        $role = Role::query()->where('slug', $data['role'])->firstOrFail();

        $user = DB::transaction(function () use ($request, $data, $role): User {
            $user = User::query()->create([
                'name' => $data['name'],
                'email' => strtolower($data['email']),
                'password' => Hash::make($data['password']),
                'email_verified_at' => now(),
            ]);
            $user->roles()->sync([$role->id]);

            if ($data['create_profile'] ?? false) {
                StaffMember::query()->create([
                    'user_id' => $user->id,
                    'display_name' => $data['name'],
                    'position' => $data['position'],
                    'department' => $data['department'],
                    'profile_tagline' => 'Official Prestigious City staff member.',
                    'is_public' => false,
                ]);
            }

            $this->audit($request, 'staff-account.created', $user, ['role' => $role->slug]);

            return $user;
        });

        return response()->json(['data' => $user->load(['roles:id,name,slug', 'staffMember'])], 201);
    }

    public function update(Request $request, User $user): JsonResponse
    {
        abort_if($user->hasRole('super-administrator'), 422, 'Super Administrator accounts cannot be changed here.');
        abort_if($request->user()->is($user), 422, 'You cannot change your own access from this page.');
        $data = $this->validated($request, $user, true);
        $role = Role::query()->where('slug', $data['role'])->firstOrFail();
        $before = ['name' => $user->name, 'email' => $user->email, 'roles' => $user->roles()->pluck('slug')->all()];

        DB::transaction(function () use ($request, $data, $role, $user, $before): void {
            $user->update(array_filter([
                'name' => $data['name'],
                'email' => strtolower($data['email']),
                'password' => filled($data['password'] ?? null) ? Hash::make($data['password']) : null,
            ], fn ($value) => $value !== null));
            $user->roles()->sync([$role->id]);
            if (filled($data['password'] ?? null)) {
                $user->tokens()->delete();
            }
            $this->audit($request, 'staff-account.updated', $user, ['before' => $before, 'role' => $role->slug]);
        });

        return response()->json(['data' => $user->fresh()->load(['roles:id,name,slug', 'staffMember'])]);
    }

    public function destroy(Request $request, User $user): JsonResponse
    {
        abort_if($user->hasRole('super-administrator'), 422, 'Super Administrator access cannot be revoked here.');
        abort_if($request->user()->is($user), 422, 'You cannot revoke your own access.');
        $before = ['roles' => $user->roles()->pluck('slug')->all()];

        DB::transaction(function () use ($request, $user, $before): void {
            $user->roles()->detach(Role::query()->whereIn('slug', self::STAFF_ROLES)->pluck('id'));
            $user->tokens()->delete();
            $user->staffMember()->update(['is_public' => false]);
            $this->audit($request, 'staff-account.revoked', $user, $before);
        });

        return response()->json(status: 204);
    }

    private function validated(Request $request, ?User $user = null, bool $updating = false): array
    {
        return $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'email' => ['required', 'email:rfc', 'max:255', Rule::unique('users')->ignore($user)],
            'password' => [$updating ? 'nullable' : 'required', 'string', 'min:12', 'max:255'],
            'role' => ['required', Rule::in(self::STAFF_ROLES)],
            'create_profile' => ['sometimes', 'boolean'],
            'position' => [Rule::requiredIf(fn () => $request->boolean('create_profile')), 'nullable', 'string', 'max:160'],
            'department' => [Rule::requiredIf(fn () => $request->boolean('create_profile')), 'nullable', Rule::in(['management', 'development', 'administration', 'moderation', 'support'])],
        ]);
    }

    private function audit(Request $request, string $action, User $user, array $after): void
    {
        AuditLog::query()->create(['user_id' => $request->user()->id, 'action' => $action, 'auditable_type' => User::class, 'auditable_id' => $user->id, 'after' => $after, 'ip_address' => $request->ip(), 'user_agent' => $request->userAgent()]);
    }
}
