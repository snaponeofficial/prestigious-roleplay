<?php

namespace App\Http\Controllers\Api\Admin;

use App\Http\Controllers\Controller;
use App\Models\AuditLog;
use App\Models\Donation;
use App\Models\DonationPackage;
use App\Models\Expense;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

class FinanceController extends Controller
{
    public function index(): JsonResponse
    {
        $income = Donation::query()->whereIn('status', ['paid', 'processing', 'fulfilled'])->sum('amount_cents');
        $refunded = Donation::query()->where('status', 'refunded')->sum('amount_cents');
        $expenses = Expense::query()->sum('amount_cents');

        return response()->json(['data' => [
            'summary' => ['gross_income_cents' => $income, 'refunded_cents' => $refunded, 'expense_cents' => $expenses, 'available_cents' => $income - $refunded - $expenses, 'currency' => 'PHP'],
            'packages' => DonationPackage::query()->withTrashed()->orderBy('sort_order')->orderBy('name')->get(),
            'donations' => Donation::query()->with('package:id,name')->latest()->limit(100)->get(),
            'expenses' => Expense::query()->latest('spent_at')->limit(100)->get(),
        ]]);
    }

    public function storePackage(Request $request): JsonResponse
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:160'], 'category' => ['required', 'string', 'max:80'],
            'description' => ['required', 'string', 'max:5000'], 'image_url' => ['nullable', 'url:http,https', 'max:2048'],
            'price_cents' => ['required', 'integer', 'min:100', 'max:1000000000'], 'currency' => ['sometimes', 'in:PHP'],
            'included_benefits' => ['nullable', 'array', 'max:30'], 'included_benefits.*' => ['string', 'max:300'],
            'terms' => ['nullable', 'string', 'max:10000'],
            'slot_limit' => ['nullable', 'integer', 'min:1', 'max:1000000'], 'status' => ['required', Rule::in(['draft', 'active', 'sold_out', 'archived'])],
            'sort_order' => ['sometimes', 'integer', 'min:0', 'max:100000'],
        ]);
        $data['slug'] = Str::slug($data['name']).'-'.Str::lower(Str::random(5));
        $package = DonationPackage::query()->create($data);
        $this->audit($request, 'finance.package.created', $package);

        return response()->json(['data' => $package], 201);
    }

    public function updatePackage(Request $request, DonationPackage $package): JsonResponse
    {
        $data = $request->validate([
            'name' => ['sometimes', 'string', 'max:160'], 'category' => ['sometimes', 'string', 'max:80'],
            'description' => ['sometimes', 'string', 'max:5000'], 'image_url' => ['nullable', 'url:http,https', 'max:2048'],
            'price_cents' => ['sometimes', 'integer', 'min:100', 'max:1000000000'], 'included_benefits' => ['nullable', 'array', 'max:30'],
            'included_benefits.*' => ['string', 'max:300'], 'terms' => ['nullable', 'string', 'max:10000'],
            'slot_limit' => ['nullable', 'integer', 'min:1', 'max:1000000'],
            'slots_fulfilled' => ['sometimes', 'integer', 'min:0', 'max:1000000'], 'status' => ['sometimes', Rule::in(['draft', 'active', 'sold_out', 'archived'])],
            'sort_order' => ['sometimes', 'integer', 'min:0', 'max:100000'],
        ]);
        $package->update($data);
        $this->audit($request, 'finance.package.updated', $package);

        return response()->json(['data' => $package->fresh()]);
    }

    public function storeDonation(Request $request): JsonResponse
    {
        $data = $request->validate([
            'donation_package_id' => ['nullable', 'exists:donation_packages,id'], 'donor_name' => ['required', 'string', 'max:160'],
            'donor_email' => ['nullable', 'email', 'max:255'], 'donor_discord' => ['nullable', 'string', 'max:100'],
            'amount_cents' => ['required', 'integer', 'min:1', 'max:1000000000'], 'provider' => ['required', Rule::in(['manual'])],
            'provider_reference' => ['nullable', 'string', 'max:255', 'unique:donations,provider_reference'],
            'status' => ['required', Rule::in(['pending', 'paid', 'processing', 'fulfilled', 'failed', 'refunded', 'expired'])],
            'paid_at' => ['nullable', 'date'], 'fulfilled_at' => ['nullable', 'date'], 'notes' => ['nullable', 'string', 'max:5000'],
        ]);
        $data['created_by'] = $request->user()->id;
        $donation = Donation::query()->create($data);
        $this->audit($request, 'finance.donation.created', $donation);

        return response()->json(['data' => $donation->load('package:id,name')], 201);
    }

    public function updateDonation(Request $request, Donation $donation): JsonResponse
    {
        $data = $request->validate([
            'status' => ['required', Rule::in(['pending', 'paid', 'processing', 'fulfilled', 'failed', 'refunded', 'expired'])],
            'paid_at' => ['nullable', 'date'], 'fulfilled_at' => ['nullable', 'date'], 'notes' => ['nullable', 'string', 'max:5000'],
        ]);
        $donation->update($data);
        $this->audit($request, 'finance.donation.updated', $donation);

        return response()->json(['data' => $donation->fresh()->load('package:id,name')]);
    }

    public function storeExpense(Request $request): JsonResponse
    {
        $data = $request->validate([
            'category' => ['required', Rule::in(['server_hosting', 'development', 'scripts_resources', 'infrastructure', 'website_services', 'community_events', 'other'])],
            'vendor' => ['nullable', 'string', 'max:160'], 'description' => ['required', 'string', 'max:500'],
            'amount_cents' => ['required', 'integer', 'min:1', 'max:1000000000'], 'spent_at' => ['required', 'date'],
            'reference' => ['nullable', 'string', 'max:255'], 'notes' => ['nullable', 'string', 'max:5000'],
        ]);
        $data['created_by'] = $request->user()->id;
        $expense = Expense::query()->create($data);
        $this->audit($request, 'finance.expense.created', $expense);

        return response()->json(['data' => $expense], 201);
    }

    private function audit(Request $request, string $action, Model $model): void
    {
        AuditLog::query()->create(['user_id' => $request->user()->id, 'action' => $action, 'auditable_type' => $model::class, 'auditable_id' => $model->getKey(), 'after' => $model->toArray(), 'ip_address' => $request->ip(), 'user_agent' => $request->userAgent()]);
    }
}
