<?php

namespace App\Http\Controllers\SuperAdmin;

use App\Http\Controllers\Controller;
use App\Models\SubscriptionPayment;
use App\Services\Saas\SubscriptionService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Inertia\Inertia;
use Inertia\Response;

class BillingController extends Controller
{
    public function __construct(private readonly SubscriptionService $subscriptions) {}

    public function index(Request $request): Response
    {
        $query = SubscriptionPayment::query()->with(['tenant:id,name,subdomain', 'plan:id,name,name_ar']);

        if ($status = $request->string('status')->trim()->toString()) {
            $query->where('status', $status);
        }

        return Inertia::render('SuperAdmin/Billing/Index', [
            'payments' => $query->latest()->paginate(20)->withQueryString(),
            'summary' => [
                'paid_total' => (float) SubscriptionPayment::query()->where('status', 'paid')->sum('amount'),
                'pending_count' => SubscriptionPayment::query()->where('status', 'pending')->count(),
                'failed_count' => SubscriptionPayment::query()->where('status', 'failed')->count(),
            ],
            'filters' => $request->only(['status']),
        ]);
    }

    public function approve(SubscriptionPayment $payment): RedirectResponse
    {
        if ($payment->status === 'paid') {
            return back()->with('info', __('Payment already marked as paid.'));
        }

        DB::transaction(function () use ($payment): void {
            $locked = SubscriptionPayment::query()->with(['tenant', 'plan'])->lockForUpdate()->findOrFail($payment->id);
            if ($locked->status === 'paid') {
                return;
            }

            $locked->update([
                'status' => 'paid',
                'paid_at' => now(),
            ]);

            if ($locked->tenant && $locked->plan) {
                $cycle = (string) data_get($locked->payload, 'billing_cycle', 'monthly');
                $this->subscriptions->activatePaidSubscription($locked->tenant, $locked->plan, $cycle);
            }
        });

        return back()->with('success', __('Payment approved and tenant subscription activated.'));
    }

    public function reject(SubscriptionPayment $payment): RedirectResponse
    {
        if ($payment->status === 'paid') {
            return back()->with('error', __('Cannot reject an already paid transaction.'));
        }

        $payment->update(['status' => 'failed']);

        return back()->with('success', __('Payment marked as failed.'));
    }
}
