<?php

namespace App\Http\Controllers\Api\Admin;

use App\Http\Controllers\Controller;
use App\Models\AuditLog;
use App\Models\Rule;
use App\Models\RuleCategory;
use App\Services\GitBookRuleImporter;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule as ValidationRule;
use RuntimeException;

class RuleController extends Controller
{
    public function index(): JsonResponse
    {
        return response()->json(['data' => RuleCategory::query()->with(['rules' => fn ($query) => $query->orderBy('sort_order')])->orderBy('sort_order')->get()]);
    }

    public function storeCategory(Request $request): JsonResponse
    {
        $data = $this->categoryData($request);
        $data['slug'] = $data['slug'] ?: Str::slug($data['name']).'-'.Str::lower(Str::random(4));
        $category = RuleCategory::query()->create($data);
        $this->audit($request, 'rules.category.created', $category, null, $category->toArray());

        return response()->json(['data' => $category], 201);
    }

    public function updateCategory(Request $request, RuleCategory $ruleCategory): JsonResponse
    {
        $before = $ruleCategory->toArray();
        $ruleCategory->update($this->categoryData($request, $ruleCategory));
        $this->audit($request, 'rules.category.updated', $ruleCategory, $before, $ruleCategory->fresh()->toArray());

        return response()->json(['data' => $ruleCategory->fresh()]);
    }

    public function destroyCategory(Request $request, RuleCategory $ruleCategory): JsonResponse
    {
        $before = $ruleCategory->load('rules')->toArray();
        $ruleCategory->delete();
        $this->audit($request, 'rules.category.deleted', $ruleCategory, $before, null);

        return response()->json(status: 204);
    }

    public function storeRule(Request $request): JsonResponse
    {
        $data = $this->ruleData($request);
        $data['slug'] = $data['slug'] ?: Str::slug($data['title']).'-'.Str::lower(Str::random(5));
        $data['published_at'] = $data['is_published'] ? now() : null;
        $rule = Rule::query()->create($data);
        $this->audit($request, 'rules.rule.created', $rule, null, $rule->toArray());

        return response()->json(['data' => $rule], 201);
    }

    public function updateRule(Request $request, Rule $rule): JsonResponse
    {
        $before = $rule->toArray();
        $data = $this->ruleData($request, $rule);
        $data['published_at'] = $data['is_published'] ? ($rule->published_at ?? now()) : null;
        $rule->update($data);
        $this->audit($request, 'rules.rule.updated', $rule, $before, $rule->fresh()->toArray());

        return response()->json(['data' => $rule->fresh()]);
    }

    public function destroyRule(Request $request, Rule $rule): JsonResponse
    {
        $before = $rule->toArray();
        $rule->delete();
        $this->audit($request, 'rules.rule.deleted', $rule, $before, null);

        return response()->json(status: 204);
    }

    public function sync(Request $request, GitBookRuleImporter $importer): JsonResponse
    {
        try {
            $result = $importer->sync();
        } catch (RuntimeException $exception) {
            return response()->json(['message' => $exception->getMessage()], 502);
        }
        AuditLog::query()->create(['user_id' => $request->user()->id, 'action' => 'rules.gitbook.synchronized', 'after' => $result, 'ip_address' => $request->ip(), 'user_agent' => $request->userAgent()]);

        return response()->json(['data' => $result, 'message' => "Synchronized {$result['rules']} rule sections from GitBook."]);
    }

    private function categoryData(Request $request, ?RuleCategory $category = null): array
    {
        return $request->validate([
            'name' => ['required', 'string', 'max:160'],
            'slug' => ['nullable', 'string', 'max:180', ValidationRule::unique('rule_categories')->ignore($category)],
            'description' => ['nullable', 'string', 'max:1000'],
            'sort_order' => ['required', 'integer', 'min:0', 'max:10000'],
            'is_published' => ['required', 'boolean'],
        ]);
    }

    private function ruleData(Request $request, ?Rule $rule = null): array
    {
        return $request->validate([
            'rule_category_id' => ['required', 'exists:rule_categories,id'],
            'rule_number' => ['required', 'string', 'max:40', ValidationRule::unique('rules')->where('rule_category_id', $request->integer('rule_category_id'))->ignore($rule)],
            'title' => ['required', 'string', 'max:220'],
            'slug' => ['nullable', 'string', 'max:240', ValidationRule::unique('rules')->ignore($rule)],
            'description' => ['required', 'string', 'max:50000'],
            'examples' => ['nullable', 'string', 'max:20000'],
            'exceptions' => ['nullable', 'string', 'max:20000'],
            'penalty_information' => ['nullable', 'string', 'max:5000'],
            'sort_order' => ['required', 'integer', 'min:0', 'max:10000'],
            'is_published' => ['required', 'boolean'],
        ]);
    }

    private function audit(Request $request, string $action, Rule|RuleCategory $model, ?array $before, ?array $after): void
    {
        AuditLog::query()->create(['user_id' => $request->user()->id, 'action' => $action, 'auditable_type' => $model::class, 'auditable_id' => $model->id, 'before' => $before, 'after' => $after, 'ip_address' => $request->ip(), 'user_agent' => $request->userAgent()]);
    }
}
