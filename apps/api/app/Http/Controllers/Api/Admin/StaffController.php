<?php

namespace App\Http\Controllers\Api\Admin;

use App\Http\Controllers\Controller;
use App\Models\AuditLog;
use App\Models\StaffMember;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

class StaffController extends Controller
{
    public function index(): JsonResponse
    {
        return response()->json(['data' => StaffMember::query()->orderBy('department')->orderBy('sort_order')->get()]);
    }

    public function store(Request $request): JsonResponse
    {
        $data = $this->validated($request);
        $data['slug'] = $data['slug'] ?: Str::slug($data['display_name']).'-'.Str::lower(Str::random(4));
        $staff = StaffMember::query()->create($data);
        $this->audit($request, 'staff.created', $staff, null, $staff->toArray());

        return response()->json(['data' => $staff], 201);
    }

    public function update(Request $request, StaffMember $staffMember): JsonResponse
    {
        $before = $staffMember->toArray();
        $staffMember->update($this->validated($request, $staffMember));
        $this->audit($request, 'staff.updated', $staffMember, $before, $staffMember->fresh()->toArray());

        return response()->json(['data' => $staffMember->fresh()]);
    }

    public function destroy(Request $request, StaffMember $staffMember): JsonResponse
    {
        $before = $staffMember->toArray();
        $staffMember->delete();
        $this->audit($request, 'staff.deleted', $staffMember, $before, null);

        return response()->json(status: 204);
    }

    private function validated(Request $request, ?StaffMember $staff = null): array
    {
        return $request->validate([
            'display_name' => ['required', 'string', 'max:160'],
            'slug' => ['nullable', 'string', 'max:180', Rule::unique('staff_members')->ignore($staff)],
            'position' => ['required', 'string', 'max:160'],
            'department' => ['required', Rule::in(['management', 'development', 'administration', 'moderation', 'support'])],
            'description' => ['nullable', 'string', 'max:10000'],
            'profile_tagline' => ['nullable', 'string', 'max:240'],
            'avatar_url' => ['nullable', 'url:http,https', 'max:2048'],
            'cover_image_url' => ['nullable', 'url:http,https', 'max:2048'],
            'location' => ['nullable', 'string', 'max:160'],
            'staff_since' => ['nullable', 'date'],
            'badges' => ['nullable', 'array', 'max:20'], 'badges.*' => ['string', 'max:80'],
            'specialties' => ['nullable', 'array', 'max:30'], 'specialties.*' => ['string', 'max:120'],
            'social_links' => ['nullable', 'array', 'max:15'],
            'social_links.*.label' => ['required_with:social_links', 'string', 'max:60'],
            'social_links.*.url' => ['required_with:social_links', 'url:http,https', 'max:2048'],
            'sort_order' => ['required', 'integer', 'min:0', 'max:10000'],
            'is_public' => ['required', 'boolean'],
        ]);
    }

    private function audit(Request $request, string $action, StaffMember $staff, ?array $before, ?array $after): void
    {
        AuditLog::query()->create(['user_id' => $request->user()->id, 'action' => $action, 'auditable_type' => StaffMember::class, 'auditable_id' => $staff->id, 'before' => $before, 'after' => $after, 'ip_address' => $request->ip(), 'user_agent' => $request->userAgent()]);
    }
}
