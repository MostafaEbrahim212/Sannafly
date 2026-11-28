<?php

namespace App\Http\Controllers\SuperAdmin;

use App\Http\Controllers\Controller;
use App\Models\Plan;
use App\Models\Subscription;
use App\Models\SubscriptionPayment;
use App\Models\Tenant;
use Inertia\Inertia;
use Inertia\Response;

class DashboardController extends Controller
{
    public function index(): Response
    {
        $stats = [
            'total_tenants' => Tenant::query()->count(),
            'active_tenants' => Tenant::query()->where('status', Tenant::STATUS_ACTIVE)->count(),
            'trial_tenants' => Subscription::query()->where('status', Subscription::STATUS_TRIALING)->count(),
            'suspended_tenants' => Tenant::query()->where('status', Tenant::STATUS_SUSPENDED)->count(),
            'expired_tenants' => Tenant::query()->where('status', Tenant::STATUS_EXPIRED)->count(),
            'total_plans' => Plan::query()->where('is_active', true)->count(),
            'paid_revenue' => (float) SubscriptionPayment::query()->where('status', 'paid')->sum('amount'),
            'pending_payments' => SubscriptionPayment::query()->where('status', 'pending')->count(),
        ];

        $recentTenants = Tenant::query()
            ->with(['plan:id,name,name_ar,slug', 'activeSubscription:id,tenant_id,status,ends_at,trial_ends_at'])
            ->latest()
            ->limit(8)
            ->get();

        $recentPayments = SubscriptionPayment::query()
            ->with(['tenant:id,name,subdomain', 'plan:id,name,name_ar'])
            ->latest()
            ->limit(8)
            ->get();

        $planDistribution = Plan::query()
            ->withCount('tenants')
            ->orderBy('sort_order')
            ->get(['id', 'name', 'name_ar', 'slug', 'monthly_price', 'currency']);

        return Inertia::render('SuperAdmin/Dashboard', [
            'stats' => $stats,
            'recentTenants' => $recentTenants,
            'recentPayments' => $recentPayments,
            'planDistribution' => $planDistribution,
        ]);
    }
}
