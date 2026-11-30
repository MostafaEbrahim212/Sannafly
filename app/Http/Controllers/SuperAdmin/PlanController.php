<?php

namespace App\Http\Controllers\SuperAdmin;

use App\Http\Controllers\Controller;
use App\Models\Plan;
use App\Models\PlanFeature;
use App\Services\Saas\QuotaService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;

class PlanController extends Controller
{
    public function index(): Response
    {
        $plans = Plan::query()
            ->with('features')
            ->withCount('tenants')
            ->orderBy('sort_order')
            ->get();

        return Inertia::render('SuperAdmin/Plans/Index', [
            'plans' => $plans,
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $this->validatePlan($request);

        DB::transaction(function () use ($data): void {
            $features = $data['features'] ?? [];
            unset($data['features']);

            $plan = Plan::query()->create($data);
            $this->syncFeatures($plan, $features);
        });

        return back()->with('success', __('Plan created successfully.'));
    }

    public function update(Request $request, Plan $plan): RedirectResponse
    {
        $data = $this->validatePlan($request, $plan->id);

        DB::transaction(function () use ($plan, $data): void {
            $features = $data['features'] ?? [];
            unset($data['features']);

            $plan->update($data);
            $this->syncFeatures($plan, $features);
        });

        $quotas = app(QuotaService::class);
        $plan->tenants()->each(function ($tenant) use ($quotas): void {
            $quotas->forgetUsage($tenant);
        });

        return back()->with('success', __('Plan updated successfully.'));
    }

    /**
     * @return array<string, mixed>
     */
    private function validatePlan(Request $request, ?int $ignoreId = null): array
    {
        return $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'name_ar' => ['nullable', 'string', 'max:120'],
            'slug' => ['required', 'string', 'max:64', 'alpha_dash', Rule::unique('plans', 'slug')->ignore($ignoreId)],
            'description' => ['nullable', 'string', 'max:500'],
            'description_ar' => ['nullable', 'string', 'max:500'],
            'monthly_price' => ['required', 'numeric', 'min:0'],
            'yearly_price' => ['required', 'numeric', 'min:0'],
            'currency' => ['required', 'string', 'max:10'],
            'trial_days' => ['required', 'integer', 'min:0', 'max:365'],
            'is_active' => ['required', 'boolean'],
            'sort_order' => ['required', 'integer', 'min:0'],
            'features' => ['nullable', 'array'],
            'features.*' => ['nullable', 'string', 'max:120'],
        ]);
    }

    /**
     * @param  array<string, mixed>  $features
     */
    private function syncFeatures(Plan $plan, array $features): void
    {
        foreach ($features as $key => $value) {
            if ($value === null || $value === '') {
                continue;
            }

            PlanFeature::query()->updateOrCreate(
                ['plan_id' => $plan->id, 'key' => (string) $key],
                ['value' => (string) $value]
            );
        }
    }
}
