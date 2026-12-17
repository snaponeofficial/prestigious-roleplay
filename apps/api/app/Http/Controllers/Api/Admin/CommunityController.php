<?php

namespace App\Http\Controllers\Api\Admin;

use App\Http\Controllers\Controller;
use App\Models\CommunityApplication;
use App\Models\CommunityEvent;
use App\Models\CommunityMedia;
use App\Models\CommunityOrganization;
use App\Models\CommunitySurvey;
use App\Models\PlayerNotification;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

class CommunityController extends Controller
{
    public function index(): JsonResponse
    {
        return response()->json(['data' => [
            'applications' => CommunityApplication::query()->latest()->limit(100)->get(),
            'events' => CommunityEvent::query()->orderByDesc('starts_at')->get(),
            'organizations' => CommunityOrganization::query()->orderBy('sort_order')->orderBy('name')->get(),
            'surveys' => CommunitySurvey::query()->with(['options' => fn ($query) => $query->withCount('votes')])->withCount('votes')->latest()->get(),
            'media' => CommunityMedia::query()->with('submitter:id,name')->latest()->limit(150)->get(),
        ]]);
    }

    public function reviewApplication(Request $request, CommunityApplication $application): JsonResponse
    {
        $data = $request->validate([
            'status' => ['required', Rule::in(['submitted', 'under_review', 'needs_information', 'approved', 'rejected'])],
            'staff_notes' => ['nullable', 'string', 'max:5000'],
        ]);
        $application->update([...$data, 'reviewed_by' => $request->user()->id, 'reviewed_at' => now()]);
        PlayerNotification::query()->create([
            'user_id' => $application->user_id,
            'type' => 'application',
            'title' => ucfirst(str_replace('_', ' ', $application->type)).' application updated',
            'message' => 'Your application status is now '.str_replace('_', ' ', $application->status).'.',
            'action_url' => '/community/apply',
        ]);

        return response()->json(['data' => $application->fresh()]);
    }

    public function storeEvent(Request $request): JsonResponse
    {
        $data = $this->eventData($request);

        return response()->json(['data' => CommunityEvent::query()->create([...$data, 'created_by' => $request->user()->id])], 201);
    }

    public function updateEvent(Request $request, CommunityEvent $event): JsonResponse
    {
        $event->update($this->eventData($request, $event));

        return response()->json(['data' => $event->fresh()]);
    }

    public function destroyEvent(CommunityEvent $event): JsonResponse
    {
        $event->delete();

        return response()->json([], 204);
    }

    public function storeOrganization(Request $request): JsonResponse
    {
        return response()->json(['data' => CommunityOrganization::query()->create($this->organizationData($request))], 201);
    }

    public function updateOrganization(Request $request, CommunityOrganization $organization): JsonResponse
    {
        $organization->update($this->organizationData($request, $organization));

        return response()->json(['data' => $organization->fresh()]);
    }

    public function destroyOrganization(CommunityOrganization $organization): JsonResponse
    {
        $organization->delete();

        return response()->json([], 204);
    }

    public function storeSurvey(Request $request): JsonResponse
    {
        $data = $this->surveyData($request);
        $survey = DB::transaction(function () use ($data, $request) {
            $options = $data['options'];
            unset($data['options']);
            $survey = CommunitySurvey::query()->create([...$data, 'created_by' => $request->user()->id]);
            foreach ($options as $index => $label) {
                $survey->options()->create(['label' => $label, 'sort_order' => $index]);
            }

            return $survey;
        });

        return response()->json(['data' => $survey->load('options')], 201);
    }

    public function updateSurvey(Request $request, CommunitySurvey $survey): JsonResponse
    {
        $data = $this->surveyData($request, $survey);
        $options = $data['options'];
        unset($data['options']);
        DB::transaction(function () use ($survey, $data, $options) {
            $survey->update($data);
            if ($survey->votes()->doesntExist()) {
                $survey->options()->delete();
                foreach ($options as $index => $label) {
                    $survey->options()->create(['label' => $label, 'sort_order' => $index]);
                }
            }
        });

        return response()->json(['data' => $survey->fresh()->load('options')]);
    }

    public function destroySurvey(CommunitySurvey $survey): JsonResponse
    {
        $survey->delete();

        return response()->json([], 204);
    }

    public function reviewMedia(Request $request, CommunityMedia $media): JsonResponse
    {
        $data = $request->validate([
            'status' => ['required', Rule::in(['pending', 'approved', 'rejected'])],
            'is_featured' => ['required', 'boolean'],
        ]);
        $previousStatus = $media->status;
        $media->update([...$data, 'reviewed_by' => $request->user()->id, 'reviewed_at' => now()]);
        if ($media->user_id && $previousStatus !== $media->status) {
            PlayerNotification::query()->create([
                'user_id' => $media->user_id,
                'type' => 'gallery',
                'title' => 'Gallery submission '.($media->status === 'approved' ? 'approved' : $media->status),
                'message' => $media->status === 'approved' ? 'Your community media is now visible in the city gallery.' : 'Your community media review is complete.',
                'action_url' => '/community/gallery',
            ]);
        }

        return response()->json(['data' => $media->fresh()->load('submitter:id,name')]);
    }

    public function destroyMedia(CommunityMedia $media): JsonResponse
    {
        $media->delete();

        return response()->json([], 204);
    }

    private function eventData(Request $request, ?CommunityEvent $event = null): array
    {
        return $request->validate([
            'title' => ['required', 'string', 'max:160'],
            'slug' => ['required', 'alpha_dash', 'max:180', Rule::unique('community_events')->ignore($event)],
            'category' => ['required', Rule::in(['community', 'roleplay', 'competition', 'meeting', 'maintenance'])],
            'description' => ['required', 'string', 'max:30000'],
            'venue' => ['nullable', 'string', 'max:200'],
            'starts_at' => ['required', 'date'],
            'ends_at' => ['nullable', 'date', 'after_or_equal:starts_at'],
            'cover_image_url' => ['nullable', 'url', 'max:2048'],
            'registration_url' => ['nullable', 'url', 'max:2048'],
            'status' => ['required', Rule::in(['draft', 'published', 'cancelled', 'completed'])],
            'is_featured' => ['boolean'],
        ]);
    }

    private function organizationData(Request $request, ?CommunityOrganization $organization = null): array
    {
        return $request->validate([
            'kind' => ['required', Rule::in(['gang', 'department', 'business'])],
            'name' => ['required', 'string', 'max:160'],
            'slug' => ['required', 'alpha_dash', 'max:180', Rule::unique('community_organizations')->ignore($organization)],
            'tagline' => ['nullable', 'string', 'max:250'],
            'description' => ['required', 'string', 'max:30000'],
            'logo_url' => ['nullable', 'url', 'max:2048'],
            'cover_image_url' => ['nullable', 'url', 'max:2048'],
            'leader_name' => ['nullable', 'string', 'max:120'],
            'contact_url' => ['nullable', 'url', 'max:2048'],
            'highlights' => ['nullable', 'array', 'max:20'],
            'highlights.*' => ['string', 'max:150'],
            'is_recruiting' => ['boolean'],
            'is_public' => ['boolean'],
            'sort_order' => ['integer', 'min:0', 'max:10000'],
        ]);
    }

    private function surveyData(Request $request, ?CommunitySurvey $survey = null): array
    {
        return $request->validate([
            'title' => ['required', 'string', 'max:200'],
            'slug' => ['required', 'alpha_dash', 'max:200', Rule::unique('community_surveys')->ignore($survey)],
            'description' => ['nullable', 'string', 'max:10000'],
            'status' => ['required', Rule::in(['draft', 'active', 'closed'])],
            'starts_at' => ['nullable', 'date'],
            'ends_at' => ['nullable', 'date', 'after:starts_at'],
            'options' => ['required', 'array', 'min:2', 'max:12'],
            'options.*' => ['required', 'string', 'max:200', 'distinct'],
        ]);
    }
}
