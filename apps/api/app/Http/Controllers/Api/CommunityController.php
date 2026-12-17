<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\CommunityApplication;
use App\Models\CommunityEvent;
use App\Models\CommunityMedia;
use App\Models\CommunityOrganization;
use App\Models\CommunitySurvey;
use App\Models\CommunitySurveyOption;
use App\Models\CommunitySurveyVote;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

class CommunityController extends Controller
{
    public function overview(): JsonResponse
    {
        return response()->json(['data' => [
            'featured_events' => CommunityEvent::query()->where('status', 'published')->where('starts_at', '>=', now()->subHours(6))->orderByDesc('is_featured')->orderBy('starts_at')->limit(4)->get(),
            'organizations' => CommunityOrganization::query()->where('is_public', true)->orderBy('sort_order')->limit(6)->get(),
            'active_surveys' => CommunitySurvey::query()->where('status', 'active')->where(fn ($query) => $query->whereNull('starts_at')->orWhere('starts_at', '<=', now()))->where(fn ($query) => $query->whereNull('ends_at')->orWhere('ends_at', '>', now()))->count(),
        ]]);
    }

    public function events(): JsonResponse
    {
        return response()->json(['data' => CommunityEvent::query()->where('status', 'published')->orderByRaw('CASE WHEN starts_at >= CURRENT_TIMESTAMP THEN 0 ELSE 1 END')->orderBy('starts_at')->get()]);
    }

    public function organizations(Request $request): JsonResponse
    {
        $kind = $request->validate(['kind' => ['nullable', Rule::in(['gang', 'department', 'business'])]])['kind'] ?? null;

        return response()->json(['data' => CommunityOrganization::query()->where('is_public', true)->when($kind, fn ($query) => $query->where('kind', $kind))->orderBy('sort_order')->orderBy('name')->get()]);
    }

    public function organization(CommunityOrganization $organization): JsonResponse
    {
        abort_unless($organization->is_public, 404);

        return response()->json(['data' => $organization]);
    }

    public function surveys(): JsonResponse
    {
        $items = CommunitySurvey::query()
            ->whereIn('status', ['active', 'closed'])
            ->where(fn ($query) => $query->whereNull('starts_at')->orWhere('starts_at', '<=', now()))
            ->with(['options' => fn ($query) => $query->withCount('votes')])
            ->withCount('votes')
            ->latest()
            ->get();

        return response()->json(['data' => $items]);
    }

    public function media(Request $request): JsonResponse
    {
        $type = $request->validate(['type' => ['nullable', Rule::in(['image', 'video'])]])['type'] ?? null;
        $items = CommunityMedia::query()
            ->where('status', 'approved')
            ->when($type, fn ($query) => $query->where('media_type', $type))
            ->with('submitter:id,name')
            ->orderByDesc('is_featured')
            ->latest('reviewed_at')
            ->paginate(24);

        return response()->json($items);
    }

    public function submitMedia(Request $request): JsonResponse
    {
        $data = $request->validate([
            'title' => ['required', 'string', 'max:160'],
            'caption' => ['nullable', 'string', 'max:1500'],
            'media_type' => ['required', Rule::in(['image', 'video'])],
            'media_url' => ['required', 'url:https', 'max:2048'],
            'thumbnail_url' => ['nullable', 'url:https', 'max:2048'],
        ]);
        $item = CommunityMedia::query()->create([...$data, 'user_id' => $request->user()->id, 'status' => 'pending']);

        return response()->json(['data' => $item, 'message' => 'Your media was submitted for staff review.'], 201);
    }

    public function applications(Request $request): JsonResponse
    {
        return response()->json(['data' => CommunityApplication::query()->where('user_id', $request->user()->id)->latest()->get()]);
    }

    public function apply(Request $request): JsonResponse
    {
        $data = $request->validate([
            'type' => ['required', Rule::in(['whitelist', 'staff', 'gang', 'business', 'police', 'ems'])],
            'applicant_name' => ['required', 'string', 'max:100'],
            'discord_name' => ['nullable', 'string', 'max:100'],
            'answers' => ['required', 'array', 'min:1', 'max:12'],
            'answers.*' => ['nullable', 'string', 'max:5000'],
        ]);
        $hasOpen = CommunityApplication::query()->where('user_id', $request->user()->id)->where('type', $data['type'])->whereIn('status', ['submitted', 'under_review', 'needs_information'])->exists();
        abort_if($hasOpen, 422, 'You already have an active application of this type.');
        $application = CommunityApplication::query()->create([...$data, 'public_id' => Str::uuid(), 'user_id' => $request->user()->id, 'status' => 'submitted']);

        return response()->json(['data' => $application], 201);
    }

    public function vote(Request $request, CommunitySurvey $survey): JsonResponse
    {
        abort_unless($survey->status === 'active' && (! $survey->starts_at || $survey->starts_at->lte(now())) && (! $survey->ends_at || $survey->ends_at->gt(now())), 422, 'This survey is not accepting votes.');
        $data = $request->validate(['option_id' => ['required', 'integer']]);
        $option = CommunitySurveyOption::query()->where('community_survey_id', $survey->id)->findOrFail($data['option_id']);
        CommunitySurveyVote::query()->updateOrCreate(
            ['community_survey_id' => $survey->id, 'user_id' => $request->user()->id],
            ['community_survey_option_id' => $option->id],
        );

        return response()->json(['message' => 'Your vote has been recorded.']);
    }
}
